<?php

namespace App\Models;

use App\Jobs\SendWhatsAppNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Rental extends Model
{
    public const STATUSES = [
        'pending_payment' => 'Menunggu pembayaran',
        'awaiting_verification' => 'Menunggu verifikasi',
        'confirmed' => 'Terkonfirmasi',
        'ongoing' => 'Sedang disewa',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'rejected' => 'Ditolak',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime', 'end_at' => 'datetime', 'expires_at' => 'datetime', 'paid_at' => 'datetime',
            'id_number' => 'encrypted', 'license_number' => 'encrypted',
        ];
    }

    /** Sewa yang sudah dibayar dan tidak ditolak atau dibatalkan. */
    public function scopeRevenue(Builder $query): Builder
    {
        return $query->whereNotNull('paid_at')->whereNotIn('status', ['rejected', 'cancelled']);
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }

    /** Sewa yang masih memegang mobil pada rentang waktu tersebut. */
    public function scopeBlocking(Builder $query, $start, $end): Builder
    {
        return $query->where('start_at', '<', $end)->where('end_at', '>', $start)
            ->where(fn ($q) => $q->whereIn('status', ['awaiting_verification', 'confirmed', 'ongoing'])
                ->orWhere(fn ($p) => $p->where('status', 'pending_payment')->where('expires_at', '>', now())));
    }

    public function statusLabel(): string
    {
        return $this->status === 'pending_payment' && $this->expires_at?->isPast()
            ? 'Kedaluwarsa' : self::STATUSES[$this->status];
    }

    public function notifyCustomer(string $message): void
    {
        $notification = Notification::create([
            'destination' => $this->whatsapp_number, 'type' => 'rental', 'template' => 'rental_javatekno',
            'body' => 'Rental '.$this->code.': '.$message, 'status' => 'queued',
        ]);
        SendWhatsAppNotification::dispatch($notification);
    }
}
