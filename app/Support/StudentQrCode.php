<?php

namespace App\Support;

use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * Renders the QR code shown on a student card.
 *
 * The payload is the attendance UUID only — the same value the desk scanner
 * reads — so a printed or on-screen card works with the existing scan flow.
 * SVG output needs no image extension and stays crisp when printed.
 */
final class StudentQrCode
{
    public static function svg(string $payload, int $scale = 6): string
    {
        $options = new QROptions;
        $options->outputInterface = QRMarkupSVG::class;
        $options->outputBase64 = false;
        $options->scale = $scale;
        $options->svgUseFillAttributes = true;

        return (new QRCode($options))->render($payload);
    }

    public static function dataUri(string $payload, int $scale = 6): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(self::svg($payload, $scale));
    }
}
