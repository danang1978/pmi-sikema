<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function render(string $view, array $data = [], ?string $layout = 'main'): void
    {
        $viewsPath = App::config('paths.views');
        $viewFile = $viewsPath . '/' . ltrim($view, '/') . '.php';
        if (!is_file($viewFile)) {
            throw new \RuntimeException("View tidak ditemukan: {$view}");
        }

        $data['currentUser'] = Auth::user();
        $data['activeKegiatan'] = $this->activeKegiatan();
        $data['allKegiatan'] = $this->accessibleKegiatanList();

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        if ($layout === null) {
            echo $content;
            clear_old_input();
            return;
        }

        $layoutFile = $viewsPath . '/layouts/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            throw new \RuntimeException("Layout tidak ditemukan: {$layout}");
        }
        require $layoutFile;
        clear_old_input();
    }

    protected function json(array $payload, int $status = 200): never
    {
        json_response($payload, $status);
    }

    protected function authorize(string $permission): void
    {
        Rbac::authorize($permission);
    }

    protected function activeKegiatanId(): ?int
    {
        if (isset($_GET['kegiatan_id']) && is_numeric($_GET['kegiatan_id'])) {
            $id = (int) $_GET['kegiatan_id'];
            $valid = Database::fetchColumn("SELECT id FROM kegiatan WHERE id = ? AND status != 'diarsipkan'", [$id]);
            if ($valid) {
                $_SESSION['active_kegiatan_id'] = (int) $valid;
                return (int) $valid;
            }
        }
        if (isset($_POST['kegiatan_id']) && is_numeric($_POST['kegiatan_id'])) {
            $id = (int) $_POST['kegiatan_id'];
            $valid = Database::fetchColumn("SELECT id FROM kegiatan WHERE id = ? AND status != 'diarsipkan'", [$id]);
            if ($valid) {
                $_SESSION['active_kegiatan_id'] = (int) $valid;
                return (int) $valid;
            }
        }
        if (!empty($_SESSION['active_kegiatan_id'])) {
            $valid = Database::fetchColumn(
                "SELECT id FROM kegiatan WHERE id = ? AND status != 'diarsipkan'",
                [(int) $_SESSION['active_kegiatan_id']]
            );
            if ($valid) {
                return (int) $valid;
            }
            unset($_SESSION['active_kegiatan_id']);
        }
        $latest = Database::fetchColumn(
            "SELECT id FROM kegiatan WHERE status != 'diarsipkan' ORDER BY FIELD(status,'berlangsung','pendaftaran_dibuka','persiapan','pendaftaran_ditutup','draft','selesai'), tanggal_mulai DESC, id DESC LIMIT 1"
        );
        if ($latest) {
            $_SESSION['active_kegiatan_id'] = (int) $latest;
            return (int) $latest;
        }
        return null;
    }

    protected function activeKegiatan(): ?array
    {
        $id = $this->activeKegiatanId();
        if (!$id) {
            return null;
        }
        return Database::fetchOne(
            "SELECT k.*, kp.*
             FROM kegiatan k
             LEFT JOIN kegiatan_pengaturan kp ON kp.kegiatan_id = k.id
             WHERE k.id = ?",
            [$id]
        );
    }

    protected function accessibleKegiatanList(): array
    {
        if (!Auth::check()) {
            return [];
        }
        return Database::fetchAll(
            "SELECT id, kode_kegiatan, slug, nama_kegiatan, status, tanggal_mulai, tanggal_selesai
             FROM kegiatan
             WHERE status != 'diarsipkan'
             ORDER BY FIELD(status,'berlangsung','pendaftaran_dibuka','persiapan','pendaftaran_ditutup','draft','selesai'), tanggal_mulai DESC, id DESC"
        );
    }
}
