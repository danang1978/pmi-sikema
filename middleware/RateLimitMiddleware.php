<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Database;

class RateLimitMiddleware
{
    public static function check(string $action, int $maxAttempts = 20, int $windowSeconds = 60): void
    {
        $key = $action . ':' . client_ip();
        $now = date('Y-m-d H:i:s');

        $row = Database::fetchOne("SELECT * FROM rate_limits WHERE rate_key = ?", [$key]);
        if (!$row) {
            Database::execute(
                "INSERT INTO rate_limits (rate_key, attempts, window_start, blocked_until) VALUES (?, 1, ?, NULL)",
                [$key, $now]
            );
            return;
        }

        if (!empty($row['blocked_until']) && strtotime($row['blocked_until']) > time()) {
            $retry = strtotime($row['blocked_until']) - time();
            if (is_ajax()) {
                json_response(['success' => false, 'message' => "Terlalu banyak percobaan. Coba lagi dalam {$retry} detik."], 429);
            }
            http_response_code(429);
            die("Terlalu banyak percobaan. Silakan coba lagi dalam {$retry} detik.");
        }

        if ((time() - strtotime($row['window_start'])) > $windowSeconds) {
            Database::execute(
                "UPDATE rate_limits SET attempts = 1, window_start = ?, blocked_until = NULL WHERE id = ?",
                [$now, $row['id']]
            );
            return;
        }

        $attempts = (int) $row['attempts'] + 1;
        $blockedUntil = $attempts > $maxAttempts ? date('Y-m-d H:i:s', time() + $windowSeconds) : null;
        Database::execute(
            "UPDATE rate_limits SET attempts = ?, blocked_until = ? WHERE id = ?",
            [$attempts, $blockedUntil, $row['id']]
        );

        if ($blockedUntil !== null) {
            if (is_ajax()) {
                json_response(['success' => false, 'message' => "Batas permintaan terlampaui. Tunggu {$windowSeconds} detik."], 429);
            }
            http_response_code(429);
            die("Batas permintaan terlampaui. Silakan tunggu {$windowSeconds} detik.");
        }
    }
}
