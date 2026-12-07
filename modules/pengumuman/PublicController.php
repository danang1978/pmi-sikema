<?php
declare(strict_types=1);

namespace App\Modules\Pengumuman;

use App\Core\Captcha;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Validator;
use App\Services\QrCodeService;
use App\Services\RegistrationService;

class PublicController extends Controller
{
    public function home(): void
    {
        $events = Database::fetchAll(
            "SELECT k.*, kp.izin_daftar_mandiri,
                    (SELECT COUNT(*) FROM peserta p WHERE p.kegiatan_id = k.id AND p.status_pendaftaran NOT IN ('ditolak','batal')) AS total_peserta
             FROM kegiatan k
             LEFT JOIN kegiatan_pengaturan kp ON kp.kegiatan_id = k.id
             WHERE k.status != 'diarsipkan'
             ORDER BY FIELD(k.status, 'pendaftaran_dibuka','berlangsung','persiapan','pendaftaran_ditutup','selesai','draft'), k.tanggal_mulai DESC"
        );

        $carouselEvents = array_slice($events, 0, 5);
        $featuredEvent = $events[0] ?? null;

        $agendas = Database::fetchAll(
            "SELECT a.*, k.nama_kegiatan, k.slug AS kegiatan_slug, k.foto_lokasi_path AS kegiatan_foto_lokasi, k.banner_path AS kegiatan_banner,
                    mja.kode AS jenis_kode, mja.nama AS jenis_nama,
                    GROUP_CONCAT(mn.nama_lengkap SEPARATOR ', ') AS narasumber_list
             FROM agenda a
             JOIN kegiatan k ON k.id = a.kegiatan_id
             LEFT JOIN master_jenis_agenda mja ON mja.id = a.jenis_agenda_id
             LEFT JOIN agenda_narasumber an ON an.agenda_id = a.id
             LEFT JOIN master_narasumber mn ON mn.id = an.narasumber_id
             WHERE k.status != 'diarsipkan'
             GROUP BY a.id
             ORDER BY a.tanggal ASC, a.urutan ASC, a.jam_mulai ASC
             LIMIT 12"
        );

        $publicMateri = Database::fetchAll(
            "SELECT mk.*, k.nama_kegiatan, k.slug AS kegiatan_slug, mkat.nama AS kategori_nama,
                    mf.versi, fs.uuid AS file_uuid, fs.original_name, fs.extension, fs.size_bytes
             FROM materi_kegiatan mk
             JOIN kegiatan k ON k.id = mk.kegiatan_id
             LEFT JOIN materi_kategori mkat ON mkat.id = mk.materi_kategori_id
             LEFT JOIN materi_file mf ON mf.materi_id = mk.id AND mf.is_current = 1
             LEFT JOIN file_storage fs ON fs.id = mf.file_id
             WHERE k.status != 'diarsipkan' AND mk.status_publikasi = 'terbit' AND mk.mode_akses = 'publik'
             ORDER BY mk.created_at DESC
             LIMIT 10"
        );

        $pmiStats = $featuredEvent ? $this->fetchPmiStats((int) $featuredEvent['id']) : ['totals' => [], 'by_pmi' => []];

        $this->render('public/home', [
            'pageTitle' => 'Portal Kegiatan PMI Provinsi Jawa Tengah',
            'events' => $events,
            'carouselEvents' => $carouselEvents,
            'featuredEvent' => $featuredEvent,
            'agendas' => $agendas,
            'publicMateri' => $publicMateri,
            'pmiStats' => $pmiStats,
        ], 'public');
    }

    public function eventDetail(string $slug): void
    {
        $keg = Database::fetchOne(
            "SELECT k.*, kp.*
             FROM kegiatan k
             LEFT JOIN kegiatan_pengaturan kp ON kp.kegiatan_id = k.id
             WHERE k.slug = ? AND k.status != 'diarsipkan'",
            [$slug]
        );
        if (!$keg) {
            http_response_code(404);
            require dirname(__DIR__, 2) . '/views/errors/404.php';
            return;
        }

        $agenda = Database::fetchAll(
            "SELECT a.*, mja.kode AS jenis_kode, mja.nama AS jenis_nama,
                    ? AS kegiatan_foto_lokasi, ? AS kegiatan_banner,
                    GROUP_CONCAT(mn.nama_lengkap SEPARATOR ', ') AS narasumber_list
             FROM agenda a
             LEFT JOIN master_jenis_agenda mja ON mja.id = a.jenis_agenda_id
             LEFT JOIN agenda_narasumber an ON an.agenda_id = a.id
             LEFT JOIN master_narasumber mn ON mn.id = an.narasumber_id
             WHERE a.kegiatan_id = ?
             GROUP BY a.id
             ORDER BY a.tanggal ASC, a.urutan ASC, a.jam_mulai ASC",
            [$keg['foto_lokasi_path'] ?? null, $keg['banner_path'] ?? null, $keg['id']]
        );
        $materi = Database::fetchAll(
            "SELECT mk.*, mkat.nama AS kategori_nama, mf.versi, fs.uuid AS file_uuid, fs.original_name, fs.extension, fs.size_bytes
             FROM materi_kegiatan mk
             LEFT JOIN materi_kategori mkat ON mkat.id = mk.materi_kategori_id
             LEFT JOIN materi_file mf ON mf.materi_id = mk.id AND mf.is_current = 1
             LEFT JOIN file_storage fs ON fs.id = mf.file_id
             WHERE mk.kegiatan_id = ? AND mk.status_publikasi = 'terbit'
             ORDER BY mk.mode_akses = 'publik' DESC, mk.created_at DESC",
            [$keg['id']]
        );
        $pengumuman = Database::fetchAll(
            "SELECT * FROM kegiatan_pengumuman
             WHERE kegiatan_id = ? AND is_published = 1 AND target_audiens IN ('semua','publik')
             ORDER BY is_pinned DESC, published_at DESC, id DESC",
            [$keg['id']]
        );
        $terdaftar = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM peserta WHERE kegiatan_id = ? AND status_pendaftaran NOT IN ('ditolak','batal')",
            [$keg['id']]
        );
        $pmiStats = $this->fetchPmiStats((int) $keg['id']);

        $this->render('public/event_detail', [
            'pageTitle' => $keg['nama_kegiatan'],
            'keg' => $keg,
            'agenda' => $agenda,
            'materi' => $materi,
            'pengumuman' => $pengumuman,
            'terdaftar' => $terdaftar,
            'pmiStats' => $pmiStats,
        ], 'public');
    }

    private function fetchPmiStats(int $kegiatanId): array
    {
        $byPmi = Database::fetchAll(
            "SELECT pk.id, pk.nama, pk.tipe,
                    COUNT(p.id) AS total,
                    SUM(CASE WHEN UPPER(COALESCE(mk.kode, '')) = 'PANITIA' OR LOWER(COALESCE(mk.nama, '')) LIKE '%panitia%' THEN 1 ELSE 0 END) AS total_panitia,
                    SUM(CASE WHEN UPPER(COALESCE(mk.kode, '')) = 'PESERTA' OR mk.id IS NULL THEN 1 ELSE 0 END) AS total_peserta,
                    SUM(CASE WHEN mk.id IS NOT NULL AND UPPER(COALESCE(mk.kode, '')) NOT IN ('PESERTA', 'PANITIA') AND LOWER(COALESCE(mk.nama, '')) NOT LIKE '%panitia%' THEN 1 ELSE 0 END) AS total_lainnya
             FROM peserta p
             JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
             LEFT JOIN master_kategori_peserta mk ON mk.id = p.kategori_peserta_id
             WHERE p.kegiatan_id = ? AND p.status_pendaftaran NOT IN ('ditolak', 'batal')
             GROUP BY pk.id, pk.nama, pk.tipe
             ORDER BY total DESC, pk.nama ASC",
            [$kegiatanId]
        );
        $totals = ['total_pmi' => count($byPmi), 'total_semua' => 0, 'total_peserta' => 0, 'total_panitia' => 0, 'total_lainnya' => 0];
        foreach ($byPmi as $row) {
            $totals['total_semua'] += (int) $row['total'];
            $totals['total_peserta'] += (int) $row['total_peserta'];
            $totals['total_panitia'] += (int) $row['total_panitia'];
            $totals['total_lainnya'] += (int) $row['total_lainnya'];
        }
        return ['totals' => $totals, 'by_pmi' => $byPmi];
    }

    public function showRegister(string $slug): void
    {
        $keg = Database::fetchOne(
            "SELECT k.*, kp.*
             FROM kegiatan k
             LEFT JOIN kegiatan_pengaturan kp ON kp.kegiatan_id = k.id
             WHERE k.slug = ?",
            [$slug]
        );
        if (!$keg) {
            http_response_code(404);
            require dirname(__DIR__, 2) . '/views/errors/404.php';
            return;
        }

        if ($keg['status'] !== 'pendaftaran_dibuka' || (int) ($keg['izin_daftar_mandiri'] ?? 1) !== 1) {
            redirect('/event/' . $slug, ['error' => 'Pendaftaran mandiri untuk kegiatan ini sedang tidak dibuka.']);
        }

        $pmiList = Database::fetchAll("SELECT id, nama FROM pmi_kabupaten WHERE is_active = 1 ORDER BY tipe='provinsi' DESC, nama ASC");
        $jabatanList = Database::fetchAll("SELECT id, nama FROM master_jabatan WHERE is_active = 1 ORDER BY nama ASC");
        $kategoriList = Database::fetchAll("SELECT id, nama FROM master_kategori_peserta WHERE is_active = 1 AND kode IN ('PESERTA','PENINJAU')");
        $jenisList = Database::fetchAll("SELECT id, nama FROM master_jenis_peserta WHERE is_active = 1");
        $kaosList = Database::fetchAll("SELECT id, kode, nama FROM master_ukuran_kaos WHERE is_active = 1 ORDER BY urutan ASC");

        $this->render('public/register', [
            'pageTitle' => 'Pendaftaran Mandiri — ' . $keg['nama_kegiatan'],
            'keg' => $keg,
            'pmiList' => $pmiList,
            'jabatanList' => $jabatanList,
            'kategoriList' => $kategoriList,
            'jenisList' => $jenisList,
            'kaosList' => $kaosList,
        ], 'public');
    }

    public function storeRegister(string $slug): void
    {
        $keg = Database::fetchOne(
            "SELECT k.*, kp.*
             FROM kegiatan k
             LEFT JOIN kegiatan_pengaturan kp ON kp.kegiatan_id = k.id
             WHERE k.slug = ?",
            [$slug]
        );
        if (!$keg || $keg['status'] !== 'pendaftaran_dibuka' || (int) ($keg['izin_daftar_mandiri'] ?? 1) !== 1) {
            redirect('/event/' . $slug, ['error' => 'Pendaftaran mandiri untuk kegiatan ini ditutup.']);
        }

        if (!Captcha::verify((string) ($_POST['captcha_code'] ?? ''), 'register', $_POST['website_hp'] ?? null)) {
            set_old_input($_POST);
            redirect('/event/' . $slug . '/daftar', ['error' => 'Verifikasi keamanan (CAPTCHA) tidak cocok atau sudah kedaluwarsa. Silakan masukkan kode baru.']);
        }

        $v = new Validator();
        $rules = [
            'nik' => 'required|min:6|max:32',
            'nama_lengkap' => 'required|max:160',
            'pmi_kabupaten_id' => 'required|numeric',
            'jenis_kelamin' => 'required|in:L,P',
            'no_hp' => 'required|max:30',
        ];
        if (!empty($_POST['orang_id'])) {
            unset($rules['nik']);
        }
        if ((int) ($keg['wajib_tgl_lahir'] ?? 0) === 1 && empty($_POST['orang_id'])) {
            $rules['tanggal_lahir'] = 'required|date';
        }
        if (!$v->validate($_POST, $rules)) {
            set_old_input($_POST);
            redirect('/event/' . $slug . '/daftar', ['error' => $v->firstError()]);
        }

        try {
            $res = RegistrationService::registerParticipant(
                (int) $keg['id'],
                $_POST,
                'mandiri',
                null,
                $_FILES['foto_peserta'] ?? null,
                $_FILES['surat_tugas'] ?? null
            );

            $_SESSION['last_registration'] = $res;
            redirect('/event/' . $slug . '/bukti/' . $res['no_registrasi'], ['success' => 'Pendaftaran Anda berhasil dikirim!']);
        } catch (\Throwable $e) {
            set_old_input($_POST);
            redirect('/event/' . $slug . '/daftar', ['error' => $e->getMessage()]);
        }
    }

    public function registrationReceipt(string $slug, string $noRegistrasi): void
    {
        $p = Database::fetchOne(
            "SELECT p.*, o.nik, k.slug, k.kode_kegiatan, k.nama_kegiatan, k.tanggal_mulai, k.tanggal_selesai, k.lokasi,
                    pk.nama AS pmi_nama, mk.nama AS kategori_nama, uk.kode AS kaos_kode
             FROM peserta p
             JOIN orang o ON o.id = p.orang_id
             JOIN kegiatan k ON k.id = p.kegiatan_id
             LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
             LEFT JOIN master_kategori_peserta mk ON mk.id = p.kategori_peserta_id
             LEFT JOIN master_ukuran_kaos uk ON uk.id = p.ukuran_kaos_id
             WHERE k.slug = ? AND p.no_registrasi = ?",
            [$slug, $noRegistrasi]
        );
        if (!$p) {
            redirect('/cek-pendaftaran', ['error' => 'Bukti pendaftaran tidak ditemukan.']);
        }

        $this->render('public/receipt', [
            'pageTitle' => 'Bukti Pendaftaran ' . $p['no_registrasi'],
            'p' => $p,
            'qrDataUri' => QrCodeService::svgDataUri($p['qr_token'], 6),
        ], 'public');
    }

    public function checkRegistration(): void
    {
        $noReg = trim((string) ($_GET['no_registrasi'] ?? ''));
        $p = null;
        $lastVerif = null;
        if ($noReg !== '') {
            $p = Database::fetchOne(
                "SELECT p.*, o.nik, k.slug, k.nama_kegiatan, pk.nama AS pmi_nama, mk.nama AS kategori_nama
                 FROM peserta p
                 JOIN orang o ON o.id = p.orang_id
                 JOIN kegiatan k ON k.id = p.kegiatan_id
                 LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
                 LEFT JOIN master_kategori_peserta mk ON mk.id = p.kategori_peserta_id
                 WHERE p.no_registrasi = ? LIMIT 1",
                [$noReg]
            );
            if ($p) {
                $lastVerif = Database::fetchOne(
                    "SELECT * FROM verifikasi_dokumen WHERE peserta_id = ? ORDER BY created_at DESC, id DESC LIMIT 1",
                    [$p['id']]
                );
            }
        }
        $this->render('public/check_registration', [
            'pageTitle' => 'Cek Status & Bukti Pendaftaran',
            'noReg' => $noReg,
            'p' => $p,
            'lastVerif' => $lastVerif,
            'qrDataUri' => $p ? QrCodeService::svgDataUri($p['qr_token'], 5) : null,
        ], 'public');
    }

    public function captchaImage(): void
    {
        $ns = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($_GET['ns'] ?? 'default')) ?: 'default';
        $res = Captcha::generate($ns);
        header('Content-Type: image/svg+xml; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        echo $res['svg'];
        exit;
    }
}
