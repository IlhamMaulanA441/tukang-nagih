<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\User;
use App\Notifications\TagihanReminderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TukangNagihTest extends TestCase
{
    use RefreshDatabase;

    /** Patungan yang tenggatnya sudah lewat, satu teman ber-WA yang sudah mencentang satu menu. */
    private function billTelat(array $override = []): array
    {
        $host = User::factory()->create(['role' => 'host', 'is_active' => true]);

        $bill = $host->bills()->create(array_merge([
            'title'           => 'Makan Suki',
            'payment_info'    => 'BCA 1',
            'due_at'          => now()->subDay(),
            'is_nagih_active' => true,
        ], $override));

        $ani = $bill->participants()->create(['name' => 'ani', 'whatsapp_number' => '081234567890']);
        $item = $bill->items()->create(['name' => 'Nasi', 'price' => 30000, 'qty' => 1]);
        $item->participants()->sync([$ani->id]);

        return [$bill, $ani];
    }

    public function test_self_claim_yang_belum_dikunci_tidak_ditagih(): void
    {
        Notification::fake();
        $this->billTelat(['is_self_claim' => true, 'is_locked' => false]);

        $this->artisan('bill:nagih')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_self_claim_yang_sudah_dikunci_ditagih(): void
    {
        Notification::fake();
        [, $ani] = $this->billTelat(['is_self_claim' => true, 'is_locked' => true]);

        $this->artisan('bill:nagih')->assertSuccessful();

        Notification::assertSentTo($ani, TagihanReminderNotification::class);
        $this->assertSame(1, $ani->fresh()->reminder_count);
    }

    public function test_mode_biasa_tetap_ditagih_tanpa_perlu_dikunci(): void
    {
        Notification::fake();
        [, $ani] = $this->billTelat(['is_self_claim' => false]);

        $this->artisan('bill:nagih')->assertSuccessful();

        Notification::assertSentTo($ani, TagihanReminderNotification::class);
    }

    public function test_teman_dengan_tagihan_nol_tidak_ditagih(): void
    {
        Notification::fake();
        [$bill] = $this->billTelat(['is_self_claim' => true, 'is_locked' => true]);

        // Teman kedua belum mencentang apa pun, jadi tagihannya Rp 0.
        $bill->participants()->create(['name' => 'budi', 'whatsapp_number' => '081200000000']);

        $this->artisan('bill:nagih')->assertSuccessful();

        Notification::assertSentTimes(TagihanReminderNotification::class, 1);
    }
}
