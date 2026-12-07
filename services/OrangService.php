<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Database;

class OrangService
{
    public static function normalizeNik(string $nik): string
    {
        return preg_replace('/\s+/', '', trim($nik));
    }

    public static function search(array $filters, bool $maskSensitive = true, int $limit = 30): array
    {
        $where = ["o.status_data != 'merged'"];
        $params = [];

        $qNik = self::normalizeNik((string) ($filters['nik'] ?? ''));
        $qNama = trim((string) ($filters['nama_lengkap'] ?? ''));
        $qGeneral = trim((string) ($filters['q'] ?? ''));
        $kabId = !empty($filters['pmi_kabupaten_id']) ? (int) $filters['pmi_kabupaten_id'] : null;
        $jk = trim((string) ($filters['jenis_kelamin'] ?? ''));
        $noHp = trim((string) ($filters['no_hp'] ?? ''));

        if ($qGeneral !== '') {
            $where[] = "(o.nik LIKE ? OR LOWER(o.nama_lengkap) LIKE LOWER(?))";
            $params[] = '%' . $qGeneral . '%';
            $params[] = '%' . $qGeneral . '%';
        }
        if ($qNik !== '') {
            $where[] = "o.nik LIKE ?";
            $params[] = '%' . $qNik . '%';
        }
        if ($qNama !== '') {
            $where[] = "LOWER(o.nama_lengkap) LIKE LOWER(?)";
            $params[] = '%' . $qNama . '%';
        }
        if ($kabId) {
            $where[] = "o.pmi_kabupaten_id = ?";
            $params[] = $kabId;
        }
        if (in_array($jk, ['L', 'P'], true)) {
            $where[] = "o.jenis_kelamin = ?";
            $params[] = $jk;
        }
        if ($noHp !== '') {
            $cleanHp = preg_replace('/[^0-9]/', '', $noHp);
            $where[] = "REPLACE(REPLACE(o.no_hp, '-', ''), ' ', '') LIKE ?";
            $params[] = '%' . $cleanHp . '%';
        }

        $sql = "SELECT o.id, o.nik, o.nama_lengkap, o.pmi_kabupaten_id, o.jenis_kelamin,
                       o.tempat_lahir, o.tanggal_lahir, o.jabatan_id, o.jabatan_teks,
                       o.no_hp, o.email, o.alamat, o.foto_file_id, o.status_data,
                       pk.nama AS pmi_nama, mj.nama AS jabatan_nama, fs.uuid AS foto_uuid,
                       (SELECT COUNT(*) FROM peserta p WHERE p.orang_id = o.id) AS total_kegiatan
                FROM orang o
                LEFT JOIN pmi_kabupaten pk ON pk.id = o.pmi_kabupaten_id
                LEFT JOIN master_jabatan mj ON mj.id = o.jabatan_id
                LEFT JOIN file_storage fs ON fs.id = o.foto_file_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY o.nama_lengkap ASC, o.id DESC
                LIMIT " . max(1, min(100, $limit));

        $rows = Database::fetchAll($sql, $params);
        foreach ($rows as &$r) {
            $r['no_hp_masked'] = mask_phone($r['no_hp']);
            $r['nik_masked'] = mask_nik($r['nik']);
            if ($maskSensitive) {
                $r['no_hp'] = $r['no_hp_masked'];
                $r['nik'] = $r['nik_masked'];
            }
            $r['foto_url'] = !empty($r['foto_uuid']) ? url('/file/orang-foto/' . $r['foto_uuid']) : url('/assets/images/default-avatar.svg');
        }
        return $rows;
    }

    public static function findPotentialDuplicates(string $nama, ?string $tglLahir, ?string $noHp, ?int $pmiKabId, ?string $nik = null, ?int $excludeId = null): array
    {
        $namaClean = strtolower(trim(preg_replace('/\s+/', ' ', $nama)));
        $hpClean = preg_replace('/[^0-9]/', '', (string) $noHp);
        $nikClean = self::normalizeNik((string) $nik);

        $conditions = [];
        $params = [];

        if ($nikClean !== '') {
            $conditions[] = "o.nik = ?";
            $params[] = $nikClean;
        }
        if ($namaClean !== '') {
            $conditions[] = "LOWER(TRIM(o.nama_lengkap)) = ?";
            $params[] = $namaClean;
        }
        if ($tglLahir && $namaClean !== '') {
            $conditions[] = "(LOWER(o.nama_lengkap) LIKE ? AND o.tanggal_lahir = ?)";
            $params[] = '%' . $namaClean . '%';
            $params[] = $tglLahir;
        }
        if (strlen($hpClean) >= 8) {
            $conditions[] = "REPLACE(REPLACE(o.no_hp, '-', ''), ' ', '') = ?";
            $params[] = $hpClean;
        }
        if ($pmiKabId && $namaClean !== '') {
            $conditions[] = "(LOWER(o.nama_lengkap) LIKE ? AND o.pmi_kabupaten_id = ?)";
            $params[] = '%' . $namaClean . '%';
            $params[] = $pmiKabId;
        }

        if (empty($conditions)) {
            return [];
        }

        $sql = "SELECT o.id, o.nik, o.nama_lengkap, o.jenis_kelamin, o.tanggal_lahir, o.no_hp,
                       o.pmi_kabupaten_id, pk.nama AS pmi_nama, fs.uuid AS foto_uuid
                FROM orang o
                LEFT JOIN pmi_kabupaten pk ON pk.id = o.pmi_kabupaten_id
                LEFT JOIN file_storage fs ON fs.id = o.foto_file_id
                WHERE o.status_data != 'merged'
                  AND (" . implode(' OR ', $conditions) . ")";
        if ($excludeId) {
            $sql .= " AND o.id != " . (int) $excludeId;
        }
        $sql .= " LIMIT 10";

        $rows = Database::fetchAll($sql, $params);
        foreach ($rows as &$r) {
            $r['no_hp_masked'] = mask_phone($r['no_hp']);
            $r['nik_masked'] = mask_nik($r['nik']);
        }
        return $rows;
    }

    public static function createOrang(array $data, ?int $fotoFileId = null): array
    {
        $nik = self::normalizeNik((string) ($data['nik'] ?? ''));
        if ($nik === '') {
            throw new \RuntimeException('NIK wajib diisi sebagai identitas unik peserta.');
        }

        return Database::transaction(function () use ($data, $nik, $fotoFileId) {
            $existing = Database::fetchOne("SELECT id, nama_lengkap, status_data FROM orang WHERE nik = ?", [$nik]);
            if ($existing) {
                if ($existing['status_data'] === 'merged') {
                    throw new \RuntimeException("NIK {$nik} tercatat sudah dinonaktifkan/digabungkan sebelumnya.");
                }
                throw new \RuntimeException("NIK {$nik} sudah terdaftar atas nama {$existing['nama_lengkap']}. Gunakan fitur CARI DATABASE PESERTA -> GUNAKAN DATA INI.");
            }

            $jabatanTeks = trim((string) ($data['jabatan_teks'] ?? ''));
            if ($jabatanTeks === '' && !empty($data['jabatan_id'])) {
                $jabatanTeks = (string) Database::fetchColumn("SELECT nama FROM master_jabatan WHERE id = ?", [(int) $data['jabatan_id']]);
            }

            Database::execute(
                "INSERT INTO orang (
                    nik, nama_lengkap, pmi_kabupaten_id, jenis_kelamin,
                    tempat_lahir, tanggal_lahir, jabatan_id, jabatan_teks,
                    no_hp, email, alamat, foto_file_id, status_data, created_by
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'aktif', ?)",
                [
                    $nik,
                    trim((string) $data['nama_lengkap']),
                    !empty($data['pmi_kabupaten_id']) ? (int) $data['pmi_kabupaten_id'] : null,
                    $data['jenis_kelamin'] ?? 'L',
                    !empty($data['tempat_lahir']) ? trim((string) $data['tempat_lahir']) : null,
                    !empty($data['tanggal_lahir']) ? $data['tanggal_lahir'] : null,
                    !empty($data['jabatan_id']) ? (int) $data['jabatan_id'] : null,
                    $jabatanTeks !== '' ? $jabatanTeks : null,
                    !empty($data['no_hp']) ? trim((string) $data['no_hp']) : null,
                    !empty($data['email']) ? trim((string) $data['email']) : null,
                    !empty($data['alamat']) ? trim((string) $data['alamat']) : null,
                    $fotoFileId,
                    Auth::id(),
                ]
            );
            $id = Database::lastInsertId();
            AuditLogger::log('orang', 'create', 'orang', $id, null, ['nik' => $nik, 'nama_lengkap' => $data['nama_lengkap']], 'Pendaftaran orang baru di Database Induk');
            return Database::fetchOne("SELECT * FROM orang WHERE id = ?", [$id]);
        });
    }

    public static function updateOrang(int $orangId, array $data, string $reason = 'Pembaruan profil'): void
    {
        Database::transaction(function () use ($orangId, $data, $reason) {
            $old = Database::fetchOne("SELECT * FROM orang WHERE id = ? FOR UPDATE", [$orangId]);
            if (!$old) {
                throw new \RuntimeException('Data orang tidak ditemukan.');
            }

            $fields = [
                'nik', 'nama_lengkap', 'pmi_kabupaten_id', 'jenis_kelamin', 'tempat_lahir',
                'tanggal_lahir', 'jabatan_id', 'jabatan_teks', 'no_hp', 'email', 'alamat',
                'status_data', 'foto_file_id',
            ];

            $sets = [];
            $params = [];
            $changes = [];

            foreach ($fields as $f) {
                if (!array_key_exists($f, $data)) {
                    continue;
                }
                $newVal = $data[$f] === '' ? null : $data[$f];
                if ($f === 'nik' && $newVal !== null) {
                    $newVal = self::normalizeNik((string) $newVal);
                }
                $oldVal = $old[$f] ?? null;
                if ((string) $oldVal !== (string) $newVal) {
                    $sets[] = "`{$f}` = ?";
                    $params[] = $newVal;
                    $changes[$f] = ['old' => $oldVal, 'new' => $newVal];
                }
            }

            if (empty($sets)) {
                return;
            }

            $params[] = $orangId;
            Database::execute("UPDATE orang SET " . implode(', ', $sets) . " WHERE id = ?", $params);

            foreach ($changes as $field => $diff) {
                Database::execute(
                    "INSERT INTO orang_riwayat_perubahan (orang_id, field_name, old_value, new_value, reason, changed_by)
                     VALUES (?, ?, ?, ?, ?, ?)",
                    [
                        $orangId,
                        $field,
                        $diff['old'] !== null ? (string) $diff['old'] : null,
                        $diff['new'] !== null ? (string) $diff['new'] : null,
                        $reason,
                        Auth::id(),
                    ]
                );
            }

            AuditLogger::log('orang', 'update', 'orang', $orangId, $old, $changes, $reason);
        });
    }

    public static function mergeOrang(int $primaryId, int $secondaryId, string $reason): void
    {
        if ($primaryId === $secondaryId) {
            throw new \RuntimeException('Profil utama dan profil yang digabung tidak boleh sama.');
        }

        Database::transaction(function () use ($primaryId, $secondaryId, $reason) {
            $primary = Database::fetchOne("SELECT * FROM orang WHERE id = ? FOR UPDATE", [$primaryId]);
            $secondary = Database::fetchOne("SELECT * FROM orang WHERE id = ? FOR UPDATE", [$secondaryId]);

            if (!$primary || !$secondary) {
                throw new \RuntimeException('Salah satu profil orang tidak ditemukan.');
            }
            if ($primary['status_data'] === 'merged' || $secondary['status_data'] === 'merged') {
                throw new \RuntimeException('Profil yang sudah berstatus merged tidak dapat digabungkan lagi.');
            }

            $conflict = Database::fetchOne(
                "SELECT p1.kegiatan_id, k.nama_kegiatan
                 FROM peserta p1
                 JOIN peserta p2 ON p1.kegiatan_id = p2.kegiatan_id
                 JOIN kegiatan k ON k.id = p1.kegiatan_id
                 WHERE p1.orang_id = ? AND p2.orang_id = ?",
                [$primaryId, $secondaryId]
            );
            if ($conflict) {
                throw new \RuntimeException("Kedua profil terdaftar pada kegiatan yang sama ({$conflict['nama_kegiatan']}). Selesaikan atau batalkan duplikat kepesertaan pada kegiatan tersebut terlebih dahulu.");
            }

            Database::execute("UPDATE peserta SET orang_id = ? WHERE orang_id = ?", [$primaryId, $secondaryId]);
            Database::execute("UPDATE orang_riwayat_perubahan SET orang_id = ? WHERE orang_id = ?", [$primaryId, $secondaryId]);

            $fillFields = ['tempat_lahir', 'tanggal_lahir', 'no_hp', 'email', 'alamat', 'foto_file_id'];
            $updates = [];
            $params = [];
            foreach ($fillFields as $f) {
                if (empty($primary[$f]) && !empty($secondary[$f])) {
                    $updates[] = "`{$f}` = ?";
                    $params[] = $secondary[$f];
                }
            }
            if (!empty($updates)) {
                $params[] = $primaryId;
                Database::execute("UPDATE orang SET " . implode(', ', $updates) . " WHERE id = ?", $params);
            }

            Database::execute(
                "INSERT INTO orang_merge_log (primary_orang_id, merged_orang_id, old_nik, merged_snapshot, reason, merged_by)
                 VALUES (?, ?, ?, ?, ?, ?)",
                [
                    $primaryId,
                    $secondaryId,
                    $secondary['nik'],
                    json_encode($secondary, JSON_UNESCAPED_UNICODE),
                    $reason,
                    Auth::id() ?? 0,
                ]
            );

            Database::execute(
                "UPDATE orang SET status_data = 'merged', merged_into_id = ? WHERE id = ?",
                [$primaryId, $secondaryId]
            );

            Database::execute(
                "INSERT INTO orang_riwayat_perubahan (orang_id, field_name, old_value, new_value, reason, changed_by)
                 VALUES (?, 'merge_profile', ?, ?, ?, ?)",
                [$primaryId, $secondary['nik'], $primary['nik'], 'Penggabungan data ganda: ' . $reason, Auth::id()]
            );

            AuditLogger::log(
                'orang',
                'merge',
                'orang',
                $primaryId,
                ['merged_id' => $secondaryId, 'old_nik' => $secondary['nik']],
                ['primary_id' => $primaryId, 'nik' => $primary['nik']],
                $reason
            );
        });
    }
}
