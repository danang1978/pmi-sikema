<?php
declare(strict_types=1);

namespace App\Modules\Pengguna;

use App\Core\AuditLogger;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Validator;
use App\Services\DataTableService;

class UserController extends Controller
{
    public function index(): void
    {
        $this->authorize('pengguna.view');

        $roles = Database::fetchAll("SELECT * FROM roles ORDER BY id ASC");
        $permissions = Database::fetchAll("SELECT * FROM permissions ORDER BY modul ASC, id ASC");
        $rolePermsRaw = Database::fetchAll("SELECT role_id, permission_id FROM role_permissions");
        $rolePerms = [];
        foreach ($rolePermsRaw as $rp) {
            $rolePerms[(int) $rp['role_id']][] = (int) $rp['permission_id'];
        }
        $pmiList = Database::fetchAll("SELECT id, nama FROM pmi_kabupaten WHERE is_active = 1 ORDER BY tipe='provinsi' DESC, nama ASC");

        $this->render('admin/pengguna', [
            'pageTitle' => 'Pengguna & Hak Akses (RBAC)',
            'breadcrumbs' => [['label' => 'Pengguna & RBAC']],
            'roles' => $roles,
            'permissions' => $permissions,
            'rolePerms' => $rolePerms,
            'pmiList' => $pmiList,
        ]);
    }

    public function datatables(): void
    {
        $this->authorize('pengguna.view');

        $where = ['1=1'];
        $params = [];
        $search = trim((string) ($_GET['search']['value'] ?? ''));
        if ($search !== '') {
            $where[] = "(u.nama_lengkap LIKE ? OR u.username LIKE ? OR u.email LIKE ? OR pk.nama LIKE ?)";
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }

        $totalSql = "SELECT COUNT(*) FROM users";
        $fromWhere = "FROM users u LEFT JOIN pmi_kabupaten pk ON pk.id = u.pmi_kabupaten_id WHERE " . implode(' AND ', $where);
        $filteredSql = ($search === '') ? $totalSql : "SELECT COUNT(*) {$fromWhere}";

        $res = DataTableService::paginate(
            $totalSql,
            [],
            $fromWhere,
            $params,
            "u.id, u.pmi_kabupaten_id, u.username, u.email, u.nama_lengkap, u.no_hp, u.is_active, u.last_login_at,
             pk.nama AS pmi_nama,
             (SELECT GROUP_CONCAT(r.nama ORDER BY r.id SEPARATOR ', ') FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = u.id) AS role_names,
             (SELECT GROUP_CONCAT(r.id ORDER BY r.id SEPARATOR ',') FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = u.id) AS role_ids",
            [
                0 => 'u.nama_lengkap',
                1 => 'u.username',
                2 => 'pk.nama',
                4 => 'u.is_active',
                5 => 'u.last_login_at',
            ],
            'u.id DESC',
            $_GET,
            $filteredSql
        );
        $this->json($res);
    }

    public function store(): void
    {
        $this->authorize('pengguna.create');
        $v = new Validator();
        if (!$v->validate($_POST, [
            'nama_lengkap' => 'required|max:150',
            'username' => 'required|min:3|max:80',
            'email' => 'required|email|max:150',
            'password' => 'required|min:6|max:100',
        ])) {
            redirect('/pengguna', ['error' => $v->firstError()]);
        }

        $roleIds = array_map('intval', (array) ($_POST['role_ids'] ?? []));
        if (empty($roleIds)) {
            redirect('/pengguna', ['error' => 'Pilih minimal satu role pengguna.']);
        }

        try {
            Database::transaction(function () use ($roleIds) {
                $hash = password_hash($_POST['password'], PASSWORD_BCRYPT, ['cost' => 12]);
                Database::execute(
                    "INSERT INTO users (pmi_kabupaten_id, username, email, password_hash, nama_lengkap, no_hp, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, ?)",
                    [
                        !empty($_POST['pmi_kabupaten_id']) ? (int) $_POST['pmi_kabupaten_id'] : null,
                        trim($_POST['username']),
                        trim($_POST['email']),
                        $hash,
                        trim($_POST['nama_lengkap']),
                        trim((string) ($_POST['no_hp'] ?? '')),
                        isset($_POST['is_active']) ? 1 : 0,
                    ]
                );
                $uid = Database::lastInsertId();
                foreach ($roleIds as $rid) {
                    Database::execute("INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (?, ?)", [$uid, $rid]);
                }
                AuditLogger::log('pengguna', 'create', 'users', $uid, null, ['username' => $_POST['username'], 'roles' => $roleIds]);
            });
            redirect('/pengguna', ['success' => 'Pengguna baru berhasil ditambahkan.']);
        } catch (\Throwable $e) {
            redirect('/pengguna', ['error' => 'Gagal menambah pengguna: ' . $e->getMessage()]);
        }
    }

    public function update(string $id): void
    {
        $this->authorize('pengguna.edit');
        $uid = (int) $id;
        $old = Database::fetchOne("SELECT * FROM users WHERE id = ?", [$uid]);
        if (!$old) {
            redirect('/pengguna', ['error' => 'Pengguna tidak ditemukan.']);
        }

        $roleIds = array_map('intval', (array) ($_POST['role_ids'] ?? []));
        Database::transaction(function () use ($uid, $old, $roleIds) {
            $sql = "UPDATE users SET pmi_kabupaten_id = ?, email = ?, nama_lengkap = ?, no_hp = ?, is_active = ?";
            $params = [
                !empty($_POST['pmi_kabupaten_id']) ? (int) $_POST['pmi_kabupaten_id'] : null,
                trim((string) $_POST['email']),
                trim((string) $_POST['nama_lengkap']),
                trim((string) ($_POST['no_hp'] ?? '')),
                isset($_POST['is_active']) ? 1 : 0,
            ];
            if (!empty($_POST['password'])) {
                $sql .= ", password_hash = ?";
                $params[] = password_hash($_POST['password'], PASSWORD_BCRYPT, ['cost' => 12]);
            }
            $sql .= " WHERE id = ?";
            $params[] = $uid;
            Database::execute($sql, $params);

            if (!empty($roleIds)) {
                Database::execute("DELETE FROM user_roles WHERE user_id = ?", [$uid]);
                foreach ($roleIds as $rid) {
                    Database::execute("INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (?, ?)", [$uid, $rid]);
                }
            }
            AuditLogger::log('pengguna', 'update', 'users', $uid, ['email' => $old['email']], ['email' => $_POST['email'], 'roles' => $roleIds]);
        });
        redirect('/pengguna', ['success' => 'Data pengguna berhasil diperbarui.']);
    }

    public function updateRolePermissions(): void
    {
        $this->authorize('pengguna.edit');
        $roleId = (int) ($_POST['role_id'] ?? 0);
        $permIds = array_map('intval', (array) ($_POST['permission_ids'] ?? []));
        if (!$roleId) {
            redirect('/pengguna', ['error' => 'Role tidak valid.']);
        }

        Database::transaction(function () use ($roleId, $permIds) {
            Database::execute("DELETE FROM role_permissions WHERE role_id = ?", [$roleId]);
            foreach ($permIds as $pid) {
                Database::execute("INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)", [$roleId, $pid]);
            }
            AuditLogger::log('pengguna', 'update_permissions', 'roles', $roleId, null, ['permission_ids' => $permIds]);
        });

        redirect('/pengguna#tab-rbac', ['success' => 'Permission role berhasil diperbarui.']);
    }
}
