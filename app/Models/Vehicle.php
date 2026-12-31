<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'vehicle_type_id',
        'seat_layout_template_id',
        'registration_number',
        'name',
        'capacity',
        'status',
        'description',
        'photo_path',
    ];

    public function photoUrl(): ?string
    {
        return $this->photo_path ? route('media', ['path' => $this->photo_path]) : null;
    }

    public function images(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(VehicleImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class);
    }

    public function seatLayoutTemplate(): BelongsTo
    {
        return $this->belongsTo(SeatLayoutTemplate::class);
    }

    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class, 'vehicle_facilities');
    }

    public function schedules(): BelongsToMany
    {
        return $this->belongsToMany(Schedule::class, 'schedule_vehicles')
            ->withPivot('allocation_status')
            ->withTimestamps();
    }
}
