<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use Dompdf\Dompdf;
use Dompdf\Options;

class PdfService
{
    public static function makeDompdf(): Dompdf
    {
        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'Helvetica');
        $options->setChroot([
            App::config('paths.root'),
        ]);
        return new Dompdf($options);
    }

    public static function streamHtml(
        string $html,
        string $filename = 'dokumen.pdf',
        string|array $paper = 'A4',
        string $orientation = 'portrait',
        bool $download = false
    ): never {
        $dompdf = self::makeDompdf();
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper($paper, $orientation);
        $dompdf->render();
        $dompdf->stream($filename, ['Attachment' => $download ? 1 : 0]);
        exit;
    }

    public static function renderToString(
        string $html,
        string|array $paper = 'A4',
        string $orientation = 'portrait'
    ): string {
        $dompdf = self::makeDompdf();
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper($paper, $orientation);
        $dompdf->render();
        return $dompdf->output();
    }

    public static function kopSuratHtml(?array $kegiatan = null, string $judulLaporan = ''): string
    {
        $instansi = e(App::setting('app_instansi', 'Palang Merah Indonesia Provinsi Jawa Tengah'));
        $alamat = e(App::setting('app_alamat', 'Jl. Arteri Soekarno Hatta KM 1, Tlogosari Kulon, Semarang'));
        $telp = e(App::setting('app_telepon', '(024) 76747755'));
        $email = e(App::setting('app_email', 'jateng@pmi.or.id'));

        $customLogo = trim((string) App::setting('app_logo_path', ''));
        $logoData = '';
        if ($customLogo !== '') {
            $abs = App::config('paths.root') . '/' . ltrim($customLogo, '/');
            if (is_file($abs)) {
                $mime = mime_content_type($abs) ?: 'image/png';
                $logoData = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($abs));
            }
        }
        if ($logoData === '') {
            $logoSvg = '<svg width="52" height="52" viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg"><circle cx="32" cy="32" r="30" fill="#ffffff" stroke="#C8102E" stroke-width="3"/><rect x="26" y="14" width="12" height="36" fill="#C8102E"/><rect x="14" y="26" width="36" height="12" fill="#C8102E"/></svg>';
            $logoData = 'data:image/svg+xml;base64,' . base64_encode($logoSvg);
        }

        $subEvent = '';
        if ($kegiatan) {
            $subEvent = '<div style="margin-top:6px;padding:4px 8px;background:#f8f9fa;border-left:3px solid #C8102E;font-size:10px;">'
                . '<strong>Kegiatan:</strong> ' . e($kegiatan['nama_kegiatan'])
                . ' (' . e($kegiatan['kode_kegiatan']) . ') | '
                . format_tanggal($kegiatan['tanggal_mulai']) . ' s.d. ' . format_tanggal($kegiatan['tanggal_selesai'])
                . ' | Lokasi: ' . e($kegiatan['lokasi'])
                . '</div>';
        }
        $judulHtml = $judulLaporan !== '' ? '<h3 style="text-align:center;margin:10px 0 8px 0;font-size:13px;text-transform:uppercase;">' . e($judulLaporan) . '</h3>' : '';

        return <<<HTML
        <table style="width:100%;border-bottom:3px double #C8102E;padding-bottom:6px;margin-bottom:8px;">
          <tr>
            <td style="width:60px;vertical-align:middle;"><img src="{$logoData}" style="width:52px;height:52px;"></td>
            <td style="text-align:center;vertical-align:middle;">
              <div style="font-size:15px;font-weight:bold;color:#C8102E;letter-spacing:0.5px;">PALANG MERAH INDONESIA</div>
              <div style="font-size:13px;font-weight:bold;color:#111827;">{$instansi}</div>
              <div style="font-size:9.5px;color:#4B5563;">{$alamat} | Telp: {$telp} | Email: {$email}</div>
            </td>
            <td style="width:60px;"></td>
          </tr>
        </table>
        {$subEvent}
        {$judulHtml}
        HTML;
    }
}
