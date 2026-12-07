<?php
declare(strict_types=1);

namespace App\Modules\Idcard;

use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Services\FileStorageService;
use App\Services\IdCardRenderService;
use App\Services\PdfService;

class IdCardController extends Controller
{
    public function index(): void
    {
        $this->authorize('idcard.view');
        $kegiatanId = $this->activeKegiatanId();
        $templates = [];
        $activeTemplate = null;
        $elements = [];
        $pesertaList = [];

        $kategoriList = Database::fetchAll("SELECT id, nama FROM master_kategori_peserta WHERE is_active = 1");
        $pmiList = Database::fetchAll("SELECT id, nama FROM pmi_kabupaten WHERE is_active = 1 ORDER BY tipe='provinsi' DESC, nama ASC");

        if ($kegiatanId) {
            $templates = Database::fetchAll(
                "SELECT t.*, mk.nama AS kategori_nama
                 FROM template_idcard t
                 LEFT JOIN master_kategori_peserta mk ON mk.id = t.kategori_peserta_id
                 WHERE t.kegiatan_id = ?
                 ORDER BY t.is_default DESC, t.id DESC",
                [$kegiatanId]
            );
            $tplId = !empty($_GET['template_id']) ? (int) $_GET['template_id'] : (!empty($templates) ? (int) $templates[0]['id'] : 0);
            if ($tplId) {
                $activeTemplate = Database::fetchOne("SELECT * FROM template_idcard WHERE id = ? AND kegiatan_id = ?", [$tplId, $kegiatanId]);
                if ($activeTemplate) {
                    $elements = Database::fetchAll("SELECT * FROM template_idcard_element WHERE template_idcard_id = ? AND sisi = 'depan' ORDER BY z_index ASC, id ASC", [$tplId]);
                }
            }

            $pesertaList = Database::fetchAll(
                "SELECT p.id, p.no_registrasi, p.snapshot_nama, p.status_pendaftaran, p.kategori_peserta_id,
                        o.nik, pk.nama AS pmi_nama, mk.nama AS kategori_nama
                 FROM peserta p
                 JOIN orang o ON o.id = p.orang_id
                 LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
                 LEFT JOIN master_kategori_peserta mk ON mk.id = p.kategori_peserta_id
                 WHERE p.kegiatan_id = ? AND p.status_pendaftaran != 'batal'
                 ORDER BY p.snapshot_nama ASC",
                [$kegiatanId]
            );
        }

        $this->render('admin/idcard/index', [
            'pageTitle' => 'Desain Template & Cetak ID Card',
            'breadcrumbs' => [['label' => 'ID Card']],
            'kegiatanId' => $kegiatanId,
            'templates' => $templates,
            'activeTemplate' => $activeTemplate,
            'elements' => $elements,
            'pesertaList' => $pesertaList,
            'kategoriList' => $kategoriList,
            'pmiList' => $pmiList,
        ]);
    }

    public function storeTemplate(): void
    {
        $this->authorize('idcard.create');
        $kegiatanId = $this->activeKegiatanId();
        if (!$kegiatanId) {
            redirect('/idcard', ['error' => 'Pilih kegiatan aktif terlebih dahulu.']);
        }

        $bgDepan = null;
        $bgBelakang = null;
        if (!empty($_FILES['background_depan']['tmp_name']) && $_FILES['background_depan']['error'] === UPLOAD_ERR_OK) {
            $bgDepan = FileStorageService::store($_FILES['background_depan'], 'idcard-bg', FileStorageService::IMAGE_MIMES, FileStorageService::IMAGE_EXTS, 5, 'public')['stored_path'];
        }

        $visibleFields = (array) ($_POST['visible_fields'] ?? []);
        $filterVisible = !empty($visibleFields);
        $showHeader = isset($_POST['show_default_header']) ? 1 : 0;

        $tplId = Database::transaction(function () use ($kegiatanId, $bgDepan, $bgBelakang, $visibleFields, $filterVisible, $showHeader) {
            Database::execute(
                "INSERT INTO template_idcard (kegiatan_id, kategori_peserta_id, nama_template, orientasi, lebar_mm, tinggi_mm, background_depan, background_belakang, warna_aksen, show_default_header, is_default, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $kegiatanId,
                    !empty($_POST['kategori_peserta_id']) ? (int) $_POST['kategori_peserta_id'] : null,
                    trim((string) ($_POST['nama_template'] ?: 'Template ID Card')),
                    in_array($_POST['orientasi'] ?? 'portrait', ['portrait', 'landscape'], true) ? $_POST['orientasi'] : 'portrait',
                    max(40, (float) ($_POST['lebar_mm'] ?? 85.6)),
                    max(40, (float) ($_POST['tinggi_mm'] ?? 125.0)),
                    $bgDepan,
                    $bgBelakang,
                    trim((string) ($_POST['warna_aksen'] ?? '#C8102E')),
                    $showHeader,
                    isset($_POST['is_default']) ? 1 : 0,
                    Auth::id(),
                ]
            );
            $id = Database::lastInsertId();
            foreach (IdCardRenderService::defaultElements() as $idx => $el) {
                $isVis = 1;
                if ($filterVisible) {
                    $isVis = ($el['sisi'] === 'depan' && in_array($el['field_key'], $visibleFields, true)) ? 1 : 0;
                }
                Database::execute(
                    "INSERT INTO template_idcard_element (template_idcard_id, sisi, field_key, label, pos_x, pos_y, width, height, font_size, font_weight, text_align, color, z_index, is_visible)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [$id, $el['sisi'], $el['field_key'], $el['label'], $el['pos_x'], $el['pos_y'], $el['width'], $el['height'], $el['font_size'], $el['font_weight'], $el['text_align'], $el['color'], $idx + 2, $isVis]
                );
            }
            AuditLogger::log('idcard', 'create_template', 'template_idcard', $id, null, ['nama' => $_POST['nama_template']], 'Membuat template ID Card', $kegiatanId);
            return $id;
        });

        redirect('/idcard?template_id=' . $tplId, ['success' => 'Template ID Card berhasil dibuat. Silakan atur elemen dan posisinya.']);
    }

    public function updateTemplate(string $templateId): void
    {
        $this->authorize('idcard.edit');
        $tplId = (int) $templateId;
        $old = Database::fetchOne("SELECT * FROM template_idcard WHERE id = ?", [$tplId]);
        if (!$old) {
            redirect('/idcard', ['error' => 'Template ID Card tidak ditemukan.']);
        }

        $bgDepan = $old['background_depan'];
        $bgBelakang = null;
        if (!empty($_FILES['background_depan']['tmp_name']) && $_FILES['background_depan']['error'] === UPLOAD_ERR_OK) {
            $bgDepan = FileStorageService::store($_FILES['background_depan'], 'idcard-bg', FileStorageService::IMAGE_MIMES, FileStorageService::IMAGE_EXTS, 5, 'public')['stored_path'];
        }
        if (isset($_POST['clear_bg_depan'])) $bgDepan = null;

        Database::execute(
            "UPDATE template_idcard SET nama_template=?, orientasi=?, lebar_mm=?, tinggi_mm=?, background_depan=?, background_belakang=?, warna_aksen=?, show_default_header=? WHERE id=?",
            [
                trim((string) ($_POST['nama_template'] ?: $old['nama_template'])),
                in_array($_POST['orientasi'] ?? $old['orientasi'], ['portrait', 'landscape'], true) ? $_POST['orientasi'] : $old['orientasi'],
                max(40, (float) ($_POST['lebar_mm'] ?? $old['lebar_mm'])),
                max(40, (float) ($_POST['tinggi_mm'] ?? $old['tinggi_mm'])),
                $bgDepan,
                $bgBelakang,
                trim((string) ($_POST['warna_aksen'] ?? $old['warna_aksen'])),
                isset($_POST['show_default_header']) ? 1 : 0,
                $tplId,
            ]
        );
        redirect('/idcard?template_id=' . $tplId, ['success' => 'Pengaturan template ID Card berhasil diperbarui.']);
    }

    public function saveElements(string $templateId): void
    {
        $this->authorize('idcard.edit');
        $tplId = (int) $templateId;
        $raw = file_get_contents('php://input');
        $data = json_decode((string) $raw, true);
        $elements = $data['elements'] ?? ($_POST['elements'] ?? []);

        if (!is_array($elements)) {
            $this->json(['success' => false, 'message' => 'Format elemen tidak valid.'], 422);
        }

        Database::transaction(function () use ($tplId, $elements) {
            foreach ($elements as $el) {
                if (empty($el['id'])) continue;
                Database::execute(
                    "UPDATE template_idcard_element
                     SET pos_x = ?, pos_y = ?, width = ?, height = ?, font_size = ?, font_weight = ?, text_align = ?, color = ?, is_visible = ?
                     WHERE id = ? AND template_idcard_id = ?",
                    [
                        (float) ($el['pos_x'] ?? 0),
                        (float) ($el['pos_y'] ?? 0),
                        max(5, (float) ($el['width'] ?? 20)),
                        max(4, (float) ($el['height'] ?? 8)),
                        max(6, (int) ($el['font_size'] ?? 10)),
                        in_array($el['font_weight'] ?? 'normal', ['normal', 'bold'], true) ? $el['font_weight'] : 'normal',
                        in_array($el['text_align'] ?? 'center', ['left', 'center', 'right'], true) ? $el['text_align'] : 'center',
                        (string) ($el['color'] ?? '#111827'),
                        !empty($el['is_visible']) ? 1 : 0,
                        (int) $el['id'],
                        $tplId,
                    ]
                );
            }
        });

        $this->json(['success' => true, 'message' => 'Layout posisi elemen ID Card berhasil disimpan.']);
    }

    public function printPdf(): void
    {
        $this->authorize('idcard.print');
        $kegiatanId = $this->activeKegiatanId();
        $tplId = (int) ($_GET['template_id'] ?? 0);
        if (!$kegiatanId || !$tplId) {
            redirect('/idcard', ['error' => 'Pilih template ID Card terlebih dahulu.']);
        }

        $tpl = Database::fetchOne("SELECT * FROM template_idcard WHERE id = ? AND kegiatan_id = ?", [$tplId, $kegiatanId]);
        if (!$tpl) {
            redirect('/idcard', ['error' => 'Template ID Card tidak ditemukan.']);
        }
        $elements = Database::fetchAll("SELECT * FROM template_idcard_element WHERE template_idcard_id = ?", [$tplId]);

        $where = ["p.kegiatan_id = ?", "p.status_pendaftaran != 'batal'"];
        $params = [$kegiatanId];

        $pesertaId = !empty($_GET['peserta_id']) ? (int) $_GET['peserta_id'] : null;
        $kategoriId = !empty($_GET['kategori_id']) ? (int) $_GET['kategori_id'] : null;
        $kabId = !empty($_GET['pmi_kabupaten_id']) ? (int) $_GET['pmi_kabupaten_id'] : null;
        $onlyApproved = !empty($_GET['only_approved']);
        $isReprint = !empty($_GET['reprint']);
        $alasan = trim((string) ($_GET['alasan'] ?? ''));

        if ($pesertaId) {
            $where[] = "p.id = ?";
            $params[] = $pesertaId;
        }
        if ($kategoriId) {
            $where[] = "p.kategori_peserta_id = ?";
            $params[] = $kategoriId;
        }
        if ($kabId) {
            $where[] = "p.snapshot_pmi_kabupaten_id = ?";
            $params[] = $kabId;
        }
        if ($onlyApproved) {
            $where[] = "p.status_pendaftaran = 'disetujui'";
        }

        $pesertaList = Database::fetchAll(
            "SELECT p.*, o.nik, k.nama_kegiatan, pk.nama AS pmi_nama, mk.nama AS kategori_nama,
                    COALESCE(
                        fs_snap.stored_path,
                        fs_orang.stored_path,
                        (SELECT fs_doc.stored_path
                         FROM peserta_dokumen pd
                         JOIN file_storage fs_doc ON fs_doc.id = pd.file_id
                         WHERE pd.peserta_id = p.id AND pd.jenis_dokumen = 'foto'
                         ORDER BY pd.id DESC LIMIT 1)
                    ) AS foto_stored_path
             FROM peserta p
             JOIN orang o ON o.id = p.orang_id
             JOIN kegiatan k ON k.id = p.kegiatan_id
             LEFT JOIN pmi_kabupaten pk ON pk.id = p.snapshot_pmi_kabupaten_id
             LEFT JOIN master_kategori_peserta mk ON mk.id = p.kategori_peserta_id
             LEFT JOIN file_storage fs_snap ON fs_snap.id = p.snapshot_foto_file_id
             LEFT JOIN file_storage fs_orang ON fs_orang.id = o.foto_file_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY p.snapshot_nama ASC",
            $params
        );

        if (empty($pesertaList)) {
            redirect('/idcard?template_id=' . $tplId, ['error' => 'Tidak ada peserta yang memenuhi filter cetak ID Card.']);
        }

        $jenisCetak = $isReprint ? 'cetak_ulang' : ($pesertaId ? 'individual' : 'massal');
        foreach ($pesertaList as $p) {
            Database::execute(
                "INSERT INTO idcard_log (kegiatan_id, peserta_id, template_idcard_id, jenis_cetak, alasan_cetak_ulang, dicetak_oleh)
                 VALUES (?, ?, ?, ?, ?, ?)",
                [$kegiatanId, $p['id'], $tplId, $jenisCetak, $alasan ?: null, Auth::id()]
            );
        }
        AuditLogger::log('idcard', 'print_' . $jenisCetak, 'template_idcard', $tplId, null, ['jumlah' => count($pesertaList), 'alasan' => $alasan], 'Cetak ID Card peserta', $kegiatanId);

        $html = IdCardRenderService::buildCardsHtml($tpl, $elements, $pesertaList, true);
        $wMm = (float) $tpl['lebar_mm'];
        $hMm = (float) $tpl['tinggi_mm'];
        if ($tpl['orientasi'] === 'landscape' && $wMm < $hMm) {
            [$wMm, $hMm] = [$hMm, $wMm];
        }
        $ptPerMm = 2.83464567;
        $paper = [0, 0, $wMm * $ptPerMm, $hMm * $ptPerMm];

        PdfService::streamHtml($html, 'idcard_pmi_' . date('YmdHis') . '.pdf', $paper, 'portrait');
    }
}
