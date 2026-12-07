<?php
declare(strict_types=1);

namespace App\Core;

abstract class Model
{
    protected static string $table = '';

    public static function all(string $orderBy = 'id DESC'): array
    {
        $table = static::$table;
        return Database::fetchAll("SELECT * FROM `{$table}` ORDER BY {$orderBy}");
    }

    public static function find(int $id): ?array
    {
        $table = static::$table;
        return Database::fetchOne("SELECT * FROM `{$table}` WHERE id = ?", [$id]);
    }

    public static function deleteById(int $id): int
    {
        $table = static::$table;
        return Database::execute("DELETE FROM `{$table}` WHERE id = ?", [$id]);
    }
}
