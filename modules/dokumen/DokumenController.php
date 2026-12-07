<?php
declare(strict_types=1);

namespace App\Modules\Dokumen;

use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Rbac;
use App\Services\DataTableService;
use App\Services\NotificationService;

class DokumenController extends Controller
{
    public function index(): void
    {
        $this->authorize('dokumen.view');
        $kegiatanId = $this->activeKegiatanId();
        $statusFilter = trim((string) ($_GET['status'] ?? ''));

        $summary = ['total' => 0, 'terverifikasi' => 0, 'menunggu' => 0, 'perlu_perbaikan' => 0, 'belum_lengkap' => 0, 'ditolak' => 0];
        if ($kegiatanId) {
            $kabFilter = Rbac::isKabKotaScoped() ? " AND p.snapshot_pmi_kabupaten_id = " . (int) Rbac::kabupatenId() : "";
            $rowsSum = Database::fetchAll(
                "SELECT status_verifikasi_dokumen, COUNT(*) AS cnt FROM peserta p WHERE p.kegiatan_id = ? {$kabFilter} GROUP BY status_verifikasi_dokumen",
                [$kegiatanId]
            );
            foreach ($rowsSum as $rs) {
                $summary['total'] += (int) $rs['cnt'];
                if ($rs['status_verifikasi_dokumen'] === 'terverifikasi') $summary['terverifikasi'] = (int) $rs['cnt'];
                elseif ($rs['status_verifikasi_dokumen'] === 'menunggu_verifikasi') $summary['menunggu'] = (int) $rs['cnt'];
                elseif ($rs['status_verifikasi_dokumen'] === 'perlu_perbaikan') $summary['perlu_perbaikan'] = (int) $rs['cnt'];
                elseif ($rs['status_verifikasi_dokumen'] === 'belum_lengkap') $summary['belum_lengkap'] = (int) $rs['cnt'];
                elseif ($rs['status_verifikasi_dokumen'] === 'ditolak') $summary['ditolak'] = (int) $rs['cnt'];
            }
        }

        $this->render('admin/dokumen/index', [
            'pageTitle' => 'Verifikasi & Kelengkapan Dokumen Peserta',
            'breadcrumbs' => [['label' => 'Verifikasi Dokumen']],
            'kegiatanId' => $kegiatanId,
            'statusFilter' => $statusFilter,
            'summary' => $summary,
        ]);
    }

    public function datatables(): void
    {
        $this->authorize('dokumen.view');
        $kegiatanId = $this->activeKegiatanId();
        if (!$kegiatanId) {
            $this->json(['draw' => (int) ($_GET['draw'] ?? 1), 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []]);
        }

        $baseWhere = ["p.kegiatan_id = ?"];
        $baseParams = [$kegiatanId];
        if (Rbac::isKabKotaScoped()) {
            $baseWhere[] = "p.snapshot_pmi_kabupaten_id = ?";
            $baseParams[] = (int) Rbac::kabupatenId();
        }

        $where = $baseWhere;
        $params = $baseParams;
        $statusFilter = trim((string) ($_GET['status'] ?? ''));
        if ($statusFilter !== '') {
            $where[] = "p.status_verifikasi_dokumen = ?";
            $params[] = $statusFilter;
        }
        $search = trim((string) ($_GET['search']['value'] ?? ''));
        if ($search !== '') {
            $where[] = "(p.no_registrasi LIKE ? OR p.snapshot_nama LIKE ? OR p.snapshot_jabatan LIKE ? OR o.nik LIKE ? OR pk.nama LIKE ?)";
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $totalSql = "SELECT COUNT(*) FROM peserta p WHERE " . implode(' AND ', $baseWhere);
        $fromWhere = "FROM peserta p
                      JOIN orang o ON o.id = p.orang_id
                      LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
                      LEFT JOIN master_kategori_peserta mk ON mk.id = p.kategori_peserta_id
                      LEFT JOIN file_storage fs_snap ON fs_snap.id = p.snapshot_foto_file_id
                      WHERE " . implode(' AND ', $where);
        $filteredCountSql = ($search === '')
            ? "SELECT COUNT(*) FROM peserta p WHERE " . implode(' AND ', $where)
            : "SELECT COUNT(*) {$fromWhere}";

        $res = DataTableService::paginate(
            $totalSql,
            $baseParams,
            $fromWhere,
            $params,
            "p.id AS peserta_id, p.no_registrasi, p.snapshot_nama, p.snapshot_jabatan, p.jabatan_kegiatan,
             p.snapshot_no_hp, p.snapshot_email, p.snapshot_jenis_kelamin,
             p.status_pendaftaran, p.status_verifikasi_dokumen,
             o.nik, pk.nama AS pmi_nama, mk.nama AS kategori_nama,
             (SELECT fs.uuid FROM peserta_dokumen pd JOIN file_storage fs ON fs.id = pd.file_id WHERE pd.peserta_id = p.id AND pd.jenis_dokumen='foto' ORDER BY pd.id DESC LIMIT 1) AS foto_doc_uuid,
             (SELECT fs.uuid FROM peserta_dokumen pd JOIN file_storage fs ON fs.id = pd.file_id WHERE pd.peserta_id = p.id AND pd.jenis_dokumen='surat_tugas' ORDER BY pd.id DESC LIMIT 1) AS surat_doc_uuid,
             fs_snap.uuid AS snap_foto_uuid",
            [
                0 => 'p.no_registrasi',
                1 => 'p.snapshot_nama',
                2 => 'pk.nama',
                3 => 'p.snapshot_jabatan',
                6 => 'p.status_verifikasi_dokumen',
            ],
            "FIELD(p.status_verifikasi_dokumen, 'menunggu_verifikasi','perlu_perbaikan','belum_lengkap','terverifikasi','ditolak'), p.id DESC",
            $_GET,
            $filteredCountSql
        );

        $this->json($res);
    }

    public function review(string $pesertaId): void
    {
        $this->authorize('dokumen.view');
        $pid = (int) $pesertaId;
        $p = Database::fetchOne(
            "SELECT p.*, o.nik, o.tempat_lahir, o.tanggal_lahir, o.alamat, o.email AS orang_email, o.no_hp AS orang_no_hp,
                    pk.nama AS pmi_nama, mk.nama AS kategori_nama, mj.nama AS jenis_nama, uk.kode AS kaos_kode,
                    fs_snap.uuid AS snap_foto_uuid, k.nama_kegiatan,
                    kp.foto_wajib, kp.surat_tugas_wajib, kp.wajib_verifikasi_sebelum_setujui
             FROM peserta p
             JOIN orang o ON o.id = p.orang_id
             JOIN kegiatan k ON k.id = p.kegiatan_id
             LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
             LEFT JOIN master_kategori_peserta mk ON mk.id = p.kategori_peserta_id
             LEFT JOIN master_jenis_peserta mj ON mj.id = p.jenis_peserta_id
             LEFT JOIN master_ukuran_kaos uk ON uk.id = p.ukuran_kaos_id
             LEFT JOIN file_storage fs_snap ON fs_snap.id = p.snapshot_foto_file_id
             LEFT JOIN kegiatan_pengaturan kp ON kp.kegiatan_id = p.kegiatan_id
             WHERE p.id = ?",
            [$pid]
        );
        if (!$p) {
            redirect('/dokumen-verifikasi', ['error' => 'Peserta tidak ditemukan.']);
        }
        Rbac::assertKabupatenAccess($p['snapshot_pmi_kabupaten_id'] ? (int) $p['snapshot_pmi_kabupaten_id'] : null);

        $dokumen = Database::fetchAll(
            "SELECT pd.*, fs.uuid, fs.original_name, fs.mime_type, u.nama_lengkap AS verifier_nama
             FROM peserta_dokumen pd
             JOIN file_storage fs ON fs.id = pd.file_id
             LEFT JOIN users u ON u.id = pd.verified_by
             WHERE pd.peserta_id = ?
             ORDER BY pd.jenis_dokumen ASC, pd.id DESC",
            [$pid]
        );
        $riwayat = Database::fetchAll(
            "SELECT * FROM verifikasi_dokumen WHERE peserta_id = ? ORDER BY created_at DESC",
            [$pid]
        );

        $this->render('admin/dokumen/review', [
            'pageTitle' => 'Pemeriksaan Dokumen: ' . $p['snapshot_nama'],
            'breadcrumbs' => [['label' => 'Verifikasi Dokumen', 'url' => '/dokumen-verifikasi'], ['label' => $p['no_registrasi']]],
            'p' => $p,
            'dokumen' => $dokumen,
            'riwayat' => $riwayat,
        ]);
    }

    public function verify(string $pesertaId): void
    {
        $this->authorize('dokumen.verify');
        $pid = (int) $pesertaId;
        $p = Database::fetchOne("SELECT * FROM peserta WHERE id = ?", [$pid]);
        if (!$p) {
            redirect('/dokumen-verifikasi', ['error' => 'Peserta tidak ditemukan.']);
        }

        $statusBaru = (string) ($_POST['status_verifikasi'] ?? 'terverifikasi');
        $catatan = trim((string) ($_POST['catatan'] ?? ''));
        $docId = !empty($_POST['peserta_dokumen_id']) ? (int) $_POST['peserta_dokumen_id'] : null;
        $autoApprove = isset($_POST['auto_approve']) && $statusBaru === 'terverifikasi';
        $user = Auth::user();

        Database::transaction(function () use ($pid, $p, $statusBaru, $catatan, $docId, $autoApprove, $user) {
            if ($docId) {
                Database::execute(
                    "UPDATE peserta_dokumen SET status_verifikasi = ?, catatan_koreksi = ?, verified_by = ?, verified_at = NOW() WHERE id = ? AND peserta_id = ?",
                    [$statusBaru, $catatan, Auth::id(), $docId, $pid]
                );
            } else {
                Database::execute(
                    "UPDATE peserta_dokumen SET status_verifikasi = ?, catatan_koreksi = ?, verified_by = ?, verified_at = NOW() WHERE peserta_id = ?",
                    [$statusBaru, $catatan, Auth::id(), $pid]
                );
            }

            $statusDaftar = $p['status_pendaftaran'];
            if ($autoApprove) {
                $statusDaftar = 'disetujui';
            } elseif ($statusBaru === 'ditolak') {
                $statusDaftar = 'ditolak';
            } elseif ($statusBaru === 'perlu_perbaikan') {
                $statusDaftar = 'perlu_perbaikan';
            } elseif ($statusBaru === 'terverifikasi' && $statusDaftar === 'menunggu') {
                $statusDaftar = 'terverifikasi';
            }

            Database::execute(
                "UPDATE peserta SET status_verifikasi_dokumen = ?, status_pendaftaran = ? WHERE id = ?",
                [$statusBaru, $statusDaftar, $pid]
            );

            Database::execute(
                "INSERT INTO verifikasi_dokumen (kegiatan_id, peserta_id, peserta_dokumen_id, status_sebelum, status_sesudah, catatan, petugas_id, nama_petugas)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $p['kegiatan_id'],
                    $pid,
                    $docId,
                    $p['status_verifikasi_dokumen'],
                    $statusBaru,
                    $catatan,
                    Auth::id(),
                    $user['nama_lengkap'] ?? 'Petugas',
                ]
            );

            AuditLogger::log('dokumen', 'verify', 'peserta', $pid, ['status' => $p['status_verifikasi_dokumen']], ['status' => $statusBaru, 'catatan' => $catatan], 'Verifikasi dokumen peserta', (int) $p['kegiatan_id']);
        });

        try {
            NotificationService::notifyVerification($p, $statusBaru, $catatan);
        } catch (\Throwable) {
        }

        redirect('/dokumen-verifikasi/' . $pid, ['success' => 'Hasil pemeriksaan dokumen berhasil disimpan.']);
    }
}
