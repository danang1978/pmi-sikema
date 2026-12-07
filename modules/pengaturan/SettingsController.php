<?php
declare(strict_types=1);

namespace App\Modules\Pengaturan;

use App\Core\App;
use App\Core\AuditLogger;
use App\Core\Controller;
use App\Core\Database;
use App\Services\BackupService;
use App\Services\DataTableService;
use App\Services\FileStorageService;
use App\Services\NotificationService;

class SettingsController extends Controller
{
    public function index(): void
    {
        $this->authorize('pengaturan.view');

        $settings = Database::fetchAll("SELECT * FROM pengaturan ORDER BY setting_group ASC, id ASC");
        $backups = BackupService::listBackups();

        $this->render('admin/pengaturan', [
            'pageTitle' => 'Pengaturan Sistem, Audit Log & Backup',
            'breadcrumbs' => [['label' => 'Pengaturan & Audit']],
            'settings' => $settings,
            'backups' => $backups,
        ]);
    }

    public function auditDatatables(): void
    {
        $this->authorize('pengaturan.view');

        $where = ['1=1'];
        $params = [];
        $search = trim((string) ($_GET['search']['value'] ?? ''));
        if ($search !== '') {
            $where[] = "(al.modul LIKE ? OR al.aksi LIKE ? OR al.entitas LIKE ? OR al.keterangan LIKE ? OR u.nama_lengkap LIKE ? OR al.ip_address LIKE ?)";
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like, $like, $like);
        }

        $totalSql = "SELECT COUNT(*) FROM audit_log";
        $fromWhere = "FROM audit_log al LEFT JOIN users u ON u.id = al.user_id WHERE " . implode(' AND ', $where);
        $filteredSql = ($search === '') ? $totalSql : "SELECT COUNT(*) {$fromWhere}";

        $res = DataTableService::paginate(
            $totalSql,
            [],
            $fromWhere,
            $params,
            "al.id, al.created_at, al.modul, al.aksi, al.entitas, al.entitas_id, al.keterangan, al.ip_address, u.nama_lengkap AS user_nama",
            [
                0 => 'al.created_at',
                1 => 'u.nama_lengkap',
                2 => 'al.modul',
                3 => 'al.entitas',
                4 => 'al.keterangan',
                5 => 'al.ip_address',
            ],
            'al.id DESC',
            $_GET,
            $filteredSql
        );
        $this->json($res);
    }

    public function save(): void
    {
        $this->authorize('pengaturan.edit');

        $allowedTabs = ['#tab-config', '#tab-branding', '#tab-notif', '#tab-audit', '#tab-backup'];
        $tab = (string) ($_POST['redirect_tab'] ?? '#tab-config');
        if (!in_array($tab, $allowedTabs, true)) {
            $tab = '#tab-config';
        }

        $updatedKeys = [];
        $items = $_POST['settings'] ?? [];
        if (is_array($items)) {
            foreach ($items as $key => $val) {
                $cleanKey = preg_replace('/[^a-zA-Z0-9_.-]/', '', (string) $key);
                if ($cleanKey === '') {
                    continue;
                }
                $this->upsertSetting($cleanKey, trim((string) $val));
                $updatedKeys[] = $cleanKey;
            }
        }

        if (!empty($_POST['notif_form'])) {
            $boolKeys = ['notif_wa_enabled', 'notif_tg_enabled', 'notif_email_enabled', 'notif_on_register', 'notif_on_verify'];
            foreach ($boolKeys as $bk) {
                $val = (isset($items[$bk]) && (string) $items[$bk] === '1') ? '1' : '0';
                $this->upsertSetting($bk, $val, 'notifikasi');
                $updatedKeys[] = $bk;
            }
        }

        try {
            if (!empty($_POST['reset_logo'])) {
                $this->upsertSetting('app_logo_path', '', 'branding', 'Path file Logo Aplikasi (PNG/JPG/SVG)');
                $updatedKeys[] = 'app_logo_path';
            } elseif (($_FILES['app_logo_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $storedLogo = FileStorageService::store(
                    $_FILES['app_logo_file'],
                    'branding',
                    ['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml', 'image/svg', 'text/xml', 'application/xml'],
                    ['png', 'jpg', 'jpeg', 'webp', 'svg'],
                    2,
                    'public'
                );
                $this->upsertSetting('app_logo_path', $storedLogo['stored_path'], 'branding', 'Path file Logo Aplikasi (PNG/JPG/SVG)');
                $updatedKeys[] = 'app_logo_path';
            }

            if (!empty($_POST['reset_favicon'])) {
                $this->upsertSetting('app_favicon_path', '', 'branding', 'Path file Favicon Aplikasi (PNG/ICO/SVG)');
                $updatedKeys[] = 'app_favicon_path';
            } elseif (($_FILES['app_favicon_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $storedFav = FileStorageService::store(
                    $_FILES['app_favicon_file'],
                    'branding',
                    ['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml', 'image/svg', 'image/x-icon', 'image/vnd.microsoft.icon', 'text/xml', 'application/xml'],
                    ['png', 'jpg', 'jpeg', 'webp', 'svg', 'ico'],
                    1,
                    'public'
                );
                $this->upsertSetting('app_favicon_path', $storedFav['stored_path'], 'branding', 'Path file Favicon Aplikasi (PNG/ICO/SVG)');
                $updatedKeys[] = 'app_favicon_path';
            }
        } catch (\Throwable $e) {
            App::clearSettingsCache();
            redirect('/pengaturan' . $tab, ['error' => 'Gagal mengunggah file branding: ' . $e->getMessage()]);
        }

        App::clearSettingsCache();
        if (!empty($updatedKeys)) {
            AuditLogger::log(
                'pengaturan',
                'update',
                'pengaturan',
                null,
                null,
                ['keys' => array_values(array_unique($updatedKeys))],
                'Memperbarui pengaturan sistem'
            );
        }

        redirect('/pengaturan' . $tab, ['success' => 'Pengaturan sistem berhasil disimpan.']);
    }

    public function testNotif(): void
    {
        $this->authorize('pengaturan.edit');

        $channel = strtolower(trim((string) ($_POST['channel'] ?? '')));
        $target = trim((string) ($_POST['target'] ?? ''));
        $customMsg = trim((string) ($_POST['message'] ?? ''));
        $appName = App::appName();
        $text = $customMsg !== ''
            ? $customMsg
            : "Uji coba notifikasi dari {$appName} pada " . date('d/m/Y H:i:s') . '. Koneksi berfungsi dengan baik.';

        if ($channel === 'wa') {
            $res = NotificationService::sendWhatsApp($target, $text);
        } elseif ($channel === 'telegram') {
            $res = NotificationService::sendTelegram(
                '<b>' . htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') . "</b>\n" . htmlspecialchars($text, ENT_QUOTES, 'UTF-8'),
                $target !== '' ? $target : null
            );
        } elseif ($channel === 'email') {
            $html = '<div style="font-family:sans-serif;line-height:1.6;">'
                . '<h3 style="color:#c8102e;">' . htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') . '</h3>'
                . '<p>' . nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8')) . '</p>'
                . '</div>';
            $res = NotificationService::sendEmail($target, "Uji Coba Notifikasi — {$appName}", $html);
        } else {
            $res = ['success' => false, 'message' => 'Kanal notifikasi tidak dikenali.'];
        }

        AuditLogger::log('pengaturan', 'test_notif', 'notifikasi', $channel, null, ['target' => $target, 'success' => $res['success']], $res['message']);

        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
        if ($isAjax) {
            $this->json($res, $res['success'] ? 200 : 422);
            return;
        }

        redirect('/pengaturan#tab-notif', [
            ($res['success'] ? 'success' : 'error') => ($res['success'] ? 'Uji kirim berhasil: ' : 'Uji kirim gagal: ') . $res['message'],
        ]);
    }

    private function upsertSetting(string $key, string $value, string $group = 'umum', string $desc = ''): void
    {
        Database::execute(
            "INSERT INTO pengaturan (setting_key, setting_value, setting_group, deskripsi)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)",
            [$key, $value, $group, $desc]
        );
    }

    public function createBackup(): void
    {
        $this->authorize('pengaturan.edit');
        try {
            $filename = BackupService::createBackup();
            AuditLogger::log('pengaturan', 'backup', 'database', $filename, null, null, 'Membuat backup database SQL');
            redirect('/pengaturan#tab-backup', ['success' => "Backup database berhasil dibuat: {$filename}"]);
        } catch (\Throwable $e) {
            redirect('/pengaturan#tab-backup', ['error' => 'Gagal membuat backup: ' . $e->getMessage()]);
        }
    }

    public function downloadBackup(string $filename): void
    {
        $this->authorize('pengaturan.view');
        $safe = basename($filename);
        $path = App::config('paths.backups') . '/' . $safe;
        if (!is_file($path) || !str_ends_with($safe, '.sql')) {
            http_response_code(404);
            die('File backup tidak ditemukan.');
        }
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . $safe . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }

    public function restoreBackup(): void
    {
        $this->authorize('pengaturan.edit');
        if (empty($_FILES['sql_file']['tmp_name'])) {
            redirect('/pengaturan#tab-backup', ['error' => 'Pilih file .sql untuk restore.']);
        }
        $name = $_FILES['sql_file']['name'] ?? '';
        if (!str_ends_with(strtolower($name), '.sql')) {
            redirect('/pengaturan#tab-backup', ['error' => 'File harus berekstensi .sql']);
        }
        $sql = file_get_contents($_FILES['sql_file']['tmp_name']);
        if (!$sql) {
            redirect('/pengaturan#tab-backup', ['error' => 'File SQL kosong.']);
        }
        try {
            BackupService::restoreBackup($sql);
            AuditLogger::log('pengaturan', 'restore', 'database', $name, null, null, 'Restore database dari file SQL');
            redirect('/pengaturan#tab-backup', ['success' => 'Restore database berhasil dijalankan.']);
        } catch (\Throwable $e) {
            redirect('/pengaturan#tab-backup', ['error' => 'Gagal restore database: ' . $e->getMessage()]);
        }
    }
}
