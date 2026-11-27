<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        if (blank($notifiable->whatsapp_number) || ! method_exists($notification, 'toWhatsApp')) {
            return;
        }

        $message = $notification->toWhatsApp($notifiable);
        $driver  = config('services.whatsapp.driver');
        $url     = config('services.whatsapp.url');
        $token   = config('services.whatsapp.token');

        if (blank($token)) {
            Log::warning('WA_API_TOKEN kosong, pesan Tukang Nagih tidak dikirim.', [
                'participant_id' => $notifiable->id,
            ]);

            return;
        }

        if ($driver === 'waha') {
            $response = Http::withHeaders([
                'X-Api-Key' => $token,
            ])->post($url, [
                'session' => config('services.whatsapp.session'),
                'chatId'  => $notifiable->whatsapp_number . '@c.us',
                'text'    => $message,
            ]);
        } else {
            // Default: Fonnte
            $response = Http::withHeaders([
                'Authorization' => $token,
            ])->post($url, [
                'target'  => $notifiable->whatsapp_number,
                'message' => $message,
            ]);
        }

        if ($response->failed()) {
            Log::error('Gagal mengirim WA Tukang Nagih', [
                'participant_id' => $notifiable->id,
                'response'       => $response->body(),
            ]);
        }
    }
}
