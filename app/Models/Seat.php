<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Seat extends Model
{
    use HasFactory;

    protected $fillable = [
        'seat_layout_template_id',
        'seat_code',
        'row',
        'column',
        'position',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'row' => 'integer',
            'column' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function seatLayoutTemplate(): BelongsTo
    {
        return $this->belongsTo(SeatLayoutTemplate::class);
    }
}
