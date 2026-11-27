<?php

namespace Tests\Unit;

use App\Models\Participant;
use Tests\TestCase;

class ParticipantTest extends TestCase
{
    public function test_nomor_wa_dinormalisasi_ke_62(): void
    {
        $formatMasuk = ['0812-3456-7890', '+62 812 3456 7890', '81234567890', '6281234567890'];

        foreach ($formatMasuk as $nomor) {
            $p = new Participant();
            $p->whatsapp_number = $nomor;

            $this->assertSame('6281234567890', $p->whatsapp_number, "Gagal untuk input: {$nomor}");
        }
    }

    public function test_nomor_wa_kosong_jadi_null(): void
    {
        $p = new Participant();
        $p->whatsapp_number = '';

        $this->assertNull($p->whatsapp_number);
    }

    public function test_nama_disimpan_huruf_kecil(): void
    {
        $p = new Participant();
        $p->name = '  GusDur ';

        $this->assertSame('gusdur', $p->name);
    }
}
