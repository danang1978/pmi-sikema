<?php
declare(strict_types=1);

namespace App\Modules\Akomodasi;

use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Services\DataTableService;
use App\Services\PdfService;

class AkomodasiController extends Controller
{
    public function index(): void
    {
        $this->authorize('akomodasi.view');
        $kegiatanId = $this->activeKegiatanId();
        $kamarList = [];
        $belumDapatKamarTotal = 0;
        $hotels = Database::fetchAll("SELECT * FROM hotel WHERE is_active = 1 ORDER BY nama_hotel ASC");
        $jenisKamar = Database::fetchAll("SELECT * FROM master_jenis_kamar WHERE is_active = 1");

        if ($kegiatanId) {
            $kamarList = Database::fetchAll(
                "SELECT km.*, h.nama_hotel, mjk.nama AS jenis_nama,
                        (SELECT COUNT(*) FROM kamar_penghuni kph WHERE kph.kamar_id = km.id AND kph.status_huni IN ('terjadwal','checkin')) AS terisi
                 FROM kamar km
                 JOIN hotel h ON h.id = km.hotel_id
                 LEFT JOIN master_jenis_kamar mjk ON mjk.id = km.jenis_kamar_id
                 WHERE km.kegiatan_id = ?
                 ORDER BY h.nama_hotel ASC, km.lantai ASC, km.nomor_kamar ASC",
                [$kegiatanId]
            );

            $belumDapatKamarTotal = (int) Database::fetchColumn(
                "SELECT COUNT(*)
                 FROM peserta p
                 WHERE p.kegiatan_id = ? AND p.status_pendaftaran NOT IN ('ditolak','batal')
                   AND p.id NOT IN (SELECT peserta_id FROM kamar_penghuni WHERE kegiatan_id = ? AND status_huni IN ('terjadwal','checkin'))",
                [$kegiatanId, $kegiatanId]
            );
        }

        $this->render('admin/akomodasi/index', [
            'pageTitle' => 'Akomodasi & Manajemen Kamar',
            'breadcrumbs' => [['label' => 'Akomodasi & Kamar']],
            'kegiatanId' => $kegiatanId,
            'kamarList' => $kamarList,
            'belumDapatKamarTotal' => $belumDapatKamarTotal,
            'hotels' => $hotels,
            'jenisKamar' => $jenisKamar,
        ]);
    }

    public function lookupPeserta(): void
    {
        $this->authorize('akomodasi.view');
        $kegiatanId = $this->activeKegiatanId();
        $q = trim((string) ($_GET['q'] ?? ''));
        if (!$kegiatanId || $q === '') {
            $this->json(['success' => false, 'message' => 'Scan QR atau masukkan No. Registrasi / NIK / Nama peserta.'], 422);
        }

        $other = Database::fetchOne(
            "SELECT k.nama_kegiatan FROM peserta p JOIN kegiatan k ON k.id = p.kegiatan_id WHERE p.qr_token = ? AND p.kegiatan_id != ?",
            [$q, $kegiatanId]
        );
        if ($other) {
            $this->json(['success' => false, 'message' => "QR Code milik kegiatan lain ({$other['nama_kegiatan']})."], 422);
        }

        $rows = Database::fetchAll(
            "SELECT p.id AS peserta_id, p.no_registrasi, p.snapshot_nama, p.snapshot_jenis_kelamin,
                    p.tanggal_datang, p.tanggal_pulang, p.qr_token,
                    o.nik, pk.nama AS pmi_nama, mk.nama AS kategori_nama, fs.uuid AS foto_uuid,
                    (SELECT CONCAT(h2.nama_hotel, ' Kamar ', km2.nomor_kamar)
                     FROM kamar_penghuni kph2
                     JOIN kamar km2 ON km2.id = kph2.kamar_id
                     JOIN hotel h2 ON h2.id = km2.hotel_id
                     WHERE kph2.peserta_id = p.id AND kph2.kegiatan_id = p.kegiatan_id AND kph2.status_huni IN ('terjadwal','checkin')
                     LIMIT 1) AS kamar_aktif
             FROM peserta p
             JOIN orang o ON o.id = p.orang_id
             LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
             LEFT JOIN master_kategori_peserta mk ON mk.id = p.kategori_peserta_id
             LEFT JOIN file_storage fs ON fs.id = p.snapshot_foto_file_id
             WHERE p.kegiatan_id = ? AND p.status_pendaftaran NOT IN ('ditolak','batal')
               AND (p.qr_token = ? OR p.no_registrasi = ? OR o.nik = ? OR LOWER(p.snapshot_nama) LIKE LOWER(?) OR LOWER(pk.nama) LIKE LOWER(?))
             LIMIT 10",
            [$kegiatanId, $q, $q, $q, '%' . $q . '%', '%' . $q . '%']
        );

        foreach ($rows as &$r) {
            $r['foto_url'] = !empty($r['foto_uuid']) ? url('/file/orang-foto/' . $r['foto_uuid']) : url('/assets/images/default-avatar.svg');
        }

        if (empty($rows)) {
            $this->json(['success' => false, 'message' => 'Peserta tidak ditemukan pada kegiatan aktif ini.'], 404);
        }
        $this->json(['success' => true, 'data' => $rows]);
    }

    public function datatables(): void
    {
        $this->authorize('akomodasi.view');
        $kegiatanId = $this->activeKegiatanId();
        if (!$kegiatanId) {
            $this->json(['draw' => (int) ($_GET['draw'] ?? 1), 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []]);
        }

        $baseWhere = ["kph.kegiatan_id = ?", "kph.status_huni IN ('terjadwal','checkin')"];
        $baseParams = [$kegiatanId];
        $where = $baseWhere;
        $params = $baseParams;

        $search = trim((string) ($_GET['search']['value'] ?? ''));
        if ($search !== '') {
            $where[] = "(h.nama_hotel LIKE ? OR km.nomor_kamar LIKE ? OR p.snapshot_nama LIKE ? OR p.no_registrasi LIKE ? OR pk.nama LIKE ?)";
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $totalSql = "SELECT COUNT(*) FROM kamar_penghuni kph WHERE " . implode(' AND ', $baseWhere);
        $fromWhere = "FROM kamar_penghuni kph
                      JOIN kamar km ON km.id = kph.kamar_id
                      JOIN hotel h ON h.id = km.hotel_id
                      JOIN peserta p ON p.id = kph.peserta_id
                      LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
                      WHERE " . implode(' AND ', $where);
        $filteredSql = ($search === '') ? $totalSql : "SELECT COUNT(*) {$fromWhere}";

        $res = DataTableService::paginate(
            $totalSql,
            $baseParams,
            $fromWhere,
            $params,
            "kph.id, kph.tanggal_checkin, kph.tanggal_checkout, kph.status_huni,
             km.nomor_kamar, h.nama_hotel, p.no_registrasi, p.snapshot_nama, p.snapshot_jenis_kelamin, pk.nama AS pmi_nama",
            [
                0 => 'h.nama_hotel',
                1 => 'p.snapshot_nama',
                2 => 'pk.nama',
                3 => 'kph.tanggal_checkin',
                4 => 'kph.status_huni',
            ],
            'h.nama_hotel ASC, km.nomor_kamar ASC',
            $_GET,
            $filteredSql
        );
        $this->json($res);
    }

    public function storeKamar(): void
    {
        $this->authorize('akomodasi.create');
        $kegiatanId = $this->activeKegiatanId();
        if (!$kegiatanId) {
            redirect('/akomodasi', ['error' => 'Pilih kegiatan aktif terlebih dahulu.']);
        }
        try {
            Database::execute(
                "INSERT INTO kamar (kegiatan_id, hotel_id, jenis_kamar_id, gedung, lantai, nomor_kamar, kapasitas, jenis_tempat_tidur, peruntukan_gender, status, catatan)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'tersedia', ?)",
                [
                    $kegiatanId,
                    (int) $_POST['hotel_id'],
                    !empty($_POST['jenis_kamar_id']) ? (int) $_POST['jenis_kamar_id'] : null,
                    trim((string) ($_POST['gedung'] ?? '')),
                    trim((string) ($_POST['lantai'] ?? '')),
                    trim((string) $_POST['nomor_kamar']),
                    max(1, (int) ($_POST['kapasitas'] ?? 2)),
                    trim((string) ($_POST['jenis_tempat_tidur'] ?? 'Twin')),
                    $_POST['peruntukan_gender'] ?? 'campur',
                    trim((string) ($_POST['catatan'] ?? '')),
                ]
            );
            AuditLogger::log('akomodasi', 'create_kamar', 'kamar', Database::lastInsertId(), null, $_POST, 'Menambah kamar akomodasi', $kegiatanId);
            redirect('/akomodasi', ['success' => 'Kamar berhasil ditambahkan.']);
        } catch (\Throwable $e) {
            redirect('/akomodasi', ['error' => 'Gagal menambah kamar: ' . $e->getMessage()]);
        }
    }

    public function assign(): void
    {
        $this->authorize('akomodasi.edit');
        $kegiatanId = $this->activeKegiatanId();
        $kamarId = (int) ($_POST['kamar_id'] ?? 0);
        $pesertaId = (int) ($_POST['peserta_id'] ?? 0);
        $qrOrCode = trim((string) ($_POST['qr_token'] ?? ''));
        $tglIn = (string) ($_POST['tanggal_checkin'] ?? '');
        $tglOut = (string) ($_POST['tanggal_checkout'] ?? '');

        if ($kegiatanId && !$pesertaId && $qrOrCode !== '') {
            $pesertaId = (int) Database::fetchColumn(
                "SELECT p.id FROM peserta p JOIN orang o ON o.id = p.orang_id
                 WHERE p.kegiatan_id = ? AND (p.qr_token = ? OR p.no_registrasi = ? OR o.nik = ?)
                 LIMIT 1",
                [$kegiatanId, $qrOrCode, $qrOrCode, $qrOrCode]
            );
        }

        if (!$kegiatanId || !$kamarId || !$pesertaId || $tglIn === '' || $tglOut === '') {
            $msg = 'Pilih kamar, scan/pilih peserta, dan lengkapi tanggal menginap.';
            if (is_ajax()) $this->json(['success' => false, 'message' => $msg], 422);
            redirect('/akomodasi', ['error' => $msg]);
        }

        try {
            Database::transaction(function () use ($kegiatanId, $kamarId, $pesertaId, $tglIn, $tglOut) {
                $kamar = Database::fetchOne("SELECT * FROM kamar WHERE id = ? AND kegiatan_id = ? FOR UPDATE", [$kamarId, $kegiatanId]);
                if (!$kamar) {
                    throw new \RuntimeException('Kamar tidak ditemukan.');
                }

                $peserta = Database::fetchOne("SELECT * FROM peserta WHERE id = ? AND kegiatan_id = ?", [$pesertaId, $kegiatanId]);
                if (!$peserta) {
                    throw new \RuntimeException('Peserta tidak ditemukan.');
                }

                // Cek kapasitas kamar
                $terisi = (int) Database::fetchColumn(
                    "SELECT COUNT(*) FROM kamar_penghuni WHERE kamar_id = ? AND status_huni IN ('terjadwal','checkin')",
                    [$kamarId]
                );
                if ($terisi >= (int) $kamar['kapasitas']) {
                    throw new \RuntimeException("Penempatan ditolak: Kapasitas kamar {$kamar['nomor_kamar']} ({$kamar['kapasitas']} orang) sudah penuh.");
                }

                // Cek overlap periode menginap peserta yang sama
                $overlap = Database::fetchOne(
                    "SELECT kp.id, km.nomor_kamar
                     FROM kamar_penghuni kp
                     JOIN kamar km ON km.id = kp.kamar_id
                     WHERE kp.kegiatan_id = ? AND kp.peserta_id = ? AND kp.status_huni IN ('terjadwal','checkin')
                       AND kp.tanggal_checkin <= ? AND kp.tanggal_checkout >= ?",
                    [$kegiatanId, $pesertaId, $tglOut, $tglIn]
                );
                if ($overlap) {
                    throw new \RuntimeException("Penempatan ganda ditolak: Peserta sudah menempati kamar {$overlap['nomor_kamar']} pada rentang tanggal yang bertabrakan.");
                }

                // Cek aturan gender kegiatan & kamar
                $aturanGender = Database::fetchColumn("SELECT aturan_gender_kamar FROM kegiatan_pengaturan WHERE kegiatan_id = ?", [$kegiatanId]) ?: 'pisah';
                if (in_array($kamar['peruntukan_gender'], ['L', 'P'], true) && $kamar['peruntukan_gender'] !== $peserta['snapshot_jenis_kelamin']) {
                    throw new \RuntimeException("Kamar {$kamar['nomor_kamar']} khusus jenis kelamin {$kamar['peruntukan_gender']}.");
                }
                if ($aturanGender === 'pisah' && $kamar['peruntukan_gender'] !== 'vip') {
                    $otherGender = Database::fetchColumn(
                        "SELECT p.snapshot_jenis_kelamin
                         FROM kamar_penghuni kph
                         JOIN peserta p ON p.id = kph.peserta_id
                         WHERE kph.kamar_id = ? AND kph.status_huni IN ('terjadwal','checkin')
                         LIMIT 1",
                        [$kamarId]
                    );
                    if ($otherGender && $otherGender !== $peserta['snapshot_jenis_kelamin']) {
                        throw new \RuntimeException("Aturan kegiatan memisahkan kamar Laki-laki dan Perempuan. Kamar sudah berisi peserta berjenis kelamin {$otherGender}.");
                    }
                }

                Database::execute(
                    "INSERT INTO kamar_penghuni (kegiatan_id, kamar_id, peserta_id, tanggal_checkin, tanggal_checkout, status_huni, petugas_id)
                     VALUES (?, ?, ?, ?, ?, 'terjadwal', ?)",
                    [$kegiatanId, $kamarId, $pesertaId, $tglIn, $tglOut, Auth::id()]
                );
                $newTerisi = $terisi + 1;
                if ($newTerisi >= (int) $kamar['kapasitas']) {
                    Database::execute("UPDATE kamar SET status = 'penuh' WHERE id = ?", [$kamarId]);
                }

                Database::execute(
                    "INSERT INTO kamar_riwayat (kegiatan_id, peserta_id, kamar_baru_id, aksi, keterangan, petugas_id)
                     VALUES (?, ?, ?, 'penempatan', ?, ?)",
                    [$kegiatanId, $pesertaId, $kamarId, "Penempatan kamar {$kamar['nomor_kamar']} ({$tglIn} s/d {$tglOut})", Auth::id()]
                );
                AuditLogger::log('akomodasi', 'assign_kamar', 'kamar_penghuni', $pesertaId, null, ['kamar_id' => $kamarId], 'Penempatan kamar peserta', $kegiatanId);
            });
            redirect('/akomodasi', ['success' => 'Peserta berhasil ditempatkan di kamar.']);
        } catch (\Throwable $e) {
            redirect('/akomodasi', ['error' => $e->getMessage()]);
        }
    }

    public function actionPenghuni(string $id): void
    {
        $this->authorize('akomodasi.edit');
        $kphId = (int) $id;
        $aksi = (string) ($_POST['aksi'] ?? '');

        Database::transaction(function () use ($kphId, $aksi) {
            $kph = Database::fetchOne("SELECT * FROM kamar_penghuni WHERE id = ? FOR UPDATE", [$kphId]);
            if (!$kph) {
                throw new \RuntimeException('Data penghuni tidak ditemukan.');
            }
            if ($aksi === 'checkin') {
                Database::execute("UPDATE kamar_penghuni SET status_huni = 'checkin', waktu_checkin_aktual = NOW() WHERE id = ?", [$kphId]);
            } elseif ($aksi === 'checkout') {
                Database::execute("UPDATE kamar_penghuni SET status_huni = 'checkout', waktu_checkout_aktual = NOW() WHERE id = ?", [$kphId]);
                Database::execute("UPDATE kamar SET status = 'tersedia' WHERE id = ?", [$kph['kamar_id']]);
            } elseif ($aksi === 'batal') {
                Database::execute("UPDATE kamar_penghuni SET status_huni = 'batal' WHERE id = ?", [$kphId]);
                Database::execute("UPDATE kamar SET status = 'tersedia' WHERE id = ?", [$kph['kamar_id']]);
            }
            Database::execute(
                "INSERT INTO kamar_riwayat (kegiatan_id, peserta_id, kamar_lama_id, aksi, keterangan, petugas_id)
                 VALUES (?, ?, ?, ?, ?, ?)",
                [$kph['kegiatan_id'], $kph['peserta_id'], $kph['kamar_id'], $aksi === 'batal' ? 'pembatalan' : $aksi, 'Status huni diperbarui: ' . $aksi, Auth::id()]
            );
            AuditLogger::log('akomodasi', $aksi, 'kamar_penghuni', $kphId, ['status' => $kph['status_huni']], ['status' => $aksi], 'Update status kamar penghuni', (int) $kph['kegiatan_id']);
        });

        redirect('/akomodasi', ['success' => 'Status penghuni kamar diperbarui.']);
    }

    public function roomingListPdf(): void
    {
        $this->authorize('akomodasi.export');
        $kegiatanId = $this->activeKegiatanId();
        $keg = Database::fetchOne("SELECT * FROM kegiatan WHERE id = ?", [$kegiatanId]);
        $rows = Database::fetchAll(
            "SELECT h.nama_hotel, km.gedung, km.lantai, km.nomor_kamar, km.kapasitas,
                    p.no_registrasi, p.snapshot_nama, p.snapshot_jenis_kelamin, pk.nama AS pmi_nama,
                    kph.tanggal_checkin, kph.tanggal_checkout, kph.status_huni
             FROM kamar_penghuni kph
             JOIN kamar km ON km.id = kph.kamar_id
             JOIN hotel h ON h.id = km.hotel_id
             JOIN peserta p ON p.id = kph.peserta_id
             LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
             WHERE kph.kegiatan_id = ? AND kph.status_huni IN ('terjadwal','checkin')
             ORDER BY h.nama_hotel ASC, km.nomor_kamar ASC, p.snapshot_nama ASC",
            [$kegiatanId]
        );

        $kop = PdfService::kopSuratHtml($keg, 'ROOMING LIST AKOMODASI HOTEL');
        $tr = '';
        $no = 1;
        foreach ($rows as $r) {
            $tr .= '<tr><td>' . ($no++) . '</td><td>' . e($r['nama_hotel']) . '</td><td><strong>' . e($r['nomor_kamar']) . '</strong> (Lt ' . e($r['lantai']) . ')</td><td>' . e($r['snapshot_nama']) . ' (' . e($r['snapshot_jenis_kelamin']) . ')</td><td>' . e($r['pmi_nama'] ?? '-') . '</td><td>' . e($r['tanggal_checkin']) . ' s.d. ' . e($r['tanggal_checkout']) . '</td><td>' . e($r['status_huni']) . '</td></tr>';
        }
        if ($tr === '') $tr = '<tr><td colspan="7" style="text-align:center;">Belum ada penempatan kamar.</td></tr>';

        $html = "<html><head><meta charset='utf-8'><style>body{font-family:Helvetica,sans-serif;font-size:10px;} table.data{width:100%;border-collapse:collapse;} table.data th,table.data td{border:1px solid #D1D5DB;padding:5px;} table.data th{background:#C8102E;color:#fff;}</style></head><body>{$kop}<table class='data'><thead><tr><th>No</th><th>Hotel</th><th>No. Kamar</th><th>Nama Penghuni</th><th>Asal PMI</th><th>Periode Menginap</th><th>Status</th></tr></thead><tbody>{$tr}</tbody></table></body></html>";
        PdfService::streamHtml($html, 'rooming_list_hotel.pdf');
    }
}
