<?php
declare(strict_types=1);

namespace App\Modules\Presensi;

use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Services\DataTableService;

class PresensiController extends Controller
{
    public function index(): void
    {
        $this->authorize('presensi.view');
        $kegiatanId = $this->activeKegiatanId();
        $agendas = [];
        $selectedAgenda = null;
        $rekapStats = ['total_peserta' => 0, 'hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'tidak_hadir' => 0, 'belum' => 0];

        if ($kegiatanId) {
            $agendas = Database::fetchAll("SELECT * FROM agenda WHERE kegiatan_id = ? ORDER BY tanggal ASC, urutan ASC, jam_mulai ASC", [$kegiatanId]);
            $agendaId = !empty($_GET['agenda_id']) ? (int) $_GET['agenda_id'] : (!empty($agendas) ? (int) $agendas[0]['id'] : 0);

            if ($agendaId) {
                $selectedAgenda = Database::fetchOne("SELECT * FROM agenda WHERE id = ? AND kegiatan_id = ?", [$agendaId, $kegiatanId]);
                if ($selectedAgenda) {
                    $agg = Database::fetchOne(
                        "SELECT COUNT(*) AS total_peserta,
                                SUM(CASE WHEN pr.status_presensi = 'hadir' THEN 1 ELSE 0 END) AS hadir,
                                SUM(CASE WHEN pr.status_presensi = 'terlambat' THEN 1 ELSE 0 END) AS terlambat,
                                SUM(CASE WHEN pr.status_presensi = 'izin' THEN 1 ELSE 0 END) AS izin,
                                SUM(CASE WHEN pr.status_presensi = 'sakit' THEN 1 ELSE 0 END) AS sakit,
                                SUM(CASE WHEN pr.status_presensi = 'tidak_hadir' THEN 1 ELSE 0 END) AS tidak_hadir
                         FROM peserta p
                         LEFT JOIN presensi pr ON pr.peserta_id = p.id AND pr.agenda_id = ?
                         WHERE p.kegiatan_id = ? AND p.status_pendaftaran NOT IN ('ditolak','batal')",
                        [$agendaId, $kegiatanId]
                    );
                    $rekapStats['total_peserta'] = (int) ($agg['total_peserta'] ?? 0);
                    $rekapStats['hadir'] = (int) ($agg['hadir'] ?? 0);
                    $rekapStats['terlambat'] = (int) ($agg['terlambat'] ?? 0);
                    $rekapStats['izin'] = (int) ($agg['izin'] ?? 0);
                    $rekapStats['sakit'] = (int) ($agg['sakit'] ?? 0);
                    $rekapStats['tidak_hadir'] = (int) ($agg['tidak_hadir'] ?? 0);
                    $rekapStats['belum'] = max(0, $rekapStats['total_peserta'] - ($rekapStats['hadir'] + $rekapStats['terlambat'] + $rekapStats['izin'] + $rekapStats['sakit'] + $rekapStats['tidak_hadir']));
                }
            }
        }

        $this->render('admin/presensi/index', [
            'pageTitle' => 'Presensi Agenda (QR & Manual)',
            'breadcrumbs' => [['label' => 'Presensi Agenda']],
            'kegiatanId' => $kegiatanId,
            'agendas' => $agendas,
            'selectedAgenda' => $selectedAgenda,
            'rekapStats' => $rekapStats,
        ]);
    }

    public function datatables(): void
    {
        $this->authorize('presensi.view');
        $kegiatanId = $this->activeKegiatanId();
        $agendaId = (int) ($_GET['agenda_id'] ?? 0);
        if (!$kegiatanId || !$agendaId) {
            $this->json(['draw' => (int) ($_GET['draw'] ?? 1), 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []]);
        }

        $baseWhere = ["p.kegiatan_id = ?", "p.status_pendaftaran NOT IN ('ditolak','batal')"];
        $baseParams = [$kegiatanId];
        $where = $baseWhere;
        $params = array_merge([$agendaId], $baseParams);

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
                      LEFT JOIN registrasi_ulang ru ON ru.peserta_id = p.id AND ru.kegiatan_id = p.kegiatan_id
                      LEFT JOIN presensi pr ON pr.peserta_id = p.id AND pr.agenda_id = ?
                      LEFT JOIN users u ON u.id = pr.petugas_id
                      WHERE " . implode(' AND ', $where);

        $filteredCountSql = ($search === '')
            ? $totalSql
            : "SELECT COUNT(*) FROM peserta p JOIN orang o ON o.id = p.orang_id LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id WHERE " . implode(' AND ', $where);
        $filteredParams = ($search === '') ? $baseParams : array_slice($params, 1);

        $req = DataTableService::parseRequest(
            $_GET,
            [
                0 => 'p.no_registrasi',
                1 => 'p.snapshot_nama',
                2 => 'pk.nama',
                3 => 'pr.status_presensi',
                4 => 'pr.metode',
                5 => 'pr.waktu_presensi',
            ],
            'pr.waktu_presensi DESC, p.snapshot_nama ASC'
        );

        $recordsTotal = (int) Database::fetchColumn($totalSql, $baseParams);
        $recordsFiltered = ($search === '') ? $recordsTotal : (int) Database::fetchColumn($filteredCountSql, $filteredParams);
        $rows = Database::fetchAll(
            "SELECT p.id AS peserta_id, p.no_registrasi, p.snapshot_nama, p.status_pendaftaran, p.status_verifikasi_dokumen,
                    o.nik, pk.nama AS pmi_nama, mk.nama AS kategori_nama,
                    COALESCE(ru.status_checkin, 'belum_hadir') AS status_checkin,
                    pr.id AS presensi_id, pr.status_presensi, pr.metode, pr.waktu_presensi, pr.keterangan,
                    u.nama_lengkap AS petugas_nama
             {$fromWhere}
             ORDER BY {$req['orderSql']}
             LIMIT {$req['length']} OFFSET {$req['start']}",
            $params
        );

        $this->json([
            'draw' => $req['draw'],
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $rows,
        ]);
    }

    public function lookup(): void
    {
        $this->authorize('presensi.view');
        $kegiatanId = $this->activeKegiatanId();
        $agendaId = (int) ($_GET['agenda_id'] ?? 0);
        $q = trim((string) ($_GET['q'] ?? ''));

        if (!$kegiatanId || !$agendaId || $q === '') {
            $this->json(['success' => false, 'message' => 'Masukkan QR Token, No. Registrasi, NIK, atau Nama peserta.'], 422);
        }

        $other = Database::fetchOne(
            "SELECT k.nama_kegiatan FROM peserta p JOIN kegiatan k ON k.id = p.kegiatan_id WHERE p.qr_token = ? AND p.kegiatan_id != ?",
            [$q, $kegiatanId]
        );
        if ($other) {
            $this->json(['success' => false, 'message' => "QR Code tidak valid: milik kegiatan lain ({$other['nama_kegiatan']})."], 422);
        }

        $rows = Database::fetchAll(
            "SELECT p.id AS peserta_id, p.no_registrasi, p.snapshot_nama, p.status_pendaftaran, p.status_verifikasi_dokumen, p.qr_token,
                    o.nik, pk.nama AS pmi_nama, mk.nama AS kategori_nama, fs.uuid AS foto_uuid,
                    COALESCE(ru.status_checkin, 'belum_hadir') AS status_checkin,
                    pr.status_presensi, pr.waktu_presensi
             FROM peserta p
             JOIN orang o ON o.id = p.orang_id
             LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
             LEFT JOIN master_kategori_peserta mk ON mk.id = p.kategori_peserta_id
             LEFT JOIN file_storage fs ON fs.id = p.snapshot_foto_file_id
             LEFT JOIN registrasi_ulang ru ON ru.peserta_id = p.id AND ru.kegiatan_id = p.kegiatan_id
             LEFT JOIN presensi pr ON pr.peserta_id = p.id AND pr.agenda_id = ?
             WHERE p.kegiatan_id = ?
               AND (p.qr_token = ? OR p.no_registrasi = ? OR o.nik = ? OR LOWER(p.snapshot_nama) LIKE LOWER(?) OR LOWER(pk.nama) LIKE LOWER(?))
             LIMIT 10",
            [$agendaId, $kegiatanId, $q, $q, $q, '%' . $q . '%', '%' . $q . '%']
        );

        foreach ($rows as &$r) {
            $r['foto_url'] = !empty($r['foto_uuid']) ? url('/file/orang-foto/' . $r['foto_uuid']) : url('/assets/images/default-avatar.svg');
        }

        if (empty($rows)) {
            $this->json(['success' => false, 'message' => 'Peserta tidak ditemukan pada kegiatan ini.'], 404);
        }
        $this->json(['success' => true, 'data' => $rows]);
    }

    public function record(): void
    {
        $this->authorize('presensi.create');
        $kegiatanId = $this->activeKegiatanId();
        $agendaId = (int) ($_POST['agenda_id'] ?? 0);
        $pesertaId = (int) ($_POST['peserta_id'] ?? 0);
        $qrToken = trim((string) ($_POST['qr_token'] ?? ''));
        $metode = ($_POST['metode'] ?? 'qr') === 'manual' ? 'manual' : 'qr';
        $status = (string) ($_POST['status_presensi'] ?? 'hadir');
        $keterangan = trim((string) ($_POST['keterangan'] ?? ''));

        if (!in_array($status, ['hadir', 'tidak_hadir', 'terlambat', 'izin', 'sakit'], true)) {
            $this->respond(false, 'Status presensi tidak valid.', 422, $agendaId);
        }
        if (!$kegiatanId || !$agendaId) {
            $this->respond(false, 'Kegiatan dan Agenda wajib dipilih.', 422, $agendaId);
        }

        // Pada metode manual untuk status khusus atau koreksi, wajib keterangan/alasan
        if ($metode === 'manual' && $keterangan === '' && $status !== 'hadir') {
            $this->respond(false, 'Presensi manual status ' . $status . ' wajib mencantumkan alasan/keterangan.', 422, $agendaId);
        }

        try {
            $msg = Database::transaction(function () use ($kegiatanId, $agendaId, $pesertaId, $qrToken, $metode, $status, $keterangan) {
                $agenda = Database::fetchOne("SELECT * FROM agenda WHERE id = ? AND kegiatan_id = ?", [$agendaId, $kegiatanId]);
                if (!$agenda) {
                    throw new \RuntimeException('Agenda tidak valid untuk kegiatan aktif.');
                }

                // Cek batas waktu presensi agenda jika diatur
                $now = time();
                if (!empty($agenda['batas_presensi_mulai']) && $now < strtotime($agenda['batas_presensi_mulai'])) {
                    throw new \RuntimeException('Presensi agenda belum dibuka (dibuka pada ' . $agenda['batas_presensi_mulai'] . ').');
                }
                if (!empty($agenda['batas_presensi_selesai']) && $now > strtotime($agenda['batas_presensi_selesai']) && $metode === 'qr') {
                    throw new \RuntimeException('Waktu presensi QR agenda ini sudah berakhir.');
                }

                if (!$pesertaId && $qrToken !== '') {
                    $other = Database::fetchOne(
                        "SELECT k.nama_kegiatan FROM peserta p JOIN kegiatan k ON k.id = p.kegiatan_id WHERE p.qr_token = ? AND p.kegiatan_id != ?",
                        [$qrToken, $kegiatanId]
                    );
                    if ($other) {
                        throw new \RuntimeException("QR Code tidak valid: milik kegiatan lain ({$other['nama_kegiatan']}).");
                    }
                    $pesertaId = (int) Database::fetchColumn(
                        "SELECT id FROM peserta WHERE kegiatan_id = ? AND (qr_token = ? OR no_registrasi = ?)",
                        [$kegiatanId, $qrToken, $qrToken]
                    );
                }
                if (!$pesertaId) {
                    throw new \RuntimeException('Peserta / QR Code tidak ditemukan pada kegiatan ini.');
                }

                $p = Database::fetchOne(
                    "SELECT p.*, kp.wajib_verifikasi_sebelum_setujui
                     FROM peserta p
                     LEFT JOIN kegiatan_pengaturan kp ON kp.kegiatan_id = p.kegiatan_id
                     WHERE p.id = ? AND p.kegiatan_id = ? FOR UPDATE",
                    [$pesertaId, $kegiatanId]
                );
                if (!$p) {
                    throw new \RuntimeException('Data peserta tidak ditemukan.');
                }
                if (in_array($p['status_pendaftaran'], ['ditolak', 'batal'], true)) {
                    throw new \RuntimeException('Peserta berstatus ditolak/batal.');
                }
                if (($p['status_verifikasi_dokumen'] ?? '') !== 'terverifikasi') {
                    throw new \RuntimeException("Presensi ditolak: dokumen {$p['snapshot_nama']} belum diverifikasi (status dokumen: {$p['status_verifikasi_dokumen']}).");
                }
                if ((int) ($p['wajib_verifikasi_sebelum_setujui'] ?? 1) === 1 && $p['status_pendaftaran'] !== 'disetujui') {
                    throw new \RuntimeException("Presensi ditolak: kepesertaan {$p['snapshot_nama']} belum berstatus DISETUJUI.");
                }
                $ru = Database::fetchOne(
                    "SELECT status_checkin FROM registrasi_ulang WHERE kegiatan_id = ? AND peserta_id = ? FOR UPDATE",
                    [$kegiatanId, $pesertaId]
                );
                if (!$ru || $ru['status_checkin'] !== 'sudah_hadir') {
                    $stCheckin = $ru['status_checkin'] ?? 'belum_hadir';
                    throw new \RuntimeException("Presensi ditolak: {$p['snapshot_nama']} belum melakukan Registrasi Ulang / Check-In (status: {$stCheckin}).");
                }

                // Cek presensi ganda pada SATU TABEL PRESENSI yang sama
                $existing = Database::fetchOne(
                    "SELECT * FROM presensi WHERE kegiatan_id = ? AND agenda_id = ? AND peserta_id = ? FOR UPDATE",
                    [$kegiatanId, $agendaId, $pesertaId]
                );

                $isCorrection = !empty($_POST['is_correction']);
                if ($existing && !$isCorrection) {
                    throw new \RuntimeException("Presensi ganda ditolak: {$p['snapshot_nama']} sudah tercatat '{$existing['status_presensi']}' pada {$existing['waktu_presensi']}.");
                }

                if ($existing && $isCorrection) {
                    if ($keterangan === '') {
                        throw new \RuntimeException('Koreksi presensi wajib menyertakan alasan.');
                    }
                    Database::execute(
                        "UPDATE presensi SET status_presensi = ?, metode = ?, petugas_id = ?, keterangan = ? WHERE id = ?",
                        [$status, $metode, Auth::id(), $keterangan, $existing['id']]
                    );
                    $presId = (int) $existing['id'];
                    $statusLama = $existing['status_presensi'];
                } else {
                    Database::execute(
                        "INSERT INTO presensi (kegiatan_id, agenda_id, peserta_id, status_presensi, metode, waktu_presensi, petugas_id, keterangan)
                         VALUES (?, ?, ?, ?, ?, NOW(), ?, ?)",
                        [$kegiatanId, $agendaId, $pesertaId, $status, $metode, Auth::id(), $keterangan ?: null]
                    );
                    $presId = Database::lastInsertId();
                    $statusLama = null;
                }

                Database::execute(
                    "INSERT INTO presensi_log (presensi_id, kegiatan_id, agenda_id, peserta_id, metode, status_lama, status_baru, alasan, petugas_id)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [$presId, $kegiatanId, $agendaId, $pesertaId, $metode, $statusLama, $status, $keterangan ?: 'Presensi ' . $metode, Auth::id()]
                );
                AuditLogger::log('presensi', $isCorrection ? 'update' : 'create', 'presensi', $presId, ['status' => $statusLama], ['status' => $status, 'metode' => $metode], $keterangan ?: 'Catat presensi', $kegiatanId);

                return "Presensi berhasil ({$metode}): {$p['snapshot_nama']} — {$status}.";
            });

            $this->respond(true, $msg, 200, $agendaId);
        } catch (\Throwable $e) {
            $this->respond(false, $e->getMessage(), 422, $agendaId);
        }
    }

    private function respond(bool $ok, string $message, int $code, int $agendaId): never
    {
        if (is_ajax()) {
            $this->json(['success' => $ok, 'message' => $message], $ok ? 200 : $code);
        }
        redirect('/presensi?agenda_id=' . $agendaId, [$ok ? 'success' : 'error' => $message]);
    }
}
