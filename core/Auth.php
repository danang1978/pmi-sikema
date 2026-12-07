<?php
declare(strict_types=1);

namespace App\Core;

class Auth
{
    private static ?array $cachedUser = null;

    public static function startSession(int $lifetime = 7200): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) $lifetime);

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? null) == 443);

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_name('SIMGIAT_SESSID');
        session_start();

        if (!isset($_SESSION['_last_activity'])) {
            $_SESSION['_last_activity'] = time();
        } elseif ((time() - (int) $_SESSION['_last_activity']) > $lifetime) {
            self::logout();
            session_start();
        } else {
            $_SESSION['_last_activity'] = time();
        }
    }

    public static function attempt(string $login, string $password): ?array
    {
        $user = Database::fetchOne(
            "SELECT u.*, pk.nama AS pmi_nama, pk.tipe AS pmi_tipe
             FROM users u
             LEFT JOIN pmi_kabupaten pk ON pk.id = u.pmi_kabupaten_id
             WHERE (u.username = ? OR u.email = ?) AND u.is_active = 1
             LIMIT 1",
            [$login, $login]
        );

        // Dukungan login peserta menggunakan Nomor Registrasi
        if (!$user) {
            $user = Database::fetchOne(
                "SELECT u.*, pk.nama AS pmi_nama, pk.tipe AS pmi_tipe
                 FROM peserta p
                 JOIN users u ON u.id = p.user_id
                 LEFT JOIN pmi_kabupaten pk ON pk.id = u.pmi_kabupaten_id
                 WHERE p.no_registrasi = ? AND u.is_active = 1
                 ORDER BY p.id DESC
                 LIMIT 1",
                [$login]
            );
        }

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return null;
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_BCRYPT, ['cost' => 12])) {
            $newHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            Database::execute("UPDATE users SET password_hash = ? WHERE id = ?", [$newHash, $user['id']]);
        }

        self::establishSession((int) $user['id']);
        Database::execute(
            "UPDATE users SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?",
            [client_ip(), $user['id']]
        );
        AuditLogger::log('auth', 'login', 'users', (int) $user['id'], null, null, 'Login berhasil');

        return self::user();
    }

    public static function establishSession(int $userId): void
    {
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['user_id'] = $userId;
        $_SESSION['_last_activity'] = time();
        self::$cachedUser = null;
        unset($_SESSION['_csrf_token']);
        Csrf::token();
    }

    public static function logout(): void
    {
        $uid = self::id();
        if ($uid) {
            AuditLogger::log('auth', 'logout', 'users', $uid, null, null, 'Logout');
        }
        self::$cachedUser = null;
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    public static function user(): ?array
    {
        if (self::$cachedUser !== null) {
            return self::$cachedUser;
        }
        $uid = self::id();
        if (!$uid) {
            return null;
        }
        $user = Database::fetchOne(
            "SELECT u.*, pk.nama AS pmi_nama, pk.tipe AS pmi_tipe
             FROM users u
             LEFT JOIN pmi_kabupaten pk ON pk.id = u.pmi_kabupaten_id
             WHERE u.id = ? AND u.is_active = 1
             LIMIT 1",
            [$uid]
        );
        if (!$user) {
            unset($_SESSION['user_id']);
            return null;
        }
        unset($user['password_hash']);

        $roles = Database::fetchAll(
            "SELECT r.id, r.slug, r.nama
             FROM roles r
             JOIN user_roles ur ON ur.role_id = r.id
             WHERE ur.user_id = ?",
            [$uid]
        );
        $perms = Database::fetchAll(
            "SELECT DISTINCT p.slug
             FROM permissions p
             JOIN role_permissions rp ON rp.permission_id = p.id
             JOIN user_roles ur ON ur.role_id = rp.role_id
             WHERE ur.user_id = ?",
            [$uid]
        );

        $user['roles'] = array_column($roles, 'slug');
        $user['role_names'] = array_column($roles, 'nama');
        $user['permissions'] = array_column($perms, 'slug');

        self::$cachedUser = $user;
        return self::$cachedUser;
    }

    public static function hasSuperAdmin(): bool
    {
        $cnt = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM users u
             JOIN user_roles ur ON ur.user_id = u.id
             JOIN roles r ON r.id = ur.role_id
             WHERE r.slug = 'super_admin' AND u.is_active = 1"
        );
        return $cnt > 0;
    }
}
