<?php
declare(strict_types=1);

namespace App\Modules\Materi;

use App\Core\App;
use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Services\DataTableService;
use App\Services\FileStorageService;

class MateriController extends Controller
{
    public function index(): void
    {
        $this->authorize('materi.view');
        $kegiatanId = $this->activeKegiatanId();
        $agendas = [];

        $kategoriList = Database::fetchAll("SELECT id, nama FROM materi_kategori WHERE is_active = 1");
        $narasumberList = Database::fetchAll("SELECT id, nama_lengkap FROM master_narasumber WHERE is_active = 1 ORDER BY nama_lengkap ASC");
        $kategoriPeserta = Database::fetchAll("SELECT id, nama FROM master_kategori_peserta WHERE is_active = 1");

        if ($kegiatanId) {
            $agendas = Database::fetchAll("SELECT id, nama_agenda, kode_sesi FROM agenda WHERE kegiatan_id = ? ORDER BY tanggal ASC, urutan ASC, jam_mulai ASC", [$kegiatanId]);
        }

        $this->render('admin/materi/index', [
            'pageTitle' => 'Pusat Materi Kegiatan',
            'breadcrumbs' => [['label' => 'Materi Kegiatan']],
            'kegiatanId' => $kegiatanId,
            'kategoriList' => $kategoriList,
            'agendas' => $agendas,
            'narasumberList' => $narasumberList,
            'kategoriPeserta' => $kategoriPeserta,
        ]);
    }

    public function datatables(): void
    {
        $this->authorize('materi.view');
        $kegiatanId = $this->activeKegiatanId();
        if (!$kegiatanId) {
            $this->json(['draw' => (int) ($_GET['draw'] ?? 1), 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []]);
        }

        $where = ["mk.kegiatan_id = ?"];
        $params = [$kegiatanId];
        $search = trim((string) ($_GET['search']['value'] ?? ''));
        if ($search !== '') {
            $where[] = "(mk.judul LIKE ? OR mkat.nama LIKE ? OR a.nama_agenda LIKE ? OR mn.nama_lengkap LIKE ? OR fs.original_name LIKE ?)";
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $totalSql = "SELECT COUNT(*) FROM materi_kegiatan mk WHERE mk.kegiatan_id = ?";
        $fromWhere = "FROM materi_kegiatan mk
                      LEFT JOIN materi_kategori mkat ON mkat.id = mk.materi_kategori_id
                      LEFT JOIN agenda a ON a.id = mk.agenda_id
                      LEFT JOIN master_narasumber mn ON mn.id = mk.narasumber_id
                      LEFT JOIN materi_file mf ON mf.materi_id = mk.id AND mf.is_current = 1
                      LEFT JOIN file_storage fs ON fs.id = mf.file_id
                      WHERE " . implode(' AND ', $where);
        $filteredSql = ($search === '') ? $totalSql : "SELECT COUNT(*) {$fromWhere}";

        $res = DataTableService::paginate(
            $totalSql,
            [$kegiatanId],
            $fromWhere,
            $params,
            "mk.id, mk.judul, mk.deskripsi, mk.materi_kategori_id, mk.agenda_id, mk.narasumber_id,
             mk.status_publikasi, mk.mode_akses, mk.boleh_dilihat, mk.boleh_diunduh,
             mkat.nama AS kategori_nama, a.nama_agenda, mn.nama_lengkap AS narasumber_nama,
             mf.versi, fs.uuid AS file_uuid, fs.original_name,
             (SELECT COUNT(*) FROM materi_log ml WHERE ml.materi_id = mk.id AND ml.action_type='view') AS total_view,
             (SELECT COUNT(*) FROM materi_log ml WHERE ml.materi_id = mk.id AND ml.action_type='download') AS total_download",
            [
                0 => 'mk.judul',
                1 => 'mkat.nama',
                2 => 'mk.status_publikasi',
            ],
            'mk.created_at DESC, mk.id DESC',
            $_GET,
            $filteredSql
        );
        $this->json($res);
    }

    public function store(): void
    {
        $this->authorize('materi.create');
        $kegiatanId = $this->activeKegiatanId();
        if (!$kegiatanId || empty($_FILES['materi_file']['tmp_name'])) {
            redirect('/materi', ['error' => 'Pilih kegiatan aktif dan file materi yang akan diunggah.']);
        }

        $maxMb = (int) App::setting('upload_max_materi_mb', 50);
        try {
            $stored = FileStorageService::store(
                $_FILES['materi_file'],
                'materi',
                FileStorageService::MATERI_MIMES,
                FileStorageService::MATERI_EXTS,
                $maxMb,
                'private'
            );

            Database::transaction(function () use ($kegiatanId, $stored) {
                $mode = in_array($_POST['mode_akses'] ?? 'semua_peserta', ['publik', 'semua_peserta', 'kategori_tertentu', 'peserta_tertentu'], true)
                    ? $_POST['mode_akses'] : 'semua_peserta';
                Database::execute(
                    "INSERT INTO materi_kegiatan (kegiatan_id, materi_kategori_id, agenda_id, narasumber_id, judul, deskripsi, status_publikasi, boleh_dilihat, boleh_diunduh, mode_akses, uploaded_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $kegiatanId,
                        !empty($_POST['materi_kategori_id']) ? (int) $_POST['materi_kategori_id'] : null,
                        !empty($_POST['agenda_id']) ? (int) $_POST['agenda_id'] : null,
                        !empty($_POST['narasumber_id']) ? (int) $_POST['narasumber_id'] : null,
                        trim((string) $_POST['judul']),
                        trim((string) ($_POST['deskripsi'] ?? '')),
                        $_POST['status_publikasi'] ?? 'terbit',
                        isset($_POST['boleh_dilihat']) ? 1 : 0,
                        isset($_POST['boleh_diunduh']) ? 1 : 0,
                        $mode,
                        Auth::id(),
                    ]
                );
                $materiId = Database::lastInsertId();
                Database::execute(
                    "INSERT INTO materi_file (materi_id, file_id, versi, is_current, uploaded_by) VALUES (?, ?, 1, 1, ?)",
                    [$materiId, $stored['id'], Auth::id()]
                );

                if ($mode === 'kategori_tertentu' && !empty($_POST['target_kategori_ids'])) {
                    foreach ((array) $_POST['target_kategori_ids'] as $kid) {
                        Database::execute(
                            "INSERT INTO materi_akses (materi_id, tipe_akses, target_id) VALUES (?, 'kategori_peserta', ?)",
                            [$materiId, (int) $kid]
                        );
                    }
                }
                AuditLogger::log('materi', 'create', 'materi_kegiatan', $materiId, null, ['judul' => $_POST['judul']], 'Upload materi kegiatan', $kegiatanId);
            });
            redirect('/materi', ['success' => 'Materi kegiatan berhasil diunggah.']);
        } catch (\Throwable $e) {
            redirect('/materi', ['error' => $e->getMessage()]);
        }
    }

    public function update(string $id): void
    {
        $this->authorize('materi.edit');
        $materiId = (int) $id;
        $old = Database::fetchOne("SELECT * FROM materi_kegiatan WHERE id = ?", [$materiId]);
        if (!$old) {
            redirect('/materi', ['error' => 'Materi tidak ditemukan.']);
        }

        $mode = in_array($_POST['mode_akses'] ?? $old['mode_akses'], ['publik', 'semua_peserta', 'kategori_tertentu', 'peserta_tertentu'], true)
            ? $_POST['mode_akses'] : $old['mode_akses'];
        $statusPub = in_array($_POST['status_publikasi'] ?? $old['status_publikasi'], ['draft', 'terbit', 'arsip'], true)
            ? $_POST['status_publikasi'] : $old['status_publikasi'];

        Database::transaction(function () use ($materiId, $old, $mode, $statusPub) {
            Database::execute(
                "UPDATE materi_kegiatan
                 SET materi_kategori_id = ?, agenda_id = ?, narasumber_id = ?, judul = ?, deskripsi = ?,
                     status_publikasi = ?, boleh_dilihat = ?, boleh_diunduh = ?, mode_akses = ?
                 WHERE id = ?",
                [
                    !empty($_POST['materi_kategori_id']) ? (int) $_POST['materi_kategori_id'] : null,
                    !empty($_POST['agenda_id']) ? (int) $_POST['agenda_id'] : null,
                    !empty($_POST['narasumber_id']) ? (int) $_POST['narasumber_id'] : null,
                    trim((string) $_POST['judul']),
                    trim((string) ($_POST['deskripsi'] ?? '')),
                    $statusPub,
                    isset($_POST['boleh_dilihat']) ? 1 : 0,
                    isset($_POST['boleh_diunduh']) ? 1 : 0,
                    $mode,
                    $materiId,
                ]
            );
            Database::execute("DELETE FROM materi_akses WHERE materi_id = ?", [$materiId]);
            if ($mode === 'kategori_tertentu' && !empty($_POST['target_kategori_ids'])) {
                foreach ((array) $_POST['target_kategori_ids'] as $kid) {
                    Database::execute(
                        "INSERT INTO materi_akses (materi_id, tipe_akses, target_id) VALUES (?, 'kategori_peserta', ?)",
                        [$materiId, (int) $kid]
                    );
                }
            }
            AuditLogger::log('materi', 'update', 'materi_kegiatan', $materiId, $old, ['judul' => $_POST['judul'], 'mode_akses' => $mode, 'status_publikasi' => $statusPub], 'Memperbarui materi kegiatan', (int) $old['kegiatan_id']);
        });
        redirect('/materi', ['success' => 'Data materi berhasil diperbarui.']);
    }

    public function replaceFile(string $id): void
    {
        $this->authorize('materi.edit');
        $materiId = (int) $id;
        if (empty($_FILES['materi_file']['tmp_name'])) {
            redirect('/materi', ['error' => 'Pilih file versi terbaru.']);
        }
        $maxMb = (int) App::setting('upload_max_materi_mb', 50);
        try {
            $stored = FileStorageService::store($_FILES['materi_file'], 'materi', FileStorageService::MATERI_MIMES, FileStorageService::MATERI_EXTS, $maxMb, 'private');
            $curVer = (int) Database::fetchColumn("SELECT COALESCE(MAX(versi),0) FROM materi_file WHERE materi_id = ?", [$materiId]);
            Database::transaction(function () use ($materiId, $stored, $curVer) {
                Database::execute("UPDATE materi_file SET is_current = 0 WHERE materi_id = ?", [$materiId]);
                Database::execute(
                    "INSERT INTO materi_file (materi_id, file_id, versi, is_current, uploaded_by) VALUES (?, ?, ?, 1, ?)",
                    [$materiId, $stored['id'], $curVer + 1, Auth::id()]
                );
            });
            redirect('/materi', ['success' => 'File materi diperbarui ke versi ' . ($curVer + 1) . '.']);
        } catch (\Throwable $e) {
            redirect('/materi', ['error' => $e->getMessage()]);
        }
    }

    public function delete(string $id): void
    {
        $this->authorize('materi.delete');
        Database::execute("DELETE FROM materi_kegiatan WHERE id = ?", [(int) $id]);
        redirect('/materi', ['success' => 'Materi berhasil dihapus.']);
    }
}
