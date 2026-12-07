<?php
declare(strict_types=1);

namespace App\Modules\Peserta;

use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Captcha;
use App\Core\Controller;
use App\Core\Database;
use App\Services\FileStorageService;
use App\Services\QrCodeService;

class PortalController extends Controller
{
    private function getParticipations(int $uid): array
    {
        return Database::fetchAll(
            "SELECT p.*, o.nik, o.tempat_lahir, o.tanggal_lahir, o.alamat, o.email AS orang_email, o.no_hp AS orang_no_hp,
                    k.kode_kegiatan, k.nama_kegiatan, k.tanggal_mulai, k.tanggal_selesai, k.lokasi,
                    kp.foto_wajib, kp.surat_tugas_wajib,
                    pk.nama AS pmi_nama, mk.nama AS kategori_nama, uk.kode AS kaos_kode,
                    ru.status_checkin, ru.waktu_checkin,
                    km.nomor_kamar, h.nama_hotel, kph.status_huni,
                    COALESCE(fs_snap.uuid, fs_org.uuid) AS foto_uuid
             FROM peserta p
             JOIN orang o ON o.id = p.orang_id
             JOIN kegiatan k ON k.id = p.kegiatan_id
             LEFT JOIN kegiatan_pengaturan kp ON kp.kegiatan_id = k.id
             LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
             LEFT JOIN master_kategori_peserta mk ON mk.id = p.kategori_peserta_id
             LEFT JOIN master_ukuran_kaos uk ON uk.id = p.ukuran_kaos_id
             LEFT JOIN registrasi_ulang ru ON ru.peserta_id = p.id
             LEFT JOIN kamar_penghuni kph ON kph.peserta_id = p.id AND kph.status_huni IN ('terjadwal','checkin')
             LEFT JOIN kamar km ON km.id = kph.kamar_id
             LEFT JOIN hotel h ON h.id = km.hotel_id
             LEFT JOIN file_storage fs_snap ON fs_snap.id = p.snapshot_foto_file_id
             LEFT JOIN file_storage fs_org ON fs_org.id = o.foto_file_id
             WHERE p.user_id = ?
             ORDER BY k.tanggal_mulai DESC, p.id DESC",
            [$uid]
        );
    }

    private function pickActiveParticipation(array $participations, ?int $requestedPesertaId): ?array
    {
        $activeP = $participations[0] ?? null;
        if ($requestedPesertaId) {
            foreach ($participations as $pt) {
                if ((int) $pt['id'] === $requestedPesertaId) {
                    return $pt;
                }
            }
        }
        return $activeP;
    }

    public function index(): void
    {
        $this->authorize('portal.peserta');
        $uid = Auth::id();
        $participations = $this->getParticipations($uid);
        $activeP = $this->pickActiveParticipation($participations, !empty($_GET['peserta_id']) ? (int) $_GET['peserta_id'] : null);

        $pengumuman = [];
        $dokumen = [];
        $riwayatVerifikasi = [];
        $distribusi = [];
        $hak = [];
        $agendas = [];
        $presensiSummary = ['total' => 0, 'hadir' => 0];

        if ($activeP) {
            $pengumuman = Database::fetchAll(
                "SELECT * FROM kegiatan_pengumuman WHERE kegiatan_id = ? AND is_published = 1 AND target_audiens IN ('semua','peserta') ORDER BY is_pinned DESC, published_at DESC",
                [$activeP['kegiatan_id']]
            );
            $dokumen = Database::fetchAll(
                "SELECT pd.*, fs.uuid, fs.original_name FROM peserta_dokumen pd JOIN file_storage fs ON fs.id = pd.file_id WHERE pd.peserta_id = ? ORDER BY pd.id DESC",
                [$activeP['id']]
            );
            $riwayatVerifikasi = Database::fetchAll(
                "SELECT * FROM verifikasi_dokumen WHERE peserta_id = ? ORDER BY created_at DESC, id DESC LIMIT 10",
                [$activeP['id']]
            );
            $hak = Database::fetchAll(
                "SELECT hp.*, b.nama_barang FROM hak_penerimaan hp JOIN barang b ON b.id = hp.barang_id WHERE hp.peserta_id = ?",
                [$activeP['id']]
            );
            $distribusi = Database::fetchAll(
                "SELECT db.waktu_distribusi, db.kode_distribusi, GROUP_CONCAT(CONCAT(b.nama_barang,' (',dd.jumlah,')') SEPARATOR ', ') AS items
                 FROM distribusi_barang db
                 JOIN distribusi_detail dd ON dd.distribusi_id = db.id
                 JOIN barang b ON b.id = dd.barang_id
                 WHERE db.peserta_id = ?
                 GROUP BY db.id",
                [$activeP['id']]
            );
            $agendas = Database::fetchAll(
                "SELECT a.*, mja.nama AS jenis_nama, mja.kode AS jenis_kode, pr.status_presensi, pr.waktu_presensi
                 FROM agenda a
                 LEFT JOIN master_jenis_agenda mja ON mja.id = a.jenis_agenda_id
                 LEFT JOIN presensi pr ON pr.agenda_id = a.id AND pr.peserta_id = ?
                 WHERE a.kegiatan_id = ? AND a.status != 'batal'
                 ORDER BY a.tanggal ASC, a.urutan ASC, a.jam_mulai ASC",
                [$activeP['id'], $activeP['kegiatan_id']]
            );
            $presensiSummary['total'] = count($agendas);
            foreach ($agendas as $ag) {
                if (in_array($ag['status_presensi'] ?? '', ['hadir', 'terlambat'], true)) {
                    $presensiSummary['hadir']++;
                }
            }
        }

        $pmiList = Database::fetchAll("SELECT id, nama FROM pmi_kabupaten WHERE is_active = 1 ORDER BY tipe='provinsi' DESC, nama ASC");
        $kaosList = Database::fetchAll("SELECT id, kode, nama FROM master_ukuran_kaos WHERE is_active = 1 ORDER BY urutan ASC");

        $this->render('peserta/dashboard', [
            'pageTitle' => 'Beranda Portal Peserta',
            'participations' => $participations,
            'p' => $activeP,
            'pengumuman' => $pengumuman,
            'dokumen' => $dokumen,
            'riwayatVerifikasi' => $riwayatVerifikasi,
            'hak' => $hak,
            'distribusi' => $distribusi,
            'agendas' => $agendas,
            'presensiSummary' => $presensiSummary,
            'pmiList' => $pmiList,
            'kaosList' => $kaosList,
            'qrUri' => $activeP ? QrCodeService::svgDataUri($activeP['qr_token'], 6) : null,
        ], 'portal');
    }

    public function uploadPerbaikan(string $pesertaId): void
    {
        $this->authorize('portal.peserta');
        $pid = (int) $pesertaId;
        $p = Database::fetchOne("SELECT * FROM peserta WHERE id = ? AND user_id = ?", [$pid, Auth::id()]);
        if (!$p) {
            redirect('/portal', ['error' => 'Akses tidak valid.']);
        }
        if ($p['status_verifikasi_dokumen'] === 'terverifikasi') {
            redirect('/portal?peserta_id=' . $pid, ['error' => 'Dokumen Anda sudah terverifikasi dan tidak perlu diubah lagi.']);
        }
        if (!Captcha::verify((string) ($_POST['captcha_code'] ?? ''), 'portal_doc', $_POST['website_hp'] ?? null)) {
            redirect('/portal?peserta_id=' . $pid, ['error' => 'Kode CAPTCHA unggah perbaikan dokumen tidak cocok atau kedaluwarsa.']);
        }

        $count = 0;
        $uploadedLabels = [];
        try {
            if (!empty($_FILES['foto_peserta']['tmp_name']) && $_FILES['foto_peserta']['error'] === UPLOAD_ERR_OK) {
                $stored = FileStorageService::store($_FILES['foto_peserta'], 'peserta-foto', FileStorageService::IMAGE_MIMES, FileStorageService::IMAGE_EXTS, 2, 'private');
                Database::execute("INSERT INTO peserta_dokumen (kegiatan_id, peserta_id, jenis_dokumen, file_id, status_verifikasi) VALUES (?, ?, 'foto', ?, 'menunggu_verifikasi')", [$p['kegiatan_id'], $pid, $stored['id']]);
                Database::execute("UPDATE peserta SET snapshot_foto_file_id = ? WHERE id = ?", [$stored['id'], $pid]);
                Database::execute("UPDATE orang SET foto_file_id = ? WHERE id = ?", [$stored['id'], $p['orang_id']]);
                $count++;
                $uploadedLabels[] = 'Foto Peserta';
            }
            if (!empty($_FILES['surat_tugas']['tmp_name']) && $_FILES['surat_tugas']['error'] === UPLOAD_ERR_OK) {
                $stored = FileStorageService::store($_FILES['surat_tugas'], 'surat-tugas', FileStorageService::PDF_MIMES, FileStorageService::PDF_EXTS, 5, 'private');
                Database::execute("INSERT INTO peserta_dokumen (kegiatan_id, peserta_id, jenis_dokumen, file_id, status_verifikasi) VALUES (?, ?, 'surat_tugas', ?, 'menunggu_verifikasi')", [$p['kegiatan_id'], $pid, $stored['id']]);
                $count++;
                $uploadedLabels[] = 'Surat Tugas PDF';
            }
        } catch (\Throwable $e) {
            redirect('/portal?peserta_id=' . $pid, ['error' => 'Gagal mengunggah dokumen: ' . $e->getMessage()]);
        }

        if ($count > 0) {
            $newDaftar = in_array($p['status_pendaftaran'], ['perlu_perbaikan', 'ditolak'], true) ? 'menunggu' : $p['status_pendaftaran'];
            Database::execute(
                "UPDATE peserta SET status_verifikasi_dokumen = 'menunggu_verifikasi', status_pendaftaran = ? WHERE id = ?",
                [$newDaftar, $pid]
            );
            $user = Auth::user();
            Database::execute(
                "INSERT INTO verifikasi_dokumen (kegiatan_id, peserta_id, status_sebelum, status_sesudah, catatan, petugas_id, nama_petugas)
                 VALUES (?, ?, ?, 'menunggu_verifikasi', ?, ?, ?)",
                [
                    $p['kegiatan_id'],
                    $pid,
                    $p['status_verifikasi_dokumen'],
                    'Peserta mengunggah perbaikan: ' . implode(' & ', $uploadedLabels),
                    Auth::id(),
                    ($user['nama_lengkap'] ?? 'Peserta') . ' (Peserta)',
                ]
            );
            AuditLogger::log('portal', 'upload_perbaikan', 'peserta', $pid, null, ['files' => $uploadedLabels], 'Peserta mengunggah dokumen perbaikan', (int) $p['kegiatan_id']);
            redirect('/portal?peserta_id=' . $pid, ['success' => 'Dokumen perbaikan (' . implode(', ', $uploadedLabels) . ') berhasil diunggah dan diajukan ulang untuk verifikasi.']);
        }
        redirect('/portal?peserta_id=' . $pid, ['error' => 'Pilih file foto atau surat tugas terlebih dahulu.']);
    }

    public function updatePerbaikanData(string $pesertaId): void
    {
        $this->authorize('portal.peserta');
        $pid = (int) $pesertaId;
        $p = Database::fetchOne("SELECT * FROM peserta WHERE id = ? AND user_id = ?", [$pid, Auth::id()]);
        if (!$p) {
            redirect('/portal', ['error' => 'Akses tidak valid.']);
        }
        if ($p['status_verifikasi_dokumen'] === 'terverifikasi') {
            redirect('/portal?peserta_id=' . $pid, ['error' => 'Data kepesertaan sudah terverifikasi dan terkunci. Hubungi panitia bila ada perubahan mendesak.']);
        }
        if (!Captcha::verify((string) ($_POST['captcha_code'] ?? ''), 'portal_data', $_POST['website_hp'] ?? null)) {
            redirect('/portal?peserta_id=' . $pid, ['error' => 'Kode CAPTCHA perbaikan data peserta tidak cocok atau kedaluwarsa.']);
        }

        $nama = trim((string) ($_POST['snapshot_nama'] ?? $p['snapshot_nama']));
        $pmiId = !empty($_POST['snapshot_pmi_kabupaten_id']) ? (int) $_POST['snapshot_pmi_kabupaten_id'] : (int) $p['snapshot_pmi_kabupaten_id'];
        $jabatan = trim((string) ($_POST['snapshot_jabatan'] ?? ''));
        $jabatanKeg = trim((string) ($_POST['jabatan_kegiatan'] ?? ''));
        $noHp = trim((string) ($_POST['snapshot_no_hp'] ?? ''));
        $email = trim((string) ($_POST['snapshot_email'] ?? ''));
        $kaosId = !empty($_POST['ukuran_kaos_id']) ? (int) $_POST['ukuran_kaos_id'] : null;
        $butuhKamar = isset($_POST['butuh_kamar']) ? 1 : 0;
        $tglDatang = !empty($_POST['tanggal_datang']) ? $_POST['tanggal_datang'] : null;
        $tglPulang = !empty($_POST['tanggal_pulang']) ? $_POST['tanggal_pulang'] : null;
        $ajukanUlang = !empty($_POST['ajukan_verifikasi']);

        if ($nama === '' || $noHp === '') {
            redirect('/portal?peserta_id=' . $pid, ['error' => 'Nama lengkap dan nomor HP wajib diisi.']);
        }

        $newVerif = $p['status_verifikasi_dokumen'];
        $newDaftar = $p['status_pendaftaran'];
        if ($ajukanUlang && in_array($p['status_verifikasi_dokumen'], ['perlu_perbaikan', 'belum_lengkap', 'ditolak'], true)) {
            $newVerif = 'menunggu_verifikasi';
            $newDaftar = 'menunggu';
        }

        Database::transaction(function () use ($pid, $p, $nama, $pmiId, $jabatan, $jabatanKeg, $noHp, $email, $kaosId, $butuhKamar, $tglDatang, $tglPulang, $newVerif, $newDaftar, $ajukanUlang) {
            Database::execute(
                "UPDATE peserta SET snapshot_nama = ?, snapshot_pmi_kabupaten_id = ?, snapshot_jabatan = ?, jabatan_kegiatan = ?,
                        snapshot_no_hp = ?, snapshot_email = ?, ukuran_kaos_id = ?, butuh_kamar = ?, tanggal_datang = ?, tanggal_pulang = ?,
                        status_verifikasi_dokumen = ?, status_pendaftaran = ?
                 WHERE id = ?",
                [$nama, $pmiId, $jabatan, $jabatanKeg, $noHp, $email, $kaosId, $butuhKamar, $tglDatang, $tglPulang, $newVerif, $newDaftar, $pid]
            );
            Database::execute(
                "UPDATE orang SET nama_lengkap = ?, pmi_kabupaten_id = ?, jabatan_teks = ?, no_hp = ?, email = ? WHERE id = ?",
                [$nama, $pmiId, $jabatan, $noHp, $email ?: null, $p['orang_id']]
            );
            if ($ajukanUlang && $newVerif !== $p['status_verifikasi_dokumen']) {
                $user = Auth::user();
                Database::execute(
                    "INSERT INTO verifikasi_dokumen (kegiatan_id, peserta_id, status_sebelum, status_sesudah, catatan, petugas_id, nama_petugas)
                     VALUES (?, ?, ?, ?, 'Peserta memperbarui biodata/jabatan dan mengajukan verifikasi ulang.', ?, ?)",
                    [$p['kegiatan_id'], $pid, $p['status_verifikasi_dokumen'], $newVerif, Auth::id(), ($user['nama_lengkap'] ?? 'Peserta') . ' (Peserta)']
                );
            }
            AuditLogger::log('portal', 'update_data', 'peserta', $pid, null, ['jabatan' => $jabatan, 'pmi_id' => $pmiId], 'Peserta memperbarui data perbaikan', (int) $p['kegiatan_id']);
        });

        redirect('/portal?peserta_id=' . $pid, ['success' => 'Data identitas, asal PMI & jabatan berhasil diperbarui.']);
    }

    public function qr(): void
    {
        $this->authorize('portal.peserta');
        $participations = $this->getParticipations(Auth::id());
        $p = $this->pickActiveParticipation($participations, !empty($_GET['peserta_id']) ? (int) $_GET['peserta_id'] : null);
        $this->render('peserta/qr', [
            'pageTitle' => 'QR Code Saya',
            'p' => $p,
            'participations' => $participations,
            'qrUri' => $p ? QrCodeService::svgDataUri($p['qr_token'], 7) : null,
        ], 'portal');
    }

    public function agenda(): void
    {
        $this->authorize('portal.peserta');
        $participations = $this->getParticipations(Auth::id());
        $p = $this->pickActiveParticipation($participations, !empty($_GET['peserta_id']) ? (int) $_GET['peserta_id'] : null);
        $agendas = [];
        if ($p) {
            $agendas = Database::fetchAll(
                "SELECT a.*, mja.nama AS jenis_nama, mja.kode AS jenis_kode,
                        pr.status_presensi, pr.waktu_presensi, pr.metode, pr.keterangan,
                        GROUP_CONCAT(mn.nama_lengkap ORDER BY mn.nama_lengkap SEPARATOR ', ') AS narasumber_list
                 FROM agenda a
                 LEFT JOIN master_jenis_agenda mja ON mja.id = a.jenis_agenda_id
                 LEFT JOIN presensi pr ON pr.agenda_id = a.id AND pr.peserta_id = ?
                 LEFT JOIN agenda_narasumber an ON an.agenda_id = a.id
                 LEFT JOIN master_narasumber mn ON mn.id = an.narasumber_id
                 WHERE a.kegiatan_id = ?
                 GROUP BY a.id, pr.id
                 ORDER BY a.tanggal ASC, a.urutan ASC, a.jam_mulai ASC",
                [$p['id'], $p['kegiatan_id']]
            );
        }
        $this->render('peserta/agenda', [
            'pageTitle' => 'Agenda & Kehadiran',
            'p' => $p,
            'participations' => $participations,
            'agendas' => $agendas,
        ], 'portal');
    }

    public function presensiMandiri(): void
    {
        $this->authorize('portal.peserta');
        $participations = $this->getParticipations(Auth::id());
        $p = $this->pickActiveParticipation($participations, !empty($_GET['peserta_id']) ? (int) $_GET['peserta_id'] : null);
        $agendas = [];
        if ($p) {
            $agendas = Database::fetchAll(
                "SELECT a.*, mja.nama AS jenis_nama, pr.status_presensi, pr.waktu_presensi, pr.keterangan
                 FROM agenda a
                 LEFT JOIN master_jenis_agenda mja ON mja.id = a.jenis_agenda_id
                 LEFT JOIN presensi pr ON pr.agenda_id = a.id AND pr.peserta_id = ?
                 WHERE a.kegiatan_id = ? AND a.status != 'batal'
                 ORDER BY a.tanggal ASC, a.urutan ASC, a.jam_mulai ASC",
                [$p['id'], $p['kegiatan_id']]
            );
        }
        $this->render('peserta/presensi_mandiri', [
            'pageTitle' => 'Presensi Mandiri (Scan QR Agenda)',
            'p' => $p,
            'participations' => $participations,
            'agendas' => $agendas,
        ], 'portal');
    }

    public function submitPresensiMandiri(): void
    {
        $this->authorize('portal.peserta');
        $uid = Auth::id();
        $rawToken = trim((string) ($_POST['qr_token'] ?? ''));
        $requestedPid = !empty($_POST['peserta_id']) ? (int) $_POST['peserta_id'] : 0;

        // Jika QR berisi URL yang mengandung ?token=..., ekstrak tokennya secara otomatis
        if ($rawToken !== '' && str_contains($rawToken, 'token=')) {
            $parts = parse_url($rawToken);
            if (!empty($parts['query'])) {
                parse_str($parts['query'], $qs);
                if (!empty($qs['token'])) {
                    $rawToken = trim((string) $qs['token']);
                }
            }
        }

        if ($rawToken === '') {
            $this->respondPresensi(false, 'QR Code atau token agenda tidak boleh kosong.', 422);
        }

        try {
            $payload = Database::transaction(function () use ($uid, $rawToken, $requestedPid) {
                $agenda = Database::fetchOne(
                    "SELECT a.*, k.nama_kegiatan
                     FROM agenda a
                     JOIN kegiatan k ON k.id = a.kegiatan_id
                     WHERE a.qr_token = ?",
                    [$rawToken]
                );
                if (!$agenda) {
                    throw new \RuntimeException('QR Code Agenda tidak dikenali. Pastikan Anda memindai QR Code sesi agenda yang resmi.');
                }
                if (($agenda['status'] ?? '') === 'batal') {
                    throw new \RuntimeException("Sesi agenda '{$agenda['nama_agenda']}' berstatus dibatalkan.");
                }

                $now = time();
                if (!empty($agenda['batas_presensi_mulai']) && $now < strtotime($agenda['batas_presensi_mulai'])) {
                    throw new \RuntimeException('Presensi mandiri belum dibuka (dibuka pada ' . format_tanggal($agenda['batas_presensi_mulai'], true) . ').');
                }
                if (!empty($agenda['batas_presensi_selesai']) && $now > strtotime($agenda['batas_presensi_selesai'])) {
                    throw new \RuntimeException('Waktu presensi QR agenda ini sudah berakhir.');
                }

                $kegiatanId = (int) $agenda['kegiatan_id'];
                $agendaId = (int) $agenda['id'];

                $sqlPeserta = "SELECT p.*, kp.wajib_verifikasi_sebelum_setujui
                               FROM peserta p
                               LEFT JOIN kegiatan_pengaturan kp ON kp.kegiatan_id = p.kegiatan_id
                               WHERE p.user_id = ? AND p.kegiatan_id = ? AND p.status_pendaftaran NOT IN ('ditolak','batal')";
                $params = [$uid, $kegiatanId];
                if ($requestedPid > 0) {
                    $sqlPeserta .= " AND p.id = ?";
                    $params[] = $requestedPid;
                }
                $sqlPeserta .= " ORDER BY p.id DESC LIMIT 1 FOR UPDATE";

                $p = Database::fetchOne($sqlPeserta, $params);
                if (!$p) {
                    throw new \RuntimeException("Anda tidak terdaftar aktif pada kegiatan '{$agenda['nama_kegiatan']}'.");
                }
                if (($p['status_verifikasi_dokumen'] ?? '') !== 'terverifikasi') {
                    throw new \RuntimeException("Presensi ditolak: dokumen Anda belum terverifikasi (status: {$p['status_verifikasi_dokumen']}).");
                }
                if ((int) ($p['wajib_verifikasi_sebelum_setujui'] ?? 1) === 1 && $p['status_pendaftaran'] !== 'disetujui') {
                    throw new \RuntimeException('Presensi ditolak: status kepesertaan Anda belum disetujui panitia.');
                }

                $ru = Database::fetchOne(
                    "SELECT status_checkin FROM registrasi_ulang WHERE kegiatan_id = ? AND peserta_id = ? FOR UPDATE",
                    [$kegiatanId, (int) $p['id']]
                );
                if (!$ru || $ru['status_checkin'] !== 'sudah_hadir') {
                    throw new \RuntimeException('Presensi ditolak: Anda belum melakukan Registrasi Ulang / Check-In kedatangan di meja panitia.');
                }

                $existing = Database::fetchOne(
                    "SELECT id, status_presensi, waktu_presensi FROM presensi WHERE kegiatan_id = ? AND agenda_id = ? AND peserta_id = ? FOR UPDATE",
                    [$kegiatanId, $agendaId, (int) $p['id']]
                );
                if ($existing) {
                    throw new \RuntimeException("Anda sudah tercatat '{$existing['status_presensi']}' pada sesi '{$agenda['nama_agenda']}' (" . format_tanggal($existing['waktu_presensi'], true) . ').');
                }

                $ket = 'Presensi Mandiri (Scan QR Agenda)';
                Database::execute(
                    "INSERT INTO presensi (kegiatan_id, agenda_id, peserta_id, status_presensi, metode, waktu_presensi, petugas_id, keterangan)
                     VALUES (?, ?, ?, 'hadir', 'qr', NOW(), NULL, ?)",
                    [$kegiatanId, $agendaId, (int) $p['id'], $ket]
                );
                $presId = Database::lastInsertId();

                Database::execute(
                    "INSERT INTO presensi_log (presensi_id, kegiatan_id, agenda_id, peserta_id, metode, status_lama, status_baru, alasan, petugas_id)
                     VALUES (?, ?, ?, ?, 'qr', NULL, 'hadir', ?, NULL)",
                    [$presId, $kegiatanId, $agendaId, (int) $p['id'], $ket]
                );

                AuditLogger::log(
                    'presensi',
                    'self_checkin',
                    'presensi',
                    $presId,
                    null,
                    ['agenda_id' => $agendaId, 'nama_agenda' => $agenda['nama_agenda'], 'status' => 'hadir', 'metode' => 'qr'],
                    'Presensi mandiri peserta via scan QR agenda',
                    $kegiatanId
                );

                return [
                    'message' => "Presensi mandiri berhasil! Kehadiran Anda pada sesi '{$agenda['nama_agenda']}' telah tercatat.",
                    'agenda' => [
                        'id' => $agendaId,
                        'nama_agenda' => $agenda['nama_agenda'],
                        'tanggal' => format_tanggal($agenda['tanggal']),
                        'waktu' => substr((string) $agenda['jam_mulai'], 0, 5) . ' - ' . substr((string) $agenda['jam_selesai'], 0, 5),
                        'ruang' => $agenda['ruang'] ?: $agenda['lokasi'] ?: '-',
                    ],
                ];
            });

            $this->respondPresensi(true, $payload['message'], 200, $payload['agenda']);
        } catch (\Throwable $e) {
            $this->respondPresensi(false, $e->getMessage(), 422);
        }
    }

    private function respondPresensi(bool $ok, string $message, int $code, ?array $agenda = null): never
    {
        if (is_ajax()) {
            $this->json(['success' => $ok, 'message' => $message, 'agenda' => $agenda], $ok ? 200 : $code);
        }
        redirect('/portal/presensi', [$ok ? 'success' : 'error' => $message]);
    }

    public function materi(): void
    {
        $this->authorize('portal.peserta');
        $pesertas = Database::fetchAll("SELECT id, kegiatan_id, kategori_peserta_id FROM peserta WHERE user_id = ?", [Auth::id()]);
        $materis = [];
        foreach ($pesertas as $ps) {
            $rows = Database::fetchAll(
                "SELECT mk.*, mkat.nama AS kategori_nama, k.nama_kegiatan, mf.versi, fs.uuid AS file_uuid, fs.original_name, fs.mime_type
                 FROM materi_kegiatan mk
                 JOIN kegiatan k ON k.id = mk.kegiatan_id
                 LEFT JOIN materi_kategori mkat ON mkat.id = mk.materi_kategori_id
                 LEFT JOIN materi_file mf ON mf.materi_id = mk.id AND mf.is_current = 1
                 LEFT JOIN file_storage fs ON fs.id = mf.file_id
                 WHERE mk.kegiatan_id = ? AND mk.status_publikasi = 'terbit'
                   AND (
                     mk.mode_akses = 'semua_peserta'
                     OR (mk.mode_akses = 'kategori_tertentu' AND EXISTS (SELECT 1 FROM materi_akses ma WHERE ma.materi_id = mk.id AND ma.tipe_akses='kategori_peserta' AND ma.target_id = ?))
                     OR (mk.mode_akses = 'peserta_tertentu' AND EXISTS (SELECT 1 FROM materi_akses ma WHERE ma.materi_id = mk.id AND ma.tipe_akses='peserta' AND ma.target_id = ?))
                   )
                 ORDER BY mk.created_at DESC",
                [$ps['kegiatan_id'], $ps['kategori_peserta_id'], $ps['id']]
            );
            $materis = array_merge($materis, $rows);
        }
        $this->render('peserta/materi', ['pageTitle' => 'Materi Kegiatan', 'materis' => $materis], 'portal');
    }

    public function sertifikat(): void
    {
        $this->authorize('portal.peserta');
        $certs = Database::fetchAll(
            "SELECT s.*, k.nama_kegiatan, k.tanggal_mulai, k.tanggal_selesai
             FROM sertifikat s
             JOIN peserta p ON p.id = s.peserta_id
             JOIN kegiatan k ON k.id = s.kegiatan_id
             WHERE p.user_id = ? AND s.status = 'aktif'
             ORDER BY s.tanggal_terbit DESC",
            [Auth::id()]
        );
        $this->render('peserta/sertifikat', ['pageTitle' => 'Sertifikat Saya', 'certs' => $certs], 'portal');
    }
}
