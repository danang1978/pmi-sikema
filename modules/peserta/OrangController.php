<?php
declare(strict_types=1);

namespace App\Modules\Peserta;

use App\Core\App;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Rbac;
use App\Core\Validator;
use App\Services\DataTableService;
use App\Services\FileStorageService;
use App\Services\OrangService;

class OrangController extends Controller
{
    public function index(): void
    {
        $this->authorize('orang.view');

        $isKabScoped = Rbac::isKabKotaScoped();
        $myKabId = Rbac::kabupatenId();

        $filters = [
            'q' => trim((string) ($_GET['q'] ?? '')),
            'nik' => trim((string) ($_GET['nik'] ?? '')),
            'nama_lengkap' => trim((string) ($_GET['nama_lengkap'] ?? '')),
            'pmi_kabupaten_id' => $isKabScoped ? $myKabId : ($_GET['pmi_kabupaten_id'] ?? ''),
            'jenis_kelamin' => $_GET['jenis_kelamin'] ?? '',
            'no_hp' => trim((string) ($_GET['no_hp'] ?? '')),
        ];

        $pmiList = Database::fetchAll("SELECT id, nama FROM pmi_kabupaten WHERE is_active = 1 ORDER BY tipe='provinsi' DESC, nama ASC");
        $jabatanList = Database::fetchAll("SELECT id, nama FROM master_jabatan WHERE is_active = 1 ORDER BY nama ASC");

        $this->render('admin/orang/index', [
            'pageTitle' => 'Database Induk Peserta (NIK)',
            'breadcrumbs' => [['label' => 'Database Induk Peserta']],
            'filters' => $filters,
            'pmiList' => $pmiList,
            'jabatanList' => $jabatanList,
            'isKabScoped' => $isKabScoped,
            'myKabId' => $myKabId,
        ]);
    }

    public function datatables(): void
    {
        $this->authorize('orang.view');

        $isKabScoped = Rbac::isKabKotaScoped();
        $myKabId = Rbac::kabupatenId();
        $canViewSensitive = Rbac::can('orang.view_full_phone');

        $baseWhere = ["o.status_data = 'aktif'"];
        $baseParams = [];
        if ($isKabScoped && $myKabId) {
            $baseWhere[] = "o.pmi_kabupaten_id = ?";
            $baseParams[] = $myKabId;
        }

        $where = $baseWhere;
        $params = $baseParams;

        $nik = trim((string) ($_GET['nik'] ?? ''));
        $nama = trim((string) ($_GET['nama_lengkap'] ?? ''));
        $pmiId = !$isKabScoped ? trim((string) ($_GET['pmi_kabupaten_id'] ?? '')) : '';
        $jk = trim((string) ($_GET['jenis_kelamin'] ?? ''));
        $search = trim((string) ($_GET['search']['value'] ?? ''));

        if ($nik !== '') {
            $where[] = "o.nik LIKE ?";
            $params[] = '%' . $nik . '%';
        }
        if ($nama !== '') {
            $where[] = "o.nama_lengkap LIKE ?";
            $params[] = '%' . $nama . '%';
        }
        if ($pmiId !== '' && is_numeric($pmiId)) {
            $where[] = "o.pmi_kabupaten_id = ?";
            $params[] = (int) $pmiId;
        }
        if (in_array($jk, ['L', 'P'], true)) {
            $where[] = "o.jenis_kelamin = ?";
            $params[] = $jk;
        }
        if ($search !== '') {
            $where[] = "(o.nik LIKE ? OR o.nama_lengkap LIKE ? OR o.no_hp LIKE ? OR o.jabatan_teks LIKE ? OR mj.nama LIKE ? OR pk.nama LIKE ?)";
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like, $like, $like);
        }

        $totalSql = "SELECT COUNT(*) FROM orang o WHERE " . implode(' AND ', $baseWhere);
        $fromWhere = "FROM orang o
                      LEFT JOIN pmi_kabupaten pk ON pk.id = o.pmi_kabupaten_id
                      LEFT JOIN master_jabatan mj ON mj.id = o.jabatan_id
                      LEFT JOIN file_storage fs ON fs.id = o.foto_file_id
                      WHERE " . implode(' AND ', $where);
        $filteredCountSql = ($search === '')
            ? "SELECT COUNT(*) FROM orang o WHERE " . implode(' AND ', $where)
            : "SELECT COUNT(*) {$fromWhere}";

        $res = DataTableService::paginate(
            $totalSql,
            $baseParams,
            $fromWhere,
            $params,
            "o.id, o.nik, o.nama_lengkap, o.jenis_kelamin, o.jabatan_teks, o.no_hp,
             pk.nama AS pmi_nama, mj.nama AS jabatan_nama, fs.uuid AS foto_uuid,
             (SELECT COUNT(*) FROM peserta ps WHERE ps.orang_id = o.id) AS total_kegiatan",
            [
                0 => 'o.nik',
                1 => 'o.nama_lengkap',
                2 => 'pk.nama',
                3 => 'o.jabatan_teks',
                4 => 'o.no_hp',
                5 => 'total_kegiatan',
            ],
            'o.id DESC',
            $_GET,
            $filteredCountSql
        );

        foreach ($res['data'] as &$row) {
            $row['nik_display'] = $canViewSensitive ? $row['nik'] : mask_nik((string) $row['nik']);
            $row['no_hp_display'] = $canViewSensitive ? ($row['no_hp'] ?? '-') : mask_phone((string) ($row['no_hp'] ?? ''));
            $row['foto_url'] = !empty($row['foto_uuid'])
                ? url('/file/orang-foto/' . $row['foto_uuid'])
                : url('/assets/images/default-avatar.svg');
            $row['jabatan_display'] = ($row['jabatan_teks'] ?? '') !== '' ? $row['jabatan_teks'] : ($row['jabatan_nama'] ?? '-');
        }

        $this->json($res);
    }

    public function store(): void
    {
        $this->authorize('orang.create');
        $v = new Validator();
        if (!$v->validate($_POST, [
            'nik' => 'required|min:6|max:32',
            'nama_lengkap' => 'required|max:160',
            'jenis_kelamin' => 'required|in:L,P',
        ])) {
            redirect('/orang', ['error' => $v->firstError()]);
        }

        $pmiKabId = Rbac::isKabKotaScoped() ? Rbac::kabupatenId() : (!empty($_POST['pmi_kabupaten_id']) ? (int) $_POST['pmi_kabupaten_id'] : null);

        // Cek potensi duplikasi kecuali sudah konfirmasi paksa buat baru
        if (empty($_POST['confirm_new'])) {
            $dups = OrangService::findPotentialDuplicates(
                $_POST['nama_lengkap'],
                $_POST['tanggal_lahir'] ?? null,
                $_POST['no_hp'] ?? null,
                $pmiKabId,
                $_POST['nik'] ?? null
            );
            if (!empty($dups)) {
                set_old_input($_POST);
                redirect('/orang', [
                    'error' => 'Ditemukan potensi data ganda (NIK: ' . $dups[0]['nik'] . ' - ' . $dups[0]['nama_lengkap'] . '). Periksa data yang sudah ada atau centang konfirmasi peserta baru.',
                ]);
            }
        }

        $fotoId = null;
        if (!empty($_FILES['foto_profil']['tmp_name']) && $_FILES['foto_profil']['error'] === UPLOAD_ERR_OK) {
            $maxMb = (int) App::setting('upload_max_photo_mb', 2);
            $stored = FileStorageService::store($_FILES['foto_profil'], 'orang-foto', FileStorageService::IMAGE_MIMES, FileStorageService::IMAGE_EXTS, $maxMb, 'private');
            $fotoId = $stored['id'];
        }

        $payload = $_POST;
        $payload['pmi_kabupaten_id'] = $pmiKabId;
        try {
            $orang = OrangService::createOrang($payload, $fotoId);
            redirect('/orang/' . (int) $orang['id'], ['success' => 'Data induk baru berhasil dibuat dengan NIK: ' . $orang['nik']]);
        } catch (\Throwable $e) {
            redirect('/orang', ['error' => $e->getMessage()]);
        }
    }

    public function show(string $id): void
    {
        $this->authorize('orang.view');
        $orangId = (int) $id;
        $orang = Database::fetchOne(
            "SELECT o.*, pk.nama AS pmi_nama, mj.nama AS jabatan_nama, fs.uuid AS foto_uuid
             FROM orang o
             LEFT JOIN pmi_kabupaten pk ON pk.id = o.pmi_kabupaten_id
             LEFT JOIN master_jabatan mj ON mj.id = o.jabatan_id
             LEFT JOIN file_storage fs ON fs.id = o.foto_file_id
             WHERE o.id = ?",
            [$orangId]
        );
        if (!$orang) {
            redirect('/orang', ['error' => 'Profil orang tidak ditemukan.']);
        }
        Rbac::assertKabupatenAccess($orang['pmi_kabupaten_id'] ? (int) $orang['pmi_kabupaten_id'] : null);

        $canViewPhone = Rbac::can('orang.view_full_phone');

        // Tab 2: Riwayat Kegiatan
        $riwayatKegiatan = Database::fetchAll(
            "SELECT p.*, k.kode_kegiatan, k.nama_kegiatan, k.tanggal_mulai, k.tanggal_selesai, k.lokasi,
                    mk.nama AS kategori_nama, mk.warna_badge,
                    pk.nama AS snapshot_pmi_nama,
                    ru.status_checkin, ru.waktu_checkin,
                    (SELECT COUNT(*) FROM presensi pr WHERE pr.peserta_id = p.id AND pr.status_presensi IN ('hadir','terlambat')) AS jumlah_agenda_hadir,
                    s.nomor_sertifikat, s.verify_token AS sertifikat_token
             FROM peserta p
             JOIN kegiatan k ON k.id = p.kegiatan_id
             LEFT JOIN master_kategori_peserta mk ON mk.id = p.kategori_peserta_id
             LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
             LEFT JOIN registrasi_ulang ru ON ru.peserta_id = p.id
             LEFT JOIN sertifikat s ON s.peserta_id = p.id
             WHERE p.orang_id = ?
             ORDER BY k.tanggal_mulai DESC, p.id DESC",
            [$orangId]
        );

        // Tab 3: Riwayat Presensi
        $riwayatPresensi = Database::fetchAll(
            "SELECT pr.*, a.nama_agenda, a.tanggal, a.jam_mulai, k.nama_kegiatan
             FROM presensi pr
             JOIN peserta p ON p.id = pr.peserta_id
             JOIN agenda a ON a.id = pr.agenda_id
             JOIN kegiatan k ON k.id = pr.kegiatan_id
             WHERE p.orang_id = ?
             ORDER BY a.tanggal DESC, a.jam_mulai DESC",
            [$orangId]
        );

        // Tab 4: Riwayat Dokumen
        $riwayatDokumen = Database::fetchAll(
            "SELECT pd.*, k.nama_kegiatan, fs.uuid, fs.original_name, fs.mime_type
             FROM peserta_dokumen pd
             JOIN peserta p ON p.id = pd.peserta_id
             JOIN kegiatan k ON k.id = pd.kegiatan_id
             JOIN file_storage fs ON fs.id = pd.file_id
             WHERE p.orang_id = ?
             ORDER BY pd.created_at DESC",
            [$orangId]
        );

        // Tab 5: Riwayat Sertifikat
        $riwayatSertifikat = Database::fetchAll(
            "SELECT s.*, k.nama_kegiatan, k.tanggal_mulai, k.tanggal_selesai
             FROM sertifikat s
             JOIN peserta p ON p.id = s.peserta_id
             JOIN kegiatan k ON k.id = s.kegiatan_id
             WHERE p.orang_id = ?
             ORDER BY s.tanggal_terbit DESC",
            [$orangId]
        );

        // Tab 6: Riwayat Perubahan Data
        $riwayatPerubahan = Database::fetchAll(
            "SELECT orp.*, u.nama_lengkap AS petugas_nama
             FROM orang_riwayat_perubahan orp
             LEFT JOIN users u ON u.id = orp.changed_by
             WHERE orp.orang_id = ?
             ORDER BY orp.created_at DESC",
            [$orangId]
        );

        $pmiList = Database::fetchAll("SELECT id, nama FROM pmi_kabupaten WHERE is_active = 1 ORDER BY tipe='provinsi' DESC, nama ASC");
        $jabatanList = Database::fetchAll("SELECT id, nama FROM master_jabatan WHERE is_active = 1 ORDER BY nama ASC");

        $this->render('admin/orang/detail', [
            'pageTitle' => 'Profil Induk: ' . $orang['nama_lengkap'] . ' (' . $orang['nik'] . ')',
            'breadcrumbs' => [['label' => 'Database Induk Peserta', 'url' => '/orang'], ['label' => $orang['nik']]],
            'orang' => $orang,
            'canViewPhone' => $canViewPhone,
            'riwayatKegiatan' => $riwayatKegiatan,
            'riwayatPresensi' => $riwayatPresensi,
            'riwayatDokumen' => $riwayatDokumen,
            'riwayatSertifikat' => $riwayatSertifikat,
            'riwayatPerubahan' => $riwayatPerubahan,
            'pmiList' => $pmiList,
            'jabatanList' => $jabatanList,
        ]);
    }

    public function update(string $id): void
    {
        $this->authorize('orang.edit');
        $orangId = (int) $id;
        $orang = Database::fetchOne("SELECT * FROM orang WHERE id = ?", [$orangId]);
        if (!$orang) {
            redirect('/orang', ['error' => 'Data orang tidak ditemukan.']);
        }
        Rbac::assertKabupatenAccess($orang['pmi_kabupaten_id'] ? (int) $orang['pmi_kabupaten_id'] : null);

        $payload = [
            'nik' => trim((string) ($_POST['nik'] ?? $orang['nik'])),
            'nama_lengkap' => trim((string) $_POST['nama_lengkap']),
            'pmi_kabupaten_id' => Rbac::isKabKotaScoped() ? Rbac::kabupatenId() : (!empty($_POST['pmi_kabupaten_id']) ? (int) $_POST['pmi_kabupaten_id'] : null),
            'jenis_kelamin' => $_POST['jenis_kelamin'] ?? $orang['jenis_kelamin'],
            'tempat_lahir' => trim((string) ($_POST['tempat_lahir'] ?? '')),
            'tanggal_lahir' => !empty($_POST['tanggal_lahir']) ? $_POST['tanggal_lahir'] : null,
            'jabatan_id' => !empty($_POST['jabatan_id']) ? (int) $_POST['jabatan_id'] : null,
            'jabatan_teks' => trim((string) ($_POST['jabatan_teks'] ?? '')),
            'no_hp' => trim((string) ($_POST['no_hp'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'alamat' => trim((string) ($_POST['alamat'] ?? '')),
        ];

        if (!empty($_FILES['foto_profil']['tmp_name']) && $_FILES['foto_profil']['error'] === UPLOAD_ERR_OK) {
            $maxMb = (int) App::setting('upload_max_photo_mb', 2);
            $stored = FileStorageService::store($_FILES['foto_profil'], 'orang-foto', FileStorageService::IMAGE_MIMES, FileStorageService::IMAGE_EXTS, $maxMb, 'private');
            $payload['foto_file_id'] = $stored['id'];
        }

        $reason = trim((string) ($_POST['reason'] ?? 'Pembaruan biodata/mutasi jabatan/PMI'));
        OrangService::updateOrang($orangId, $payload, $reason);
        redirect('/orang/' . $orangId, ['success' => 'Profil induk berhasil diperbarui. Snapshot kegiatan terdahulu tetap terjaga.']);
    }

    public function showMerge(): void
    {
        $this->authorize('orang.merge');

        $allOrang = Database::fetchAll(
            "SELECT o.id, o.nik, o.nama_lengkap, o.jenis_kelamin, o.tanggal_lahir, o.no_hp, pk.nama AS pmi_nama,
                    (SELECT COUNT(*) FROM peserta p WHERE p.orang_id = o.id) AS total_event
             FROM orang o
             LEFT JOIN pmi_kabupaten pk ON pk.id = o.pmi_kabupaten_id
             WHERE o.status_data != 'merged'
             ORDER BY o.nama_lengkap ASC"
        );
        $mergeLogs = Database::fetchAll(
            "SELECT oml.*, op.nik AS primary_nik, op.nama_lengkap AS primary_nama, u.nama_lengkap AS petugas_nama
             FROM orang_merge_log oml
             JOIN orang op ON op.id = oml.primary_orang_id
             LEFT JOIN users u ON u.id = oml.merged_by
             ORDER BY oml.created_at DESC
             LIMIT 30"
        );

        $this->render('admin/orang/merge', [
            'pageTitle' => 'Penggabungan Data Ganda Peserta (Merge NIK)',
            'breadcrumbs' => [['label' => 'Database Induk Peserta', 'url' => '/orang'], ['label' => 'Gabung Data Ganda']],
            'allOrang' => $allOrang,
            'mergeLogs' => $mergeLogs,
        ]);
    }

    public function processMerge(): void
    {
        $this->authorize('orang.merge');
        $primaryId = (int) ($_POST['primary_orang_id'] ?? 0);
        $secondaryId = (int) ($_POST['secondary_orang_id'] ?? 0);
        $reason = trim((string) ($_POST['reason'] ?? 'Penggabungan data ganda terverifikasi'));

        try {
            OrangService::mergeOrang($primaryId, $secondaryId, $reason);
            redirect('/orang/' . $primaryId, ['success' => 'Data ganda berhasil digabungkan ke profil utama. NIK duplikat dicatat nonaktif permanen.']);
        } catch (\Throwable $e) {
            redirect('/orang/merge', ['error' => $e->getMessage()]);
        }
    }

    public function apiSearch(): void
    {
        // Bisa diakses user terautentikasi yang berwenang, atau form publik dengan pembatasan ketat & masking
        $isStaff = \App\Core\Auth::check() && Rbac::can('orang.view');
        $maskSensitive = !$isStaff || !Rbac::can('orang.view_full_phone');

        $filters = [
            'q' => trim((string) ($_GET['q'] ?? '')),
            'nik' => trim((string) ($_GET['nik'] ?? '')),
            'nama_lengkap' => trim((string) ($_GET['nama_lengkap'] ?? '')),
            'pmi_kabupaten_id' => ($isStaff && Rbac::isKabKotaScoped()) ? Rbac::kabupatenId() : ($_GET['pmi_kabupaten_id'] ?? ''),
            'jenis_kelamin' => $_GET['jenis_kelamin'] ?? '',
            'no_hp' => trim((string) ($_GET['no_hp'] ?? '')),
        ];

        // Pada mode publik, wajib minimal 3 karakter pencarian agar tidak dump seluruh database
        if (!$isStaff) {
            $term = $filters['nik'] ?: ($filters['nama_lengkap'] ?: $filters['q']);
            if (mb_strlen($term) < 3) {
                $this->json(['success' => true, 'data' => [], 'message' => 'Masukkan minimal 3 karakter NIK atau Nama.']);
            }
        }

        $results = OrangService::search($filters, $maskSensitive, 25);
        // Untuk publik, hapus alamat & email lengkap demi privasi
        if (!$isStaff) {
            foreach ($results as &$r) {
                unset($r['alamat'], $r['email']);
            }
        }
        $this->json(['success' => true, 'data' => $results]);
    }

    public function apiCheckDuplicate(): void
    {
        $nama = trim((string) ($_POST['nama_lengkap'] ?? $_GET['nama_lengkap'] ?? ''));
        $tglLahir = !empty($_POST['tanggal_lahir'] ?? $_GET['tanggal_lahir']) ? ($_POST['tanggal_lahir'] ?? $_GET['tanggal_lahir']) : null;
        $noHp = trim((string) ($_POST['no_hp'] ?? $_GET['no_hp'] ?? ''));
        $kabId = !empty($_POST['pmi_kabupaten_id'] ?? $_GET['pmi_kabupaten_id']) ? (int) ($_POST['pmi_kabupaten_id'] ?? $_GET['pmi_kabupaten_id']) : null;
        $nik = trim((string) ($_POST['nik'] ?? $_GET['nik'] ?? ''));

        if ($nama === '' && $nik === '') {
            $this->json(['success' => true, 'duplicates' => []]);
        }

        $dups = OrangService::findPotentialDuplicates($nama, $tglLahir, $noHp, $kabId, $nik);
        $this->json(['success' => true, 'duplicates' => $dups]);
    }
}
