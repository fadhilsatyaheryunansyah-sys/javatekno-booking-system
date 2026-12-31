<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Promo dan artikel. */
class Post extends Model
{
    protected $fillable = ['type', 'title', 'body', 'terms', 'image_path', 'starts_at', 'ends_at', 'active'];

    protected function casts(): array
    {
        return ['starts_at' => 'date', 'ends_at' => 'date', 'active' => 'boolean'];
    }

    /** Aktif dan masih dalam periode tayang (tanggal Jakarta). */
    public function scopeVisible(Builder $query): Builder
    {
        $today = now('Asia/Jakarta')->toDateString();

        return $query->where('active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhereDate('starts_at', '<=', $today))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhereDate('ends_at', '>=', $today));
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? route('media', ['path' => $this->image_path]) : null;
    }
}
