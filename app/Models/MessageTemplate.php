<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MessageTemplate extends Model
{
    public const TYPES = [
        'otp' => 'Kode OTP',
        'ticket' => 'Tiket terbit',
        'settlement' => 'Pelunasan diterima',
        'cancellation' => 'Pembatalan / penolakan',
        'accepted' => 'Pesanan diterima admin',
        'proof_received' => 'Bukti transfer diterima',
        'proof_rejected' => 'Bukti transfer ditolak',
        'rental' => 'Rental mobil',
    ];

    protected $fillable = ['type', 'body'];
}
