<?php

namespace Tests\Unit;

use App\Services\ReceiptScannerService;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class ReceiptScannerServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.gemini.key'   => 'kunci-tes',
            'services.gemini.model' => 'gemini-3.5-flash',
        ]);
    }

    private function fakeGemini(array $payload, int $status = 200): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => json_encode($payload)]]],
                ]],
            ], $status),
        ]);
    }

    private function foto(): UploadedFile
    {
        return UploadedFile::fake()->image('struk.jpg', 1600, 2400);
    }

    public function test_hasil_json_gemini_diparse_jadi_data_form(): void
    {
        $this->fakeGemini([
            'merchant_name'   => 'Warung Bu Tini',
            'items'           => [
                ['name' => 'Nasi Goreng', 'price' => 25000],
                ['name' => 'Es Teh Manis', 'price' => 10000],
                ['name' => 'Es Teh Manis', 'price' => 10000],
                ['name' => 'Es Teh Manis', 'price' => 10000],
            ],
            'tax_amount'      => 5500,
            'service_amount'  => 0,
            'discount_amount' => 2000,
        ]);

        $hasil = (new ReceiptScannerService())->scan($this->foto());

        $this->assertSame('Warung Bu Tini', $hasil['merchant_name']);
        $this->assertCount(4, $hasil['items']);
        $this->assertSame('Nasi Goreng', $hasil['items'][0]['name']);
        $this->assertEquals(25000, $hasil['items'][0]['price']);
        $this->assertEquals(5500, $hasil['tax_amount']);
        $this->assertEquals(2000, $hasil['discount_amount']);

        // 3 gelas Es Teh sudah dipecah jadi 3 baris harga satuan
        $esTeh = array_filter($hasil['items'], fn ($i) => $i['name'] === 'Es Teh Manis');
        $this->assertCount(3, $esTeh);
    }

    public function test_prompt_mewajibkan_pemecahan_qty_dan_request_membawa_gambar_dan_kunci(): void
    {
        $this->fakeGemini([
            'merchant_name' => '', 'items' => [['name' => 'Kopi', 'price' => 20000]],
            'tax_amount' => 0, 'service_amount' => 0, 'discount_amount' => 0,
        ]);

        (new ReceiptScannerService())->scan($this->foto());

        Http::assertSent(function (Request $request) {
            $parts = $request['contents'][0]['parts'];

            return $request->hasHeader('x-goog-api-key', 'kunci-tes')
                && str_contains($request->url(), 'gemini-3.5-flash')
                && str_contains($parts[0]['text'], 'PECAH')
                && $parts[1]['inline_data']['mime_type'] === 'image/jpeg'
                && strlen($parts[1]['inline_data']['data']) > 100;
        });
    }

    public function test_item_tanpa_nama_atau_harga_nol_dibuang_dan_angka_negatif_dijepit(): void
    {
        $this->fakeGemini([
            'merchant_name'   => '',
            'items'           => [
                ['name' => 'Kopi', 'price' => 20000],
                ['name' => '', 'price' => 5000],
                ['name' => 'Gratisan', 'price' => 0],
            ],
            'tax_amount'      => -100,
            'service_amount'  => 0,
            'discount_amount' => 0,
        ]);

        $hasil = (new ReceiptScannerService())->scan($this->foto());

        $this->assertCount(1, $hasil['items']);
        $this->assertEquals(0, $hasil['tax_amount']);
    }

    public function test_error_api_jadi_runtime_exception_dengan_pesan_ramah(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => 'x'], 500)]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('HTTP 500');

        (new ReceiptScannerService())->scan($this->foto());
    }

    public function test_kuota_habis_429_punya_pesan_khusus(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([], 429)]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Jatah AI');

        (new ReceiptScannerService())->scan($this->foto());
    }

    public function test_balasan_bukan_json_valid_ditolak(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'maaf saya tidak bisa']]]]],
            ], 200),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Format balasan AI tidak valid');

        (new ReceiptScannerService())->scan($this->foto());
    }

    public function test_api_key_kosong_ditolak_tanpa_memanggil_api(): void
    {
        config(['services.gemini.key' => null]);
        Http::fake();

        try {
            (new ReceiptScannerService())->scan($this->foto());
            $this->fail('Seharusnya melempar RuntimeException.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('GEMINI_API_KEY', $e->getMessage());
        }

        Http::assertNothingSent();
    }

    public function test_optimize_mengecilkan_lebar_gambar_ke_1200px(): void
    {
        $hasil = (new ReceiptScannerService())->optimize($this->foto());

        $this->assertSame('image/jpeg', $hasil['mime_type']);

        $info = getimagesizefromstring($hasil['binary']);
        $this->assertSame(1200, $info[0]);
    }
}
