<?php

return [
    'demo_mode' => (bool) env('JAVATEKNO_DEMO_MODE', false),
    'dp_percentage' => (float) env('JAVATEKNO_DP_PERCENTAGE', 30) / 100,
    'cancel_penalty' => (float) env('JAVATEKNO_CANCEL_PENALTY', 30) / 100,
    'seat_hold_minutes' => (int) env('JAVATEKNO_SEAT_HOLD_MINUTES', 60),
    'otp_expiry_minutes' => (int) env('JAVATEKNO_OTP_EXPIRY_MINUTES', 5),
];
