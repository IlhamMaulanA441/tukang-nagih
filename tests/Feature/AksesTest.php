<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AksesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Test ini merender layout penuh; jangan bergantung pada hasil `npm run build`.
        $this->withoutVite();
    }

    private function user(string $role = 'host', bool $aktif = true): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => $aktif]);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/bills')->assertRedirect(route('login'));
    }

    public function test_host_tidak_bisa_buka_kelola_akun(): void
    {
        $this->actingAs($this->user('host'))->get('/akun')->assertForbidden();
    }

    public function test_admin_bisa_buka_kelola_akun(): void
    {
        $this->actingAs($this->user('admin'))->get('/akun')->assertOk();
    }

    public function test_host_tidak_bisa_lihat_patungan_milik_orang_lain(): void
    {
        $pemilik = $this->user('host');
        $lain = $this->user('host');

        $bill = $pemilik->bills()->create([
            'title'        => 'Bukber',
            'payment_info' => 'BCA 1',
            'due_at'       => now()->addDay(),
        ]);

        $this->actingAs($lain)->get(route('bills.show', $bill))->assertForbidden();
        $this->actingAs($lain)->get(route('bills.edit', $bill))->assertForbidden();
        $this->actingAs($pemilik)->get(route('bills.show', $bill))->assertOk();
    }

    public function test_akun_nonaktif_dilempar_ke_login(): void
    {
        $this->actingAs($this->user('host', false))
            ->get('/bills')
            ->assertRedirect(route('login'));
    }

    public function test_registrasi_publik_tidak_ada(): void
    {
        $this->get('/register')->assertNotFound();
    }
}
