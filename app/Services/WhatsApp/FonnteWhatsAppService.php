<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class FonnteWhatsAppService
{
    public function send(string $target, string $message): array
    {
        $token = (string) config('services.whatsapp.fonnte_token');
        if ($token === '') {
            throw new RuntimeException('FONNTE_TOKEN belum dikonfigurasi.');
        }

        $response = Http::asForm()
            ->withHeaders(['Authorization' => $token])
            ->post('https://api.fonnte.com/send', [
                'target' => $target,
                'message' => $message,
                'countryCode' => '62',
            ]);

        if (! $response->successful() || ! $response->json('status')) {
            throw new RuntimeException('Fonnte gagal mengirim pesan: '.$response->body());
        }

        return $response->json();
    }
}
