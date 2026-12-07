<?php
declare(strict_types=1);

namespace App\Services;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExcelService
{
    public static function readRows(string $filePath): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        return $sheet->toArray(null, true, true, false);
    }

    public static function exportTable(
        string $title,
        array $headers,
        array $rows,
        string $filename = 'laporan.xlsx',
        ?string $subtitle = null
    ): never {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr(preg_replace('/[\\\\\/\?\*\:\[\]]/', '', $title) ?: 'Laporan', 0, 31));

        $colCount = max(1, count($headers));
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colCount);

        $sheet->setCellValue('A1', 'PALANG MERAH INDONESIA PROVINSI JAWA TENGAH');
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setARGB('FFC8102E');

        $sheet->setCellValue('A2', $title . ($subtitle ? ' — ' . $subtitle : ''));
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);

        $headerRow = 4;
        foreach ($headers as $idx => $h) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}{$headerRow}", $h);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['ARGB' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['ARGB' => 'FFC8102E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $rNum = $headerRow + 1;
        foreach ($rows as $row) {
            $values = array_values($row);
            foreach ($values as $idx => $val) {
                $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
                $sheet->setCellValue("{$col}{$rNum}", $val);
            }
            $rNum++;
        }

        if ($rNum > $headerRow + 1) {
            $lastRow = $rNum - 1;
            $sheet->getStyle("A" . ($headerRow + 1) . ":{$lastCol}{$lastRow}")->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['ARGB' => 'FFD1D5DB']]],
            ]);
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename) . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    public static function downloadImportTemplate(): never
    {
        $headers = [
            'Nama Lengkap*',
            'Jenis Kelamin (L/P)*',
            'NIK*',
            'Tempat Lahir',
            'Tanggal Lahir (YYYY-MM-DD)',
            'Jabatan',
            'Kategori Peserta (PESERTA/PANITIA/NARASUMBER/VIP/PENINJAU)*',
            'Jenis Peserta (PENGURUS/PEGAWAI/KSR/TSR/PMR/UNDANGAN)',
            'Nomor HP/WA*',
            'Email',
            'Ukuran Kaos (S/M/L/XL/XXL/XXXL)',
            'Butuh Kamar (YA/TIDAK)',
            'Tanggal Datang (YYYY-MM-DD)',
            'Tanggal Pulang (YYYY-MM-DD)',
            'Alamat',
            'Catatan',
        ];
        $sample = [
            [
                'Budi Santoso', 'L', '3374011405920001', 'Semarang', '1992-05-14', 'Staf Markas',
                'PESERTA', 'PEGAWAI', '081234567890', 'budi@example.com',
                'L', 'YA', date('Y-m-d'), date('Y-m-d', strtotime('+2 days')), 'Semarang', 'Delegasi Kab/Kota'
            ]
        ];
        self::exportTable('TEMPLATE IMPORT PESERTA KOLEKTIF SIM-KEGIATAN PMI', $headers, $sample, 'template_import_peserta_pmi.xlsx');
    }
}
