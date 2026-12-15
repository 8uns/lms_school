<?php

declare(strict_types=1);

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExcelExportService
{
    /**
     * Mencegah Formula Injection (CSV/Excel Injection) saat membuka file di spreadsheet.
     */
    public static function sanitizeText(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
            return "'" . $str;
        }
        return $str;
    }

    /**
     * Menghasilkan dan mengalirkan file Excel (.xlsx) ke browser.
     *
     * @param string[] $headers
     * @param array<int, array<int, mixed>> $rows
     * @param string[] $metaLines
     */
    public function downloadXlsx(
        string $baseFilename,
        string $sheetTitle,
        array $headers,
        array $rows,
        array $metaLines = []
    ): never {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $cleanTitle = preg_replace('/[\\\\\/?*\[\]:]+/', ' ', trim($sheetTitle));
        $sheet->setTitle(mb_substr($cleanTitle !== '' ? $cleanTitle : 'Laporan', 0, 31, 'UTF-8'));

        $colCount = max(1, count($headers));
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colCount);
        $currentRow = 1;

        foreach ($metaLines as $idx => $line) {
            $sheet->setCellValueExplicit("A{$currentRow}", self::sanitizeText($line), DataType::TYPE_STRING);
            if ($colCount > 1) {
                $sheet->mergeCells("A{$currentRow}:{$lastCol}{$currentRow}");
            }
            if ($idx === 0) {
                $sheet->getStyle("A{$currentRow}")->getFont()->setBold(true)->setSize(13);
            } else {
                $sheet->getStyle("A{$currentRow}")->getFont()->setSize(10);
            }
            $currentRow++;
        }

        if (!empty($metaLines)) {
            $currentRow++;
        }

        $headerRow = $currentRow;
        foreach ($headers as $i => $label) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValueExplicit("{$col}{$headerRow}", self::sanitizeText($label), DataType::TYPE_STRING);
        }

        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1D4ED8'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(22);

        $currentRow = $headerRow + 1;
        foreach ($rows as $row) {
            foreach (array_values($row) as $i => $val) {
                $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
                if (is_int($val) || is_float($val)) {
                    $sheet->setCellValue("{$col}{$currentRow}", $val);
                } else {
                    $sheet->setCellValueExplicit("{$col}{$currentRow}", self::sanitizeText($val), DataType::TYPE_STRING);
                }
            }
            $currentRow++;
        }

        if ($currentRow > $headerRow + 1) {
            $lastDataRow = $currentRow - 1;
            $sheet->getStyle("A{$headerRow}:{$lastCol}{$lastDataRow}")->applyFromArray([
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                ],
            ]);
        }

        for ($i = 1; $i <= $colCount; $i++) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $safeName = preg_replace('/[^a-zA-Z0-9._-]+/', '-', trim($baseFilename));
        $safeName = trim((string) $safeName, '-.');
        if ($safeName === '') {
            $safeName = 'ekspor-data';
        }

        header('X-Content-Type-Options: nosniff');
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $safeName . '.xlsx"');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    /**
     * Mengalirkan file CSV UTF-8 (dengan BOM agar terbaca rapi di Excel Windows).
     *
     * @param string[] $headers
     * @param array<int, array<int, mixed>> $rows
     */
    public function downloadCsv(string $baseFilename, array $headers, array $rows): never
    {
        $safeName = preg_replace('/[^a-zA-Z0-9._-]+/', '-', trim($baseFilename));
        $safeName = trim((string) $safeName, '-.');
        if ($safeName === '') {
            $safeName = 'ekspor-data';
        }

        header('X-Content-Type-Options: nosniff');
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $safeName . '.csv"');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        $out = fopen('php://output', 'w');
        if ($out !== false) {
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_map([self::class, 'sanitizeText'], $headers));
            foreach ($rows as $row) {
                fputcsv($out, array_map([self::class, 'sanitizeText'], array_values($row)));
            }
            fclose($out);
        }
        exit;
    }
}
