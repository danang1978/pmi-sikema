<?php
declare(strict_types=1);

use App\Core\Env;

return [
    'name' => Env::get('APP_NAME', 'SIM-KEGIATAN PMI'),
    'env' => Env::get('APP_ENV', 'local'),
    'debug' => filter_var(Env::get('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
    'url' => rtrim((string) Env::get('APP_URL', 'http://localhost:8000'), '/'),
    'timezone' => Env::get('APP_TIMEZONE', 'Asia/Jakarta'),
    'key' => Env::get('APP_KEY', ''),
    'session_lifetime' => (int) Env::get('SESSION_LIFETIME', 7200),
    'upload' => [
        'max_photo_mb' => (int) Env::get('UPLOAD_MAX_PHOTO_MB', 2),
        'max_pdf_mb' => (int) Env::get('UPLOAD_MAX_PDF_MB', 5),
        'max_materi_mb' => (int) Env::get('UPLOAD_MAX_MATERI_MB', 50),
    ],
    'paths' => [
        'root' => dirname(__DIR__),
        'private_storage' => dirname(__DIR__) . '/storage/private',
        'exports' => dirname(__DIR__) . '/storage/exports',
        'logs' => dirname(__DIR__) . '/storage/logs',
        'backups' => dirname(__DIR__) . '/storage/backups',
        'uploads' => dirname(__DIR__) . '/uploads',
        'views' => dirname(__DIR__) . '/views',
    ],
];
