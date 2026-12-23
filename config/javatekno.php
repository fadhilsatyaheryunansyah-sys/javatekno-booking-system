<?php

return [
    'dp_percentage' => env('JAVATEKNO_DP_PERCENTAGE'),
    'seat_hold_minutes' => (int) env('JAVATEKNO_SEAT_HOLD_MINUTES', 60),
    'otp_expiry_minutes' => (int) env('JAVATEKNO_OTP_EXPIRY_MINUTES', 5),
];
