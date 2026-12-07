<?php
declare(strict_types=1);

namespace App\Modules\Sertifikat;

use App\Core\App;
use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Rbac;
use App\Services\DataTableService;
use App\Services\FileStorageService;
use App\Services\PdfService;
use App\Services\QrCodeService;

class SertifikatController extends Controller
{
    public function index(): void
    {
        $this->authorize('sertifikat.view');
        $kegiatanId = $this->activeKegiatanId();
        $template = null;
        $totalCerts = 0;
        $eligiblePeserta = [];

        if ($kegiatanId) {
            $template = Database::fetchOne("SELECT * FROM template_sertifikat WHERE kegiatan_id = ? ORDER BY is_default DESC, id DESC LIMIT 1", [$kegiatanId]);
            $totalCerts = (int) Database::fetchColumn("SELECT COUNT(*) FROM sertifikat WHERE kegiatan_id = ?", [$kegiatanId]);
            $eligiblePeserta = Database::fetchAll(
                "SELECT p.id, p.no_registrasi, p.snapshot_nama, pk.nama AS pmi_nama
                 FROM peserta p
                 LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
                 WHERE p.kegiatan_id = ? AND p.status_pendaftaran NOT IN ('ditolak','batal')
                   AND p.id NOT IN (SELECT peserta_id FROM sertifikat WHERE kegiatan_id = ?)
                 ORDER BY p.snapshot_nama ASC
                 LIMIT 200",
                [$kegiatanId, $kegiatanId]
            );
        }

        $this->render('admin/sertifikat/index', [
            'pageTitle' => 'Sertifikat & Validasi Digital',
            'breadcrumbs' => [['label' => 'Sertifikat']],
            'kegiatanId' => $kegiatanId,
            'template' => $template,
            'totalCerts' => $totalCerts,
            'eligiblePeserta' => $eligiblePeserta,
        ]);
    }

    public function datatables(): void
    {
        $this->authorize('sertifikat.view');
        $kegiatanId = $this->activeKegiatanId();
        if (!$kegiatanId) {
            $this->json(['draw' => (int) ($_GET['draw'] ?? 1), 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []]);
        }

        $where = ["s.kegiatan_id = ?"];
        $params = [$kegiatanId];
        $search = trim((string) ($_GET['search']['value'] ?? ''));
        if ($search !== '') {
            $where[] = "(s.nomor_sertifikat LIKE ? OR p.no_registrasi LIKE ? OR p.snapshot_nama LIKE ? OR pk.nama LIKE ?)";
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }

        $totalSql = "SELECT COUNT(*) FROM sertifikat s WHERE s.kegiatan_id = ?";
        $fromWhere = "FROM sertifikat s
                      JOIN peserta p ON p.id = s.peserta_id
                      LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
                      LEFT JOIN master_kategori_peserta mk ON mk.id = p.kategori_peserta_id
                      WHERE " . implode(' AND ', $where);
        $filteredSql = ($search === '') ? $totalSql : "SELECT COUNT(*) {$fromWhere}";

        $res = DataTableService::paginate(
            $totalSql,
            [$kegiatanId],
            $fromWhere,
            $params,
            "s.id, s.nomor_sertifikat, s.tanggal_terbit, s.verify_token, p.no_registrasi, p.snapshot_nama, pk.nama AS pmi_nama, mk.nama AS kategori_nama",
            [
                0 => 's.nomor_sertifikat',
                1 => 'p.snapshot_nama',
                2 => 'pk.nama',
                3 => 's.tanggal_terbit',
            ],
            's.id DESC',
            $_GET,
            $filteredSql
        );
        $this->json($res);
    }

    public function saveTemplate(): void
    {
        $this->authorize('sertifikat.create');
        $kegiatanId = $this->activeKegiatanId();
        if (!$kegiatanId) {
            redirect('/sertifikat', ['error' => 'Pilih kegiatan aktif terlebih dahulu.']);
        }

        $bgPath = null;
        if (!empty($_FILES['background_file']['tmp_name']) && $_FILES['background_file']['error'] === UPLOAD_ERR_OK) {
            $bgPath = FileStorageService::store($_FILES['background_file'], 'sertifikat-bg', FileStorageService::IMAGE_MIMES, FileStorageService::IMAGE_EXTS, 5, 'public')['stored_path'];
        }

        $existing = Database::fetchOne("SELECT * FROM template_sertifikat WHERE kegiatan_id = ? LIMIT 1", [$kegiatanId]);
        if ($existing) {
            Database::execute(
                "UPDATE template_sertifikat SET nama_template=?, format_nomor=?, background_path=?, orientasi=?, teks_pembuka=?, teks_peran=?, penandatangan_nama=?, penandatangan_jabatan=? WHERE id=?",
                [
                    trim((string) $_POST['nama_template']),
                    trim((string) ($_POST['format_nomor'] ?: 'PMI-JTG/{KODE}/{TAHUN}/{SEQ}')),
                    $bgPath ?: $existing['background_path'],
                    $_POST['orientasi'] ?? 'landscape',
                    trim((string) $_POST['teks_pembuka']),
                    trim((string) $_POST['teks_peran']),
                    trim((string) $_POST['penandatangan_nama']),
                    trim((string) $_POST['penandatangan_jabatan']),
                    $existing['id'],
                ]
            );
        } else {
            Database::execute(
                "INSERT INTO template_sertifikat (kegiatan_id, nama_template, format_nomor, background_path, orientasi, teks_pembuka, teks_peran, penandatangan_nama, penandatangan_jabatan, is_default)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)",
                [
                    $kegiatanId,
                    trim((string) ($_POST['nama_template'] ?: 'Template Sertifikat Standar')),
                    trim((string) ($_POST['format_nomor'] ?: 'PMI-JTG/{KODE}/{TAHUN}/{SEQ}')),
                    $bgPath,
                    $_POST['orientasi'] ?? 'landscape',
                    trim((string) ($_POST['teks_pembuka'] ?: 'Diberikan kepada:')),
                    trim((string) ($_POST['teks_peran'] ?: 'Atas partisipasinya sebagai {KATEGORI} dalam kegiatan:')),
                    trim((string) ($_POST['penandatangan_nama'] ?: 'Ketua Pengurus PMI Provinsi Jawa Tengah')),
                    trim((string) ($_POST['penandatangan_jabatan'] ?: 'Ketua PMI Provinsi Jawa Tengah')),
                ]
            );
        }
        redirect('/sertifikat', ['success' => 'Template sertifikat berhasil disimpan.']);
    }

    public function generate(): void
    {
        $this->authorize('sertifikat.create');
        $kegiatanId = $this->activeKegiatanId();
        if (!$kegiatanId) {
            redirect('/sertifikat', ['error' => 'Pilih kegiatan aktif terlebih dahulu.']);
        }
        $keg = Database::fetchOne("SELECT * FROM kegiatan WHERE id = ?", [$kegiatanId]);
        $tpl = Database::fetchOne("SELECT * FROM template_sertifikat WHERE kegiatan_id = ? LIMIT 1", [$kegiatanId]);
        $format = $tpl['format_nomor'] ?? 'PMI-JTG/{KODE}/{TAHUN}/{SEQ}';
        $pesertaId = !empty($_POST['peserta_id']) ? (int) $_POST['peserta_id'] : null;

        $where = ["kegiatan_id = ?", "status_pendaftaran NOT IN ('ditolak','batal')", "id NOT IN (SELECT peserta_id FROM sertifikat WHERE kegiatan_id = ?)"];
        $params = [$kegiatanId, $kegiatanId];
        if ($pesertaId) {
            $where[] = "id = ?";
            $params[] = $pesertaId;
        }
        $targets = Database::fetchAll("SELECT id FROM peserta WHERE " . implode(' AND ', $where), $params);

        $seq = (int) Database::fetchColumn("SELECT COUNT(*) FROM sertifikat WHERE kegiatan_id = ?", [$kegiatanId]);
        $created = 0;

        Database::transaction(function () use ($targets, $kegiatanId, $keg, $tpl, $format, &$seq, &$created) {
            foreach ($targets as $t) {
                $seq++;
                $nomor = str_replace(
                    ['{KODE}', '{TAHUN}', '{SEQ}'],
                    [$keg['kode_kegiatan'], date('Y'), str_pad((string) $seq, 4, '0', STR_PAD_LEFT)],
                    $format
                );
                $token = QrCodeService::generateToken(16);
                Database::execute(
                    "INSERT INTO sertifikat (kegiatan_id, peserta_id, template_sertifikat_id, nomor_sertifikat, verify_token, tanggal_terbit, status, issued_by)
                     VALUES (?, ?, ?, ?, ?, ?, 'aktif', ?)",
                    [$kegiatanId, $t['id'], $tpl['id'] ?? null, $nomor, $token, date('Y-m-d'), Auth::id()]
                );
                $created++;
            }
            AuditLogger::log('sertifikat', 'generate', 'sertifikat', null, null, ['jumlah' => $created], 'Generate sertifikat peserta', $kegiatanId);
        });

        redirect('/sertifikat', ['success' => "Berhasil menerbitkan {$created} sertifikat."]);
    }

    public function downloadPdf(string $id): void
    {
        $certId = (int) $id;
        $c = Database::fetchOne(
            "SELECT s.*, p.snapshot_nama, p.no_registrasi, p.user_id AS peserta_user_id, o.nik,
                    pk.nama AS pmi_nama, mk.nama AS kategori_nama,
                    k.nama_kegiatan, k.tanggal_mulai, k.tanggal_selesai, k.lokasi,
                    ts.background_path, ts.orientasi, ts.teks_pembuka, ts.teks_peran, ts.penandatangan_nama, ts.penandatangan_jabatan
             FROM sertifikat s
             JOIN peserta p ON p.id = s.peserta_id
             JOIN orang o ON o.id = p.orang_id
             JOIN kegiatan k ON k.id = s.kegiatan_id
             LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
             LEFT JOIN master_kategori_peserta mk ON mk.id = p.kategori_peserta_id
             LEFT JOIN template_sertifikat ts ON ts.id = s.template_sertifikat_id
             WHERE s.id = ?",
            [$certId]
        );
        if (!$c) {
            http_response_code(404);
            die('Sertifikat tidak ditemukan.');
        }

        if (!Rbac::can('sertifikat.print') && (!Auth::check() || (int) $c['peserta_user_id'] !== (int) Auth::id())) {
            Rbac::deny('Anda tidak berwenang mengunduh sertifikat ini.');
        }

        $verifyUrl = App::config('url') . url('/verifikasi-sertifikat?token=' . $c['verify_token']);
        $qrImg = QrCodeService::svgDataUri($verifyUrl, 4);
        $peranText = str_replace('{KATEGORI}', e($c['kategori_nama'] ?? 'Peserta'), e($c['teks_peran'] ?? 'Atas partisipasinya sebagai {KATEGORI} dalam kegiatan:'));

        $bgHtml = '';
        if (!empty($c['background_path'])) {
            $abs = App::config('paths.root') . '/' . ltrim($c['background_path'], '/');
            if (is_file($abs)) {
                $mime = mime_content_type($abs) ?: 'image/png';
                $bgData = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($abs));
                $bgHtml = "<img src=\"{$bgData}\" style=\"position:absolute;top:0;left:0;width:100%;height:100%;object-fit:cover;z-index:0;\">";
            }
        }

        $tglMulai = format_tanggal($c['tanggal_mulai']);
        $tglSelesai = format_tanggal($c['tanggal_selesai']);
        $tglTerbit = format_tanggal($c['tanggal_terbit']);

        $html = <<<HTML
        <html><head><meta charset="utf-8"><style>
          @page { margin: 0; }
          body { margin: 0; font-family: Georgia, serif; color: #1F2937; text-align: center; }
          .wrap { position: relative; width: 100%; height: 100%; padding: 36px 56px; box-sizing: border-box; border: 10px solid #C8102E; }
          .inner { position: relative; z-index: 2; border: 2px solid #D1D5DB; padding: 28px 36px; height: 84%; background: rgba(255,255,255,0.9); }
        </style></head><body>
          <div class="wrap">
            {$bgHtml}
            <div class="inner">
              <div style="color:#C8102E;font-weight:bold;font-size:14px;letter-spacing:2px;">PALANG MERAH INDONESIA PROVINSI JAWA TENGAH</div>
              <h1 style="font-size:36px;margin:10px 0 4px 0;color:#C8102E;letter-spacing:3px;">SERTIFIKAT</h1>
              <div style="font-size:12px;margin-bottom:22px;">Nomor: <strong>{$c['nomor_sertifikat']}</strong></div>
              <div style="font-size:14px;margin-bottom:6px;">{$c['teks_pembuka']}</div>
              <div style="font-size:28px;font-weight:bold;color:#111827;margin:6px 0;">{$c['snapshot_nama']}</div>
              <div style="font-size:14px;color:#4B5563;margin-bottom:18px;">{$c['pmi_nama']}</div>
              <div style="font-size:14px;margin-bottom:8px;">{$peranText}</div>
              <div style="font-size:18px;font-weight:bold;color:#C8102E;margin-bottom:6px;">{$c['nama_kegiatan']}</div>
              <div style="font-size:12px;color:#4B5563;">Tanggal {$tglMulai} s.d. {$tglSelesai} di {$c['lokasi']}</div>

              <table style="width:100%;margin-top:30px;">
                <tr>
                  <td style="width:30%;text-align:left;vertical-align:bottom;">
                    <img src="{$qrImg}" style="width:82px;height:82px;"><br>
                    <span style="font-size:9px;color:#6B7280;">Scan untuk validasi keaslian</span>
                  </td>
                  <td style="width:40%;"></td>
                  <td style="width:30%;text-align:center;font-size:12px;">
                    Semarang, {$tglTerbit}<br>
                    <strong>{$c['penandatangan_jabatan']}</strong>
                    <div style="height:52px;"></div>
                    <u style="font-weight:bold;">{$c['penandatangan_nama']}</u>
                  </td>
                </tr>
              </table>
            </div>
          </div>
        </body></html>
        HTML;

        PdfService::streamHtml($html, 'sertifikat_' . $c['no_registrasi'] . '.pdf', 'A4', $c['orientasi'] ?? 'landscape');
    }

    public function publicVerify(): void
    {
        $q = trim((string) ($_GET['token'] ?? $_GET['nomor'] ?? ''));
        $cert = null;
        if ($q !== '') {
            $cert = Database::fetchOne(
                "SELECT s.*, p.snapshot_nama, p.no_registrasi, o.nik, pk.nama AS pmi_nama, mk.nama AS kategori_nama,
                        k.nama_kegiatan, k.tanggal_mulai, k.tanggal_selesai, k.lokasi
                 FROM sertifikat s
                 JOIN peserta p ON p.id = s.peserta_id
                 JOIN orang o ON o.id = p.orang_id
                 JOIN kegiatan k ON k.id = s.kegiatan_id
                 LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
                 LEFT JOIN master_kategori_peserta mk ON mk.id = p.kategori_peserta_id
                 WHERE s.verify_token = ? OR s.nomor_sertifikat = ?
                 LIMIT 1",
                [$q, $q]
            );
        }
        $this->render('public/verify_certificate', [
            'pageTitle' => 'Validasi Keaslian Sertifikat PMI',
            'q' => $q,
            'cert' => $cert,
        ], 'public');
    }
}
