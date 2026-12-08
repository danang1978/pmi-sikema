<?php
declare(strict_types=1);

namespace App\Modules\Kegiatan;

use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Validator;
use App\Services\DataTableService;
use App\Services\FileStorageService;

class KegiatanController extends Controller
{
    public const STATUS_LIST = [
        'draft' => 'Draft',
        'persiapan' => 'Persiapan',
        'pendaftaran_dibuka' => 'Pendaftaran Dibuka',
        'pendaftaran_ditutup' => 'Pendaftaran Ditutup',
        'berlangsung' => 'Berlangsung',
        'selesai' => 'Selesai',
        'diarsipkan' => 'Diarsipkan',
    ];

    public function index(): void
    {
        $this->authorize('kegiatan.view');
        $this->render('admin/kegiatan/index', [
            'pageTitle' => 'Manajemen Kegiatan (Multi-Event)',
            'breadcrumbs' => [['label' => 'Kegiatan']],
            'statusList' => self::STATUS_LIST,
        ]);
    }

    public function datatables(): void
    {
        $this->authorize('kegiatan.view');
        $where = ['1=1'];
        $params = [];
        $search = trim((string) ($_GET['search']['value'] ?? ''));
        if ($search !== '') {
            $where[] = "(k.kode_kegiatan LIKE ? OR k.nama_kegiatan LIKE ? OR k.jenis_kegiatan LIKE ? OR k.lokasi LIKE ?)";
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }

        $fromWhere = "FROM kegiatan k WHERE " . implode(' AND ', $where);
        $res = DataTableService::paginate(
            "SELECT COUNT(*) FROM kegiatan",
            [],
            $fromWhere,
            $params,
            "k.id, k.kode_kegiatan, k.slug, k.nama_kegiatan, k.jenis_kegiatan, k.tanggal_mulai, k.tanggal_selesai,
             k.lokasi, k.kuota_peserta, k.status,
             (SELECT COUNT(*) FROM peserta p WHERE p.kegiatan_id = k.id AND p.status_pendaftaran != 'batal') AS total_peserta",
            [
                0 => 'k.nama_kegiatan',
                1 => 'k.tanggal_mulai',
                2 => 'k.kuota_peserta',
                3 => 'k.status',
            ],
            'k.tanggal_mulai DESC, k.id DESC',
            $_GET
        );
        $this->json($res);
    }

    public function create(): void
    {
        $this->authorize('kegiatan.create');
        $this->render('admin/kegiatan/form', [
            'pageTitle' => 'Buat Kegiatan Baru',
            'breadcrumbs' => [['label' => 'Kegiatan', 'url' => '/kegiatan'], ['label' => 'Buat Baru']],
            'kegiatan' => null,
            'pengaturan' => [],
            'statusList' => self::STATUS_LIST,
        ]);
    }

    public function store(): void
    {
        $this->authorize('kegiatan.create');
        $v = new Validator();
        if (!$v->validate($_POST, [
            'kode_kegiatan' => 'required|max:40',
            'nama_kegiatan' => 'required|max:220',
            'jenis_kegiatan' => 'required|max:100',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date',
            'lokasi' => 'required|max:200',
        ])) {
            set_old_input($_POST);
            redirect('/kegiatan/create', ['error' => $v->firstError()]);
        }

        $kode = strtoupper(trim((string) $_POST['kode_kegiatan']));
        if (Database::fetchOne("SELECT id FROM kegiatan WHERE kode_kegiatan = ?", [$kode])) {
            set_old_input($_POST);
            redirect('/kegiatan/create', ['error' => "Kode kegiatan '{$kode}' sudah digunakan. Gunakan kode yang berbeda."]);
        }

        $slug = mb_substr(slugify(trim((string) ($_POST['slug'] ?: $_POST['nama_kegiatan']))), 0, 105);
        if ($slug === '') {
            $slug = 'kegiatan-' . date('YmdHis');
        }
        if (Database::fetchOne("SELECT id FROM kegiatan WHERE slug = ?", [$slug])) {
            $slug .= '-' . date('Y') . '-' . random_int(10, 99);
        }

        try {
            $logoPath = $this->uploadPublicImage('logo_file', 'kegiatan');
            $bannerPath = $this->uploadPublicImage('banner_file', 'kegiatan');
            $fotoLokasiPath = $this->uploadPublicImage('foto_lokasi_file', 'kegiatan');
        } catch (\Throwable $e) {
            set_old_input($_POST);
            redirect('/kegiatan/create', ['error' => 'Gagal mengunggah gambar kegiatan: ' . $e->getMessage()]);
        }

        $lat = $this->parseCoord($_POST['latitude'] ?? null, 90.0);
        $lng = $this->parseCoord($_POST['longitude'] ?? null, 180.0);

        try {
            $kegId = Database::transaction(function () use ($kode, $slug, $logoPath, $bannerPath, $fotoLokasiPath, $lat, $lng) {
                Database::execute(
                    "INSERT INTO kegiatan (
                        kode_kegiatan, slug, nama_kegiatan, jenis_kegiatan, deskripsi, penyelenggara,
                        logo_path, banner_path, foto_lokasi_path, tanggal_mulai, tanggal_selesai, lokasi, alamat,
                        latitude, longitude, map_url,
                        kuota_peserta, pendaftaran_mulai, pendaftaran_selesai, status,
                        kontak_panitia, kontak_panitia_wa, kontak_panitia_email,
                        tata_tertib, info_hotel, created_by
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $kode,
                        $slug,
                        trim($_POST['nama_kegiatan']),
                        trim($_POST['jenis_kegiatan']),
                        trim((string) ($_POST['deskripsi'] ?? '')),
                        trim((string) ($_POST['penyelenggara'] ?? 'PMI Provinsi Jawa Tengah')),
                        $logoPath,
                        $bannerPath,
                        $fotoLokasiPath,
                        $_POST['tanggal_mulai'],
                        $_POST['tanggal_selesai'],
                        trim($_POST['lokasi']),
                        trim((string) ($_POST['alamat'] ?? '')),
                        $lat,
                        $lng,
                        trim((string) ($_POST['map_url'] ?? '')) ?: null,
                        max(0, (int) ($_POST['kuota_peserta'] ?? 0)),
                        !empty($_POST['pendaftaran_mulai']) ? str_replace('T', ' ', $_POST['pendaftaran_mulai']) : null,
                        !empty($_POST['pendaftaran_selesai']) ? str_replace('T', ' ', $_POST['pendaftaran_selesai']) : null,
                        $_POST['status'] ?? 'draft',
                        trim((string) ($_POST['kontak_panitia'] ?? '')),
                        trim((string) ($_POST['kontak_panitia_wa'] ?? '')) ?: null,
                        trim((string) ($_POST['kontak_panitia_email'] ?? '')) ?: null,
                        trim((string) ($_POST['tata_tertib'] ?? '')),
                        trim((string) ($_POST['info_hotel'] ?? '')),
                        Auth::id(),
                    ]
                );
                $id = Database::lastInsertId();
                $this->savePengaturan($id, $_POST);
                AuditLogger::log('kegiatan', 'create', 'kegiatan', $id, null, ['nama_kegiatan' => $_POST['nama_kegiatan']], 'Membuat kegiatan baru', $id);
                return $id;
            });
        } catch (\Throwable $e) {
            set_old_input($_POST);
            redirect('/kegiatan/create', ['error' => 'Gagal menyimpan kegiatan: ' . $e->getMessage()]);
        }

        $_SESSION['active_kegiatan_id'] = $kegId;
        redirect('/kegiatan', ['success' => 'Kegiatan baru berhasil dibuat.']);
    }

    public function edit(string $id): void
    {
        $this->authorize('kegiatan.edit');
        $keg = Database::fetchOne("SELECT * FROM kegiatan WHERE id = ?", [(int) $id]);
        if (!$keg) {
            redirect('/kegiatan', ['error' => 'Kegiatan tidak ditemukan.']);
        }
        $pengaturan = Database::fetchOne("SELECT * FROM kegiatan_pengaturan WHERE kegiatan_id = ?", [(int) $id]) ?: [];

        $this->render('admin/kegiatan/form', [
            'pageTitle' => 'Ubah Kegiatan: ' . $keg['nama_kegiatan'],
            'breadcrumbs' => [['label' => 'Kegiatan', 'url' => '/kegiatan'], ['label' => 'Ubah']],
            'kegiatan' => $keg,
            'pengaturan' => $pengaturan,
            'statusList' => self::STATUS_LIST,
        ]);
    }

    public function update(string $id): void
    {
        $this->authorize('kegiatan.edit');
        $kegId = (int) $id;
        $old = Database::fetchOne("SELECT * FROM kegiatan WHERE id = ?", [$kegId]);
        if (!$old) {
            redirect('/kegiatan', ['error' => 'Kegiatan tidak ditemukan.']);
        }

        $kode = strtoupper(trim((string) $_POST['kode_kegiatan']));
        if (Database::fetchOne("SELECT id FROM kegiatan WHERE kode_kegiatan = ? AND id != ?", [$kode, $kegId])) {
            redirect('/kegiatan/' . $kegId . '/edit', ['error' => "Kode kegiatan '{$kode}' sudah digunakan oleh kegiatan lain."]);
        }

        try {
            $logoPath = $this->uploadPublicImage('logo_file', 'kegiatan') ?: $old['logo_path'];
            $bannerPath = $this->uploadPublicImage('banner_file', 'kegiatan') ?: $old['banner_path'];
            $fotoLokasiPath = $this->uploadPublicImage('foto_lokasi_file', 'kegiatan') ?: ($old['foto_lokasi_path'] ?? null);
        } catch (\Throwable $e) {
            redirect('/kegiatan/' . $kegId . '/edit', ['error' => 'Gagal mengunggah gambar kegiatan: ' . $e->getMessage()]);
        }

        $slug = mb_substr(slugify(trim((string) ($_POST['slug'] ?: $old['slug']))), 0, 105) ?: $old['slug'];
        if (Database::fetchOne("SELECT id FROM kegiatan WHERE slug = ? AND id != ?", [$slug, $kegId])) {
            $slug .= '-' . $kegId;
        }
        $lat = $this->parseCoord($_POST['latitude'] ?? null, 90.0);
        $lng = $this->parseCoord($_POST['longitude'] ?? null, 180.0);

        try {
            Database::transaction(function () use ($kegId, $old, $kode, $slug, $logoPath, $bannerPath, $fotoLokasiPath, $lat, $lng) {
                Database::execute(
                    "UPDATE kegiatan SET
                        kode_kegiatan = ?, slug = ?, nama_kegiatan = ?, jenis_kegiatan = ?, deskripsi = ?,
                        penyelenggara = ?, logo_path = ?, banner_path = ?, foto_lokasi_path = ?, tanggal_mulai = ?, tanggal_selesai = ?,
                        lokasi = ?, alamat = ?, latitude = ?, longitude = ?, map_url = ?, kuota_peserta = ?, pendaftaran_mulai = ?, pendaftaran_selesai = ?,
                        status = ?, kontak_panitia = ?, kontak_panitia_wa = ?, kontak_panitia_email = ?, tata_tertib = ?, info_hotel = ?
                     WHERE id = ?",
                    [
                        $kode,
                        $slug,
                        trim($_POST['nama_kegiatan']),
                        trim($_POST['jenis_kegiatan']),
                        trim((string) ($_POST['deskripsi'] ?? '')),
                        trim((string) ($_POST['penyelenggara'] ?? 'PMI Provinsi Jawa Tengah')),
                        $logoPath,
                        $bannerPath,
                        $fotoLokasiPath,
                        $_POST['tanggal_mulai'],
                        $_POST['tanggal_selesai'],
                        trim($_POST['lokasi']),
                        trim((string) ($_POST['alamat'] ?? '')),
                        $lat,
                        $lng,
                        trim((string) ($_POST['map_url'] ?? '')) ?: null,
                        max(0, (int) ($_POST['kuota_peserta'] ?? 0)),
                        !empty($_POST['pendaftaran_mulai']) ? str_replace('T', ' ', $_POST['pendaftaran_mulai']) : null,
                        !empty($_POST['pendaftaran_selesai']) ? str_replace('T', ' ', $_POST['pendaftaran_selesai']) : null,
                        $_POST['status'] ?? $old['status'],
                        trim((string) ($_POST['kontak_panitia'] ?? '')),
                        trim((string) ($_POST['kontak_panitia_wa'] ?? '')) ?: null,
                        trim((string) ($_POST['kontak_panitia_email'] ?? '')) ?: null,
                        trim((string) ($_POST['tata_tertib'] ?? '')),
                        trim((string) ($_POST['info_hotel'] ?? '')),
                        $kegId,
                    ]
                );
                $this->savePengaturan($kegId, $_POST);
                AuditLogger::log('kegiatan', 'update', 'kegiatan', $kegId, $old, ['nama_kegiatan' => $_POST['nama_kegiatan'], 'status' => $_POST['status'] ?? $old['status']], 'Memperbarui kegiatan', $kegId);
            });
        } catch (\Throwable $e) {
            redirect('/kegiatan/' . $kegId . '/edit', ['error' => 'Gagal memperbarui kegiatan: ' . $e->getMessage()]);
        }

        redirect('/kegiatan/' . $kegId . '/edit', ['success' => 'Data & pengaturan kegiatan berhasil diperbarui.']);
    }

    public function updateStatus(string $id): void
    {
        $this->authorize('kegiatan.edit');
        $kegId = (int) $id;
        $status = (string) ($_POST['status'] ?? '');
        if (!array_key_exists($status, self::STATUS_LIST)) {
            redirect('/kegiatan', ['error' => 'Status kegiatan tidak valid.']);
        }
        $old = Database::fetchOne("SELECT status FROM kegiatan WHERE id = ?", [$kegId]);
        Database::execute("UPDATE kegiatan SET status = ? WHERE id = ?", [$status, $kegId]);
        if ($status === 'diarsipkan' && (int) ($_SESSION['active_kegiatan_id'] ?? 0) === $kegId) {
            unset($_SESSION['active_kegiatan_id']);
        }
        AuditLogger::log('kegiatan', 'change_status', 'kegiatan', $kegId, $old, ['status' => $status], 'Mengubah status kegiatan', $kegId);
        redirect('/kegiatan', ['success' => 'Status kegiatan diubah menjadi ' . self::STATUS_LIST[$status] . '.']);
    }

    public function delete(string $id): void
    {
        $this->authorize('kegiatan.delete');
        $kegId = (int) $id;
        $old = Database::fetchOne("SELECT * FROM kegiatan WHERE id = ?", [$kegId]);
        if ($old) {
            Database::execute("DELETE FROM kegiatan WHERE id = ?", [$kegId]);
            AuditLogger::log('kegiatan', 'delete', 'kegiatan', $kegId, $old, null, 'Menghapus kegiatan');
        }
        redirect('/kegiatan', ['success' => 'Kegiatan berhasil dihapus.']);
    }

    private function savePengaturan(int $kegiatanId, array $post): void
    {
        $exists = Database::fetchOne("SELECT id FROM kegiatan_pengaturan WHERE kegiatan_id = ?", [$kegiatanId]);
        $data = [
            isset($post['izin_daftar_mandiri']) ? 1 : 0,
            isset($post['izin_daftar_kolektif']) ? 1 : 0,
            !empty($post['batas_ubah_data']) ? str_replace('T', ' ', $post['batas_ubah_data']) : null,
            isset($post['foto_wajib']) ? 1 : 0,
            isset($post['surat_tugas_wajib']) ? 1 : 0,
            isset($post['wajib_verifikasi_sebelum_setujui']) ? 1 : 0,
            isset($post['wajib_nik']) ? 1 : 0,
            isset($post['wajib_tgl_lahir']) ? 1 : 0,
            isset($post['wajib_alamat']) ? 1 : 0,
            isset($post['aktifkan_akomodasi']) ? 1 : 0,
            isset($post['aktifkan_paket_meeting']) ? 1 : 0,
            isset($post['aktifkan_idcard']) ? 1 : 0,
            isset($post['aktifkan_materi']) ? 1 : 0,
            isset($post['aktifkan_sertifikat']) ? 1 : 0,
            in_array($post['aturan_gender_kamar'] ?? 'pisah', ['pisah', 'bebas'], true) ? $post['aturan_gender_kamar'] : 'pisah',
            isset($post['akses_peserta_portal']) ? 1 : 0,
        ];

        if ($exists) {
            $data[] = $kegiatanId;
            Database::execute(
                "UPDATE kegiatan_pengaturan SET
                    izin_daftar_mandiri=?, izin_daftar_kolektif=?, batas_ubah_data=?, foto_wajib=?,
                    surat_tugas_wajib=?, wajib_verifikasi_sebelum_setujui=?, wajib_nik=?, wajib_tgl_lahir=?,
                    wajib_alamat=?, aktifkan_akomodasi=?, aktifkan_paket_meeting=?, aktifkan_idcard=?,
                    aktifkan_materi=?, aktifkan_sertifikat=?, aturan_gender_kamar=?, akses_peserta_portal=?
                 WHERE kegiatan_id = ?",
                $data
            );
        } else {
            array_unshift($data, $kegiatanId);
            Database::execute(
                "INSERT INTO kegiatan_pengaturan (
                    kegiatan_id, izin_daftar_mandiri, izin_daftar_kolektif, batas_ubah_data, foto_wajib,
                    surat_tugas_wajib, wajib_verifikasi_sebelum_setujui, wajib_nik, wajib_tgl_lahir,
                    wajib_alamat, aktifkan_akomodasi, aktifkan_paket_meeting, aktifkan_idcard,
                    aktifkan_materi, aktifkan_sertifikat, aturan_gender_kamar, akses_peserta_portal
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                $data
            );
        }
    }

    private function parseCoord(mixed $raw, float $maxAbs): ?float
    {
        $s = str_replace(',', '.', trim((string) $raw));
        if ($s === '' || !is_numeric($s)) {
            return null;
        }
        $val = (float) $s;
        if (abs($val) > $maxAbs) {
            return null;
        }
        return round($val, 7);
    }

    private function uploadPublicImage(string $field, string $subdir): ?string
    {
        if (!isset($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $stored = FileStorageService::store(
            $_FILES[$field],
            $subdir,
            ['image/jpeg', 'image/png', 'image/webp'],
            ['jpg', 'jpeg', 'png', 'webp'],
            10,
            'public'
        );
        return $stored['stored_path'];
    }
}
