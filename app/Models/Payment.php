<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'provider_reference',
        'method',
        'payment_type',
        'amount',
        'status',
        'provider_payload',
        'confirmed_by',
        'confirmed_at',
        'proof_path',
        'proof_uploaded_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'provider_payload' => 'array',
            'confirmed_at' => 'immutable_datetime',
            'proof_uploaded_at' => 'immutable_datetime',
        ];
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => $this->method === 'transfer' ? 'Menunggu bukti transfer' : 'Menunggu pembayaran',
            'awaiting_verification' => 'Menunggu verifikasi admin',
            'rejected' => 'Bukti ditolak',
            'paid' => 'Lunas',
            'partially_paid' => 'DP diterima',
            'failed' => 'Gagal / kedaluwarsa',
            'refunding' => 'Dikembalikan',
            default => $this->status,
        };
    }

    public function methodLabel(): string
    {
        return ['gateway' => 'Payment gateway', 'transfer' => 'Transfer manual', 'cash' => 'Tunai'][$this->method] ?? $this->method;
    }

    public function typeLabel(): string
    {
        return ['full' => 'Pembayaran penuh', 'dp' => 'DP', 'settlement' => 'Pelunasan'][$this->payment_type] ?? $this->payment_type;
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
