<?php

namespace Tests\Unit;

use App\Services\SplitBillCalculator;
use PHPUnit\Framework\TestCase;

class SplitBillCalculatorTest extends TestCase
{
    public function test_menu_sharing_dibagi_rata_antar_yang_makan(): void
    {
        $items = [['name' => 'Suki', 'price' => 60000, 'eaters' => ['a', 'b', 'c']]];

        $hasil = (new SplitBillCalculator())->compute($items, 0, 'a');

        $this->assertEquals(20000, $hasil['grand_total']);
        $this->assertSame(3, $hasil['items'][0]['shared_with']);
    }

    public function test_pajak_dan_service_dibagi_proporsional_bukan_rata(): void
    {
        $items = [
            ['name' => 'Nasi', 'price' => 30000, 'eaters' => ['a']],
            ['name' => 'Ayam', 'price' => 70000, 'eaters' => ['b']],
        ];

        $calc = new SplitBillCalculator();

        // Biaya tambahan bersih 10.000: A (30%) = 3.000, B (70%) = 7.000
        $this->assertEquals(33000, $calc->compute($items, 10000, 'a')['grand_total']);
        $this->assertEquals(77000, $calc->compute($items, 10000, 'b')['grand_total']);
    }

    public function test_diskon_mengurangi_tagihan_proporsional(): void
    {
        $items = [
            ['name' => 'Nasi', 'price' => 30000, 'eaters' => ['a']],
            ['name' => 'Ayam', 'price' => 70000, 'eaters' => ['b']],
        ];

        $hasil = (new SplitBillCalculator())->compute($items, -10000, 'a');

        $this->assertEquals(27000, $hasil['grand_total']);
    }

    public function test_menu_belum_bertuan_tetap_masuk_rasio_tapi_tidak_ditagihkan(): void
    {
        // Self-claim: A baru mencentang Nasi. Rasio pajak harus terhadap TOTAL STRUK (100.000),
        // bukan hanya menu yang sudah diklaim, supaya angka A tidak melonjak saat teman lain klaim.
        $items = [
            ['name' => 'Nasi', 'price' => 50000, 'eaters' => ['a']],
            ['name' => 'Belum diklaim', 'price' => 50000, 'eaters' => []],
        ];

        $hasil = (new SplitBillCalculator())->compute($items, 10000, 'a');

        $this->assertEquals(55000, $hasil['grand_total']);
    }

    public function test_angka_tidak_berubah_saat_teman_lain_menyusul_mengklaim(): void
    {
        $calc = new SplitBillCalculator();

        $sebelum = [
            ['name' => 'Nasi', 'price' => 30000, 'eaters' => ['a']],
            ['name' => 'Ayam', 'price' => 70000, 'eaters' => []],
        ];
        $sesudah = [
            ['name' => 'Nasi', 'price' => 30000, 'eaters' => ['a']],
            ['name' => 'Ayam', 'price' => 70000, 'eaters' => ['b']],
        ];

        $this->assertEquals(
            $calc->compute($sebelum, 10000, 'a')['grand_total'],
            $calc->compute($sesudah, 10000, 'a')['grand_total'],
        );
    }

    public function test_orang_yang_tidak_makan_apa_apa_tagihannya_nol(): void
    {
        $items = [['name' => 'Nasi', 'price' => 50000, 'eaters' => ['a']]];

        $hasil = (new SplitBillCalculator())->compute($items, 5000, 'z');

        $this->assertEquals(0, $hasil['grand_total']);
        $this->assertSame([], $hasil['items']);
    }
}
