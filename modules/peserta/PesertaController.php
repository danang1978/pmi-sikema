<?php
declare(strict_types=1);

namespace App\Modules\Peserta;

use App\Core\AuditLogger;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Rbac;
use App\Services\FileStorageService;
use App\Services\OrangService;
use App\Services\PdfService;
use App\Services\QrCodeService;
use App\Services\RegistrationService;

class PesertaController extends Controller
{
    public function index(): void
    {
        $this->authorize('peserta.view');
        $kegiatanId = $this->activeKegiatanId();
        $pmiList = Database::fetchAll("SELECT id, nama FROM pmi_kabupaten WHERE is_active = 1 ORDER BY tipe='provinsi' DESC, nama ASC");
        $kategoriList = Database::fetchAll("SELECT id, nama FROM master_kategori_peserta WHERE is_active = 1 ORDER BY id ASC");
        $jenisList = Database::fetchAll("SELECT id, nama FROM master_jenis_peserta WHERE is_active = 1 ORDER BY id ASC");
        $kaosList = Database::fetchAll("SELECT id, kode, nama FROM master_ukuran_kaos WHERE is_active = 1 ORDER BY urutan ASC");
        $jabatanList = Database::fetchAll("SELECT id, nama FROM master_jabatan WHERE is_active = 1 ORDER BY nama ASC");

        $this->render('admin/peserta/index', [
            'pageTitle' => 'Peserta Kegiatan',
            'breadcrumbs' => [['label' => 'Peserta Kegiatan']],
            'kegiatanId' => $kegiatanId,
            'pmiList' => $pmiList,
            'kategoriList' => $kategoriList,
            'jenisList' => $jenisList,
            'kaosList' => $kaosList,
            'jabatanList' => $jabatanList,
            'isKabScoped' => Rbac::isKabKotaScoped(),
            'myKabId' => Rbac::kabupatenId(),
        ]);
    }

    public function datatables(): void
    {
        $this->authorize('peserta.view');
        $kegiatanId = $this->activeKegiatanId();
        if (!$kegiatanId) {
            $this->json(['draw' => (int) ($_GET['draw'] ?? 1), 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []]);
        }

        $draw = (int) ($_GET['draw'] ?? 1);
        $start = max(0, (int) ($_GET['start'] ?? 0));
        $length = max(10, min(100, (int) ($_GET['length'] ?? 25)));
        $search = trim((string) ($_GET['search']['value'] ?? ''));

        $where = ["p.kegiatan_id = ?"];
        $params = [$kegiatanId];

        if (Rbac::isKabKotaScoped()) {
            $where[] = "p.snapshot_pmi_kabupaten_id = ?";
            $params[] = Rbac::kabupatenId();
        } elseif (!empty($_GET['filter_kab'])) {
            $where[] = "p.snapshot_pmi_kabupaten_id = ?";
            $params[] = (int) $_GET['filter_kab'];
        }

        if (!empty($_GET['filter_kategori'])) {
            $where[] = "p.kategori_peserta_id = ?";
            $params[] = (int) $_GET['filter_kategori'];
        }
        if (!empty($_GET['filter_status'])) {
            $where[] = "p.status_pendaftaran = ?";
            $params[] = $_GET['filter_status'];
        }

        $totalRecords = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM peserta p WHERE " . implode(' AND ', $where),
            $params
        );

        if ($search !== '') {
            $where[] = "(p.no_registrasi LIKE ? OR p.snapshot_nama LIKE ? OR o.nik LIKE ? OR pk.nama LIKE ?)";
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }

        $baseSql = "FROM peserta p
                    JOIN orang o ON o.id = p.orang_id
                    LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
                    LEFT JOIN master_kategori_peserta mk ON mk.id = p.kategori_peserta_id
                    LEFT JOIN master_ukuran_kaos uk ON uk.id = p.ukuran_kaos_id
                    LEFT JOIN registrasi_ulang ru ON ru.peserta_id = p.id
                    WHERE " . implode(' AND ', $where);

        $filteredRecords = (int) Database::fetchColumn("SELECT COUNT(*) {$baseSql}", $params);

        $rows = Database::fetchAll(
            "SELECT p.id, p.orang_id, p.no_registrasi, p.snapshot_nama, p.snapshot_jenis_kelamin,
                    p.snapshot_jabatan, p.jalur_pendaftaran, p.status_pendaftaran, p.status_verifikasi_dokumen,
                    o.nik, pk.nama AS pmi_nama, mk.nama AS kategori_nama, mk.warna_badge,
                    uk.kode AS ukuran_kaos, COALESCE(ru.status_checkin, 'belum_hadir') AS status_checkin
             {$baseSql}
             ORDER BY p.id DESC
             LIMIT {$length} OFFSET {$start}",
            $params
        );

        $this->json([
            'draw' => $draw,
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data' => $rows,
        ]);
    }

    public function storeManual(): void
    {
        $this->authorize('peserta.create');
        $kegiatanId = $this->activeKegiatanId();
        if (!$kegiatanId) {
            redirect('/peserta', ['error' => 'Pilih kegiatan terlebih dahulu.']);
        }

        $input = $_POST;
        if (Rbac::isKabKotaScoped()) {
            $input['pmi_kabupaten_id'] = Rbac::kabupatenId();
        }

        try {
            $res = RegistrationService::registerParticipant(
                $kegiatanId,
                $input,
                'manual',
                null,
                $_FILES['foto_peserta'] ?? null,
                $_FILES['surat_tugas'] ?? null
            );
            redirect('/peserta/' . $res['peserta_id'], ['success' => "Peserta berhasil didaftarkan. No. Registrasi: {$res['no_registrasi']} | NIK: {$res['nik']}"]);
        } catch (\Throwable $e) {
            redirect('/peserta', ['error' => $e->getMessage()]);
        }
    }

    public function show(string $id): void
    {
        $this->authorize('peserta.view');
        $pesertaId = (int) $id;
        $peserta = Database::fetchOne(
            "SELECT p.*, o.nik, o.tempat_lahir, o.tanggal_lahir, o.alamat,
                    k.kode_kegiatan, k.nama_kegiatan, k.tanggal_mulai, k.tanggal_selesai, k.lokasi,
                    pk.nama AS pmi_nama, mk.nama AS kategori_nama, mj.nama AS jenis_nama, uk.kode AS kaos_kode,
                    fs.uuid AS foto_uuid, ru.status_checkin, ru.waktu_checkin
             FROM peserta p
             JOIN orang o ON o.id = p.orang_id
             JOIN kegiatan k ON k.id = p.kegiatan_id
             LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
             LEFT JOIN master_kategori_peserta mk ON mk.id = p.kategori_peserta_id
             LEFT JOIN master_jenis_peserta mj ON mj.id = p.jenis_peserta_id
             LEFT JOIN master_ukuran_kaos uk ON uk.id = p.ukuran_kaos_id
             LEFT JOIN file_storage fs ON fs.id = p.snapshot_foto_file_id
             LEFT JOIN registrasi_ulang ru ON ru.peserta_id = p.id
             WHERE p.id = ?",
            [$pesertaId]
        );
        if (!$peserta) {
            redirect('/peserta', ['error' => 'Peserta tidak ditemukan.']);
        }
        Rbac::assertKabupatenAccess($peserta['snapshot_pmi_kabupaten_id'] ? (int) $peserta['snapshot_pmi_kabupaten_id'] : null);

        $dokumen = Database::fetchAll(
            "SELECT pd.*, fs.uuid, fs.original_name, fs.mime_type
             FROM peserta_dokumen pd
             JOIN file_storage fs ON fs.id = pd.file_id
             WHERE pd.peserta_id = ?
             ORDER BY pd.created_at DESC",
            [$pesertaId]
        );
        $kategoriList = Database::fetchAll("SELECT id, nama FROM master_kategori_peserta WHERE is_active = 1");
        $kaosList = Database::fetchAll("SELECT id, kode, nama FROM master_ukuran_kaos WHERE is_active = 1 ORDER BY urutan ASC");

        $this->render('admin/peserta/detail', [
            'pageTitle' => 'Detail Peserta: ' . $peserta['snapshot_nama'],
            'breadcrumbs' => [['label' => 'Peserta Kegiatan', 'url' => '/peserta'], ['label' => $peserta['no_registrasi']]],
            'p' => $peserta,
            'dokumen' => $dokumen,
            'qrDataUri' => QrCodeService::svgDataUri($peserta['qr_token'], 6),
            'kategoriList' => $kategoriList,
            'kaosList' => $kaosList,
        ]);
    }

    public function updateEventFields(string $id): void
    {
        $this->authorize('peserta.edit');
        $pesertaId = (int) $id;
        $old = Database::fetchOne("SELECT * FROM peserta WHERE id = ?", [$pesertaId]);
        if (!$old) {
            redirect('/peserta', ['error' => 'Peserta tidak ditemukan.']);
        }
        Rbac::assertKabupatenAccess($old['snapshot_pmi_kabupaten_id'] ? (int) $old['snapshot_pmi_kabupaten_id'] : null);

        $newKategoriId = (int) ($_POST['kategori_peserta_id'] ?? $old['kategori_peserta_id']);
        Database::execute(
            "UPDATE peserta SET kategori_peserta_id = ?, jabatan_kegiatan = ?, ukuran_kaos_id = ?, butuh_kamar = ?, tanggal_datang = ?, tanggal_pulang = ?, catatan = ? WHERE id = ?",
            [
                $newKategoriId,
                trim((string) ($_POST['jabatan_kegiatan'] ?? '')),
                !empty($_POST['ukuran_kaos_id']) ? (int) $_POST['ukuran_kaos_id'] : null,
                isset($_POST['butuh_kamar']) ? 1 : 0,
                !empty($_POST['tanggal_datang']) ? $_POST['tanggal_datang'] : null,
                !empty($_POST['tanggal_pulang']) ? $_POST['tanggal_pulang'] : null,
                trim((string) ($_POST['catatan'] ?? '')),
                $pesertaId,
            ]
        );
        RegistrationService::syncHakPenerimaan((int) $old['kegiatan_id'], $pesertaId, $newKategoriId);
        AuditLogger::log('peserta', 'update', 'peserta', $pesertaId, $old, $_POST, 'Memperbarui data khusus kegiatan peserta', (int) $old['kegiatan_id']);
        redirect('/peserta/' . $pesertaId, ['success' => 'Data khusus kegiatan peserta diperbarui (identitas induk NIK tidak tertimpa).']);
    }

    public function approve(string $id): void
    {
        $this->authorize('peserta.approve');
        $pesertaId = (int) $id;
        $p = Database::fetchOne(
            "SELECT p.*, kp.wajib_verifikasi_sebelum_setujui
             FROM peserta p
             LEFT JOIN kegiatan_pengaturan kp ON kp.kegiatan_id = p.kegiatan_id
             WHERE p.id = ?",
            [$pesertaId]
        );
        if (!$p) {
            redirect('/peserta', ['error' => 'Peserta tidak ditemukan.']);
        }

        $status = (string) ($_POST['status_pendaftaran'] ?? 'disetujui');
        if ($status === 'disetujui' && (int) ($p['wajib_verifikasi_sebelum_setujui'] ?? 1) === 1 && $p['status_verifikasi_dokumen'] !== 'terverifikasi') {
            redirect('/peserta/' . $pesertaId, ['error' => 'Peserta belum dapat disetujui karena dokumen wajib belum berstatus Terverifikasi.']);
        }

        Database::execute("UPDATE peserta SET status_pendaftaran = ? WHERE id = ?", [$status, $pesertaId]);
        AuditLogger::log('peserta', 'approve', 'peserta', $pesertaId, ['status' => $p['status_pendaftaran']], ['status' => $status], 'Perubahan status persetujuan peserta', (int) $p['kegiatan_id']);
        redirect('/peserta/' . $pesertaId, ['success' => 'Status kepesertaan berhasil diperbarui.']);
    }

    public function downloadBuktiPdf(string $id): void
    {
        $pesertaId = (int) $id;
        $p = Database::fetchOne(
            "SELECT p.*, o.nik, k.kode_kegiatan, k.nama_kegiatan, k.tanggal_mulai, k.tanggal_selesai, k.lokasi,
                    pk.nama AS pmi_nama, mk.nama AS kategori_nama, uk.kode AS kaos_kode
             FROM peserta p
             JOIN orang o ON o.id = p.orang_id
             JOIN kegiatan k ON k.id = p.kegiatan_id
             LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
             LEFT JOIN master_kategori_peserta mk ON mk.id = p.kategori_peserta_id
             LEFT JOIN master_ukuran_kaos uk ON uk.id = p.ukuran_kaos_id
             WHERE p.id = ?",
            [$pesertaId]
        );
        if (!$p) {
            http_response_code(404);
            die('Data peserta tidak ditemukan.');
        }

        $qrImg = QrCodeService::svgDataUri($p['qr_token'], 6);
        $kop = PdfService::kopSuratHtml($p, 'BUKTI PENDAFTARAN PESERTA');
        $nikMasked = e(mask_nik($p['nik']));
        $html = <<<HTML
        <html><head><meta charset="utf-8"><style>body{font-family:Helvetica,Arial,sans-serif;font-size:11px;color:#1F2937;} table.info{width:100%;border-collapse:collapse;margin-top:10px;} table.info td,table.info th{border:1px solid #D1D5DB;padding:6px 8px;text-align:left;} table.info th{width:170px;background:#F9FAFB;}</style></head><body>
        {$kop}
        <table class="info">
          <tr><th>Nomor Registrasi</th><td><strong>{$p['no_registrasi']}</strong></td><td rowspan="7" style="width:155px;text-align:center;vertical-align:middle;"><img src="{$qrImg}" style="width:130px;height:130px;"><br><small style="font-size:9px;">QR Code Individual Peserta</small></td></tr>
          <tr><th>NIK Induk</th><td>{$nikMasked}</td></tr>
          <tr><th>Nama Lengkap</th><td><strong>{$p['snapshot_nama']}</strong></td></tr>
          <tr><th>Asal PMI</th><td>{$p['pmi_nama']}</td></tr>
          <tr><th>Kategori Peserta</th><td>{$p['kategori_nama']}</td></tr>
          <tr><th>Status Pendaftaran</th><td>{$p['status_pendaftaran']}</td></tr>
          <tr><th>Status Verifikasi Dokumen</th><td>{$p['status_verifikasi_dokumen']}</td></tr>
        </table>
        <p style="margin-top:14px;font-size:10px;color:#4B5563;">Simpan dan bawa bukti pendaftaran ini (atau tunjukkan QR Code melalui Portal Peserta) saat melakukan Registrasi Ulang dan Presensi Agenda kegiatan.</p>
        </body></html>
        HTML;
        PdfService::streamHtml($html, 'bukti_pendaftaran_' . $p['no_registrasi'] . '.pdf');
    }
}
