<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Core\Database;

class BackupService
{
    public static function createBackup(): string
    {
        $dir = App::config('paths.backups');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $filename = 'backup_simgiat_' . date('Ymd_His') . '.sql';
        $path = $dir . '/' . $filename;

        $pdo = Database::connection();
        $tables = $pdo->query("SHOW TABLES")->fetchAll(\PDO::FETCH_COLUMN);

        $fh = fopen($path, 'wb');
        if (!$fh) {
            throw new \RuntimeException('Gagal membuat file backup.');
        }

        fwrite($fh, "-- SIM-KEGIATAN PMI Database Backup\n");
        fwrite($fh, "-- Generated: " . date('Y-m-d H:i:s') . "\n");
        fwrite($fh, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n");

        foreach ($tables as $table) {
            $create = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(\PDO::FETCH_ASSOC);
            fwrite($fh, "DROP TABLE IF EXISTS `{$table}`;\n");
            fwrite($fh, ($create['Create Table'] ?? '') . ";\n\n");

            $stmt = $pdo->query("SELECT * FROM `{$table}`");
            while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                $cols = array_map(fn($c) => "`{$c}`", array_keys($row));
                $vals = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row));
                fwrite($fh, "INSERT INTO `{$table}` (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ");\n");
            }
            fwrite($fh, "\n");
        }

        fwrite($fh, "SET FOREIGN_KEY_CHECKS = 1;\n");
        fclose($fh);
        return $filename;
    }

    public static function listBackups(): array
    {
        $dir = App::config('paths.backups');
        $files = glob($dir . '/*.sql') ?: [];
        rsort($files);
        $list = [];
        foreach ($files as $f) {
            $list[] = [
                'filename' => basename($f),
                'size' => filesize($f),
                'created_at' => date('Y-m-d H:i:s', filemtime($f)),
            ];
        }
        return $list;
    }

    public static function restoreBackup(string $sqlContent): void
    {
        $pdo = Database::connection();
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
        $pdo->exec($sqlContent);
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    }
}
