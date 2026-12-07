<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;

class IdCardRenderService
{
    public static function defaultElements(): array
    {
        return [
            ['sisi' => 'depan', 'field_key' => 'kategori_peserta', 'label' => 'Kategori', 'pos_x' => 5, 'pos_y' => 16, 'width' => 75, 'height' => 8, 'font_size' => 11, 'font_weight' => 'bold', 'text_align' => 'center', 'color' => '#C8102E'],
            ['sisi' => 'depan', 'field_key' => 'foto', 'label' => 'Foto Peserta', 'pos_x' => 25, 'pos_y' => 26, 'width' => 35, 'height' => 42, 'font_size' => 10, 'font_weight' => 'normal', 'text_align' => 'center', 'color' => '#111827'],
            ['sisi' => 'depan', 'field_key' => 'nama_peserta', 'label' => 'Nama Peserta', 'pos_x' => 5, 'pos_y' => 71, 'width' => 75, 'height' => 10, 'font_size' => 12, 'font_weight' => 'bold', 'text_align' => 'center', 'color' => '#111827'],
            ['sisi' => 'depan', 'field_key' => 'jabatan', 'label' => 'Jabatan', 'pos_x' => 5, 'pos_y' => 81, 'width' => 75, 'height' => 7, 'font_size' => 9, 'font_weight' => 'normal', 'text_align' => 'center', 'color' => '#4B5563'],
            ['sisi' => 'depan', 'field_key' => 'asal_pmi', 'label' => 'Asal PMI', 'pos_x' => 5, 'pos_y' => 88, 'width' => 75, 'height' => 8, 'font_size' => 9, 'font_weight' => 'bold', 'text_align' => 'center', 'color' => '#C8102E'],
            ['sisi' => 'depan', 'field_key' => 'qr_code', 'label' => 'QR Code', 'pos_x' => 30, 'pos_y' => 97, 'width' => 25, 'height' => 25, 'font_size' => 8, 'font_weight' => 'normal', 'text_align' => 'center', 'color' => '#111827'],
            ['sisi' => 'depan', 'field_key' => 'no_registrasi', 'label' => 'No. Registrasi', 'pos_x' => 5, 'pos_y' => 123, 'width' => 75, 'height' => 6, 'font_size' => 8, 'font_weight' => 'normal', 'text_align' => 'center', 'color' => '#4B5563'],
        ];
    }

    public static function buildCardsHtml(array $template, array $elements, array $pesertaList, bool $forPdf = true): string
    {
        $wMm = (float) ($template['lebar_mm'] ?? 85.6);
        $hMm = (float) ($template['tinggi_mm'] ?? 125.0);
        if (($template['orientasi'] ?? 'portrait') === 'landscape' && $wMm < $hMm) {
            [$wMm, $hMm] = [$hMm, $wMm];
        }

        $safeWMm = round(max(10.0, $wMm - 0.2), 2);
        $safeHMm = round(max(10.0, $hMm - 0.5), 2);

        $bgDepan = self::imageSrc($template['background_depan'] ?? null, $forPdf);
        $aksen = e($template['warna_aksen'] ?? '#C8102E');
        $showDefaultHeader = (int) ($template['show_default_header'] ?? 1) === 1;

        $frontEls = array_values(array_filter($elements, fn($el) => ($el['sisi'] ?? 'depan') === 'depan' && (int) ($el['is_visible'] ?? 1) === 1));

        $pagesHtml = '';
        $total = count($pesertaList);
        foreach ($pesertaList as $idx => $p) {
            $qrUri = QrCodeService::svgDataUri($p['qr_token'], 5);
            $isLast = ($idx === $total - 1);

            $pagesHtml .= self::renderSingleSide($safeWMm, $safeHMm, $bgDepan, $aksen, $frontEls, $p, $qrUri, 'depan', !$isLast, $showDefaultHeader);
        }

        return <<<HTML
        <!doctype html>
        <html lang="id">
        <head>
        <meta charset="utf-8">
        <style>
          @page { margin: 0; size: {$wMm}mm {$hMm}mm; }
          * { box-sizing: border-box; }
          html, body { margin: 0; padding: 0; font-family: Helvetica, Arial, sans-serif; }
          .idcard-page {
            position: relative;
            width: {$safeWMm}mm;
            height: {$safeHMm}mm;
            margin: 0;
            padding: 0;
            overflow: hidden;
            page-break-inside: avoid;
            background-color: #ffffff;
          }
          .idcard-bg {
            position: absolute;
            top: 0; left: 0;
            width: {$safeWMm}mm;
            height: {$safeHMm}mm;
            display: block;
            z-index: 0;
          }
          .idcard-header-bar {
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 12mm;
            background: {$aksen};
            color: #ffffff;
            text-align: center;
            padding-top: 2.2mm;
            font-size: 8.5pt;
            font-weight: bold;
            z-index: 1;
          }
          .idcard-el {
            position: absolute;
            overflow: hidden;
            line-height: 1.15;
          }
        </style>
        </head>
        <body>{$pagesHtml}</body>
        </html>
        HTML;
    }

    private static function renderSingleSide(
        float $wMm,
        float $hMm,
        ?string $bgSrc,
        string $aksen,
        array $els,
        array $p,
        string $qrUri,
        string $sisi,
        bool $pageBreak,
        bool $showDefaultHeader = true
    ): string {
        $bgHtml = $bgSrc ? "<img src=\"{$bgSrc}\" class=\"idcard-bg\">" : (($sisi === 'depan' && $showDefaultHeader) ? "<div class=\"idcard-header-bar\">PALANG MERAH INDONESIA<br><span style=\"font-size:6.5pt;font-weight:normal;\">" . e($p['nama_kegiatan'] ?? 'SIM-KEGIATAN PMI') . "</span></div>" : '');
        $elHtml = '';

        foreach ($els as $el) {
            $x = max(0.0, min($wMm - 4.0, (float) $el['pos_x']));
            $y = max(0.0, min($hMm - 4.0, (float) $el['pos_y']));
            $w = max(4.0, min($wMm - $x, (float) $el['width']));
            $h = max(3.0, min($hMm - $y - 0.2, (float) $el['height']));
            $fs = (int) ($el['font_size'] ?? 10);
            $fw = e($el['font_weight'] ?? 'normal');
            $ta = e($el['text_align'] ?? 'center');
            $col = e($el['color'] ?? '#111827');
            $z = (int) ($el['z_index'] ?? 2);

            $style = "left:{$x}mm;top:{$y}mm;width:{$w}mm;height:{$h}mm;font-size:{$fs}pt;font-weight:{$fw};text-align:{$ta};color:{$col};z-index:{$z};";
            $key = $el['field_key'];

            if ($key === 'foto') {
                $fotoUri = self::participantPhotoSrc($p['foto_stored_path'] ?? null, true, $w, $h);
                $inner = "<img src=\"{$fotoUri}\" style=\"width:{$w}mm;height:{$h}mm;display:block;border-radius:2mm;border:0.4mm solid {$aksen};\">";
            } elseif ($key === 'qr_code') {
                $qrSide = round(min($w, $h), 2);
                $qrMargin = $ta === 'left' ? 'margin:0;' : ($ta === 'right' ? 'margin:0 0 0 auto;' : 'margin:0 auto;');
                $inner = "<img src=\"{$qrUri}\" style=\"width:{$qrSide}mm;height:{$qrSide}mm;display:block;{$qrMargin}\">";
            } else {
                $val = match ($key) {
                    'nama_peserta' => $p['snapshot_nama'] ?? '',
                    'asal_pmi' => $p['pmi_nama'] ?? '-',
                    'jabatan' => (($p['jabatan_kegiatan'] ?? '') !== '' ? $p['jabatan_kegiatan'] : ($p['snapshot_jabatan'] ?? ($p['jabatan'] ?? ''))),
                    'kategori_peserta' => strtoupper((string) ($p['kategori_nama'] ?? 'PESERTA')),
                    'no_registrasi' => $p['no_registrasi'] ?? '',
                    default => '',
                };
                $inner = e($val);
            }
            $elHtml .= "<div class=\"idcard-el\" style=\"{$style}\">{$inner}</div>";
        }

        $pbStyle = $pageBreak ? 'page-break-after:always;' : '';
        return "<div class=\"idcard-page\" style=\"{$pbStyle}\">{$bgHtml}{$elHtml}</div>";
    }

    private static function imageSrc(?string $relPath, bool $forPdf): ?string
    {
        if (empty($relPath)) {
            return null;
        }
        if ($forPdf) {
            $abs = App::config('paths.root') . '/' . ltrim($relPath, '/');
            if (!is_file($abs)) return null;
            $mime = mime_content_type($abs) ?: 'image/png';
            return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($abs));
        }
        return url('/' . ltrim($relPath, '/'));
    }

    private static function participantPhotoSrc(?string $relPath, bool $forPdf, float $targetW = 30.0, float $targetH = 35.0): string
    {
        if (!empty($relPath)) {
            $abs = App::config('paths.root') . '/' . ltrim($relPath, '/');
            if (is_file($abs)) {
                $raw = (string) file_get_contents($abs);
                $mime = mime_content_type($abs) ?: 'image/jpeg';
                if ($forPdf && $targetW > 0 && $targetH > 0 && function_exists('imagecreatefromstring')) {
                    $srcImg = @imagecreatefromstring($raw);
                    if ($srcImg !== false) {
                        $sw = imagesx($srcImg);
                        $sh = imagesy($srcImg);
                        $targetRatio = $targetW / $targetH;
                        $srcRatio = $sw / max(1, $sh);
                        if (abs($srcRatio - $targetRatio) > 0.03) {
                            if ($srcRatio > $targetRatio) {
                                $cropH = $sh;
                                $cropW = (int) round($sh * $targetRatio);
                                $sx = (int) floor(($sw - $cropW) / 2);
                                $sy = 0;
                            } else {
                                $cropW = $sw;
                                $cropH = (int) round($sw / $targetRatio);
                                $sx = 0;
                                $sy = (int) floor(($sh - $cropH) / 2);
                            }
                            $outW = max(120, (int) round($targetW * 8));
                            $outH = max(120, (int) round($targetH * 8));
                            $dst = imagecreatetruecolor($outW, $outH);
                            imagecopyresampled($dst, $srcImg, 0, 0, $sx, $sy, $outW, $outH, $cropW, $cropH);
                            ob_start();
                            imagejpeg($dst, null, 90);
                            $cropped = ob_get_clean();
                            imagedestroy($dst);
                            imagedestroy($srcImg);
                            if (is_string($cropped) && $cropped !== '') {
                                return 'data:image/jpeg;base64,' . base64_encode($cropped);
                            }
                        } else {
                            imagedestroy($srcImg);
                        }
                    }
                }
                return 'data:' . $mime . ';base64,' . base64_encode($raw);
            }
        }
        $defaultSvg = App::config('paths.root') . '/assets/images/default-avatar.svg';
        if (is_file($defaultSvg)) {
            return 'data:image/svg+xml;base64,' . base64_encode((string) file_get_contents($defaultSvg));
        }
        return '';
    }
}
