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

    public function __construct(public Notification $notification) {}

    public function handle(FonnteWhatsAppService $whatsapp): void
    {
        $this->notification->increment('attempt_count');
        try {
            $result = $whatsapp->send(
                $this->notification->destination,
                $this->notification->body
            );
            $this->notification->update([
                'status' => 'sent',
                'provider_message_id' => (string) ($result['id'] ?? $result['request_id'] ?? ''),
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
