<?php
declare(strict_types=1);

namespace App\Modules\Pengumuman;

use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;

class PengumumanController extends Controller
{
    public function index(): void
    {
        $this->authorize('pengumuman.view');
        $kegiatanId = $this->activeKegiatanId();
        $list = [];
        if ($kegiatanId) {
            $list = Database::fetchAll(
                "SELECT kp.*, u.nama_lengkap AS author
                 FROM kegiatan_pengumuman kp
                 LEFT JOIN users u ON u.id = kp.created_by
                 WHERE kp.kegiatan_id = ?
                 ORDER BY kp.is_pinned DESC, kp.created_at DESC",
                [$kegiatanId]
            );
        }
        $this->render('admin/pengumuman/index', [
            'pageTitle' => 'Pengumuman Kegiatan',
            'breadcrumbs' => [['label' => 'Pengumuman']],
            'kegiatanId' => $kegiatanId,
            'list' => $list,
        ]);
    }

    public function store(): void
    {
        $this->authorize('pengumuman.create');
        $kegiatanId = $this->activeKegiatanId();
        if (!$kegiatanId) {
            redirect('/pengumuman', ['error' => 'Pilih kegiatan aktif terlebih dahulu.']);
        }
        $pub = isset($_POST['is_published']) ? 1 : 0;
        Database::execute(
            "INSERT INTO kegiatan_pengumuman (kegiatan_id, judul, isi, target_audiens, is_pinned, is_published, published_at, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $kegiatanId,
                trim((string) $_POST['judul']),
                trim((string) $_POST['isi']),
                $_POST['target_audiens'] ?? 'semua',
                isset($_POST['is_pinned']) ? 1 : 0,
                $pub,
                $pub ? date('Y-m-d H:i:s') : null,
                Auth::id(),
            ]
        );
        AuditLogger::log('pengumuman', 'create', 'kegiatan_pengumuman', Database::lastInsertId(), null, ['judul' => $_POST['judul']], 'Membuat pengumuman', $kegiatanId);
        redirect('/pengumuman', ['success' => 'Pengumuman berhasil disimpan.']);
    }

    public function delete(string $id): void
    {
        $this->authorize('pengumuman.delete');
        Database::execute("DELETE FROM kegiatan_pengumuman WHERE id = ?", [(int) $id]);
        redirect('/pengumuman', ['success' => 'Pengumuman dihapus.']);
    }
}
