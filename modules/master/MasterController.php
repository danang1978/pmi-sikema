<?php
declare(strict_types=1);

namespace App\Modules\Master;

use App\Core\AuditLogger;
use App\Core\Controller;
use App\Core\Database;
use App\Services\DataTableService;

class MasterController extends Controller
{
    private const ENTITIES = [
        'pmi_kabupaten' => [
            'label' => 'PMI Provinsi & 35 Kabupaten/Kota',
            'table' => 'pmi_kabupaten',
            'fields' => ['kode', 'nama', 'tipe', 'alamat', 'telepon', 'email', 'ketua', 'is_active'],
            'order' => "tipe='provinsi' DESC, kode ASC",
        ],
        'jenis_peserta' => [
            'label' => 'Jenis Peserta',
            'table' => 'master_jenis_peserta',
            'fields' => ['kode', 'nama', 'is_active'],
            'order' => 'id ASC',
        ],
        'jabatan' => [
            'label' => 'Jabatan',
            'table' => 'master_jabatan',
            'fields' => ['kode', 'nama', 'is_active'],
            'order' => 'id ASC',
        ],
        'kategori_peserta' => [
            'label' => 'Kategori Peserta',
            'table' => 'master_kategori_peserta',
            'fields' => ['kode', 'nama', 'warna_badge', 'is_active'],
            'order' => 'id ASC',
        ],
        'ukuran_kaos' => [
            'label' => 'Ukuran Kaos',
            'table' => 'master_ukuran_kaos',
            'fields' => ['kode', 'nama', 'urutan', 'is_active'],
            'order' => 'urutan ASC, id ASC',
        ],
        'kategori_barang' => [
            'label' => 'Kategori Barang',
            'table' => 'master_kategori_barang',
            'fields' => ['kode', 'nama', 'is_active'],
            'order' => 'id ASC',
        ],
        'satuan_barang' => [
            'label' => 'Satuan Barang',
            'table' => 'master_satuan_barang',
            'fields' => ['kode', 'nama', 'is_active'],
            'order' => 'id ASC',
        ],
        'jenis_kamar' => [
            'label' => 'Jenis Kamar',
            'table' => 'master_jenis_kamar',
            'fields' => ['kode', 'nama', 'kapasitas_default', 'is_active'],
            'order' => 'id ASC',
        ],
        'jenis_agenda' => [
            'label' => 'Jenis Agenda',
            'table' => 'master_jenis_agenda',
            'fields' => ['kode', 'nama', 'is_active'],
            'order' => 'id ASC',
        ],
        'narasumber' => [
            'label' => 'Narasumber',
            'table' => 'master_narasumber',
            'fields' => ['nama_lengkap', 'instansi', 'jabatan', 'keahlian', 'no_hp', 'email', 'biodata', 'is_active'],
            'order' => 'nama_lengkap ASC',
        ],
        'hotel' => [
            'label' => 'Hotel & Penginapan',
            'table' => 'hotel',
            'fields' => ['nama_hotel', 'kota', 'alamat', 'telepon', 'pic_hotel', 'is_active'],
            'order' => 'nama_hotel ASC',
        ],
        'materi_kategori' => [
            'label' => 'Kategori Materi',
            'table' => 'materi_kategori',
            'fields' => ['kode', 'nama', 'is_active'],
            'order' => 'id ASC',
        ],
    ];

    public function index(): void
    {
        $this->authorize('master.view');
        $tab = (string) ($_GET['tab'] ?? 'pmi_kabupaten');
        if (!isset(self::ENTITIES[$tab])) {
            $tab = 'pmi_kabupaten';
        }
        $meta = self::ENTITIES[$tab];
        $totalRows = (int) Database::fetchColumn("SELECT COUNT(*) FROM `{$meta['table']}`");

        $this->render('admin/master', [
            'pageTitle' => 'Master Data',
            'breadcrumbs' => [['label' => 'Master Data']],
            'entities' => self::ENTITIES,
            'activeTab' => $tab,
            'meta' => $meta,
            'totalRows' => $totalRows,
        ]);
    }

    public function datatables(): void
    {
        $this->authorize('master.view');
        $tab = (string) ($_GET['tab'] ?? 'pmi_kabupaten');
        if (!isset(self::ENTITIES[$tab])) {
            $tab = 'pmi_kabupaten';
        }
        $meta = self::ENTITIES[$tab];
        $table = $meta['table'];

        $where = ['1=1'];
        $params = [];
        $search = trim((string) ($_GET['search']['value'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $conds = [];
            foreach ($meta['fields'] as $f) {
                if ($f !== 'is_active') {
                    $conds[] = "CAST(`{$f}` AS CHAR) LIKE ?";
                    $params[] = $like;
                }
            }
            if ($conds) {
                $where[] = '(' . implode(' OR ', $conds) . ')';
            }
        }

        $sortableCols = [0 => 'id'];
        $colIdx = 1;
        foreach ($meta['fields'] as $f) {
            if (!in_array($f, ['alamat', 'biodata'], true)) {
                $sortableCols[$colIdx++] = $f;
            }
        }

        $fromWhere = "FROM `{$table}` WHERE " . implode(' AND ', $where);
        $res = DataTableService::paginate(
            "SELECT COUNT(*) FROM `{$table}`",
            [],
            $fromWhere,
            $params,
            '*',
            $sortableCols,
            $meta['order'],
            $_GET
        );
        $this->json($res);
    }

    public function store(string $entity): void
    {
        $this->authorize('master.create');
        if (!isset(self::ENTITIES[$entity])) {
            redirect('/master', ['error' => 'Entitas master tidak valid.']);
        }
        $meta = self::ENTITIES[$entity];
        $cols = [];
        $vals = [];
        $placeholders = [];
        $payload = [];

        foreach ($meta['fields'] as $f) {
            if ($f === 'is_active') {
                $val = isset($_POST['is_active']) ? (int) $_POST['is_active'] : 1;
            } elseif (in_array($f, ['urutan', 'kapasitas_default'], true)) {
                $val = (int) ($_POST[$f] ?? 0);
            } else {
                $val = trim((string) ($_POST[$f] ?? ''));
            }
            $cols[] = "`{$f}`";
            $vals[] = $val === '' ? null : $val;
            $placeholders[] = '?';
            $payload[$f] = $val;
        }

        try {
            Database::execute(
                "INSERT INTO `{$meta['table']}` (" . implode(',', $cols) . ") VALUES (" . implode(',', $placeholders) . ")",
                $vals
            );
            AuditLogger::log('master', 'create', $meta['table'], Database::lastInsertId(), null, $payload);
            redirect('/master?tab=' . $entity, ['success' => 'Data ' . $meta['label'] . ' berhasil ditambahkan.']);
        } catch (\Throwable $e) {
            redirect('/master?tab=' . $entity, ['error' => 'Gagal menyimpan data: ' . $e->getMessage()]);
        }
    }

    public function update(string $entity, string $id): void
    {
        $this->authorize('master.edit');
        if (!isset(self::ENTITIES[$entity])) {
            redirect('/master', ['error' => 'Entitas master tidak valid.']);
        }
        $meta = self::ENTITIES[$entity];
        $old = Database::fetchOne("SELECT * FROM `{$meta['table']}` WHERE id = ?", [(int) $id]);
        if (!$old) {
            redirect('/master?tab=' . $entity, ['error' => 'Data tidak ditemukan.']);
        }

        $sets = [];
        $vals = [];
        $payload = [];
        foreach ($meta['fields'] as $f) {
            if ($f === 'is_active') {
                $val = isset($_POST['is_active']) ? 1 : 0;
            } elseif (in_array($f, ['urutan', 'kapasitas_default'], true)) {
                $val = (int) ($_POST[$f] ?? 0);
            } else {
                $val = trim((string) ($_POST[$f] ?? ''));
            }
            $sets[] = "`{$f}` = ?";
            $vals[] = $val === '' ? null : $val;
            $payload[$f] = $val;
        }
        $vals[] = (int) $id;

        try {
            Database::execute("UPDATE `{$meta['table']}` SET " . implode(', ', $sets) . " WHERE id = ?", $vals);
            AuditLogger::log('master', 'update', $meta['table'], (int) $id, $old, $payload);
            redirect('/master?tab=' . $entity, ['success' => 'Data ' . $meta['label'] . ' berhasil diperbarui.']);
        } catch (\Throwable $e) {
            redirect('/master?tab=' . $entity, ['error' => 'Gagal memperbarui data: ' . $e->getMessage()]);
        }
    }

    public function delete(string $entity, string $id): void
    {
        $this->authorize('master.delete');
        if (!isset(self::ENTITIES[$entity])) {
            redirect('/master', ['error' => 'Entitas master tidak valid.']);
        }
        $meta = self::ENTITIES[$entity];
        $old = Database::fetchOne("SELECT * FROM `{$meta['table']}` WHERE id = ?", [(int) $id]);
        try {
            Database::execute("DELETE FROM `{$meta['table']}` WHERE id = ?", [(int) $id]);
            AuditLogger::log('master', 'delete', $meta['table'], (int) $id, $old, null);
            redirect('/master?tab=' . $entity, ['success' => 'Data berhasil dihapus.']);
        } catch (\Throwable $e) {
            redirect('/master?tab=' . $entity, ['error' => 'Data tidak dapat dihapus karena sedang digunakan pada transaksi. Nonaktifkan saja statusnya.']);
        }
    }
}
