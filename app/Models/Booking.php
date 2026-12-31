<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'booking_code',
        'customer_id',
        'schedule_id',
        'schedule_vehicle_id',
        'vehicle_id',
        'pickup_point_id',
        'pickup_address',
        'pickup_latitude',
        'pickup_longitude',
        'dropoff_address',
        'dropoff_latitude',
        'dropoff_longitude',
        'service_type',
        'status',
        'total_amount',
        'dp_amount',
        'payment_expires_at',
        'dp_due_at',
        'cancelled_at',
        'attendance_status',
        'id_number',
        'contact_email',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'integer',
            'id_number' => 'encrypted',
            'payment_expires_at' => 'immutable_datetime',
            'dp_due_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function pickupPoint(): BelongsTo
    {
        return $this->belongsTo(PickupPoint::class);
    }

    public function seats(): HasMany
    {
        return $this->hasMany(BookingSeat::class);
    }

    public function holds(): HasMany
    {
        return $this->hasMany(SeatHold::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function statusLabel(): string
    {
        return [
            'draft' => 'Menunggu verifikasi WhatsApp',
            'pending_payment' => 'Menunggu pembayaran',
            'confirmed' => 'Terkonfirmasi',
            'cancelled' => 'Dibatalkan',
            'expired' => 'Kedaluwarsa',
            'completed' => 'Selesai',
        ][$this->status] ?? $this->status;
    }

    public function paidAmount(): int
    {
        return (int) $this->payments()->whereIn('status', ['paid', 'partially_paid'])->sum('amount');
    }

    public function remainingAmount(): int
    {
        return max(0, (int) $this->total_amount - $this->paidAmount());
    }

    public function ticket(): HasOne
    {
        return $this->hasOne(Ticket::class);
    }
}
