<?php
declare(strict_types=1);

namespace App\Modules\Laporan;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Rbac;
use App\Services\DataTableService;
use App\Services\ExcelService;
use App\Services\PdfService;

class LaporanController extends Controller
{
    public const REPORTS = [
        '1' => '1. Daftar Seluruh Peserta',
        '2' => '2. Peserta per Kabupaten/Kota',
        '3' => '3. Peserta per Kategori',
        '4' => '4. Pendaftaran Mandiri',
        '5' => '5. Pendaftaran Kolektif',
        '6' => '6. Kelengkapan Foto Peserta',
        '7' => '7. Kelengkapan Surat Tugas',
        '8' => '8. Status Verifikasi Dokumen',
        '9' => '9. Peserta Hadir (Check-In)',
        '10' => '10. Peserta Belum Hadir (Check-In)',
        '11' => '11. Presensi per Agenda',
        '12' => '12. Presensi per Peserta',
        '13' => '13. Rekap Keterlambatan dan Izin',
        '14' => '14. Rooming List Akomodasi',
        '15' => '15. Rekap Kamar Hotel',
        '16' => '16. Rekap Ukuran Kaos',
        '17' => '17. Penerima Souvenir',
        '18' => '18. Distribusi Seluruh Barang',
        '19' => '19. Peserta Belum Menerima Perlengkapan',
        '20' => '20. Rekap Cetak ID Card',
        '21' => '21. Rekap Penerbitan Sertifikat',
        '22' => '22. Daftar Materi Kegiatan',
        '23' => '23. Statistik Unduhan Materi',
        '24' => '24. Laporan Aktivitas Panitia (Audit Log)',
    ];

    public function index(): void
    {
        $this->authorize('laporan.view');
        $kegiatanId = !empty($_GET['kegiatan_id']) ? (int) $_GET['kegiatan_id'] : ($this->activeKegiatanId() ?? 0);
        $reportId = (string) ($_GET['report'] ?? '1');
        if (!isset(self::REPORTS[$reportId])) {
            $reportId = '1';
        }

        $filters = [
            'kegiatan_id' => $kegiatanId,
            'tanggal_dari' => trim((string) ($_GET['tanggal_dari'] ?? '')),
            'tanggal_sampai' => trim((string) ($_GET['tanggal_sampai'] ?? '')),
            'pmi_kabupaten_id' => Rbac::isKabKotaScoped() ? (string) Rbac::kabupatenId() : trim((string) ($_GET['pmi_kabupaten_id'] ?? '')),
            'kategori_id' => trim((string) ($_GET['kategori_id'] ?? '')),
            'status' => trim((string) ($_GET['status'] ?? '')),
        ];

        $export = (string) ($_GET['export'] ?? '');
        if ($export === 'excel' || $export === 'pdf') {
            $this->authorize('laporan.export');
            [$headers, $rows] = $kegiatanId ? $this->buildReport($reportId, $filters) : [['Info'], [['Pilih kegiatan aktif untuk menampilkan laporan']]];
            if ($export === 'excel') {
                ExcelService::exportTable(self::REPORTS[$reportId], $headers, $rows, 'laporan_' . $reportId . '_' . date('YmdHis') . '.xlsx');
            }
            $keg = $kegiatanId ? Database::fetchOne("SELECT * FROM kegiatan WHERE id = ?", [$kegiatanId]) : null;
            $kop = PdfService::kopSuratHtml($keg, self::REPORTS[$reportId]);
            $th = '';
            foreach ($headers as $h) $th .= '<th>' . e($h) . '</th>';
            $tbody = '';
            foreach ($rows as $r) {
                $tbody .= '<tr>';
                foreach ($r as $cell) $tbody .= '<td>' . e((string) $cell) . '</td>';
                $tbody .= '</tr>';
            }
            if ($tbody === '') $tbody = '<tr><td colspan="' . count($headers) . '" style="text-align:center;">Tidak ada data.</td></tr>';
            $html = "<html><head><meta charset='utf-8'><style>body{font-family:Helvetica,sans-serif;font-size:9.5px;} table.r{width:100%;border-collapse:collapse;} table.r th,table.r td{border:1px solid #D1D5DB;padding:4px 6px;} table.r th{background:#C8102E;color:#fff;}</style></head><body>{$kop}<table class='r'><thead><tr>{$th}</tr></thead><tbody>{$tbody}</tbody></table></body></html>";
            PdfService::streamHtml($html, 'laporan_' . $reportId . '.pdf', 'A4', count($headers) > 6 ? 'landscape' : 'portrait');
        }

        $spec = $kegiatanId ? $this->buildReportSpec($reportId, $filters) : ['headers' => ['Info'], 'sql' => '', 'params' => []];
        $headers = $spec['headers'];

        $pmiList = Database::fetchAll("SELECT id, nama FROM pmi_kabupaten WHERE is_active = 1 ORDER BY tipe='provinsi' DESC, nama ASC");
        $kategoriList = Database::fetchAll("SELECT id, nama FROM master_kategori_peserta WHERE is_active = 1");

        $this->render('admin/laporan/index', [
            'pageTitle' => 'Pusat Laporan Terintegrasi (24 Laporan)',
            'breadcrumbs' => [['label' => 'Laporan']],
            'reports' => self::REPORTS,
            'activeReport' => $reportId,
            'filters' => $filters,
            'headers' => $headers,
            'pmiList' => $pmiList,
            'kategoriList' => $kategoriList,
            'isKabScoped' => Rbac::isKabKotaScoped(),
        ]);
    }

    public function datatables(): void
    {
        $this->authorize('laporan.view');
        $kegiatanId = !empty($_GET['kegiatan_id']) ? (int) $_GET['kegiatan_id'] : ($this->activeKegiatanId() ?? 0);
        $reportId = (string) ($_GET['report'] ?? '1');
        if (!isset(self::REPORTS[$reportId])) {
            $reportId = '1';
        }
        $req = DataTableService::parseRequest($_GET);
        if (!$kegiatanId) {
            $this->json(['draw' => $req['draw'], 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []]);
        }

        $filters = [
            'kegiatan_id' => $kegiatanId,
            'tanggal_dari' => trim((string) ($_GET['tanggal_dari'] ?? '')),
            'tanggal_sampai' => trim((string) ($_GET['tanggal_sampai'] ?? '')),
            'pmi_kabupaten_id' => Rbac::isKabKotaScoped() ? (string) Rbac::kabupatenId() : trim((string) ($_GET['pmi_kabupaten_id'] ?? '')),
            'kategori_id' => trim((string) ($_GET['kategori_id'] ?? '')),
            'status' => trim((string) ($_GET['status'] ?? '')),
        ];

        $spec = $this->buildReportSpec($reportId, $filters);
        $sql = $spec['sql'];
        $params = $spec['params'];
        if ($sql === '') {
            $this->json(['draw' => $req['draw'], 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []]);
        }

        $baseSqlNoLimit = preg_replace('/\s+LIMIT\s+\d+\s*$/i', '', $sql);
        $recordsTotal = (int) Database::fetchColumn("SELECT COUNT(*) FROM ({$baseSqlNoLimit}) AS _dt_tot", $params);

        $outerWhere = '';
        $filterParams = $params;
        if ($req['search'] !== '') {
            // Filter cleanly over columns via derived table
            $probe = Database::fetchOne("SELECT * FROM ({$baseSqlNoLimit}) AS _dt_probe LIMIT 1", $params);
            if ($probe) {
                $conds = [];
                $like = '%' . $req['search'] . '%';
                foreach (array_keys($probe) as $colName) {
                    $safeCol = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $colName);
                    $conds[] = "CAST(_dt_src.`{$safeCol}` AS CHAR) LIKE ?";
                    $filterParams[] = $like;
                }
                if ($conds) {
                    $outerWhere = ' WHERE (' . implode(' OR ', $conds) . ')';
                }
            }
        }

        $recordsFiltered = ($outerWhere === '')
            ? $recordsTotal
            : (int) Database::fetchColumn("SELECT COUNT(*) FROM ({$baseSqlNoLimit}) AS _dt_src{$outerWhere}", $filterParams);

        $stmt = Database::query(
            "SELECT _dt_src.* FROM ({$baseSqlNoLimit}) AS _dt_src{$outerWhere} LIMIT {$req['length']} OFFSET {$req['start']}",
            $filterParams
        );
        $rawRows = $stmt->fetchAll(\PDO::FETCH_NUM);
        $data = [];
        foreach ($rawRows as $i => $vals) {
            $data[] = array_merge([$req['start'] + $i + 1], $vals);
        }

        $this->json([
            'draw' => $req['draw'],
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    private function buildReport(string $id, array $f): array
    {
        $spec = $this->buildReportSpec($id, $f);
        if ($spec['sql'] === '') {
            return [$spec['headers'], []];
        }
        $stmt = Database::query($spec['sql'], $spec['params']);
        $rows = $stmt->fetchAll(\PDO::FETCH_NUM);
        return [$spec['headers'], $rows];
    }

    private function buildReportSpec(string $id, array $f): array
    {
        $kegId = (int) $f['kegiatan_id'];
        $pWhere = ["p.kegiatan_id = ?"];
        $pParams = [$kegId];
        if (!empty($f['pmi_kabupaten_id'])) {
            $pWhere[] = "p.snapshot_pmi_kabupaten_id = ?";
            $pParams[] = (int) $f['pmi_kabupaten_id'];
        }
        if (!empty($f['kategori_id'])) {
            $pWhere[] = "p.kategori_peserta_id = ?";
            $pParams[] = (int) $f['kategori_id'];
        }
        if (!empty($f['status'])) {
            $pWhere[] = "p.status_pendaftaran = ?";
            $pParams[] = $f['status'];
        }
        if (!empty($f['tanggal_dari'])) {
            $pWhere[] = "DATE(p.created_at) >= ?";
            $pParams[] = $f['tanggal_dari'];
        }
        if (!empty($f['tanggal_sampai'])) {
            $pWhere[] = "DATE(p.created_at) <= ?";
            $pParams[] = $f['tanggal_sampai'];
        }
        $pwSql = implode(' AND ', $pWhere);
        $jabatanExpr = "COALESCE(NULLIF(p.snapshot_jabatan,''), NULLIF(p.jabatan_kegiatan,''), '-')";

        switch ($id) {
            case '1':
            case '4':
            case '5':
            case '8':
                $extra = $id === '4' ? " AND p.jalur_pendaftaran='mandiri'" : ($id === '5' ? " AND p.jalur_pendaftaran='kolektif'" : "");
                $jabFullExpr = "COALESCE(NULLIF(p.snapshot_jabatan,''), NULLIF(o.jabatan_teks,''), NULLIF(p.jabatan_kegiatan,''), '-')";
                return [
                    'headers' => ['No Reg', 'NIK', 'Nama Peserta', 'JK', 'Asal PMI', 'Jabatan', 'Kategori', 'Jalur', 'Verifikasi Dok', 'Status Daftar'],
                    'sql' => "SELECT p.no_registrasi AS c0, o.nik AS c1, p.snapshot_nama AS c2, p.snapshot_jenis_kelamin AS c3, pk.nama AS c4, {$jabFullExpr} AS c5, mk.nama AS c6, p.jalur_pendaftaran AS c7, p.status_verifikasi_dokumen AS c8, p.status_pendaftaran AS c9
                              FROM peserta p JOIN orang o ON o.id=p.orang_id LEFT JOIN pmi_kabupaten pk ON pk.id=p.snapshot_pmi_kabupaten_id LEFT JOIN master_kategori_peserta mk ON mk.id=p.kategori_peserta_id
                              WHERE {$pwSql} {$extra} ORDER BY p.no_registrasi ASC",
                    'params' => $pParams,
                ];

            case '2':
                return [
                    'headers' => ['PMI Kabupaten/Kota', 'Total Peserta', 'Disetujui'],
                    'sql' => "SELECT COALESCE(pk.nama,'Belum Diisi') AS c0, COUNT(*) AS c1,
                                     SUM(CASE WHEN p.status_pendaftaran='disetujui' THEN 1 ELSE 0 END) AS c2
                              FROM peserta p LEFT JOIN pmi_kabupaten pk ON pk.id=p.snapshot_pmi_kabupaten_id
                              WHERE {$pwSql} GROUP BY pk.id, pk.nama ORDER BY c1 DESC",
                    'params' => $pParams,
                ];

            case '3':
                return [
                    'headers' => ['Kategori Peserta', 'Jumlah'],
                    'sql' => "SELECT mk.nama AS c0, COUNT(*) AS c1 FROM peserta p JOIN master_kategori_peserta mk ON mk.id=p.kategori_peserta_id WHERE {$pwSql} GROUP BY mk.id, mk.nama ORDER BY c1 DESC",
                    'params' => $pParams,
                ];

            case '6':
            case '7':
                $jenis = $id === '6' ? 'foto' : 'surat_tugas';
                return [
                    'headers' => ['No Reg', 'Nama Peserta', 'Asal PMI', $id === '6' ? 'Kelengkapan Foto' : 'Kelengkapan Surat Tugas'],
                    'sql' => "SELECT p.no_registrasi AS c0, p.snapshot_nama AS c1, pk.nama AS c2,
                                     IF(EXISTS(SELECT 1 FROM peserta_dokumen pd WHERE pd.peserta_id=p.id AND pd.jenis_dokumen='{$jenis}'), 'Lengkap', 'Belum Ada') AS c3
                              FROM peserta p LEFT JOIN pmi_kabupaten pk ON pk.id=p.snapshot_pmi_kabupaten_id
                              WHERE {$pwSql} ORDER BY c3 ASC, p.snapshot_nama ASC",
                    'params' => $pParams,
                ];

            case '9':
            case '10':
                $cond = $id === '9' ? "ru.status_checkin = 'sudah_hadir'" : "(ru.status_checkin IS NULL OR ru.status_checkin != 'sudah_hadir')";
                return [
                    'headers' => ['No Reg', 'Nama Peserta', 'Asal PMI', 'Jabatan', 'Kategori', 'Status Check-In', 'Waktu'],
                    'sql' => "SELECT p.no_registrasi AS c0, p.snapshot_nama AS c1, pk.nama AS c2, {$jabatanExpr} AS c3, mk.nama AS c4, COALESCE(ru.status_checkin,'belum_hadir') AS c5, COALESCE(ru.waktu_checkin,'-') AS c6
                              FROM peserta p LEFT JOIN pmi_kabupaten pk ON pk.id=p.snapshot_pmi_kabupaten_id LEFT JOIN master_kategori_peserta mk ON mk.id=p.kategori_peserta_id LEFT JOIN registrasi_ulang ru ON ru.peserta_id=p.id
                              WHERE {$pwSql} AND {$cond} ORDER BY p.snapshot_nama ASC",
                    'params' => $pParams,
                ];

            case '11':
                return [
                    'headers' => ['Tanggal', 'Nama Agenda', 'Hadir', 'Terlambat', 'Izin/Sakit'],
                    'sql' => "SELECT a.tanggal AS c0, a.nama_agenda AS c1,
                                     SUM(CASE WHEN pr.status_presensi='hadir' THEN 1 ELSE 0 END) AS c2,
                                     SUM(CASE WHEN pr.status_presensi='terlambat' THEN 1 ELSE 0 END) AS c3,
                                     SUM(CASE WHEN pr.status_presensi IN ('izin','sakit') THEN 1 ELSE 0 END) AS c4
                              FROM agenda a LEFT JOIN presensi pr ON pr.agenda_id=a.id
                              WHERE a.kegiatan_id = ? GROUP BY a.id, a.tanggal, a.urutan, a.nama_agenda ORDER BY a.tanggal ASC, a.urutan ASC, a.jam_mulai ASC",
                    'params' => [$kegId],
                ];

            case '12':
                return [
                    'headers' => ['No Reg', 'Nama Peserta', 'Asal PMI', 'Jabatan', 'Tercatat', 'Hadir'],
                    'sql' => "SELECT p.no_registrasi AS c0, p.snapshot_nama AS c1, pk.nama AS c2,
                                     {$jabatanExpr} AS c3,
                                     COUNT(pr.id) AS c4,
                                     SUM(CASE WHEN pr.status_presensi IN ('hadir','terlambat') THEN 1 ELSE 0 END) AS c5
                              FROM peserta p LEFT JOIN pmi_kabupaten pk ON pk.id=p.snapshot_pmi_kabupaten_id LEFT JOIN presensi pr ON pr.peserta_id=p.id
                              WHERE {$pwSql} GROUP BY p.id, p.no_registrasi, p.snapshot_nama, pk.nama, p.snapshot_jabatan, p.jabatan_kegiatan ORDER BY p.snapshot_nama ASC",
                    'params' => $pParams,
                ];

            case '13':
                return [
                    'headers' => ['Agenda', 'No Reg', 'Nama', 'Asal PMI', 'Status', 'Alasan'],
                    'sql' => "SELECT a.nama_agenda AS c0, p.no_registrasi AS c1, p.snapshot_nama AS c2, pk.nama AS c3, pr.status_presensi AS c4, pr.keterangan AS c5
                              FROM presensi pr JOIN agenda a ON a.id=pr.agenda_id JOIN peserta p ON p.id=pr.peserta_id LEFT JOIN pmi_kabupaten pk ON pk.id=p.snapshot_pmi_kabupaten_id
                              WHERE {$pwSql} AND pr.status_presensi IN ('terlambat','izin','sakit') ORDER BY a.tanggal ASC",
                    'params' => $pParams,
                ];

            case '14':
                return [
                    'headers' => ['Hotel', 'No Kamar', 'Nama', 'JK', 'Asal PMI', 'Jabatan', 'Check-In', 'Check-Out', 'Status'],
                    'sql' => "SELECT h.nama_hotel AS c0, km.nomor_kamar AS c1, p.snapshot_nama AS c2, p.snapshot_jenis_kelamin AS c3, pk.nama AS c4, {$jabatanExpr} AS c5, kph.tanggal_checkin AS c6, kph.tanggal_checkout AS c7, kph.status_huni AS c8
                              FROM kamar_penghuni kph JOIN kamar km ON km.id=kph.kamar_id JOIN hotel h ON h.id=km.hotel_id JOIN peserta p ON p.id=kph.peserta_id LEFT JOIN pmi_kabupaten pk ON pk.id=p.snapshot_pmi_kabupaten_id
                              WHERE {$pwSql} AND kph.status_huni IN ('terjadwal','checkin') ORDER BY h.nama_hotel, km.nomor_kamar",
                    'params' => $pParams,
                ];

            case '15':
                return [
                    'headers' => ['Hotel', 'No Kamar', 'Kapasitas', 'Terisi', 'Gender', 'Status'],
                    'sql' => "SELECT h.nama_hotel AS c0, km.nomor_kamar AS c1, km.kapasitas AS c2,
                                     (SELECT COUNT(*) FROM kamar_penghuni kp WHERE kp.kamar_id=km.id AND kp.status_huni IN ('terjadwal','checkin')) AS c3,
                                     km.peruntukan_gender AS c4, km.status AS c5
                              FROM kamar km JOIN hotel h ON h.id=km.hotel_id WHERE km.kegiatan_id = ? ORDER BY h.nama_hotel, km.nomor_kamar",
                    'params' => [$kegId],
                ];

            case '16':
                return [
                    'headers' => ['Ukuran Kaos', 'Jumlah'],
                    'sql' => "SELECT COALESCE(uk.kode,'Belum Pilih') AS c0, COUNT(*) AS c1
                              FROM peserta p LEFT JOIN master_ukuran_kaos uk ON uk.id=p.ukuran_kaos_id
                              WHERE {$pwSql} GROUP BY uk.id, uk.kode, uk.urutan ORDER BY uk.urutan ASC",
                    'params' => $pParams,
                ];

            case '17':
            case '18':
                $extra = $id === '17' ? " AND b.is_souvenir = 1" : "";
                return [
                    'headers' => ['Kode', 'Waktu', 'No Reg', 'Nama', 'Asal PMI', 'Barang', 'Qty'],
                    'sql' => "SELECT db.kode_distribusi AS c0, db.waktu_distribusi AS c1, p.no_registrasi AS c2, p.snapshot_nama AS c3, pk.nama AS c4, b.nama_barang AS c5, dd.jumlah AS c6
                              FROM distribusi_detail dd JOIN distribusi_barang db ON db.id=dd.distribusi_id JOIN barang b ON b.id=dd.barang_id JOIN peserta p ON p.id=db.peserta_id LEFT JOIN pmi_kabupaten pk ON pk.id=p.snapshot_pmi_kabupaten_id
                              WHERE {$pwSql} {$extra} ORDER BY db.waktu_distribusi DESC",
                    'params' => $pParams,
                ];

            case '19':
                return [
                    'headers' => ['No Reg', 'Nama Peserta', 'Asal PMI', 'Jabatan', 'Kategori'],
                    'sql' => "SELECT p.no_registrasi AS c0, p.snapshot_nama AS c1, pk.nama AS c2, {$jabatanExpr} AS c3, mk.nama AS c4
                              FROM peserta p LEFT JOIN pmi_kabupaten pk ON pk.id=p.snapshot_pmi_kabupaten_id LEFT JOIN master_kategori_peserta mk ON mk.id=p.kategori_peserta_id
                              WHERE {$pwSql} AND p.id NOT IN (SELECT peserta_id FROM distribusi_barang WHERE kegiatan_id = ?) ORDER BY p.snapshot_nama ASC",
                    'params' => array_merge($pParams, [$kegId]),
                ];

            case '20':
                return [
                    'headers' => ['Waktu Cetak', 'No Reg', 'Nama Peserta', 'Asal PMI', 'Jenis Cetak', 'Petugas'],
                    'sql' => "SELECT il.created_at AS c0, p.no_registrasi AS c1, p.snapshot_nama AS c2, pk.nama AS c3, il.jenis_cetak AS c4, u.nama_lengkap AS c5
                              FROM idcard_log il JOIN peserta p ON p.id=il.peserta_id LEFT JOIN pmi_kabupaten pk ON pk.id=p.snapshot_pmi_kabupaten_id LEFT JOIN users u ON u.id=il.dicetak_oleh
                              WHERE {$pwSql} ORDER BY il.created_at DESC",
                    'params' => $pParams,
                ];

            case '21':
                return [
                    'headers' => ['No Sertifikat', 'No Reg', 'Nama Peserta', 'Asal PMI', 'Jabatan', 'Tgl Terbit', 'Status'],
                    'sql' => "SELECT s.nomor_sertifikat AS c0, p.no_registrasi AS c1, p.snapshot_nama AS c2, pk.nama AS c3, {$jabatanExpr} AS c4, s.tanggal_terbit AS c5, s.status AS c6
                              FROM sertifikat s JOIN peserta p ON p.id=s.peserta_id LEFT JOIN pmi_kabupaten pk ON pk.id=p.snapshot_pmi_kabupaten_id
                              WHERE {$pwSql} ORDER BY s.nomor_sertifikat ASC",
                    'params' => $pParams,
                ];

            case '22':
                return [
                    'headers' => ['Judul Materi', 'Kategori', 'Status', 'Hak Akses', 'Tanggal Upload'],
                    'sql' => "SELECT mk.judul AS c0, mkat.nama AS c1, mk.status_publikasi AS c2, mk.mode_akses AS c3, mk.created_at AS c4
                              FROM materi_kegiatan mk LEFT JOIN materi_kategori mkat ON mkat.id=mk.materi_kategori_id
                              WHERE mk.kegiatan_id = ? ORDER BY mk.created_at DESC",
                    'params' => [$kegId],
                ];

            case '23':
                return [
                    'headers' => ['Judul Materi', 'Total Lihat', 'Total Unduh'],
                    'sql' => "SELECT mk.judul AS c0,
                                     SUM(CASE WHEN ml.action_type='view' THEN 1 ELSE 0 END) AS c1,
                                     SUM(CASE WHEN ml.action_type='download' THEN 1 ELSE 0 END) AS c2
                              FROM materi_kegiatan mk LEFT JOIN materi_log ml ON ml.materi_id=mk.id
                              WHERE mk.kegiatan_id = ? GROUP BY mk.id, mk.judul ORDER BY c2 DESC",
                    'params' => [$kegId],
                ];

            case '24':
                return [
                    'headers' => ['Waktu', 'Petugas', 'Modul', 'Aksi', 'Entitas', 'Keterangan'],
                    'sql' => "SELECT al.created_at AS c0, COALESCE(u.nama_lengkap,'Sistem') AS c1, al.modul AS c2, al.aksi AS c3, al.entitas AS c4, al.keterangan AS c5
                              FROM audit_log al LEFT JOIN users u ON u.id=al.user_id
                              WHERE (al.kegiatan_id = ? OR al.kegiatan_id IS NULL) ORDER BY al.id DESC",
                    'params' => [$kegId],
                ];
        }
        return ['headers' => ['Info'], 'sql' => '', 'params' => []];
    }
}
