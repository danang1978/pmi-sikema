<?php
declare(strict_types=1);

namespace App\Core;

class AuditLogger
{
    public static function log(
        string $modul,
        string $aksi,
        string $entitas,
        string|int|null $entitasId = null,
        ?array $dataLama = null,
        ?array $dataBaru = null,
        ?string $keterangan = null,
        ?int $kegiatanId = null
    ): void {
        try {
            $userId = Auth::id();
            $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250);
            Database::execute(
                "INSERT INTO audit_log (kegiatan_id, user_id, modul, aksi, entitas, entitas_id, data_lama, data_baru, keterangan, ip_address, user_agent)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $kegiatanId,
                    $userId,
                    $modul,
                    $aksi,
                    $entitas,
                    $entitasId !== null ? (string) $entitasId : null,
                    $dataLama !== null ? json_encode($dataLama, JSON_UNESCAPED_UNICODE) : null,
                    $dataBaru !== null ? json_encode($dataBaru, JSON_UNESCAPED_UNICODE) : null,
                    $keterangan,
                    client_ip(),
                    $ua,
                ]
            );
        } catch (\Throwable $e) {
            error_log('[AuditLogger] ' . $e->getMessage());
        }
    }
}
