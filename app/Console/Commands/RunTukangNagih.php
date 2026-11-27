<?php

namespace App\Console\Commands;

use App\Models\Participant;
use App\Notifications\TagihanReminderNotification;
use App\Services\SplitBillCalculator;
use Illuminate\Console\Command;

class RunTukangNagih extends Command
{
    protected $signature = 'bill:nagih';
    protected $description = 'Kirim pengingat WhatsApp otomatis untuk tagihan yang melewati tenggat';

    public function handle(SplitBillCalculator $calculator): int
    {
        $targets = Participant::with('bill.items.participants')
            ->where('status', 'unpaid')
            ->whereNotNull('whatsapp_number')
            ->whereHas('bill', function ($query) {
                $query->where('is_nagih_active', true)
                      ->where('due_at', '<', now())
                      // Mode self-claim: baru boleh ditagih setelah Host mengunci pilihan menu,
                      // supaya teman yang belum selesai memilih tidak ditagih angka sementara.
                      ->where(function ($q) {
                          $q->where('is_self_claim', false)
                            ->orWhere('is_locked', true);
                      });
            })
            ->where(function ($query) {
                $query->whereNull('last_reminded_at')
                      ->orWhere('last_reminded_at', '<=', now()->subHours(24));
            })
            ->get();

        $terjadwal = 0;

        foreach ($targets as $participant) {
            $calculation = $calculator->calculateForParticipant($participant->bill, $participant);

            if ($calculation['grand_total'] <= 0) {
                continue;
            }

            $ke = $participant->reminder_count + 1;

            // Jeda 5 detik antar pesan di queue agar tidak dianggap spam oleh WhatsApp
            $participant->notify(
                (new TagihanReminderNotification($participant->bill, $calculation['grand_total'], $ke))
                    ->delay(now()->addSeconds($terjadwal * 5))
            );

            $participant->update([
                'reminder_count'   => $ke,
                'last_reminded_at' => now(),
            ]);

            $terjadwal++;
        }

        $this->info("Berhasil menjadwalkan {$terjadwal} pesan penagihan WhatsApp.");

        return self::SUCCESS;
    }
}
