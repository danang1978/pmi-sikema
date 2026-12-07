<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Csrf;

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        $base = App::basePath();
        $path = '/' . ltrim($path, '/');
        if ($path === '/') {
            return $base === '' ? '/' : $base . '/';
        }
        return $base . $path;
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path, array $flash = []): never
    {
        foreach ($flash as $k => $v) {
            $_SESSION['_flash'][$k] = $v;
        }
        $target = preg_match('#^https?://#i', $path) ? $path : url($path);
        header('Location: ' . $target, true, 302);
        exit;
    }
}

if (!function_exists('flash')) {
    function flash(string $key, mixed $default = null): mixed
    {
        $val = $_SESSION['_flash'][$key] ?? $default;
        unset($_SESSION['_flash'][$key]);
        return $val;
    }
}

if (!function_exists('set_old_input')) {
    function set_old_input(array $data): void
    {
        unset($data['password'], $data['password_confirmation'], $data['_csrf_token']);
        $_SESSION['_old'] = $data;
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): mixed
    {
        $val = $_SESSION['_old'][$key] ?? $default;
        return $val;
    }
}

if (!function_exists('clear_old_input')) {
    function clear_old_input(): void
    {
        unset($_SESSION['_old']);
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return Csrf::field();
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Csrf::token();
    }
}

if (!function_exists('mask_phone')) {
    function mask_phone(?string $phone): string
    {
        $clean = preg_replace('/\s+/', '', (string) $phone);
        if ($clean === '') {
            return '-';
        }
        $len = strlen($clean);
        if ($len <= 6) {
            return substr($clean, 0, 2) . str_repeat('*', max(1, $len - 2));
        }
        return substr($clean, 0, 4) . str_repeat('*', $len - 7) . substr($clean, -3);
    }
}

if (!function_exists('mask_nik')) {
    function mask_nik(?string $nik): string
    {
        $clean = preg_replace('/\s+/', '', (string) $nik);
        if ($clean === '') {
            return '-';
        }
        $len = strlen($clean);
        if ($len <= 8) {
            return substr($clean, 0, 2) . str_repeat('*', max(1, $len - 4)) . substr($clean, -2);
        }
        return substr($clean, 0, 4) . str_repeat('*', $len - 8) . substr($clean, -4);
    }
}

if (!function_exists('format_tanggal')) {
    function format_tanggal(?string $date, bool $withTime = false): string
    {
        if (empty($date)) {
            return '-';
        }
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $ts = strtotime($date);
        if ($ts === false) {
            return (string) $date;
        }
        $d = (int) date('j', $ts);
        $m = $bulan[(int) date('n', $ts)] ?? '';
        $y = date('Y', $ts);
        $out = "{$d} {$m} {$y}";
        if ($withTime) {
            $out .= ' ' . date('H:i', $ts) . ' WIB';
        }
        return $out;
    }
}

if (!function_exists('slugify')) {
    function slugify(string $text): string
    {
        $text = strtolower(trim($text));
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        return trim($text, '-') ?: 'kegiatan';
    }
}

if (!function_exists('client_ip')) {
    function client_ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
}

if (!function_exists('is_ajax')) {
    function is_ajax(): bool
    {
        $xhr = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
        $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        return $xhr === 'xmlhttprequest' || str_contains($accept, 'application/json') || str_starts_with(parse_url($uri, PHP_URL_PATH) ?: '', '/api/');
    }
}

if (!function_exists('json_response')) {
    function json_response(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

if (!function_exists('status_badge_class')) {
    function status_badge_class(string $status): string
    {
        return match ($status) {
            'terverifikasi', 'disetujui', 'sudah_hadir', 'hadir', 'selesai', 'aktif', 'terbit', 'checkin' => 'bg-success',
            'menunggu', 'menunggu_verifikasi', 'persiapan', 'terjadwal', 'sebagian', 'draft' => 'bg-warning text-dark',
            'perlu_perbaikan', 'terlambat', 'izin', 'pindah', 'reserved' => 'bg-info text-dark',
            'ditolak', 'batal', 'dibatalkan', 'tidak_hadir', 'dicabut', 'penuh' => 'bg-danger',
            'pendaftaran_dibuka', 'berlangsung' => 'bg-primary',
            default => 'bg-secondary',
        };
    }
}
