<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SeatLayoutTemplate extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'capacity', 'layout_definition'];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'layout_definition' => 'array',
        ];
    }

    public function seats(): HasMany
    {
        return $this->hasMany(Seat::class);
    }
}
