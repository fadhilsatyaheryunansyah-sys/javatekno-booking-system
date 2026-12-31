<?php

namespace App\Support;

/** CAPTCHA hitungan: jawaban disimpan di sesi dan hanya berlaku sekali. */
class Captcha
{
    public static function question(): string
    {
        $a = random_int(2, 9);
        $b = random_int(2, 9);
        session(['captcha_answer' => $a + $b]);

        return "Berapa $a + $b?";
    }

    public static function passes(?string $answer): bool
    {
        $expected = session()->pull('captcha_answer');

        return $expected !== null && trim((string) $answer) === (string) $expected;
    }
}
