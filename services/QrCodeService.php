<?php
declare(strict_types=1);

namespace App\Services;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QrCodeService
{
    public static function generateToken(int $bytes = 20): string
    {
        return bin2hex(random_bytes($bytes));
    }

    public static function svgDataUri(string $payload, int $scale = 5): string
    {
        $options = new QROptions([
            'outputType' => QRCode::OUTPUT_MARKUP_SVG,
            'eccLevel' => QRCode::ECC_M,
            'scale' => $scale,
            'outputBase64' => true,
        ]);
        return (new QRCode($options))->render($payload);
    }

    public static function svgRaw(string $payload, int $scale = 5): string
    {
        $options = new QROptions([
            'outputType' => QRCode::OUTPUT_MARKUP_SVG,
            'eccLevel' => QRCode::ECC_M,
            'scale' => $scale,
            'outputBase64' => false,
        ]);
        return (new QRCode($options))->render($payload);
    }

    public static function pngDataUri(string $payload, int $scale = 6): string
    {
        if (extension_loaded('gd')) {
            $options = new QROptions([
                'outputType' => QRCode::OUTPUT_IMAGE_PNG,
                'eccLevel' => QRCode::ECC_M,
                'scale' => $scale,
                'outputBase64' => true,
            ]);
            return (new QRCode($options))->render($payload);
        }
        return self::svgDataUri($payload, $scale);
    }
}
