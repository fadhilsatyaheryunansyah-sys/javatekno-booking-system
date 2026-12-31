<?php

return [
    'captcha' => (bool) env('JAVATEKNO_CAPTCHA', true),
    'contact' => [
        'whatsapp' => env('JAVATEKNO_CONTACT_WHATSAPP'),
        'email' => env('JAVATEKNO_CONTACT_EMAIL'),
        'address' => env('JAVATEKNO_CONTACT_ADDRESS'),
    ],
    'demo_mode' => (bool) env('JAVATEKNO_DEMO_MODE', false),
    'dp_percentage' => (float) env('JAVATEKNO_DP_PERCENTAGE', 30) / 100,
    'cancel_penalty' => (float) env('JAVATEKNO_CANCEL_PENALTY', 30) / 100,
    'transfer_hold_hours' => (int) env('JAVATEKNO_TRANSFER_HOLD_HOURS', 12),
    'bank' => [
        'name' => env('JAVATEKNO_BANK_NAME', 'Bank BCA'),
        'account_number' => env('JAVATEKNO_BANK_ACCOUNT', '1234567890'),
        'account_holder' => env('JAVATEKNO_BANK_HOLDER', 'PT Javatekno Mobilitas'),
    ],
    'seat_hold_minutes' => (int) env('JAVATEKNO_SEAT_HOLD_MINUTES', 60),
    'otp_expiry_minutes' => (int) env('JAVATEKNO_OTP_EXPIRY_MINUTES', 5),
];
