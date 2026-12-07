<?php
declare(strict_types=1);

namespace App\Modules\Agenda;

use App\Core\AuditLogger;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Validator;
use App\Services\FileStorageService;
use App\Services\QrCodeService;

class AgendaController extends Controller
{
    public function index(): void
    {
        $this->authorize('agenda.view');
        $kegiatanId = $this->activeKegiatanId();
        $agendas = [];
        $nextUrutan = 1;
        $nextMateriNum = 1;

        if ($kegiatanId) {
            $agendas = Database::fetchAll(
                "SELECT a.*, mja.kode AS jenis_kode, mja.nama AS jenis_nama,
                        GROUP_CONCAT(mn.nama_lengkap SEPARATOR ', ') AS narasumber_list,
                        GROUP_CONCAT(mn.id SEPARATOR ',') AS narasumber_ids,
                        (SELECT COUNT(*) FROM presensi pr WHERE pr.agenda_id = a.id AND pr.status_presensi IN ('hadir','terlambat')) AS total_hadir
                 FROM agenda a
                 LEFT JOIN master_jenis_agenda mja ON mja.id = a.jenis_agenda_id
                 LEFT JOIN agenda_narasumber an ON an.agenda_id = a.id
                 LEFT JOIN master_narasumber mn ON mn.id = an.narasumber_id
                 WHERE a.kegiatan_id = ?
                 GROUP BY a.id
                 ORDER BY a.tanggal ASC, a.urutan ASC, a.jam_mulai ASC",
                [$kegiatanId]
            );
            foreach ($agendas as &$ag) {
                $ag['qr_uri'] = QrCodeService::svgDataUri($ag['qr_token'], 4);
                if ((int) $ag['urutan'] >= $nextUrutan) {
                    $nextUrutan = (int) $ag['urutan'] + 1;
                }
                if (($ag['jenis_kode'] ?? '') === 'MATERI' || stripos((string) ($ag['kode_sesi'] ?? ''), 'MATERI') !== false) {
                    $nextMateriNum++;
                }
            }
        }

        $jenisList = Database::fetchAll("SELECT id, kode, nama FROM master_jenis_agenda WHERE is_active = 1 ORDER BY FIELD(kode,'REGISTRASI','PEMBUKAAN','MATERI','PLENO','KOMISI','PRAKTIK','RAPAT','PENUTUPAN'), id ASC");
        $narasumberList = Database::fetchAll("SELECT id, nama_lengkap, instansi FROM master_narasumber WHERE is_active = 1 ORDER BY nama_lengkap ASC");

        $this->render('admin/agenda/index', [
            'pageTitle' => 'Agenda & Rundown Kegiatan',
            'breadcrumbs' => [['label' => 'Agenda']],
            'kegiatanId' => $kegiatanId,
            'agendas' => $agendas,
            'jenisList' => $jenisList,
            'narasumberList' => $narasumberList,
            'nextUrutan' => $nextUrutan,
            'nextMateriNum' => $nextMateriNum,
        ]);
    }

    public function store(): void
    {
        $this->authorize('agenda.create');
        $kegiatanId = $this->activeKegiatanId();
        $v = new Validator();
        if (!$kegiatanId || !$v->validate($_POST, [
            'nama_agenda' => 'required|max:200',
            'tanggal' => 'required|date',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required',
        ])) {
            redirect('/agenda', ['error' => $v->firstError()]);
        }

        $qrToken = QrCodeService::generateToken(20);
        $narIds = array_map('intval', (array) ($_POST['narasumber_ids'] ?? []));
        $urutan = !empty($_POST['urutan']) ? (int) $_POST['urutan'] : ((int) Database::fetchColumn("SELECT COALESCE(MAX(urutan),0)+1 FROM agenda WHERE kegiatan_id = ?", [$kegiatanId]));
        $kodeSesi = trim((string) ($_POST['kode_sesi'] ?? '')) ?: null;
        $fotoPath = $this->uploadAgendaPhoto();

        Database::transaction(function () use ($kegiatanId, $qrToken, $narIds, $urutan, $kodeSesi, $fotoPath) {
            Database::execute(
                "INSERT INTO agenda (kegiatan_id, jenis_agenda_id, urutan, kode_sesi, nama_agenda, deskripsi, tanggal, jam_mulai, jam_selesai, lokasi, ruang, foto_path, moderator, penanggung_jawab, qr_token, batas_presensi_mulai, batas_presensi_selesai, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $kegiatanId,
                    !empty($_POST['jenis_agenda_id']) ? (int) $_POST['jenis_agenda_id'] : null,
                    $urutan,
                    $kodeSesi,
                    trim($_POST['nama_agenda']),
                    trim((string) ($_POST['deskripsi'] ?? '')),
                    $_POST['tanggal'],
                    $_POST['jam_mulai'],
                    $_POST['jam_selesai'],
                    trim((string) ($_POST['lokasi'] ?? '')),
                    trim((string) ($_POST['ruang'] ?? '')),
                    $fotoPath,
                    trim((string) ($_POST['moderator'] ?? '')),
                    trim((string) ($_POST['penanggung_jawab'] ?? '')),
                    $qrToken,
                    !empty($_POST['batas_presensi_mulai']) ? str_replace('T', ' ', $_POST['batas_presensi_mulai']) : null,
                    !empty($_POST['batas_presensi_selesai']) ? str_replace('T', ' ', $_POST['batas_presensi_selesai']) : null,
                    $_POST['status'] ?? 'terjadwal',
                ]
            );
            $agId = Database::lastInsertId();
            foreach ($narIds as $nid) {
                Database::execute("INSERT IGNORE INTO agenda_narasumber (agenda_id, narasumber_id, peran) VALUES (?, ?, 'narasumber')", [$agId, $nid]);
            }
            AuditLogger::log('agenda', 'create', 'agenda', $agId, null, ['nama_agenda' => $_POST['nama_agenda'], 'urutan' => $urutan], 'Membuat agenda kegiatan', $kegiatanId);
        });

        redirect('/agenda', ['success' => 'Agenda berhasil ditambahkan beserta QR Code presensi agenda.']);
    }

    public function update(string $id): void
    {
        $this->authorize('agenda.edit');
        $agId = (int) $id;
        $old = Database::fetchOne("SELECT * FROM agenda WHERE id = ?", [$agId]);
        if (!$old) {
            redirect('/agenda', ['error' => 'Agenda tidak ditemukan.']);
        }

        $narIds = array_map('intval', (array) ($_POST['narasumber_ids'] ?? []));
        $fotoPath = $this->uploadAgendaPhoto($old['foto_path'] ?? null);
        Database::transaction(function () use ($agId, $old, $narIds, $fotoPath) {
            Database::execute(
                "UPDATE agenda SET
                    jenis_agenda_id = ?, urutan = ?, kode_sesi = ?, nama_agenda = ?, deskripsi = ?,
                    tanggal = ?, jam_mulai = ?, jam_selesai = ?, lokasi = ?, ruang = ?, foto_path = ?,
                    moderator = ?, penanggung_jawab = ?, status = ?
                 WHERE id = ?",
                [
                    !empty($_POST['jenis_agenda_id']) ? (int) $_POST['jenis_agenda_id'] : null,
                    max(1, (int) ($_POST['urutan'] ?? $old['urutan'])),
                    trim((string) ($_POST['kode_sesi'] ?? '')) ?: null,
                    trim((string) $_POST['nama_agenda']),
                    trim((string) ($_POST['deskripsi'] ?? '')),
                    $_POST['tanggal'],
                    $_POST['jam_mulai'],
                    $_POST['jam_selesai'],
                    trim((string) ($_POST['lokasi'] ?? '')),
                    trim((string) ($_POST['ruang'] ?? '')),
                    $fotoPath,
                    trim((string) ($_POST['moderator'] ?? '')),
                    trim((string) ($_POST['penanggung_jawab'] ?? '')),
                    $_POST['status'] ?? $old['status'],
                    $agId,
                ]
            );
            Database::execute("DELETE FROM agenda_narasumber WHERE agenda_id = ?", [$agId]);
            foreach ($narIds as $nid) {
                Database::execute("INSERT IGNORE INTO agenda_narasumber (agenda_id, narasumber_id, peran) VALUES (?, ?, 'narasumber')", [$agId, $nid]);
            }
            AuditLogger::log('agenda', 'update', 'agenda', $agId, $old, ['nama_agenda' => $_POST['nama_agenda']], 'Memperbarui agenda', (int) $old['kegiatan_id']);
        });
        redirect('/agenda', ['success' => 'Agenda berhasil diperbarui.']);
    }

    public function generateRundown(): void
    {
        $this->authorize('agenda.create');
        $kegiatanId = $this->activeKegiatanId();
        if (!$kegiatanId) {
            redirect('/agenda', ['error' => 'Pilih kegiatan aktif terlebih dahulu.']);
        }
        $keg = Database::fetchOne("SELECT * FROM kegiatan WHERE id = ?", [$kegiatanId]);
        $jumlahMateri = max(1, min(15, (int) ($_POST['jumlah_materi'] ?? 3)));
        $tanggal = !empty($_POST['tanggal']) ? $_POST['tanggal'] : $keg['tanggal_mulai'];
        $ruang = trim((string) ($_POST['ruang'] ?? 'Aula Utama'));

        $jenisRows = Database::fetchAll("SELECT id, kode FROM master_jenis_agenda");
        $jenisMap = [];
        foreach ($jenisRows as $jr) {
            $jenisMap[$jr['kode']] = (int) $jr['id'];
        }

        $items = [];
        $items[] = ['kode' => 'REGISTRASI', 'kode_sesi' => 'Registrasi Ulang', 'nama' => 'Registrasi Ulang & Check-In Peserta', 'mulai' => '07:30:00', 'selesai' => '08:30:00'];
        $items[] = ['kode' => 'PEMBUKAAN', 'kode_sesi' => 'Pembukaan', 'nama' => 'Upacara Pembukaan Kegiatan', 'mulai' => '08:30:00', 'selesai' => '09:30:00'];

        // Jadwalkan Materi-1 s.d. Materi-N berurutan (masing-masing 90 menit dengan jeda ISHOMA 12:30-13:30)
        $curMinutes = 9 * 60 + 30; // 09:30
        $curDate = $tanggal;
        for ($i = 1; $i <= $jumlahMateri; $i++) {
            if ($curMinutes >= 12 * 60 + 30 && $curMinutes < 13 * 60 + 30) {
                $curMinutes = 13 * 60 + 30;
            }
            if ($curMinutes + 90 > 17 * 60 + 30) {
                $curDate = date('Y-m-d', strtotime($curDate . ' +1 day'));
                if ($curDate > $keg['tanggal_selesai']) {
                    $curDate = $keg['tanggal_selesai'];
                }
                $curMinutes = 8 * 60 + 30;
            }
            $start = sprintf('%02d:%02d:00', intdiv($curMinutes, 60), $curMinutes % 60);
            $endMin = $curMinutes + 90;
            $end = sprintf('%02d:%02d:00', intdiv($endMin, 60), $endMin % 60);
            $items[] = [
                'kode' => 'MATERI',
                'kode_sesi' => "Materi-{$i}",
                'nama' => "Materi-{$i}",
                'tanggal' => $curDate,
                'mulai' => $start,
                'selesai' => $end,
            ];
            $curMinutes = $endMin;
        }

        if ($curMinutes >= 12 * 60 + 30 && $curMinutes < 13 * 60 + 30) {
            $curMinutes = 13 * 60 + 30;
        }
        $closeStart = sprintf('%02d:%02d:00', intdiv($curMinutes, 60), $curMinutes % 60);
        $closeEnd = sprintf('%02d:%02d:00', intdiv($curMinutes + 60, 60), ($curMinutes + 60) % 60);
        $items[] = [
            'kode' => 'PENUTUPAN',
            'kode_sesi' => 'Penutupan',
            'nama' => 'Upacara Penutupan & Penyelesaian Administrasi',
            'tanggal' => $curDate,
            'mulai' => $closeStart,
            'selesai' => $closeEnd,
        ];

        $baseUrutan = (int) Database::fetchColumn("SELECT COALESCE(MAX(urutan),0) FROM agenda WHERE kegiatan_id = ?", [$kegiatanId]);

        Database::transaction(function () use ($items, $kegiatanId, $keg, $tanggal, $ruang, $jenisMap, $baseUrutan) {
            foreach ($items as $idx => $it) {
                $urutan = $baseUrutan + $idx + 1;
                Database::execute(
                    "INSERT INTO agenda (kegiatan_id, jenis_agenda_id, urutan, kode_sesi, nama_agenda, tanggal, jam_mulai, jam_selesai, lokasi, ruang, qr_token, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'terjadwal')",
                    [
                        $kegiatanId,
                        $jenisMap[$it['kode']] ?? null,
                        $urutan,
                        $it['kode_sesi'],
                        $it['nama'],
                        $it['tanggal'] ?? $tanggal,
                        $it['mulai'],
                        $it['selesai'],
                        $keg['lokasi'] ?? '',
                        $ruang,
                        QrCodeService::generateToken(20),
                    ]
                );
            }
            AuditLogger::log('agenda', 'generate_rundown', 'agenda', null, null, ['jumlah_materi' => count($items) - 3], 'Generate rundown agenda standar', $kegiatanId);
        });

        redirect('/agenda', ['success' => "Rundown standar berhasil dibuat (Registrasi Ulang, Pembukaan, Materi-1 s.d. Materi-{$jumlahMateri}, Penutupan)."]);
    }

    public function updateStatus(string $id): void
    {
        $this->authorize('agenda.edit');
        $agId = (int) $id;
        $status = (string) ($_POST['status'] ?? 'terjadwal');
        Database::execute("UPDATE agenda SET status = ? WHERE id = ?", [$status, $agId]);
        redirect('/agenda', ['success' => 'Status agenda diperbarui.']);
    }

    public function delete(string $id): void
    {
        $this->authorize('agenda.delete');
        Database::execute("DELETE FROM agenda WHERE id = ?", [(int) $id]);
        redirect('/agenda', ['success' => 'Agenda dihapus.']);
    }

    private function uploadAgendaPhoto(?string $existingPath = null): ?string
    {
        if (empty($_FILES['foto_agenda']['tmp_name'])) {
            return $existingPath;
        }
        try {
            $stored = FileStorageService::store(
                $_FILES['foto_agenda'],
                'agenda',
                ['image/jpeg', 'image/png', 'image/webp'],
                ['jpg', 'jpeg', 'png', 'webp'],
                3,
                'public'
            );
            return $stored['stored_path'];
        } catch (\Throwable $e) {
            redirect('/agenda', ['error' => 'Gagal unggah foto agenda: ' . $e->getMessage()]);
        }
    }
}
