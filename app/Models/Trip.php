<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Trip extends Model
{
    use HasFactory;

    protected $fillable = [
        'schedule_id',
        'vehicle_id',
        'status',
        'actual_departure_at',
        'actual_arrival_at',
        'estimated_departure_at',
        'delay_reason',
    ];

    protected function casts(): array
    {
        return [
            'actual_departure_at' => 'immutable_datetime',
            'actual_arrival_at' => 'immutable_datetime',
            'estimated_departure_at' => 'immutable_datetime',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
