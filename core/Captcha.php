<?php
declare(strict_types=1);

namespace App\Core;

class Captcha
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    private const TTL_SECONDS = 900;

    public static function generate(string $namespace = 'default'): array
    {
        $ns = self::sanitizeNamespace($namespace);
        $len = 5;
        $code = '';
        $maxIdx = strlen(self::ALPHABET) - 1;
        for ($i = 0; $i < $len; $i++) {
            $code .= self::ALPHABET[random_int(0, $maxIdx)];
        }

        if (!isset($_SESSION['_captcha']) || !is_array($_SESSION['_captcha'])) {
            $_SESSION['_captcha'] = [];
        }
        $_SESSION['_captcha'][$ns] = [
            'code' => $code,
            'expires_at' => time() + self::TTL_SECONDS,
        ];

        $svg = self::renderSvg($code);
        return [
            'code' => $code,
            'svg' => $svg,
            'svg_uri' => 'data:image/svg+xml;base64,' . base64_encode($svg),
        ];
    }

    public static function dataUri(string $namespace = 'default'): string
    {
        return self::generate($namespace)['svg_uri'];
    }

    public static function verify(string $input, string $namespace = 'default', ?string $honeypot = null): bool
    {
        $ns = self::sanitizeNamespace($namespace);

        if ($honeypot !== null && trim($honeypot) !== '') {
            unset($_SESSION['_captcha'][$ns]);
            return false;
        }

        $stored = $_SESSION['_captcha'][$ns] ?? null;
        unset($_SESSION['_captcha'][$ns]);

        if (!is_array($stored) || empty($stored['code']) || empty($stored['expires_at'])) {
            return false;
        }
        if (time() > (int) $stored['expires_at']) {
            return false;
        }

        $clean = strtoupper(trim($input));
        if ($clean === '') {
            return false;
        }
        return hash_equals((string) $stored['code'], $clean);
    }

    private static function sanitizeNamespace(string $ns): string
    {
        $clean = preg_replace('/[^a-zA-Z0-9_-]/', '', $ns);
        return $clean !== '' ? $clean : 'default';
    }

    private static function renderSvg(string $code): string
    {
        $w = 176;
        $h = 50;
        $bgColors = ['#f8fafc', '#f1f5f9'];
        $palette = ['#9e0b23', '#0f172a', '#1d4ed8', '#047857', '#7c2d12', '#4338ca'];

        $noise = '';
        for ($i = 0; $i < 5; $i++) {
            $x1 = random_int(0, 35);
            $y1 = random_int(5, $h - 5);
            $cx = random_int(40, $w - 40);
            $cy = random_int(2, $h - 2);
            $x2 = random_int($w - 35, $w);
            $y2 = random_int(5, $h - 5);
            $stroke = $palette[array_rand($palette)];
            $noise .= "<path d=\"M{$x1},{$y1} Q{$cx},{$cy} {$x2},{$y2}\" fill=\"none\" stroke=\"{$stroke}\" stroke-opacity=\"0.24\" stroke-width=\"1.4\"/>";
        }
        for ($i = 0; $i < 22; $i++) {
            $cx = random_int(4, $w - 4);
            $cy = random_int(4, $h - 4);
            $r = random_int(1, 2);
            $fill = $palette[array_rand($palette)];
            $noise .= "<circle cx=\"{$cx}\" cy=\"{$cy}\" r=\"{$r}\" fill=\"{$fill}\" fill-opacity=\"0.22\"/>";
        }

        $chars = '';
        $len = strlen($code);
        $step = (int) floor(($w - 28) / max(1, $len));
        for ($i = 0; $i < $len; $i++) {
            $ch = htmlspecialchars($code[$i], ENT_QUOTES, 'UTF-8');
            $x = 18 + $i * $step + random_int(-2, 3);
            $y = random_int(31, 38);
            $rot = random_int(-16, 16);
            $col = $palette[array_rand($palette)];
            $fs = random_int(22, 26);
            $chars .= "<text x=\"{$x}\" y=\"{$y}\" transform=\"rotate({$rot} {$x} {$y})\" font-family=\"'Plus Jakarta Sans', 'Segoe UI', Arial, sans-serif\" font-size=\"{$fs}\" font-weight=\"800\" fill=\"{$col}\">{$ch}</text>";
        }

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"{$w}\" height=\"{$h}\" viewBox=\"0 0 {$w} {$h}\">"
            . "<defs><linearGradient id=\"cbg\" x1=\"0\" y1=\"0\" x2=\"1\" y2=\"1\"><stop offset=\"0%\" stop-color=\"{$bgColors[0]}\"/><stop offset=\"100%\" stop-color=\"{$bgColors[1]}\"/></linearGradient></defs>"
            . "<rect width=\"{$w}\" height=\"{$h}\" rx=\"8\" fill=\"url(#cbg)\" stroke=\"#cbd5e1\"/>"
            . $noise
            . $chars
            . "</svg>";
    }
}
