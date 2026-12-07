<?php
declare(strict_types=1);

namespace App\Modules\Registrasi;

use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Rbac;
use App\Services\DataTableService;

class RegistrasiController extends Controller
{
    public function index(): void
    {
        $this->authorize('registrasi.view');
        $kegiatanId = $this->activeKegiatanId();

        $stats = ['total' => 0, 'hadir' => 0, 'belum' => 0, 'batal' => 0];
        if ($kegiatanId) {
            $agg = Database::fetchOne(
                "SELECT COUNT(*) AS total,
                        SUM(CASE WHEN ru.status_checkin = 'sudah_hadir' THEN 1 ELSE 0 END) AS hadir,
                        SUM(CASE WHEN ru.status_checkin = 'dibatalkan' THEN 1 ELSE 0 END) AS batal
                 FROM peserta p
                 LEFT JOIN registrasi_ulang ru ON ru.peserta_id = p.id
                 WHERE p.kegiatan_id = ? AND p.status_pendaftaran != 'batal'",
                [$kegiatanId]
            );
            $stats['total'] = (int) ($agg['total'] ?? 0);
            $stats['hadir'] = (int) ($agg['hadir'] ?? 0);
            $stats['batal'] = (int) ($agg['batal'] ?? 0);
            $stats['belum'] = max(0, $stats['total'] - $stats['hadir'] - $stats['batal']);
        }

        $this->render('admin/registrasi/index', [
            'pageTitle' => 'Registrasi Ulang / Check-In Peserta',
            'breadcrumbs' => [['label' => 'Registrasi Ulang']],
            'kegiatanId' => $kegiatanId,
            'stats' => $stats,
        ]);
    }

    public function datatables(): void
    {
        $this->authorize('registrasi.view');
        $kegiatanId = $this->activeKegiatanId();
        if (!$kegiatanId) {
            $this->json(['draw' => (int) ($_GET['draw'] ?? 1), 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []]);
        }

        $baseWhere = ["p.kegiatan_id = ?", "p.status_pendaftaran != 'batal'"];
        $baseParams = [$kegiatanId];
        $where = $baseWhere;
        $params = $baseParams;

        $search = trim((string) ($_GET['search']['value'] ?? ''));
        if ($search !== '') {
            $where[] = "(p.no_registrasi LIKE ? OR p.snapshot_nama LIKE ? OR o.nik LIKE ? OR pk.nama LIKE ?)";
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }

        $totalSql = "SELECT COUNT(*) FROM peserta p WHERE " . implode(' AND ', $baseWhere);
        $fromWhere = "FROM peserta p
                      JOIN orang o ON o.id = p.orang_id
                      LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
                      LEFT JOIN master_kategori_peserta mk ON mk.id = p.kategori_peserta_id
                      LEFT JOIN registrasi_ulang ru ON ru.peserta_id = p.id
                      LEFT JOIN users u ON u.id = ru.petugas_id
                      WHERE " . implode(' AND ', $where);
        $filteredCountSql = ($search === '') ? $totalSql : "SELECT COUNT(*) {$fromWhere}";

        $res = DataTableService::paginate(
            $totalSql,
            $baseParams,
            $fromWhere,
            $params,
            "p.id AS peserta_id, p.no_registrasi, p.snapshot_nama, p.status_pendaftaran, p.status_verifikasi_dokumen,
             o.nik, pk.nama AS pmi_nama, mk.nama AS kategori_nama,
             COALESCE(ru.status_checkin, 'belum_hadir') AS status_checkin, ru.waktu_checkin, ru.metode,
             u.nama_lengkap AS petugas_nama",
            [
                0 => 'p.no_registrasi',
                1 => 'p.snapshot_nama',
                2 => 'pk.nama',
                3 => 'p.status_verifikasi_dokumen',
                4 => 'ru.status_checkin',
                5 => 'ru.waktu_checkin',
            ],
            'ru.waktu_checkin DESC, p.id DESC',
            $_GET,
            $filteredCountSql
        );

        $this->json($res);
    }

    public function lookup(): void
    {
        $this->authorize('registrasi.view');
        $kegiatanId = $this->activeKegiatanId();
        $q = trim((string) ($_GET['q'] ?? ''));
        if (!$kegiatanId || $q === '') {
            $this->json(['success' => false, 'message' => 'Masukkan QR Token, Nomor Registrasi, atau Nama peserta.'], 422);
        }

        // Cek apakah token QR milik kegiatan lain
        $otherEvent = Database::fetchOne(
            "SELECT p.id, k.nama_kegiatan FROM peserta p JOIN kegiatan k ON k.id = p.kegiatan_id WHERE p.qr_token = ? AND p.kegiatan_id != ?",
            [$q, $kegiatanId]
        );
        if ($otherEvent) {
            $this->json(['success' => false, 'message' => "QR Code tidak valid untuk kegiatan ini! QR terdaftar pada kegiatan: {$otherEvent['nama_kegiatan']}."], 422);
        }

        $rows = Database::fetchAll(
            "SELECT p.id AS peserta_id, p.kegiatan_id, p.no_registrasi, p.snapshot_nama, p.status_pendaftaran, p.status_verifikasi_dokumen,
                    o.nik, pk.nama AS pmi_nama, mk.nama AS kategori_nama, fs.uuid AS foto_uuid,
                    COALESCE(ru.status_checkin, 'belum_hadir') AS status_checkin, ru.waktu_checkin
             FROM peserta p
             JOIN orang o ON o.id = p.orang_id
             LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
             LEFT JOIN master_kategori_peserta mk ON mk.id = p.kategori_peserta_id
             LEFT JOIN file_storage fs ON fs.id = p.snapshot_foto_file_id
             LEFT JOIN registrasi_ulang ru ON ru.peserta_id = p.id
             WHERE p.kegiatan_id = ?
               AND (p.qr_token = ? OR p.no_registrasi = ? OR o.nik = ? OR LOWER(p.snapshot_nama) LIKE LOWER(?) OR LOWER(pk.nama) LIKE LOWER(?))
             LIMIT 10",
            [$kegiatanId, $q, $q, $q, '%' . $q . '%', '%' . $q . '%']
        );

        foreach ($rows as &$r) {
            $r['foto_url'] = !empty($r['foto_uuid']) ? url('/file/orang-foto/' . $r['foto_uuid']) : url('/assets/images/default-avatar.svg');
        }

        if (empty($rows)) {
            $this->json(['success' => false, 'message' => 'QR Code atau peserta tidak ditemukan pada kegiatan aktif ini.'], 404);
        }
        $this->json(['success' => true, 'data' => $rows]);
    }

    public function checkin(): void
    {
        $this->authorize('registrasi.create');
        $kegiatanId = $this->activeKegiatanId();
        $pesertaId = (int) ($_POST['peserta_id'] ?? 0);
        $qrToken = trim((string) ($_POST['qr_token'] ?? ''));
        $metode = in_array($_POST['metode'] ?? 'qr', ['qr', 'manual', 'override'], true) ? $_POST['metode'] : 'qr';
        $override = !empty($_POST['override']);
        $alasan = trim((string) ($_POST['alasan_override'] ?? ''));

        if (!$kegiatanId) {
            $this->respondCheckin(false, 'Pilih kegiatan aktif terlebih dahulu.', 422);
        }

        if (!$pesertaId && $qrToken !== '') {
            $other = Database::fetchOne(
                "SELECT k.nama_kegiatan FROM peserta p JOIN kegiatan k ON k.id = p.kegiatan_id WHERE p.qr_token = ? AND p.kegiatan_id != ?",
                [$qrToken, $kegiatanId]
            );
            if ($other) {
                $this->respondCheckin(false, "Ditolak: QR Code ini milik kegiatan lain ({$other['nama_kegiatan']}).", 422);
            }
            $pesertaId = (int) Database::fetchColumn(
                "SELECT id FROM peserta WHERE kegiatan_id = ? AND (qr_token = ? OR no_registrasi = ?)",
                [$kegiatanId, $qrToken, $qrToken]
            );
        }

        if (!$pesertaId) {
            $this->respondCheckin(false, 'Peserta atau QR Code tidak valid.', 404);
        }

        try {
            $msg = Database::transaction(function () use ($kegiatanId, $pesertaId, $metode, $override, $alasan) {
                $p = Database::fetchOne(
                    "SELECT p.*, kp.wajib_verifikasi_sebelum_setujui
                     FROM peserta p
                     LEFT JOIN kegiatan_pengaturan kp ON kp.kegiatan_id = p.kegiatan_id
                     WHERE p.id = ? AND p.kegiatan_id = ? FOR UPDATE",
                    [$pesertaId, $kegiatanId]
                );
                if (!$p) {
                    throw new \RuntimeException('Peserta tidak terdaftar pada kegiatan ini.');
                }
                if ($p['status_pendaftaran'] === 'ditolak' || $p['status_pendaftaran'] === 'batal') {
                    throw new \RuntimeException("Check-in ditolak: status peserta adalah {$p['status_pendaftaran']}.");
                }
                if (($p['status_verifikasi_dokumen'] ?? '') !== 'terverifikasi') {
                    throw new \RuntimeException("Registrasi ulang ditolak: dokumen {$p['snapshot_nama']} belum diverifikasi (status dokumen: {$p['status_verifikasi_dokumen']}).");
                }
                if ((int) ($p['wajib_verifikasi_sebelum_setujui'] ?? 1) === 1 && $p['status_pendaftaran'] !== 'disetujui') {
                    if (!$override) {
                        throw new \RuntimeException("Peserta belum berstatus DISETUJUI (saat ini: {$p['status_pendaftaran']}). Gunakan Override dengan alasan jika diizinkan.");
                    }
                    if (!Rbac::can('registrasi.approve')) {
                        throw new \RuntimeException('Anda tidak memiliki izin override check-in.');
                    }
                    if ($alasan === '') {
                        throw new \RuntimeException('Override wajib disertai alasan.');
                    }
                }

                $ru = Database::fetchOne("SELECT * FROM registrasi_ulang WHERE kegiatan_id = ? AND peserta_id = ? FOR UPDATE", [$kegiatanId, $pesertaId]);
                if ($ru && $ru['status_checkin'] === 'sudah_hadir') {
                    throw new \RuntimeException("Check-in ganda ditolak: {$p['snapshot_nama']} sudah check-in pada {$ru['waktu_checkin']}.");
                }

                $finalMetode = $override ? 'override' : $metode;
                if ($ru) {
                    $statusLama = $ru['status_checkin'];
                    Database::execute(
                        "UPDATE registrasi_ulang SET status_checkin = 'sudah_hadir', metode = ?, waktu_checkin = NOW(), petugas_id = ?, alasan_override = ? WHERE id = ?",
                        [$finalMetode, Auth::id(), $alasan ?: null, $ru['id']]
                    );
                    $ruId = (int) $ru['id'];
                } else {
                    $statusLama = 'belum_hadir';
                    Database::execute(
                        "INSERT INTO registrasi_ulang (kegiatan_id, peserta_id, status_checkin, metode, waktu_checkin, petugas_id, alasan_override)
                         VALUES (?, ?, 'sudah_hadir', ?, NOW(), ?, ?)",
                        [$kegiatanId, $pesertaId, $finalMetode, Auth::id(), $alasan ?: null]
                    );
                    $ruId = Database::lastInsertId();
                }

                Database::execute(
                    "INSERT INTO registrasi_ulang_log (registrasi_ulang_id, kegiatan_id, peserta_id, aksi, status_lama, status_baru, alasan, petugas_id)
                     VALUES (?, ?, ?, ?, ?, 'sudah_hadir', ?, ?)",
                    [$ruId, $kegiatanId, $pesertaId, $override ? 'override_checkin' : 'checkin', $statusLama, $alasan ?: 'Check-in normal', Auth::id()]
                );
                AuditLogger::log('registrasi', 'checkin', 'registrasi_ulang', $ruId, ['status' => $statusLama], ['status' => 'sudah_hadir', 'metode' => $finalMetode, 'alasan' => $alasan], "Check-in {$p['snapshot_nama']}", $kegiatanId);

                return "Check-in berhasil: {$p['snapshot_nama']} ({$p['no_registrasi']}).";
            });
            $this->respondCheckin(true, $msg);
        } catch (\Throwable $e) {
            $this->respondCheckin(false, $e->getMessage(), 422);
        }
    }

    public function cancelCheckin(string $pesertaId): void
    {
        $this->authorize('registrasi.approve');
        $kegiatanId = $this->activeKegiatanId();
        $pid = (int) $pesertaId;
        $alasan = trim((string) ($_POST['alasan'] ?? 'Dibatalkan oleh petugas berwenang'));

        Database::transaction(function () use ($kegiatanId, $pid, $alasan) {
            $ru = Database::fetchOne("SELECT * FROM registrasi_ulang WHERE kegiatan_id = ? AND peserta_id = ? FOR UPDATE", [$kegiatanId, $pid]);
            if (!$ru || $ru['status_checkin'] !== 'sudah_hadir') {
                throw new \RuntimeException('Peserta belum berstatus hadir.');
            }
            Database::execute(
                "UPDATE registrasi_ulang SET status_checkin = 'dibatalkan', alasan_override = ?, petugas_id = ? WHERE id = ?",
                [$alasan, Auth::id(), $ru['id']]
            );
            Database::execute(
                "INSERT INTO registrasi_ulang_log (registrasi_ulang_id, kegiatan_id, peserta_id, aksi, status_lama, status_baru, alasan, petugas_id)
                 VALUES (?, ?, ?, 'cancel_checkin', 'sudah_hadir', 'dibatalkan', ?, ?)",
                [$ru['id'], $kegiatanId, $pid, $alasan, Auth::id()]
            );
            AuditLogger::log('registrasi', 'cancel_checkin', 'registrasi_ulang', $ru['id'], ['status' => 'sudah_hadir'], ['status' => 'dibatalkan', 'alasan' => $alasan], 'Pembatalan check-in', $kegiatanId);
        });

        redirect('/registrasi-ulang', ['success' => 'Check-in peserta berhasil dibatalkan.']);
    }

    private function respondCheckin(bool $ok, string $message, int $code = 200): never
    {
        if (is_ajax()) {
            $this->json(['success' => $ok, 'message' => $message], $ok ? 200 : $code);
        }
        redirect('/registrasi-ulang', [$ok ? 'success' : 'error' => $message]);
    }
}
