<?php
declare(strict_types=1);

namespace App\Modules\Pendaftaran;

use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Rbac;
use App\Services\DataTableService;
use App\Services\ExcelService;
use App\Services\FileStorageService;
use App\Services\OrangService;
use App\Services\RegistrationService;

class PendaftaranController extends Controller
{
    public function index(): void
    {
        $this->authorize('pendaftaran.kolektif');
        $kegiatanId = $this->activeKegiatanId();
        $isKabScoped = Rbac::isKabKotaScoped();
        $myKabId = Rbac::kabupatenId();

        $openEvents = Database::fetchAll(
            "SELECT k.*, kp.izin_daftar_kolektif
             FROM kegiatan k
             LEFT JOIN kegiatan_pengaturan kp ON kp.kegiatan_id = k.id
             WHERE k.status IN ('pendaftaran_dibuka','persiapan','berlangsung')
             ORDER BY k.tanggal_mulai DESC"
        );

        $totalKolektif = 0;
        $importLogs = [];
        if ($kegiatanId) {
            $kabFilter = ($isKabScoped && $myKabId) ? " AND p.snapshot_pmi_kabupaten_id = {$myKabId}" : "";
            $totalKolektif = (int) Database::fetchColumn("SELECT COUNT(*) FROM peserta p WHERE p.kegiatan_id = ? {$kabFilter}", [$kegiatanId]);
            $importLogs = Database::fetchAll(
                "SELECT pil.*, u.nama_lengkap AS petugas_nama
                 FROM pendaftaran_import_log pil
                 LEFT JOIN users u ON u.id = pil.imported_by
                 WHERE pil.kegiatan_id = ? " . (($isKabScoped && $myKabId) ? " AND pil.pmi_kabupaten_id = {$myKabId}" : "") . "
                 ORDER BY pil.created_at DESC LIMIT 15",
                [$kegiatanId]
            );
        }

        $pmiList = Database::fetchAll("SELECT id, nama FROM pmi_kabupaten WHERE is_active = 1 ORDER BY tipe='provinsi' DESC, nama ASC");
        $kategoriList = Database::fetchAll("SELECT id, nama FROM master_kategori_peserta WHERE is_active = 1");
        $jenisList = Database::fetchAll("SELECT id, nama FROM master_jenis_peserta WHERE is_active = 1");
        $kaosList = Database::fetchAll("SELECT id, kode, nama FROM master_ukuran_kaos WHERE is_active = 1 ORDER BY urutan ASC");
        $jabatanList = Database::fetchAll("SELECT id, nama FROM master_jabatan WHERE is_active = 1 ORDER BY nama ASC");

        $this->render('admin/pendaftaran/kolektif', [
            'pageTitle' => 'Pendaftaran Kolektif PMI Kabupaten/Kota',
            'breadcrumbs' => [['label' => 'Pendaftaran Kolektif']],
            'kegiatanId' => $kegiatanId,
            'openEvents' => $openEvents,
            'totalKolektif' => $totalKolektif,
            'importLogs' => $importLogs,
            'pmiList' => $pmiList,
            'kategoriList' => $kategoriList,
            'jenisList' => $jenisList,
            'kaosList' => $kaosList,
            'jabatanList' => $jabatanList,
            'isKabScoped' => $isKabScoped,
            'myKabId' => $myKabId,
        ]);
    }

    public function datatables(): void
    {
        $this->authorize('pendaftaran.kolektif');
        $kegiatanId = $this->activeKegiatanId();
        if (!$kegiatanId) {
            $this->json(['draw' => (int) ($_GET['draw'] ?? 1), 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []]);
        }

        $baseWhere = ["p.kegiatan_id = ?"];
        $baseParams = [$kegiatanId];
        if (Rbac::isKabKotaScoped() && Rbac::kabupatenId()) {
            $baseWhere[] = "p.snapshot_pmi_kabupaten_id = ?";
            $baseParams[] = (int) Rbac::kabupatenId();
        }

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
                      WHERE " . implode(' AND ', $where);
        $filteredSql = ($search === '') ? $totalSql : "SELECT COUNT(*) {$fromWhere}";

        $res = DataTableService::paginate(
            $totalSql,
            $baseParams,
            $fromWhere,
            $params,
            "p.id, p.no_registrasi, p.snapshot_nama, p.status_verifikasi_dokumen, o.nik,
             pk.nama AS pmi_nama, mk.nama AS kategori_nama,
             (SELECT COUNT(*) FROM peserta_dokumen pd WHERE pd.peserta_id = p.id AND pd.jenis_dokumen='foto') AS has_foto,
             (SELECT COUNT(*) FROM peserta_dokumen pd WHERE pd.peserta_id = p.id AND pd.jenis_dokumen='surat_tugas') AS has_surat",
            [
                0 => 'p.no_registrasi',
                1 => 'p.snapshot_nama',
                2 => 'pk.nama',
                3 => 'mk.nama',
                4 => 'p.status_verifikasi_dokumen',
            ],
            'p.id DESC',
            $_GET,
            $filteredSql
        );
        $this->json($res);
    }

    public function storeSingle(): void
    {
        $this->authorize('pendaftaran.kolektif');
        $kegiatanId = (int) ($_POST['kegiatan_id'] ?? $this->activeKegiatanId());
        if (!$kegiatanId) {
            redirect('/pendaftaran-kolektif', ['error' => 'Pilih kegiatan terlebih dahulu.']);
        }

        $kabId = Rbac::isKabKotaScoped() ? Rbac::kabupatenId() : (int) ($_POST['pmi_kabupaten_id'] ?? 0);
        if (!$kabId) {
            redirect('/pendaftaran-kolektif', ['error' => 'Asal PMI Kabupaten/Kota wajib dipilih.']);
        }

        $kolektifId = $this->ensureKolektifHeader($kegiatanId, $kabId);
        $input = $_POST;
        $input['pmi_kabupaten_id'] = $kabId;

        try {
            $res = RegistrationService::registerParticipant(
                $kegiatanId,
                $input,
                'kolektif',
                $kolektifId,
                $_FILES['foto_peserta'] ?? null,
                $_FILES['surat_tugas'] ?? null
            );
            redirect('/pendaftaran-kolektif', ['success' => "Peserta kolektif berhasil ditambahkan ({$res['no_registrasi']} | NIK: {$res['nik']})."]);
        } catch (\Throwable $e) {
            redirect('/pendaftaran-kolektif', ['error' => $e->getMessage()]);
        }
    }

    public function downloadTemplate(): void
    {
        $this->authorize('pendaftaran.kolektif');
        ExcelService::downloadImportTemplate();
    }

    public function importExcel(): void
    {
        $this->authorize('pendaftaran.kolektif');
        $kegiatanId = (int) ($_POST['kegiatan_id'] ?? $this->activeKegiatanId());
        if (!$kegiatanId || empty($_FILES['excel_file']['tmp_name'])) {
            redirect('/pendaftaran-kolektif', ['error' => 'Pilih kegiatan dan file Excel (.xlsx/.xls).']);
        }

        $kabId = Rbac::isKabKotaScoped() ? Rbac::kabupatenId() : (int) ($_POST['pmi_kabupaten_id'] ?? 0);
        if (!$kabId) {
            redirect('/pendaftaran-kolektif', ['error' => 'Pilih PMI Kabupaten/Kota untuk delegasi import ini.']);
        }

        $ext = strtolower(pathinfo($_FILES['excel_file']['name'] ?? '', PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            redirect('/pendaftaran-kolektif', ['error' => 'Format file harus .xlsx, .xls, atau .csv']);
        }

        $kolektifId = $this->ensureKolektifHeader($kegiatanId, $kabId);
        $rows = ExcelService::readRows($_FILES['excel_file']['tmp_name']);

        // Lookup maps
        $katMap = [];
        foreach (Database::fetchAll("SELECT id, UPPER(kode) AS kode, UPPER(nama) AS nama FROM master_kategori_peserta") as $r) {
            $katMap[$r['kode']] = (int) $r['id'];
            $katMap[$r['nama']] = (int) $r['id'];
        }
        $jenisMap = [];
        foreach (Database::fetchAll("SELECT id, UPPER(kode) AS kode, UPPER(nama) AS nama FROM master_jenis_peserta") as $r) {
            $jenisMap[$r['kode']] = (int) $r['id'];
            $jenisMap[$r['nama']] = (int) $r['id'];
        }
        $kaosMap = [];
        foreach (Database::fetchAll("SELECT id, UPPER(kode) AS kode FROM master_ukuran_kaos") as $r) {
            $kaosMap[$r['kode']] = (int) $r['id'];
        }

        $total = 0;
        $success = 0;
        $failed = 0;
        $errors = [];

        foreach ($rows as $idx => $row) {
            if ($idx < 4) { // Header berada pada baris ke-4 sesuai template ExcelService
                continue;
            }
            $nama = trim((string) ($row[0] ?? ''));
            if ($nama === '' || strtoupper($nama) === 'NAMA LENGKAP*') {
                continue;
            }
            $total++;
            $jk = strtoupper(trim((string) ($row[1] ?? 'L')));
            if (!in_array($jk, ['L', 'P'], true)) {
                $jk = 'L';
            }
            $nikVal = OrangService::normalizeNik((string) ($row[2] ?? ''));
            $katKey = strtoupper(trim((string) ($row[6] ?? 'PESERTA')));
            $jenisKey = strtoupper(trim((string) ($row[7] ?? '')));
            $kaosKey = strtoupper(trim((string) ($row[10] ?? '')));

            $input = [
                'nik' => $nikVal,
                'nama_lengkap' => $nama,
                'jenis_kelamin' => $jk,
                'pmi_kabupaten_id' => $kabId,
                'tempat_lahir' => trim((string) ($row[3] ?? '')),
                'tanggal_lahir' => trim((string) ($row[4] ?? '')),
                'jabatan_teks' => trim((string) ($row[5] ?? '')),
                'kategori_peserta_id' => $katMap[$katKey] ?? ($katMap['PESERTA'] ?? 1),
                'jenis_peserta_id' => $jenisMap[$jenisKey] ?? null,
                'no_hp' => trim((string) ($row[8] ?? '')),
                'email' => trim((string) ($row[9] ?? '')),
                'ukuran_kaos_id' => $kaosMap[$kaosKey] ?? null,
                'butuh_kamar' => in_array(strtoupper(trim((string) ($row[11] ?? ''))), ['YA', '1', 'TRUE'], true) ? 1 : 0,
                'tanggal_datang' => trim((string) ($row[12] ?? '')),
                'tanggal_pulang' => trim((string) ($row[13] ?? '')),
                'alamat' => trim((string) ($row[14] ?? '')),
                'catatan' => trim((string) ($row[15] ?? '')),
                'reuse_existing_nik' => 1,
            ];

            if ($nikVal === '') {
                $dups = OrangService::findPotentialDuplicates($input['nama_lengkap'], $input['tanggal_lahir'] ?: null, $input['no_hp'], $kabId);
                if (!empty($dups)) {
                    $input['orang_id'] = (int) $dups[0]['id'];
                }
            }

            try {
                RegistrationService::registerParticipant($kegiatanId, $input, 'kolektif', $kolektifId);
                $success++;
            } catch (\Throwable $e) {
                $failed++;
                $errors[] = "Baris " . ($idx + 1) . " ({$nama}): " . $e->getMessage();
            }
        }

        Database::execute(
            "INSERT INTO pendaftaran_import_log (kegiatan_id, pmi_kabupaten_id, pendaftaran_kolektif_id, file_name, total_rows, success_rows, failed_rows, error_details, imported_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $kegiatanId, $kabId, $kolektifId,
                basename($_FILES['excel_file']['name']),
                $total, $success, $failed,
                json_encode($errors, JSON_UNESCAPED_UNICODE),
                Auth::id(),
            ]
        );
        AuditLogger::log('pendaftaran', 'import_excel', 'pendaftaran_import_log', Database::lastInsertId(), null, ['total' => $total, 'success' => $success, 'failed' => $failed], 'Import peserta kolektif', $kegiatanId);

        $msg = "Import selesai: {$success} berhasil, {$failed} gagal dari {$total} baris.";
        redirect('/pendaftaran-kolektif', [$failed > 0 && $success === 0 ? 'error' : 'success' => $msg . ($failed > 0 ? ' Detail error tersedia di riwayat import.' : '')]);
    }

    public function uploadDokumenPeserta(string $pesertaId): void
    {
        $this->authorize('pendaftaran.kolektif');
        $pid = (int) $pesertaId;
        $p = Database::fetchOne("SELECT * FROM peserta WHERE id = ?", [$pid]);
        if (!$p) {
            redirect('/pendaftaran-kolektif', ['error' => 'Peserta tidak ditemukan.']);
        }
        Rbac::assertKabupatenAccess($p['snapshot_pmi_kabupaten_id'] ? (int) $p['snapshot_pmi_kabupaten_id'] : null);

        $uploaded = 0;
        if (!empty($_FILES['foto_peserta']['tmp_name']) && $_FILES['foto_peserta']['error'] === UPLOAD_ERR_OK) {
            $stored = FileStorageService::store($_FILES['foto_peserta'], 'peserta-foto', FileStorageService::IMAGE_MIMES, FileStorageService::IMAGE_EXTS, 2, 'private');
            Database::execute(
                "INSERT INTO peserta_dokumen (kegiatan_id, peserta_id, jenis_dokumen, file_id, status_verifikasi) VALUES (?, ?, 'foto', ?, 'menunggu_verifikasi')",
                [$p['kegiatan_id'], $pid, $stored['id']]
            );
            Database::execute("UPDATE peserta SET snapshot_foto_file_id = ? WHERE id = ?", [$stored['id'], $pid]);
            $uploaded++;
        }
        if (!empty($_FILES['surat_tugas']['tmp_name']) && $_FILES['surat_tugas']['error'] === UPLOAD_ERR_OK) {
            $stored = FileStorageService::store($_FILES['surat_tugas'], 'surat-tugas', FileStorageService::PDF_MIMES, FileStorageService::PDF_EXTS, 5, 'private');
            Database::execute(
                "INSERT INTO peserta_dokumen (kegiatan_id, peserta_id, jenis_dokumen, file_id, status_verifikasi) VALUES (?, ?, 'surat_tugas', ?, 'menunggu_verifikasi')",
                [$p['kegiatan_id'], $pid, $stored['id']]
            );
            $uploaded++;
        }

        if ($uploaded > 0) {
            Database::execute("UPDATE peserta SET status_verifikasi_dokumen = 'menunggu_verifikasi' WHERE id = ?", [$pid]);
            redirect('/pendaftaran-kolektif', ['success' => 'Dokumen peserta berhasil diunggah dan menunggu verifikasi.']);
        }
        redirect('/pendaftaran-kolektif', ['error' => 'Pilih file foto atau surat tugas PDF terlebih dahulu.']);
    }

    public function exportInstansiExcel(): void
    {
        $this->authorize('pendaftaran.kolektif');
        $kegiatanId = $this->activeKegiatanId();
        $kabId = Rbac::isKabKotaScoped() ? Rbac::kabupatenId() : (!empty($_GET['pmi_kabupaten_id']) ? (int) $_GET['pmi_kabupaten_id'] : null);
        $where = ["p.kegiatan_id = ?"];
        $params = [$kegiatanId];
        if ($kabId) {
            $where[] = "p.snapshot_pmi_kabupaten_id = ?";
            $params[] = $kabId;
        }
        $rows = Database::fetchAll(
            "SELECT p.no_registrasi, o.nik, p.snapshot_nama, p.snapshot_jenis_kelamin, pk.nama AS pmi_nama,
                    mk.nama AS kategori_nama, uk.kode AS kaos, p.status_pendaftaran, p.status_verifikasi_dokumen
             FROM peserta p
             JOIN orang o ON o.id = p.orang_id
             LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
             LEFT JOIN master_kategori_peserta mk ON mk.id = p.kategori_peserta_id
             LEFT JOIN master_ukuran_kaos uk ON uk.id = p.ukuran_kaos_id
             WHERE " . implode(' AND ', $where) . " ORDER BY p.no_registrasi ASC",
            $params
        );
        ExcelService::exportTable(
            'DAFTAR PESERTA KOLEKTIF PMI KABUPATEN/KOTA',
            ['No Registrasi', 'NIK', 'Nama Lengkap', 'JK', 'Asal PMI', 'Kategori', 'Kaos', 'Status Daftar', 'Status Dokumen'],
            $rows,
            'daftar_peserta_kolektif.xlsx'
        );
    }

    private function ensureKolektifHeader(int $kegiatanId, int $kabId): int
    {
        $existing = Database::fetchColumn(
            "SELECT id FROM pendaftaran_kolektif WHERE kegiatan_id = ? AND pmi_kabupaten_id = ? LIMIT 1",
            [$kegiatanId, $kabId]
        );
        if ($existing) {
            return (int) $existing;
        }
        $kode = 'KOL-' . $kegiatanId . '-' . $kabId . '-' . strtoupper(bin2hex(random_bytes(2)));
        $pmiNama = (string) Database::fetchColumn("SELECT nama FROM pmi_kabupaten WHERE id = ?", [$kabId]);
        $user = Auth::user();
        Database::execute(
            "INSERT INTO pendaftaran_kolektif (kegiatan_id, pmi_kabupaten_id, kode_kolektif, nama_kontingen, penanggung_jawab, created_by)
             VALUES (?, ?, ?, ?, ?, ?)",
            [$kegiatanId, $kabId, $kode, 'Kontingen ' . $pmiNama, $user['nama_lengkap'] ?? '', Auth::id()]
        );
        return Database::lastInsertId();
    }
}
