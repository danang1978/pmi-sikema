<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Database;
use App\Core\Env;

Env::load(dirname(__DIR__) . '/.env');
$dbCfg = require dirname(__DIR__) . '/config/database.php';

// Connect without dbname first to ensure database exists
$socket = trim((string) ($dbCfg['socket'] ?? ''));
if ($socket !== '' && file_exists($socket)) {
    $rootDsn = "mysql:unix_socket={$socket};charset=utf8mb4";
} else {
    $rootDsn = "mysql:host={$dbCfg['host']};port={$dbCfg['port']};charset=utf8mb4";
}

$pdoRoot = new PDO($rootDsn, $dbCfg['username'], $dbCfg['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$dbName = preg_replace('/[^a-zA-Z0-9_]/', '', $dbCfg['database']);
$pdoRoot->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
echo "[OK] Database `{$dbName}` verified.\n";

Database::configure($dbCfg);
$pdo = Database::connection();

// Track executed migrations
$pdo->exec("
CREATE TABLE IF NOT EXISTS `_migrations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `filename` VARCHAR(200) NOT NULL UNIQUE,
    `executed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$migrationFiles = glob(__DIR__ . '/migrations/*.sql');
sort($migrationFiles);

foreach ($migrationFiles as $file) {
    $name = basename($file);
    $exists = Database::fetchOne("SELECT id FROM _migrations WHERE filename = ?", [$name]);
    if ($exists) {
        echo "[SKIP] Migration {$name} already applied.\n";
        continue;
    }
    $sql = file_get_contents($file);
    $pdo->exec($sql);
    Database::query("INSERT INTO _migrations (filename) VALUES (?)", [$name]);
    echo "[OK] Applied migration {$name}.\n";
}

if (in_array('--seed', $argv, true) || in_array('--all', $argv, true)) {
    $seedFiles = glob(__DIR__ . '/seeds/*.sql');
    sort($seedFiles);
    foreach ($seedFiles as $file) {
        $name = basename($file);
        $sql = file_get_contents($file);
        $pdo->exec($sql);
        echo "[OK] Applied seed {$name}.\n";
    }
}

// Optional CLI Super Admin setup via env vars or args:
// php database/migrate.php --all --admin-user=superadmin --admin-pass=... --admin-email=...
$opts = getopt('', ['admin-user:', 'admin-pass:', 'admin-email:', 'admin-name:']);
if (!empty($opts['admin-user']) && !empty($opts['admin-pass'])) {
    $username = trim($opts['admin-user']);
    $email = trim($opts['admin-email'] ?? 'admin@pmi-jateng.or.id');
    $nama = trim($opts['admin-name'] ?? 'Super Admin PMI Jateng');
    $hash = password_hash($opts['admin-pass'], PASSWORD_BCRYPT, ['cost' => 12]);
    $provId = Database::fetchColumn("SELECT id FROM pmi_kabupaten WHERE tipe = 'provinsi' LIMIT 1") ?: null;

    $existing = Database::fetchOne("SELECT id FROM users WHERE username = ?", [$username]);
    if (!$existing) {
        Database::query(
            "INSERT INTO users (pmi_kabupaten_id, username, email, password_hash, nama_lengkap, is_active) VALUES (?, ?, ?, ?, ?, 1)",
            [$provId, $username, $email, $hash, $nama]
        );
        $userId = Database::lastInsertId();
        $roleId = Database::fetchColumn("SELECT id FROM roles WHERE slug = 'super_admin'");
        if ($roleId) {
            Database::query("INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (?, ?)", [$userId, $roleId]);
        }
        echo "[OK] Super Admin user `{$username}` created.\n";
    } else {
        echo "[SKIP] User `{$username}` already exists.\n";
    }
}
