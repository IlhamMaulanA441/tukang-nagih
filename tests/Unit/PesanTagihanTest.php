<?php

namespace Tests\Unit;

use App\Services\PesanTagihan;
use PHPUnit\Framework\TestCase;

class PesanTagihanTest extends TestCase
{
    public function test_nada_pesan_naik_sesuai_urutan(): void
    {
        $ramah = PesanTagihan::susun('Gusdur', 'Makan Suki', 65000, 1, 'https://x.test/s/abc');
        $nyindir = PesanTagihan::susun('Gusdur', 'Makan Suki', 65000, 2, 'https://x.test/s/abc');
        $tegas = PesanTagihan::susun('Gusdur', 'Makan Suki', 65000, 3, 'https://x.test/s/abc');

        $this->assertStringContainsString('sekadar ngingetin', $ramah);
        $this->assertStringContainsString('Info saldo aman', $nyindir);
        $this->assertStringContainsString('udah telat 3 hari', $tegas);
        $this->assertStringContainsString('Rp 65.000', $tegas);
    }

    public function test_footer_otomatis_hanya_untuk_pesan_otomatis(): void
    {
        $otomatis = PesanTagihan::susun('Budi', 'Suki', 1000, 1, 'https://x.test', true);
        $manual = PesanTagihan::susun('Budi', 'Suki', 1000, 1, 'https://x.test', false);

        $this->assertStringContainsString('Pesan otomatis', $otomatis);
        $this->assertStringNotContainsString('Pesan otomatis', $manual);
    }
}
