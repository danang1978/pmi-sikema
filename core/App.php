<?php
declare(strict_types=1);

namespace App\Core;

class App
{
    private static array $config = [];
    private static string $basePath = '';

    public static function boot(array $appConfig, array $dbConfig): void
    {
        self::$config = $appConfig;
        date_default_timezone_set($appConfig['timezone'] ?? 'Asia/Jakarta');

        Database::configure($dbConfig);

        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        $dir = str_replace('\\', '/', dirname($scriptName));
        self::$basePath = ($dir === '/' || $dir === '.') ? '' : rtrim($dir, '/');

        if (PHP_SAPI !== 'cli') {
            Auth::startSession((int) ($appConfig['session_lifetime'] ?? 7200));
            Csrf::token();
        }
    }

    public static function config(string $key, mixed $default = null): mixed
    {
        $parts = explode('.', $key);
        $val = self::$config;
        foreach ($parts as $p) {
            if (!is_array($val) || !array_key_exists($p, $val)) {
                return $default;
            }
            $val = $val[$p];
        }
        return $val;
    }

    public static function basePath(): string
    {
        return self::$basePath;
    }

    private static ?array $settingsCache = null;

    public static function setting(string $key, mixed $default = null): mixed
    {
        if (self::$settingsCache === null) {
            self::$settingsCache = [];
            try {
                $rows = Database::fetchAll("SELECT setting_key, setting_value FROM pengaturan");
                foreach ($rows as $row) {
                    self::$settingsCache[$row['setting_key']] = $row['setting_value'];
                }
            } catch (\Throwable) {
                self::$settingsCache = [];
            }
        }
        return self::$settingsCache[$key] ?? $default;
    }

    public static function clearSettingsCache(): void
    {
        self::$settingsCache = null;
    }

    public static function appName(): string
    {
        $val = trim((string) self::setting('app_nama', ''));
        if ($val === '') {
            $val = trim((string) self::setting('app_name', ''));
        }
        return $val !== '' ? $val : (string) self::config('name', 'SIM-KEGIATAN PMI');
    }

    public static function orgName(): string
    {
        $val = trim((string) self::setting('app_instansi', ''));
        return $val !== '' ? $val : 'Palang Merah Indonesia Provinsi Jawa Tengah';
    }

    public static function logoUrl(): string
    {
        $custom = trim((string) self::setting('app_logo_path', ''));
        if ($custom !== '') {
            return url('/' . ltrim($custom, '/'));
        }
        return url('/assets/images/logo-pmi.svg');
    }

    public static function faviconUrl(): string
    {
        $custom = trim((string) self::setting('app_favicon_path', ''));
        if ($custom !== '') {
            return url('/' . ltrim($custom, '/'));
        }
        return self::logoUrl();
    }
}
