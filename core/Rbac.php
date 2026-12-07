<?php
declare(strict_types=1);

namespace App\Core;

class Rbac
{
    public static function hasRole(string|array $roles): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }
        $roles = is_array($roles) ? $roles : [$roles];
        return count(array_intersect($user['roles'], $roles)) > 0;
    }

    public static function can(string $permission): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }
        if (in_array('super_admin', $user['roles'], true)) {
            return true;
        }
        return in_array($permission, $user['permissions'], true);
    }

    public static function canAny(array $permissions): bool
    {
        foreach ($permissions as $perm) {
            if (self::can($perm)) {
                return true;
            }
        }
        return false;
    }

    public static function isKabKotaScoped(): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }
        $provRoles = [
            'super_admin', 'admin_provinsi', 'admin_kegiatan', 'pimpinan',
            'panitia_registrasi', 'panitia_presensi', 'panitia_akomodasi',
            'panitia_perlengkapan', 'panitia_idcard', 'panitia_materi',
        ];
        if (count(array_intersect($user['roles'], $provRoles)) > 0) {
            return false;
        }
        return in_array('admin_kabkota', $user['roles'], true);
    }

    public static function kabupatenId(): ?int
    {
        $user = Auth::user();
        if (!$user || empty($user['pmi_kabupaten_id'])) {
            return null;
        }
        return (int) $user['pmi_kabupaten_id'];
    }

    public static function assertKabupatenAccess(?int $targetKabId): void
    {
        if (!self::isKabKotaScoped()) {
            return;
        }
        $myKab = self::kabupatenId();
        if (!$myKab || $targetKabId === null || (int) $targetKabId !== $myKab) {
            self::deny('Akses ditolak: Anda hanya berwenang mengelola data PMI Kabupaten/Kota Anda sendiri.');
        }
    }

    public static function isReadOnlyLeadership(): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }
        return in_array('pimpinan', $user['roles'], true)
            && count($user['roles']) === 1;
    }

    public static function authorize(string $permission): void
    {
        if (!Auth::check()) {
            if (is_ajax()) {
                json_response(['success' => false, 'message' => 'Sesi telah berakhir. Silakan login kembali.'], 401);
            }
            redirect('/login', ['error' => 'Silakan login terlebih dahulu.']);
        }
        if (!self::can($permission)) {
            self::deny('Anda tidak memiliki izin (' . $permission . ') untuk aksi ini.');
        }
    }

    public static function deny(string $message = 'Akses ditolak.'): never
    {
        if (PHP_SAPI === 'cli') {
            throw new \RuntimeException($message, 403);
        }
        if (is_ajax()) {
            json_response(['success' => false, 'message' => $message], 403);
        }
        http_response_code(403);
        $errorMessage = $message;
        require dirname(__DIR__) . '/views/errors/403.php';
        exit;
    }
}
