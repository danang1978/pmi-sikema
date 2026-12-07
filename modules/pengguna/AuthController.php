<?php
declare(strict_types=1);

namespace App\Modules\Pengguna;

use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Captcha;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Rbac;
use App\Core\Validator;

class AuthController extends Controller
{
    public function showSetup(): void
    {
        if (Auth::hasSuperAdmin()) {
            redirect('/login', ['info' => 'Akun Super Admin sudah dikonfigurasi. Silakan masuk.']);
        }
        $pmiList = Database::fetchAll("SELECT id, nama FROM pmi_kabupaten ORDER BY tipe='provinsi' DESC, nama ASC");
        $this->render('admin/setup', [
            'pageTitle' => 'Setup Awal Super Admin',
            'pmiList' => $pmiList,
        ], 'auth');
    }

    public function storeSetup(): void
    {
        if (Auth::hasSuperAdmin()) {
            redirect('/login');
        }
        $v = new Validator();
        if (!$v->validate($_POST, [
            'nama_lengkap' => 'required|min:3|max:150',
            'username' => 'required|min:4|max:60',
            'email' => 'required|email|max:150',
            'password' => 'required|min:8|max:100',
        ])) {
            set_old_input($_POST);
            redirect('/setup', ['error' => $v->firstError()]);
        }
        if (($_POST['password'] ?? '') !== ($_POST['password_confirmation'] ?? '')) {
            set_old_input($_POST);
            redirect('/setup', ['error' => 'Konfirmasi password tidak cocok.']);
        }

        $provId = Database::fetchColumn("SELECT id FROM pmi_kabupaten WHERE tipe = 'provinsi' LIMIT 1") ?: null;
        $hash = password_hash($_POST['password'], PASSWORD_BCRYPT, ['cost' => 12]);

        Database::transaction(function () use ($provId, $hash) {
            Database::execute(
                "INSERT INTO users (pmi_kabupaten_id, username, email, password_hash, nama_lengkap, no_hp, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, 1)",
                [
                    $provId,
                    trim($_POST['username']),
                    trim($_POST['email']),
                    $hash,
                    trim($_POST['nama_lengkap']),
                    trim((string) ($_POST['no_hp'] ?? '')),
                ]
            );
            $uid = Database::lastInsertId();
            $roleId = Database::fetchColumn("SELECT id FROM roles WHERE slug = 'super_admin'");
            Database::execute("INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)", [$uid, $roleId]);
            Auth::establishSession($uid);
            AuditLogger::log('auth', 'setup_super_admin', 'users', $uid, null, ['username' => $_POST['username']], 'Inisialisasi akun Super Admin');
        });

        redirect('/dashboard', ['success' => 'Akun Super Admin berhasil dibuat dan langsung masuk ke sistem.']);
    }

    public function showLogin(): void
    {
        if (!Auth::hasSuperAdmin()) {
            redirect('/setup');
        }
        if (Auth::check()) {
            $this->redirectAfterLogin();
        }
        $this->render('admin/login', ['pageTitle' => 'Masuk Sistem'], 'auth');
    }

    public function login(): void
    {
        $login = trim((string) ($_POST['login'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($login === '' || $password === '') {
            set_old_input($_POST);
            redirect('/login', ['error' => 'Username/Email dan Password wajib diisi.']);
        }

        $user = Auth::attempt($login, $password);
        if (!$user) {
            set_old_input($_POST);
            AuditLogger::log('auth', 'login_failed', 'users', null, null, ['login' => $login], 'Gagal login');
            redirect('/login', ['error' => 'Username/Email atau Password salah, atau akun tidak aktif.']);
        }

        $this->redirectAfterLogin();
    }

    public function logout(): void
    {
        Auth::logout();
        redirect('/login', ['success' => 'Anda telah keluar dari sistem.']);
    }

    public function showProfile(): void
    {
        $this->render('admin/profile', [
            'pageTitle' => 'Profil & Ubah Password',
            'breadcrumbs' => [['label' => 'Profil Saya']],
        ]);
    }

    public function updatePassword(): void
    {
        $uid = Auth::id();
        $oldPass = (string) ($_POST['current_password'] ?? '');
        $newPass = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['new_password_confirmation'] ?? '');

        $row = Database::fetchOne("SELECT password_hash FROM users WHERE id = ?", [$uid]);
        if (!$row || !password_verify($oldPass, $row['password_hash'])) {
            redirect('/profil-saya', ['error' => 'Password saat ini tidak sesuai.']);
        }
        if (strlen($newPass) < 8 || $newPass !== $confirm) {
            redirect('/profil-saya', ['error' => 'Password baru minimal 8 karakter dan konfirmasi harus cocok.']);
        }

        $hash = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => 12]);
        Database::execute("UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?", [$hash, $uid]);
        AuditLogger::log('auth', 'change_password', 'users', $uid, null, null, 'Pengguna mengubah password');
        redirect('/profil-saya', ['success' => 'Password berhasil diperbarui.']);
    }

    public function showParticipantReset(): void
    {
        if (Auth::check()) {
            $this->redirectAfterLogin();
        }
        $this->render('admin/reset_peserta', [
            'pageTitle' => 'Aktivasi / Atur Ulang Password Peserta',
            'prefillNik' => trim((string) ($_GET['nik'] ?? '')),
            'prefillNoReg' => trim((string) ($_GET['no_registrasi'] ?? '')),
        ], 'auth');
    }

    public function resetParticipantPassword(): void
    {
        if (!Captcha::verify((string) ($_POST['captcha_code'] ?? ''), 'reset_peserta', $_POST['website_hp'] ?? null)) {
            set_old_input($_POST);
            redirect('/lupa-password-peserta', ['error' => 'Kode CAPTCHA tidak cocok atau sudah kedaluwarsa.']);
        }

        $nik = trim((string) ($_POST['nik'] ?? ''));
        $noReg = trim((string) ($_POST['no_registrasi'] ?? ''));
        $noHp = preg_replace('/[^0-9]/', '', (string) ($_POST['no_hp'] ?? ''));
        $newPass = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        if ($nik === '' || $noReg === '' || $noHp === '') {
            set_old_input($_POST);
            redirect('/lupa-password-peserta', ['error' => 'NIK, Nomor Registrasi, dan Nomor HP wajib diisi.']);
        }
        if (strlen($newPass) < 6 || $newPass !== $confirm) {
            set_old_input($_POST);
            redirect('/lupa-password-peserta', ['error' => 'Password baru minimal 6 karakter dan konfirmasi harus cocok.']);
        }

        $p = Database::fetchOne(
            "SELECT p.id AS peserta_id, p.kegiatan_id, p.user_id, p.snapshot_nama, p.snapshot_no_hp, p.snapshot_email, p.snapshot_pmi_kabupaten_id,
                    o.id AS orang_id, o.nik, o.no_hp AS orang_no_hp, o.email AS orang_email
             FROM peserta p
             JOIN orang o ON o.id = p.orang_id
             WHERE o.nik = ? AND p.no_registrasi = ?
             LIMIT 1",
            [$nik, $noReg]
        );
        if (!$p) {
            set_old_input($_POST);
            redirect('/lupa-password-peserta', ['error' => 'Kombinasi NIK dan Nomor Registrasi tidak ditemukan.']);
        }

        $norm = static function (string $hp): string {
            $d = preg_replace('/[^0-9]/', '', $hp);
            if (str_starts_with($d, '62')) $d = '0' . substr($d, 2);
            return $d;
        };
        $hpInput = $norm($noHp);
        $hpMatch = ($norm((string) ($p['snapshot_no_hp'] ?? '')) === $hpInput)
            || ($norm((string) ($p['orang_no_hp'] ?? '')) === $hpInput);
        if (!$hpMatch) {
            set_old_input($_POST);
            redirect('/lupa-password-peserta', ['error' => 'Nomor HP tidak cocok dengan data pendaftaran Anda.']);
        }

        $hash = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => 12]);
        $uid = Database::transaction(function () use ($p, $hash) {
            $uid = $p['user_id'] ? (int) $p['user_id'] : 0;
            if ($uid > 0) {
                $exists = Database::fetchOne("SELECT id FROM users WHERE id = ?", [$uid]);
                if (!$exists) $uid = 0;
            }
            if ($uid === 0) {
                $byUser = Database::fetchOne("SELECT id FROM users WHERE username = ?", [$p['nik']]);
                if ($byUser) {
                    $uid = (int) $byUser['id'];
                }
            }
            if ($uid > 0) {
                Database::execute(
                    "UPDATE users SET password_hash = ?, is_active = 1, must_change_password = 0 WHERE id = ?",
                    [$hash, $uid]
                );
            } else {
                $email = $p['snapshot_email'] ?: ($p['orang_email'] ?: strtolower($p['nik']) . '@peserta.pmi-jateng.local');
                if (Database::fetchOne("SELECT id FROM users WHERE email = ?", [$email])) {
                    $email = strtolower($p['nik']) . '.' . bin2hex(random_bytes(2)) . '@peserta.pmi-jateng.local';
                }
                Database::execute(
                    "INSERT INTO users (pmi_kabupaten_id, username, email, password_hash, nama_lengkap, no_hp, is_active, must_change_password)
                     VALUES (?, ?, ?, ?, ?, ?, 1, 0)",
                    [
                        $p['snapshot_pmi_kabupaten_id'] ?: null,
                        $p['nik'],
                        $email,
                        $hash,
                        $p['snapshot_nama'],
                        $p['snapshot_no_hp'] ?: $p['orang_no_hp'],
                    ]
                );
                $uid = Database::lastInsertId();
            }

            $roleId = Database::fetchColumn("SELECT id FROM roles WHERE slug = 'peserta'");
            if ($roleId) {
                Database::execute("INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (?, ?)", [$uid, $roleId]);
            }
            Database::execute("UPDATE peserta SET user_id = ? WHERE id = ?", [$uid, $p['peserta_id']]);
            AuditLogger::log('auth', 'reset_peserta_password', 'users', $uid, null, ['peserta_id' => $p['peserta_id']], 'Peserta mengatur ulang password portal', (int) $p['kegiatan_id']);
            return $uid;
        });

        Auth::establishSession($uid);
        redirect('/portal', ['success' => 'Password portal peserta berhasil diperbarui dan Anda telah masuk. Silakan perbaiki dokumen/data Anda.']);
    }

    private function redirectAfterLogin(): never
    {
        if (Rbac::hasRole('peserta') && !Rbac::can('dashboard.view')) {
            redirect('/portal');
        }
        redirect('/dashboard');
    }
}
