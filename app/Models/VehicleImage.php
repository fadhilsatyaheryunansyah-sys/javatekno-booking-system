<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Foto tambahan. Foto utama tetap di vehicles.photo_path. */
class VehicleImage extends Model
{
    protected $fillable = ['vehicle_id', 'path', 'sort_order'];

    public function url(): string
    {
        return route('media', ['path' => $this->path]);
    }
}
