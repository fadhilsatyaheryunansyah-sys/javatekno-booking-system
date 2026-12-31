<?php

namespace App\Support;

use RuntimeException;

/**
 * Pembuat QR code sebagai SVG tanpa dependensi Composer.
 * Encoder: kazuhikoarase/qrcode-generator (MIT), disalin di app/Support/Qr/qrcode.php.
 */
class QrCodeSvg
{
    /** Kapasitas byte per versi (1-10) pada koreksi kesalahan level M. */
    private const CAPACITY_M = [14, 26, 42, 62, 84, 106, 122, 154, 180, 213];

    public static function make(string $text, int $cell = 6, int $margin = 4): string
    {
        require_once __DIR__.'/Qr/qrcode.php';

        $version = null;
        foreach (self::CAPACITY_M as $index => $capacity) {
            if (strlen($text) <= $capacity) {
                $version = $index + 1;
                break;
            }
        }
        if ($version === null) {
            throw new RuntimeException('Teks terlalu panjang untuk QR code.');
        }

        $qr = new \QRCode;
        $qr->setTypeNumber($version);
        $qr->setErrorCorrectLevel(QR_ERROR_CORRECT_LEVEL_M);
        $qr->addData($text, QR_MODE_8BIT_BYTE);
        $qr->make();

        $count = $qr->getModuleCount();
        $size = ($count + $margin * 2) * $cell;
        $path = '';
        for ($row = 0; $row < $count; $row++) {
            for ($col = 0; $col < $count; $col++) {
                if ($qr->isDark($row, $col)) {
                    $path .= 'M'.(($col + $margin) * $cell).','.(($row + $margin) * $cell).'h'.$cell.'v'.$cell.'h-'.$cell.'z';
                }
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$size.' '.$size.'" width="'.$size.'" height="'.$size.'" role="img" aria-label="QR code tiket" shape-rendering="crispEdges">'
            .'<rect width="100%" height="100%" fill="#ffffff"/><path d="'.$path.'" fill="#000000"/></svg>';
    }
}
