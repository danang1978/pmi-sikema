<?php
declare(strict_types=1);

namespace App\Modules\Dashboard;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Rbac;

class DashboardController extends Controller
{
    public function index(): void
    {
        $this->authorize('dashboard.view');

        $kegiatanId = $this->activeKegiatanId();
        $isKabScoped = Rbac::isKabKotaScoped();
        $myKabId = Rbac::kabupatenId();

        $totalKegiatan = (int) Database::fetchColumn("SELECT COUNT(*) FROM kegiatan WHERE status != 'diarsipkan'");
        $totalOrang = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM orang WHERE status_data = 'aktif'" . ($isKabScoped && $myKabId ? " AND pmi_kabupaten_id = {$myKabId}" : "")
        );

        $stats = [
            'total_kegiatan' => $totalKegiatan,
            'total_orang' => $totalOrang,
            'total_peserta' => 0,
            'terverifikasi' => 0,
            'belum_lengkap' => 0,
            'hadir_checkin' => 0,
            'belum_hadir' => 0,
            'kamar_terisi' => 0,
            'kamar_kapasitas' => 0,
            'materi_unduh' => 0,
            'souvenir_distribusi' => 0,
        ];

        $perKabKota = [];
        $perKategori = [];
        $perKaos = [];
        $presensiAgenda = [];
        $timelineDaftar = [];

        if ($kegiatanId) {
            $kabFilterSql = ($isKabScoped && $myKabId) ? " AND p.snapshot_pmi_kabupaten_id = ?" : "";
            $baseParams = [$kegiatanId];
            if ($isKabScoped && $myKabId) {
                $baseParams[] = $myKabId;
            }

            $stats['total_peserta'] = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM peserta p WHERE p.kegiatan_id = ? AND p.status_pendaftaran != 'batal' {$kabFilterSql}",
                $baseParams
            );
            $stats['terverifikasi'] = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM peserta p WHERE p.kegiatan_id = ? AND p.status_verifikasi_dokumen = 'terverifikasi' {$kabFilterSql}",
                $baseParams
            );
            $stats['belum_lengkap'] = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM peserta p WHERE p.kegiatan_id = ? AND p.status_verifikasi_dokumen IN ('belum_lengkap','perlu_perbaikan','menunggu_verifikasi') {$kabFilterSql}",
                $baseParams
            );
            $stats['hadir_checkin'] = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM registrasi_ulang ru
                 JOIN peserta p ON p.id = ru.peserta_id
                 WHERE ru.kegiatan_id = ? AND ru.status_checkin = 'sudah_hadir' {$kabFilterSql}",
                $baseParams
            );
            $stats['belum_hadir'] = max(0, $stats['total_peserta'] - $stats['hadir_checkin']);

            $kamarStat = Database::fetchOne(
                "SELECT COALESCE(SUM(kapasitas),0) AS cap,
                        (SELECT COUNT(*) FROM kamar_penghuni kp WHERE kp.kegiatan_id = ? AND kp.status_huni IN ('terjadwal','checkin')) AS terisi
                 FROM kamar WHERE kegiatan_id = ?",
                [$kegiatanId, $kegiatanId]
            );
            $stats['kamar_kapasitas'] = (int) ($kamarStat['cap'] ?? 0);
            $stats['kamar_terisi'] = (int) ($kamarStat['terisi'] ?? 0);

            $stats['materi_unduh'] = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM materi_log WHERE kegiatan_id = ? AND action_type = 'download'",
                [$kegiatanId]
            );
            $stats['souvenir_distribusi'] = (int) Database::fetchColumn(
                "SELECT COALESCE(SUM(dd.jumlah),0)
                 FROM distribusi_detail dd
                 JOIN distribusi_barang db ON db.id = dd.distribusi_id
                 JOIN barang b ON b.id = dd.barang_id
                 WHERE db.kegiatan_id = ? AND b.is_souvenir = 1",
                [$kegiatanId]
            );

            $perKabKota = Database::fetchAll(
                "SELECT pk.nama, COUNT(p.id) AS total
                 FROM peserta p
                 LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
                 WHERE p.kegiatan_id = ? AND p.status_pendaftaran != 'batal' {$kabFilterSql}
                 GROUP BY pk.id, pk.nama
                 ORDER BY total DESC
                 LIMIT 12",
                $baseParams
            );

            $perKategori = Database::fetchAll(
                "SELECT mk.nama, mk.warna_badge, COUNT(p.id) AS total
                 FROM peserta p
                 JOIN master_kategori_peserta mk ON mk.id = p.kategori_peserta_id
                 WHERE p.kegiatan_id = ? AND p.status_pendaftaran != 'batal' {$kabFilterSql}
                 GROUP BY mk.id, mk.nama, mk.warna_badge
                 ORDER BY total DESC",
                $baseParams
            );

            $perKaos = Database::fetchAll(
                "SELECT COALESCE(uk.kode, 'Belum Pilih') AS ukuran, COUNT(p.id) AS total
                 FROM peserta p
                 LEFT JOIN master_ukuran_kaos uk ON uk.id = p.ukuran_kaos_id
                 WHERE p.kegiatan_id = ? AND p.status_pendaftaran != 'batal' {$kabFilterSql}
                 GROUP BY uk.id, uk.kode, uk.urutan
                 ORDER BY uk.urutan ASC",
                $baseParams
            );

            $presensiAgenda = Database::fetchAll(
                "SELECT a.nama_agenda, a.tanggal,
                        SUM(CASE WHEN pr.status_presensi IN ('hadir','terlambat') THEN 1 ELSE 0 END) AS jumlah_hadir
                 FROM agenda a
                 LEFT JOIN presensi pr ON pr.agenda_id = a.id
                 WHERE a.kegiatan_id = ?
                 GROUP BY a.id, a.nama_agenda, a.tanggal
                 ORDER BY a.tanggal ASC, a.urutan ASC, a.jam_mulai ASC
                 LIMIT 10",
                [$kegiatanId]
            );

            $timelineDaftar = Database::fetchAll(
                "SELECT DATE(p.created_at) AS tgl, COUNT(*) AS total
                 FROM peserta p
                 WHERE p.kegiatan_id = ? {$kabFilterSql}
                 GROUP BY DATE(p.created_at)
                 ORDER BY tgl ASC
                 LIMIT 30",
                $baseParams
            );
        }

        $this->render('admin/dashboard', [
            'pageTitle' => Rbac::isReadOnlyLeadership() ? 'Dashboard Pimpinan (Read-Only)' : 'Dashboard Utama',
            'breadcrumbs' => [['label' => 'Dashboard']],
            'stats' => $stats,
            'perKabKota' => $perKabKota,
            'perKategori' => $perKategori,
            'perKaos' => $perKaos,
            'presensiAgenda' => $presensiAgenda,
            'timelineDaftar' => $timelineDaftar,
            'isReadOnly' => Rbac::isReadOnlyLeadership(),
        ]);
    }
}
