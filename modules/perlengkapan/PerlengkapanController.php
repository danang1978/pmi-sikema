<?php
declare(strict_types=1);

namespace App\Modules\Perlengkapan;

use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Rbac;
use App\Services\DataTableService;

class PerlengkapanController extends Controller
{
    public function index(): void
    {
        $this->authorize('perlengkapan.view');
        $kegiatanId = $this->activeKegiatanId();

        $barangList = Database::fetchAll(
            "SELECT b.*, mkb.nama AS kategori_nama, msb.nama AS satuan_nama,
                    COALESCE(sb.stok_awal, 0) AS stok_awal, COALESCE(sb.stok_tersedia, 0) AS stok_tersedia
             FROM barang b
             LEFT JOIN master_kategori_barang mkb ON mkb.id = b.kategori_barang_id
             LEFT JOIN master_satuan_barang msb ON msb.id = b.satuan_barang_id
             LEFT JOIN stok_barang sb ON sb.barang_id = b.id AND sb.kegiatan_id = ?
             ORDER BY b.nama_barang ASC",
            [$kegiatanId ?: 0]
        );

        $paketList = [];
        $pesertaList = [];
        $kaosRekap = [];

        if ($kegiatanId) {
            $paketList = Database::fetchAll(
                "SELECT pm.*, mk.nama AS kategori_nama
                 FROM paket_meeting pm
                 JOIN master_kategori_peserta mk ON mk.id = pm.kategori_peserta_id
                 WHERE pm.kegiatan_id = ?",
                [$kegiatanId]
            );
            foreach ($paketList as &$pk) {
                $pk['items'] = Database::fetchAll(
                    "SELECT pd.*, b.nama_barang FROM paket_detail pd JOIN barang b ON b.id = pd.barang_id WHERE pd.paket_id = ?",
                    [$pk['id']]
                );
            }

            $pesertaList = Database::fetchAll(
                "SELECT p.id, p.no_registrasi, p.snapshot_nama, p.qr_token, pmi.nama AS pmi_nama,
                        mk.nama AS kategori_nama, uk.kode AS ukuran_kaos
                 FROM peserta p
                 LEFT JOIN pmi_kabupaten pmi ON pmi.id = p.snapshot_pmi_kabupaten_id
                 LEFT JOIN master_kategori_peserta mk ON mk.id = p.kategori_peserta_id
                 LEFT JOIN master_ukuran_kaos uk ON uk.id = p.ukuran_kaos_id
                 WHERE p.kegiatan_id = ? AND p.status_pendaftaran NOT IN ('ditolak','batal')
                 ORDER BY p.snapshot_nama ASC
                 LIMIT 200",
                [$kegiatanId]
            );

            $kaosRekap = Database::fetchAll(
                "SELECT COALESCE(uk.kode, 'Belum Pilih') AS ukuran, COUNT(*) AS total
                 FROM peserta p
                 LEFT JOIN master_ukuran_kaos uk ON uk.id = p.ukuran_kaos_id
                 WHERE p.kegiatan_id = ? AND p.status_pendaftaran NOT IN ('ditolak','batal')
                 GROUP BY uk.id, uk.kode, uk.urutan
                 ORDER BY uk.urutan ASC",
                [$kegiatanId]
            );
        }

        $kategoriBarang = Database::fetchAll("SELECT id, nama FROM master_kategori_barang WHERE is_active = 1");
        $satuanBarang = Database::fetchAll("SELECT id, nama FROM master_satuan_barang WHERE is_active = 1");
        $kategoriPeserta = Database::fetchAll("SELECT id, nama FROM master_kategori_peserta WHERE is_active = 1");

        $this->render('admin/perlengkapan/index', [
            'pageTitle' => 'Paket Meeting, Stok & Distribusi Perlengkapan',
            'breadcrumbs' => [['label' => 'Perlengkapan']],
            'kegiatanId' => $kegiatanId,
            'barangList' => $barangList,
            'paketList' => $paketList,
            'pesertaList' => $pesertaList,
            'kaosRekap' => $kaosRekap,
            'kategoriBarang' => $kategoriBarang,
            'satuanBarang' => $satuanBarang,
            'kategoriPeserta' => $kategoriPeserta,
        ]);
    }

    public function datatables(): void
    {
        $this->authorize('perlengkapan.view');
        $kegiatanId = $this->activeKegiatanId();
        if (!$kegiatanId) {
            $this->json(['draw' => (int) ($_GET['draw'] ?? 1), 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []]);
        }

        $where = ["db.kegiatan_id = ?"];
        $params = [$kegiatanId];
        $search = trim((string) ($_GET['search']['value'] ?? ''));
        if ($search !== '') {
            $where[] = "(db.kode_distribusi LIKE ? OR p.no_registrasi LIKE ? OR p.snapshot_nama LIKE ? OR pmi.nama LIKE ?)";
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }

        $totalSql = "SELECT COUNT(*) FROM distribusi_barang db WHERE db.kegiatan_id = ?";
        $fromWhere = "FROM distribusi_barang db
                      JOIN peserta p ON p.id = db.peserta_id
                      LEFT JOIN pmi_kabupaten pmi ON pmi.id = p.snapshot_pmi_kabupaten_id
                      LEFT JOIN users u ON u.id = db.petugas_id
                      WHERE " . implode(' AND ', $where);
        $filteredSql = ($search === '') ? $totalSql : "SELECT COUNT(*) {$fromWhere}";

        $res = DataTableService::paginate(
            $totalSql,
            [$kegiatanId],
            $fromWhere,
            $params,
            "db.id, db.kode_distribusi, db.waktu_distribusi, p.no_registrasi, p.snapshot_nama,
             pmi.nama AS pmi_nama, u.nama_lengkap AS petugas_nama,
             (SELECT GROUP_CONCAT(CONCAT(b.nama_barang, ' (', dd.jumlah, ')') SEPARATOR ', ')
              FROM distribusi_detail dd JOIN barang b ON b.id = dd.barang_id
              WHERE dd.distribusi_id = db.id) AS items_text",
            [
                0 => 'db.kode_distribusi',
                1 => 'db.waktu_distribusi',
                2 => 'p.snapshot_nama',
                3 => 'pmi.nama',
                5 => 'u.nama_lengkap',
            ],
            'db.waktu_distribusi DESC, db.id DESC',
            $_GET,
            $filteredSql
        );
        $this->json($res);
    }

    public function storeBarang(): void
    {
        $this->authorize('perlengkapan.create');
        $kegiatanId = $this->activeKegiatanId();
        $stokAwal = max(0, (int) ($_POST['stok_awal'] ?? 0));

        Database::transaction(function () use ($kegiatanId, $stokAwal) {
            Database::execute(
                "INSERT INTO barang (kode_barang, nama_barang, kategori_barang_id, satuan_barang_id, has_size, is_souvenir, keterangan, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 1)",
                [
                    strtoupper(trim((string) $_POST['kode_barang'])),
                    trim((string) $_POST['nama_barang']),
                    !empty($_POST['kategori_barang_id']) ? (int) $_POST['kategori_barang_id'] : null,
                    !empty($_POST['satuan_barang_id']) ? (int) $_POST['satuan_barang_id'] : null,
                    isset($_POST['has_size']) ? 1 : 0,
                    isset($_POST['is_souvenir']) ? 1 : 0,
                    trim((string) ($_POST['keterangan'] ?? '')),
                ]
            );
            $barangId = Database::lastInsertId();
            if ($kegiatanId && $stokAwal > 0) {
                $this->addStok($kegiatanId, $barangId, $stokAwal, 'Stok awal barang');
            }
        });
        redirect('/perlengkapan', ['success' => 'Master barang berhasil ditambahkan.']);
    }

    public function updateStok(): void
    {
        $this->authorize('perlengkapan.create');
        $kegiatanId = $this->activeKegiatanId();
        $barangId = (int) ($_POST['barang_id'] ?? 0);
        $jumlah = (int) ($_POST['jumlah'] ?? 0);
        if ($kegiatanId && $barangId && $jumlah > 0) {
            Database::transaction(function () use ($kegiatanId, $barangId, $jumlah) {
                $this->addStok($kegiatanId, $barangId, $jumlah, trim((string) ($_POST['keterangan'] ?? 'Penambahan stok kegiatan')));
            });
            redirect('/perlengkapan', ['success' => 'Stok barang berhasil ditambahkan.']);
        }
        redirect('/perlengkapan', ['error' => 'Data penambahan stok tidak valid.']);
    }

    public function storePaket(): void
    {
        $this->authorize('perlengkapan.create');
        $kegiatanId = $this->activeKegiatanId();
        if (!$kegiatanId) {
            redirect('/perlengkapan', ['error' => 'Pilih kegiatan aktif terlebih dahulu.']);
        }
        $katId = (int) ($_POST['kategori_peserta_id'] ?? 0);
        $barangIds = array_map('intval', (array) ($_POST['barang_ids'] ?? []));
        if (!$katId || empty($barangIds)) {
            redirect('/perlengkapan', ['error' => 'Pilih kategori peserta dan minimal satu barang.']);
        }

        Database::transaction(function () use ($kegiatanId, $katId, $barangIds) {
            Database::execute(
                "INSERT INTO paket_meeting (kegiatan_id, kategori_peserta_id, nama_paket, deskripsi) VALUES (?, ?, ?, ?)",
                [$kegiatanId, $katId, trim((string) $_POST['nama_paket']), trim((string) ($_POST['deskripsi'] ?? ''))]
            );
            $paketId = Database::lastInsertId();
            foreach ($barangIds as $bid) {
                Database::execute(
                    "INSERT IGNORE INTO paket_detail (paket_id, barang_id, jumlah) VALUES (?, ?, 1)",
                    [$paketId, $bid]
                );
            }
            // Sinkronkan hak penerimaan seluruh peserta berkategori tersebut
            $pesertas = Database::fetchAll("SELECT id FROM peserta WHERE kegiatan_id = ? AND kategori_peserta_id = ?", [$kegiatanId, $katId]);
            foreach ($pesertas as $p) {
                \App\Services\RegistrationService::syncHakPenerimaan($kegiatanId, (int) $p['id'], $katId);
            }
        });
        redirect('/perlengkapan', ['success' => 'Paket meeting & hak penerimaan peserta berhasil disimpan.']);
    }

    public function lookupPesertaHak(): void
    {
        $this->authorize('perlengkapan.view');
        $kegiatanId = $this->activeKegiatanId();
        $q = trim((string) ($_GET['q'] ?? ''));
        if (!$kegiatanId || $q === '') {
            $this->json(['success' => false, 'message' => 'Masukkan QR atau Nomor Registrasi peserta.'], 422);
        }
        $p = Database::fetchOne(
            "SELECT p.id, p.no_registrasi, p.snapshot_nama, mk.nama AS kategori_nama, uk.kode AS ukuran_kaos, pmi.nama AS pmi_nama
             FROM peserta p
             JOIN orang o ON o.id = p.orang_id
             LEFT JOIN master_kategori_peserta mk ON mk.id = p.kategori_peserta_id
             LEFT JOIN master_ukuran_kaos uk ON uk.id = p.ukuran_kaos_id
             LEFT JOIN pmi_kabupaten pmi ON pmi.id = p.snapshot_pmi_kabupaten_id
             WHERE p.kegiatan_id = ? AND (p.qr_token = ? OR p.no_registrasi = ? OR o.nik = ? OR LOWER(p.snapshot_nama) LIKE LOWER(?) OR p.id = ?)
             LIMIT 1",
            [$kegiatanId, $q, $q, $q, '%' . $q . '%', is_numeric($q) ? (int) $q : 0]
        );
        if (!$p) {
            $this->json(['success' => false, 'message' => 'Peserta tidak ditemukan pada kegiatan ini.'], 404);
        }

        $hak = Database::fetchAll(
            "SELECT hp.*, b.nama_barang, b.has_size, COALESCE(sb.stok_tersedia, 0) AS stok_tersedia
             FROM hak_penerimaan hp
             JOIN barang b ON b.id = hp.barang_id
             LEFT JOIN stok_barang sb ON sb.barang_id = b.id AND sb.kegiatan_id = hp.kegiatan_id
             WHERE hp.kegiatan_id = ? AND hp.peserta_id = ?",
            [$kegiatanId, $p['id']]
        );
        $this->json(['success' => true, 'peserta' => $p, 'hak' => $hak]);
    }

    public function distribute(): void
    {
        $this->authorize('perlengkapan.edit');
        $kegiatanId = $this->activeKegiatanId();
        $pesertaId = (int) ($_POST['peserta_id'] ?? 0);
        $barangIds = array_map('intval', (array) ($_POST['barang_ids'] ?? []));
        $metode = ($_POST['metode'] ?? 'manual') === 'qr' ? 'qr' : 'manual';
        $override = !empty($_POST['is_override']);
        $alasanOverride = trim((string) ($_POST['alasan_override'] ?? ''));

        if (!$kegiatanId || !$pesertaId || empty($barangIds)) {
            $this->respondDist(false, 'Pilih peserta dan minimal satu barang yang diserahkan.', 422);
        }

        try {
            $kode = Database::transaction(function () use ($kegiatanId, $pesertaId, $barangIds, $metode, $override, $alasanOverride) {
                $p = Database::fetchOne(
                    "SELECT p.*, uk.kode AS kaos_kode
                     FROM peserta p
                     LEFT JOIN master_ukuran_kaos uk ON uk.id = p.ukuran_kaos_id
                     WHERE p.id = ? AND p.kegiatan_id = ? FOR UPDATE",
                    [$pesertaId, $kegiatanId]
                );
                if (!$p) {
                    throw new \RuntimeException('Peserta tidak ditemukan.');
                }
                if ($override && !Rbac::can('perlengkapan.approve')) {
                    throw new \RuntimeException('Anda tidak memiliki otorisasi khusus distribusi ulang.');
                }
                if ($override && $alasanOverride === '') {
                    throw new \RuntimeException('Distribusi ulang wajib disertai alasan otorisasi.');
                }

                $kodeDist = 'DST-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
                Database::execute(
                    "INSERT INTO distribusi_barang (kegiatan_id, peserta_id, kode_distribusi, metode, petugas_id, tanda_tangan_data, catatan, is_override, alasan_override)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $kegiatanId, $pesertaId, $kodeDist, $metode, Auth::id(),
                        $_POST['tanda_tangan_data'] ?? null,
                        trim((string) ($_POST['catatan'] ?? '')),
                        $override ? 1 : 0,
                        $alasanOverride ?: null,
                    ]
                );
                $distId = Database::lastInsertId();

                foreach ($barangIds as $bid) {
                    $qty = max(1, (int) ($_POST['qty'][$bid] ?? 1));
                    $barang = Database::fetchOne("SELECT * FROM barang WHERE id = ?", [$bid]);
                    if (!$barang) {
                        throw new \RuntimeException("Barang ID {$bid} tidak ditemukan.");
                    }

                    // Cek apakah barang sudah pernah diterima sebelumnya
                    $sudahDiterima = (int) Database::fetchColumn(
                        "SELECT COALESCE(SUM(dd.jumlah),0)
                         FROM distribusi_detail dd
                         JOIN distribusi_barang db ON db.id = dd.distribusi_id
                         WHERE db.kegiatan_id = ? AND db.peserta_id = ? AND dd.barang_id = ?",
                        [$kegiatanId, $pesertaId, $bid]
                    );
                    $hak = Database::fetchOne(
                        "SELECT * FROM hak_penerimaan WHERE kegiatan_id = ? AND peserta_id = ? AND barang_id = ? FOR UPDATE",
                        [$kegiatanId, $pesertaId, $bid]
                    );
                    $maxHak = $hak ? (int) $hak['qty_hak'] : 1;

                    if (($sudahDiterima + $qty) > $maxHak && !$override) {
                        throw new \RuntimeException("Distribusi ganda ditolak: {$barang['nama_barang']} sudah diterima oleh {$p['snapshot_nama']}. Diperlukan otorisasi khusus untuk menyerahkan ulang.");
                    }

                    // Kunci dan cek stok tersedia
                    $stok = Database::fetchOne(
                        "SELECT * FROM stok_barang WHERE kegiatan_id = ? AND barang_id = ? FOR UPDATE",
                        [$kegiatanId, $bid]
                    );
                    if (!$stok || (int) $stok['stok_tersedia'] < $qty) {
                        $avail = (int) ($stok['stok_tersedia'] ?? 0);
                        throw new \RuntimeException("Stok {$barang['nama_barang']} tidak mencukupi (tersedia: {$avail}, diminta: {$qty}).");
                    }

                    $newStok = (int) $stok['stok_tersedia'] - $qty;
                    Database::execute("UPDATE stok_barang SET stok_tersedia = ? WHERE id = ?", [$newStok, $stok['id']]);
                    Database::execute(
                        "INSERT INTO stok_mutasi (kegiatan_id, barang_id, tipe, jumlah, stok_sesudah, referensi, keterangan, petugas_id)
                         VALUES (?, ?, 'keluar', ?, ?, ?, ?, ?)",
                        [$kegiatanId, $bid, $qty, $newStok, $kodeDist, "Diserahkan ke {$p['no_registrasi']}", Auth::id()]
                    );

                    Database::execute(
                        "INSERT INTO distribusi_detail (distribusi_id, barang_id, jumlah, ukuran_kaos) VALUES (?, ?, ?, ?)",
                        [$distId, $bid, $qty, $barang['has_size'] ? ($p['kaos_kode'] ?? null) : null]
                    );

                    if ($hak) {
                        $totTerima = $sudahDiterima + $qty;
                        $stHak = $totTerima >= $maxHak ? 'selesai' : 'sebagian';
                        Database::execute("UPDATE hak_penerimaan SET qty_diterima = ?, status = ? WHERE id = ?", [$totTerima, $stHak, $hak['id']]);
                    }
                }

                AuditLogger::log('perlengkapan', 'distribute', 'distribusi_barang', $distId, null, ['peserta_id' => $pesertaId, 'barang_ids' => $barangIds, 'override' => $override], 'Distribusi perlengkapan peserta', $kegiatanId);
                return $kodeDist;
            });

            $this->respondDist(true, "Distribusi perlengkapan berhasil dicatat (Kode: {$kode}).");
        } catch (\Throwable $e) {
            $this->respondDist(false, $e->getMessage(), 422);
        }
    }

    private function addStok(int $kegiatanId, int $barangId, int $qty, string $ket): void
    {
        $row = Database::fetchOne("SELECT * FROM stok_barang WHERE kegiatan_id = ? AND barang_id = ? FOR UPDATE", [$kegiatanId, $barangId]);
        if ($row) {
            $new = (int) $row['stok_tersedia'] + $qty;
            Database::execute("UPDATE stok_barang SET stok_awal = stok_awal + ?, stok_tersedia = ? WHERE id = ?", [$qty, $new, $row['id']]);
        } else {
            $new = $qty;
            Database::execute("INSERT INTO stok_barang (kegiatan_id, barang_id, stok_awal, stok_tersedia) VALUES (?, ?, ?, ?)", [$kegiatanId, $barangId, $qty, $qty]);
        }
        Database::execute(
            "INSERT INTO stok_mutasi (kegiatan_id, barang_id, tipe, jumlah, stok_sesudah, keterangan, petugas_id) VALUES (?, ?, 'masuk', ?, ?, ?, ?)",
            [$kegiatanId, $barangId, $qty, $new, $ket, Auth::id()]
        );
    }

    private function respondDist(bool $ok, string $msg, int $code = 200): never
    {
        if (is_ajax()) {
            $this->json(['success' => $ok, 'message' => $msg], $ok ? 200 : $code);
        }
        redirect('/perlengkapan', [$ok ? 'success' : 'error' => $msg]);
    }
}
