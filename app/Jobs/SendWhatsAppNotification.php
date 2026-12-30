<?php

namespace App\Jobs;

use App\Models\Notification;
use App\Services\WhatsApp\FonnteWhatsAppService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWhatsAppNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $backoff = 60;

    public function __construct(public Notification $notification)
    {
        // Jangan kirim sebelum transaksi database pembayaran selesai.
        $this->afterCommit();
    }

    public function handle(FonnteWhatsAppService $whatsapp): void
    {
        if ($this->notification->type === 'otp') {
            $stale = $this->notification->created_at->lt(now()->subMinutes(5));
            $superseded = Notification::where('type', 'otp')
                ->where('destination', $this->notification->destination)
                ->where('created_at', '>', $this->notification->created_at)
                ->exists();
            if ($stale || $superseded) {
                $this->notification->update([
                    'status' => 'failed',
                    'failure' => 'OTP dilewati: sudah kedaluwarsa atau diganti kode yang lebih baru.',
                ]);

                return;
            }
        }

        $this->notification->increment('attempt_count');
        try {
            $result = $whatsapp->send(
                $this->notification->destination,
                $this->notification->body
            );
            $this->notification->update([
                'status' => 'sent',
                'provider_message_id' => (string) (implode(',', (array) ($result['id'] ?? $result['requestid'] ?? []))),
                'failure' => null,
                'sent_at' => now(),
            ]);
        } catch (\Throwable $exception) {
            $this->notification->update([
                'status' => 'failed',
                'failure' => $exception->getMessage(),
            ]);
            throw $exception;
        }
    }
}
