<?php

namespace Tests\Feature;

use App\Livewire\Public\BillPortal;
use App\Models\Bill;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BillPortalTest extends TestCase
{
    use RefreshDatabase;

    private User $host;
    private Bill $bill;
    private Participant $gusdur;

    protected function setUp(): void
    {
        parent::setUp();

        $this->host = User::factory()->create(['role' => 'host', 'is_active' => true]);

        // Patungan mode biasa: Host yang menentukan siapa makan apa.
        $this->bill = $this->host->bills()->create([
            'title'         => 'Makan Suki',
            'payment_info'  => 'BCA 123 a.n. Budi',
            'due_at'        => now()->addDays(2),
            'is_self_claim' => false,
        ]);

        $this->gusdur = $this->bill->participants()->create(['name' => 'Gusdur']);
        $siti = $this->bill->participants()->create(['name' => 'siti']);

        $item = $this->bill->items()->create(['name' => 'Suki', 'price' => 60000, 'qty' => 1]);
        $item->participants()->sync([$this->gusdur->id, $siti->id]);
    }

    /** Patungan mode self-claim: Nasi 30.000 + Ayam 70.000 + pajak 10.000, belum ada yang mencentang. */
    private function selfClaimBill(array $override = []): array
    {
        $bill = $this->host->bills()->create(array_merge([
            'title'         => 'Bukber',
            'payment_info'  => 'BCA 999',
            'due_at'        => now()->addDays(2),
            'tax_amount'    => 10000,
            'is_self_claim' => true,
        ], $override));

        $a = $bill->participants()->create(['name' => 'ani']);
        $b = $bill->participants()->create(['name' => 'budi']);
        $nasi = $bill->items()->create(['name' => 'Nasi', 'price' => 30000, 'qty' => 1]);
        $ayam = $bill->items()->create(['name' => 'Ayam', 'price' => 70000, 'qty' => 1]);

        return [$bill, $a, $b, $nasi, $ayam];
    }

    private function buka(Bill $bill, string $nama)
    {
        return Livewire::test(BillPortal::class, ['uuid' => $bill->uuid])
            ->set('inputName', $nama)
            ->call('verifyName');
    }

    // ---------- Gerbang nama & alur biasa ----------

    public function test_link_ngawur_404(): void
    {
        $this->get('/s/bukan-uuid-beneran')->assertNotFound();
    }

    public function test_nama_dengan_simbol_atau_spasi_ditolak(): void
    {
        foreach (['gus dur', 'gus1', "gus'", 'gus_dur', '<b>'] as $nama) {
            Livewire::test(BillPortal::class, ['uuid' => $this->bill->uuid])
                ->set('inputName', $nama)
                ->call('verifyName')
                ->assertHasErrors(['inputName']);
        }
    }

    public function test_nama_tidak_terdaftar_ditolak(): void
    {
        Livewire::test(BillPortal::class, ['uuid' => $this->bill->uuid])
            ->set('inputName', 'orangasing')
            ->call('verifyName')
            ->assertHasErrors(['inputName']);
    }

    public function test_nama_cocok_tanpa_peduli_besar_kecil_huruf(): void
    {
        $this->buka($this->bill, 'GUSDUR')
            ->assertHasNoErrors()
            ->assertSee('Gusdur')
            ->assertSee('30.000');
    }

    public function test_konfirmasi_bayar_mengubah_status_jadi_pending(): void
    {
        $this->buka($this->bill, 'gusdur')->call('confirmPaid');

        $this->assertSame('pending_verification', $this->gusdur->fresh()->status);
    }

    public function test_tidak_bisa_konfirmasi_tanpa_lewat_gerbang_nama(): void
    {
        Livewire::test(BillPortal::class, ['uuid' => $this->bill->uuid])
            ->call('confirmPaid');

        $this->assertSame('unpaid', $this->gusdur->fresh()->status);
    }

    // ---------- Self-claim ----------

    public function test_teman_bisa_mencentang_menu_sendiri(): void
    {
        [$bill, $ani, , $nasi] = $this->selfClaimBill();

        $this->buka($bill, 'ani')
            ->call('toggleItemClaim', $nasi->id)
            ->assertHasNoErrors();

        $this->assertTrue($nasi->participants()->whereKey($ani->id)->exists());
    }

    public function test_centang_dua_kali_membatalkan_pilihan(): void
    {
        [$bill, $ani, , $nasi] = $this->selfClaimBill();

        $this->buka($bill, 'ani')
            ->call('toggleItemClaim', $nasi->id)
            ->call('toggleItemClaim', $nasi->id);

        $this->assertFalse($nasi->participants()->whereKey($ani->id)->exists());
    }

    public function test_menu_sharing_dibagi_rata_antar_yang_mencentang(): void
    {
        [$bill, $ani, $budi, , $ayam] = $this->selfClaimBill(['tax_amount' => 0]);

        // Budi sudah lebih dulu mencentang Ayam (70.000). Ani menyusul, jadi masing-masing 35.000.
        $ayam->participants()->attach($budi->id);

        $this->buka($bill, 'ani')
            ->call('toggleItemClaim', $ayam->id)
            ->assertSee('35.000')
            ->assertSee('bareng: Budi');
    }

    public function test_pajak_proporsional_langsung_terhitung(): void
    {
        [$bill, , , $nasi] = $this->selfClaimBill();

        // Nasi 30.000 dari total struk 100.000, pajak 10.000, porsi pajak 3.000, total 33.000.
        $this->buka($bill, 'ani')
            ->call('toggleItemClaim', $nasi->id)
            ->assertSee('33.000');
    }

    public function test_menu_belum_bertuan_ditampilkan(): void
    {
        [$bill, , , $nasi] = $this->selfClaimBill();

        $this->buka($bill, 'ani')
            ->call('toggleItemClaim', $nasi->id)
            ->assertSee('Menu belum bertuan')
            ->assertSee('Ayam');
    }

    public function test_klaim_ditolak_saat_pilihan_dikunci(): void
    {
        [$bill, $ani, , $nasi] = $this->selfClaimBill(['is_locked' => true]);

        $this->buka($bill, 'ani')
            ->call('toggleItemClaim', $nasi->id)
            ->assertHasErrors(['claim']);

        $this->assertFalse($nasi->participants()->whereKey($ani->id)->exists());
    }

    public function test_klaim_ditolak_kalau_bukan_mode_self_claim(): void
    {
        [$bill, $ani, , $nasi] = $this->selfClaimBill(['is_self_claim' => false]);

        $this->buka($bill, 'ani')
            ->call('toggleItemClaim', $nasi->id)
            ->assertHasErrors(['claim']);

        $this->assertFalse($nasi->participants()->whereKey($ani->id)->exists());
    }

    public function test_pilihan_terkunci_setelah_konfirmasi_bayar(): void
    {
        [$bill, $ani, , $nasi, $ayam] = $this->selfClaimBill();

        $this->buka($bill, 'ani')
            ->call('toggleItemClaim', $nasi->id)
            ->call('confirmPaid')
            ->call('toggleItemClaim', $ayam->id)
            ->assertHasErrors(['claim']);

        $this->assertSame('pending_verification', $ani->fresh()->status);
        $this->assertFalse($ayam->participants()->whereKey($ani->id)->exists());
    }

    public function test_konfirmasi_bayar_ditolak_kalau_belum_milih_menu(): void
    {
        [$bill, $ani] = $this->selfClaimBill();

        $this->buka($bill, 'ani')->call('confirmPaid');

        $this->assertSame('unpaid', $ani->fresh()->status);
    }

    public function test_tidak_bisa_mencentang_tanpa_lewat_gerbang_nama(): void
    {
        [$bill, , , $nasi] = $this->selfClaimBill();

        Livewire::test(BillPortal::class, ['uuid' => $bill->uuid])
            ->call('toggleItemClaim', $nasi->id);

        $this->assertSame(0, $nasi->participants()->count());
    }

    public function test_menu_dari_patungan_lain_tidak_bisa_dicentang(): void
    {
        [$bill] = $this->selfClaimBill();
        [, , , $nasiLain] = $this->selfClaimBill();

        $this->expectException(ModelNotFoundException::class);

        $this->buka($bill, 'ani')->call('toggleItemClaim', $nasiLain->id);
    }
}
