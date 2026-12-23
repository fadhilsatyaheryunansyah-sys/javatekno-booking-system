<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BackupRecord extends Model
{
    use HasFactory;

    protected $fillable = ['initiator_id', 'file_reference', 'status', 'file_size'];

    protected function casts(): array
    {
        return ['file_size' => 'integer'];
    }
}
