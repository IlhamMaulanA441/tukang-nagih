<?php

namespace App\Services;

class PesanTagihan
{
    /**
     * Susun pesan nagih bertingkat.
     *
     * @param int  $ke       urutan pengingat / hari telat (1 ramah, 2 nyindir, 3+ tegas)
     * @param bool $otomatis tambahkan footer "pesan otomatis" (false untuk tombol wa.me manual)
     */
    public static function susun(
        string $nama,
        string $acara,
        int $nominal,
        int $ke,
        string $link,
        bool $otomatis = true,
    ): string {
        $rp = 'Rp ' . number_format($nominal, 0, ',', '.');

        $pesan = match (true) {
            $ke <= 1 => "Halo *{$nama}*, sekadar ngingetin patungan *{$acara}* sebesar *{$rp}* ya. 🙏",
            $ke === 2 => "Info saldo aman *{$nama}*? 👀 Struk *{$acara}* sebesar *{$rp}* masih nungguin nih.",
            default  => "Woi *{$nama}*, udah telat {$ke} hari nih patungan *{$acara}* (*{$rp}*). Yuk segera dilunasin! 🔥",
        };

        $teks = "{$pesan}\n\nCek rincian menu & nomor rekening/QRIS di sini:\n{$link}";

        if ($otomatis) {
            $teks .= "\n\n_(Pesan otomatis dari Tukang Nagih)_";
        }

        return $teks;
    }
}
