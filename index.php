<?php
declare(strict_types=1);

if (!is_file(__DIR__ . '/vendor/autoload.php')) {
    http_response_code(500);
    exit('Dependensi Composer (vendor/autoload.php) belum terpasang. Jalankan composer install terlebih dahulu.');
}

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/core/Helpers.php';

use App\Core\App;
use App\Core\Env;
use App\Core\Router;

Env::load(__DIR__ . '/.env');
$appConfig = require __DIR__ . '/config/app.php';
$dbConfig = require __DIR__ . '/config/database.php';

if ($appConfig['debug']) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
}

// Handle static files when running under PHP built-in server
if (PHP_SAPI === 'cli-server') {
    $reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $file = __DIR__ . $reqPath;
    if ($reqPath !== '/' && is_file($file)) {
        // Block direct access to sensitive directories
        $blocked = ['/storage/', '/config/', '/core/', '/database/', '/vendor/', '/.env'];
        foreach ($blocked as $b) {
            if (str_starts_with($reqPath, $b) || str_contains($reqPath, '.env')) {
                http_response_code(403);
                exit('Forbidden');
            }
        }
        return false;
    }
}

try {
    App::boot($appConfig, $dbConfig);

    $router = new Router();
    $registerRoutes = require __DIR__ . '/config/routes.php';
    $registerRoutes($router);

    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
} catch (\Throwable $e) {
    $logLine = sprintf("[%s] %s in %s:%d\n%s\n", date('Y-m-d H:i:s'), $e->getMessage(), $e->getFile(), $e->getLine(), $e->getTraceAsString());
    @file_put_contents(__DIR__ . '/storage/logs/app_error.log', $logLine, FILE_APPEND);
    error_log($logLine);
    http_response_code(500);
    if (!empty($appConfig['debug'])) {
        echo '<pre>' . htmlspecialchars($logLine, ENT_QUOTES, 'UTF-8') . '</pre>';
    } else {
        echo 'Terjadi kesalahan server (500). Periksa storage/logs/app_error.log untuk detail.';
    }
}
