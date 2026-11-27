<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ReceiptScannerService
{
    private const MAX_WIDTH = 1200;
    private const JPEG_QUALITY = 80;

    /**
     * Baca foto struk lewat Gemini dan kembalikan data terstruktur.
     *
     * @return array{merchant_name: string, items: array<int, array{name: string, price: float}>, tax_amount: float, service_amount: float, discount_amount: float}
     *
     * @throws RuntimeException dengan pesan yang aman ditampilkan ke Host.
     */
    public function scan(UploadedFile $image): array
    {
        $apiKey = config('services.gemini.key');
        $model  = config('services.gemini.model', 'gemini-3.5-flash');

        if (blank($apiKey)) {
            throw new RuntimeException('GEMINI_API_KEY belum diatur di file .env.');
        }

        $optimized = $this->optimize($image);

        $prompt = <<<PROMPT
        Baca foto struk pembayaran restoran/toko ini dan ekstrak rinciannya ke format JSON.
        Aturan wajib:
        1. Semua nominal uang harus berupa angka murni tanpa titik, koma ribuan, atau simbol Rp (contoh: 45.000 ditulis 45000).
        2. JIKA suatu item memiliki qty lebih dari 1 (contoh: "3 Es Teh @10.000 = 30.000" atau "Es Teh x3 30.000"), PECAH item tersebut menjadi beberapa objek terpisah sebanyak qty-nya dengan harga satuan masing-masing (3 objek "Es Teh" masing-masing bernilai 10000). Pengecualian: menu porsi besar/sharing dengan qty 1 (contoh "1x Gurame Bakar 90.000") tetap satu objek.
        3. Jangan masukkan baris Subtotal, Total, Grand Total, Tunai/Cash, Debit, QRIS, atau Kembalian ke dalam daftar items.
        4. Pisahkan Pajak (PB1/PPN/Tax), Service Charge, dan Diskon/Promo (nilai diskon tetap ditulis angka positif) ke field masing-masing. Jika tidak tercantum di struk, isi 0.
        5. Isi merchant_name dengan nama restoran/toko di bagian atas struk (kosongkan string jika tidak terbaca).
        PROMPT;

        $generationConfig = [
            'responseMimeType' => 'application/json',
            'responseSchema'   => [
                'type'       => 'OBJECT',
                'properties' => [
                    'merchant_name' => ['type' => 'STRING'],
                    'items'         => [
                        'type'  => 'ARRAY',
                        'items' => [
                            'type'       => 'OBJECT',
                            'properties' => [
                                'name'  => ['type' => 'STRING'],
                                'price' => ['type' => 'NUMBER'],
                            ],
                            'required' => ['name', 'price'],
                        ],
                    ],
                    'tax_amount'      => ['type' => 'NUMBER'],
                    'service_amount'  => ['type' => 'NUMBER'],
                    'discount_amount' => ['type' => 'NUMBER'],
                ],
                'required' => ['merchant_name', 'items', 'tax_amount', 'service_amount', 'discount_amount'],
            ],
        ];

        // Seri Gemini 3 sebaiknya dibiarkan di temperature default; seri lama boleh dingin.
        if (! str_starts_with($model, 'gemini-3')) {
            $generationConfig['temperature'] = 0.1;
        }

        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        try {
            $response = Http::timeout(25)
                ->connectTimeout(8)
                ->withHeaders(['x-goog-api-key' => $apiKey])
                ->post($endpoint, [
                    'contents' => [[
                        'parts' => [
                            ['text' => $prompt],
                            ['inline_data' => [
                                'mime_type' => $optimized['mime_type'],
                                'data'      => base64_encode($optimized['binary']),
                            ]],
                        ],
                    ]],
                    'generationConfig' => $generationConfig,
                ]);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Nggak bisa nyambung ke layanan AI (internet putus atau kelamaan nunggu). Coba lagi atau isi manual.', 0, $e);
        }

        if ($response->failed()) {
            throw new RuntimeException(match ($response->status()) {
                400, 404 => 'Layanan AI nolak permintaan (HTTP ' . $response->status() . '). Cek nama model di GEMINI_MODEL.',
                401, 403 => 'API key Gemini ditolak. Cek GEMINI_API_KEY di file .env.',
                429      => 'Jatah AI lagi habis atau kebanyakan permintaan. Tunggu sebentar lalu coba lagi.',
                default  => 'Gagal memindai struk via Gemini API (HTTP ' . $response->status() . ').',
            });
        }

        // Gabungkan semua bagian teks (abaikan bagian "thought" kalau ada).
        $jsonText = collect(data_get($response->json(), 'candidates.0.content.parts', []))
            ->reject(fn ($part) => ! empty($part['thought']))
            ->pluck('text')
            ->filter()
            ->implode('');

        $parsed = json_decode($jsonText, true);

        if (! is_array($parsed) || ! isset($parsed['items']) || ! is_array($parsed['items'])) {
            throw new RuntimeException('Format balasan AI tidak valid. Silakan coba foto ulang dengan pencahayaan lebih jelas.');
        }

        return [
            'merchant_name' => trim((string) ($parsed['merchant_name'] ?? '')),
            'items'         => collect($parsed['items'])
                ->filter(fn ($item) => is_array($item) && filled($item['name'] ?? null) && (float) ($item['price'] ?? 0) > 0)
                ->map(fn ($item) => [
                    'name'  => trim((string) $item['name']),
                    'price' => round((float) $item['price']),
                ])
                ->values()
                ->all(),
            'tax_amount'      => max(0, round((float) ($parsed['tax_amount'] ?? 0))),
            'service_amount'  => max(0, round((float) ($parsed['service_amount'] ?? 0))),
            'discount_amount' => max(0, round((float) ($parsed['discount_amount'] ?? 0))),
        ];
    }

    /**
     * Kecilkan foto kamera (4-8 MB) jadi JPEG lebar maksimal 1200px, kualitas 80%.
     * Hasilnya dipakai untuk dikirim ke AI sekaligus disimpan sebagai foto struk di portal.
     * Kalau ekstensi gd tidak ada atau file tidak bisa dibaca, file asli dikembalikan apa adanya.
     *
     * @return array{mime_type: string, binary: string, extension: string}
     */
    public function optimize(UploadedFile $file): array
    {
        $raw = (string) file_get_contents($file->getRealPath());

        $fallback = [
            'mime_type' => $file->getMimeType() ?: 'image/jpeg',
            'binary'    => $raw,
            'extension' => $file->extension() ?: 'jpg',
        ];

        if (! function_exists('imagecreatefromstring')) {
            return $fallback;
        }

        $source = @imagecreatefromstring($raw);

        if (! $source) {
            return $fallback;
        }

        $source = $this->fixOrientation($source, $file);

        // Ratakan transparansi (PNG) ke latar putih supaya tidak jadi hitam saat jadi JPEG.
        $width  = imagesx($source);
        $height = imagesy($source);
        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $source, 0, 0, 0, 0, $width, $height);
        $source = $canvas;

        if ($width > self::MAX_WIDTH) {
            $resized = imagescale($source, self::MAX_WIDTH);

            if ($resized) {
                $source = $resized;
            }
        }

        ob_start();
        imagejpeg($source, null, self::JPEG_QUALITY);
        $jpeg = (string) ob_get_clean();

        if ($jpeg === '') {
            return $fallback;
        }

        return [
            'mime_type' => 'image/jpeg',
            'binary'    => $jpeg,
            'extension' => 'jpg',
        ];
    }

    /** Foto dari HP sering "miring" lewat metadata EXIF; putar sesuai aslinya kalau ekstensi exif ada. */
    protected function fixOrientation(\GdImage $image, UploadedFile $file): \GdImage
    {
        if (! function_exists('exif_read_data') || $file->getMimeType() !== 'image/jpeg') {
            return $image;
        }

        $exif  = @exif_read_data($file->getRealPath());
        $angle = match ($exif['Orientation'] ?? 1) {
            3       => 180,
            6       => -90,
            8       => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        return $rotated ?: $image;
    }
}
