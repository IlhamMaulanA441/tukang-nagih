<?php

namespace App\Notifications;

use App\Models\Bill;
use App\Notifications\Channels\WhatsAppChannel;
use App\Services\PesanTagihan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class TagihanReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param int $ke urutan pengingat, dihitung saat dispatch (bukan saat job jalan,
     *                karena reminder_count sudah bertambah pada saat itu).
     */
    public function __construct(
        public Bill $bill,
        public float $grandTotal,
        public int $ke,
    ) {}

    public function via(object $notifiable): array
    {
        return filled($notifiable->whatsapp_number) ? [WhatsAppChannel::class] : [];
    }

    public function toWhatsApp(object $notifiable): string
    {
        return PesanTagihan::susun(
            nama: ucfirst($notifiable->name),
            acara: $this->bill->title,
            nominal: (int) round($this->grandTotal),
            ke: $this->ke,
            link: $this->bill->publicUrl(),
        );
    }
}
