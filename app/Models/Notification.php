<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'destination',
        'type',
        'template',
        'body',
        'status',
        'provider_message_id',
        'failure',
        'attempt_count',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'attempt_count' => 'integer',
            'sent_at' => 'immutable_datetime',
        ];
    }
}
