<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Every report is an array, so one screen, one print layout and one Excel export serve them all:
 *   title, subtitle, columns[], numeric[] (column indexes), rows[]
 *   row = ['cells' => [...]]  or  ['type' => 'total', 'cells' => [...]]  or  ['type' => 'section', 'label' => '...']
 */
class Report
{
    public static function xlsx(array $report, string $filename)
    {
        $ss = new Spreadsheet();
        $sh = $ss->getActiveSheet();
        $sh->setCellValue('A1', config('hospital.name').' - '.$report['title']);
        $sh->setCellValue('A2', $report['subtitle'] ?? '');
        $sh->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $numeric = $report['numeric'] ?? [];
        $row = 4;
        foreach ($report['columns'] as $i => $c) {
            $sh->setCellValue([$i + 1, $row], $c);
            $sh->getStyle([$i + 1, $row])->getFont()->setBold(true);
        }

        foreach ($report['rows'] as $r) {
            $row++;
            $type = $r['type'] ?? 'row';
            if ($type === 'section') {
                $sh->setCellValue([1, $row], $r['label']);
                $sh->getStyle([1, $row])->getFont()->setBold(true);
                continue;
            }
            foreach ($r['cells'] as $i => $cell) {
                if (in_array($i, $numeric, true) && is_numeric($cell)) {
                    $sh->setCellValue([$i + 1, $row], (float) $cell);
                    $sh->getStyle([$i + 1, $row])->getNumberFormat()->setFormatCode('#,##0.00');
                } elseif ($cell !== null && $cell !== '') {
                    $sh->setCellValueExplicit([$i + 1, $row], (string) $cell, DataType::TYPE_STRING);
                }
                if ($type === 'total') {
                    $sh->getStyle([$i + 1, $row])->getFont()->setBold(true);
                }
            }
        }
        foreach (array_keys($report['columns']) as $i) {
            $sh->getColumnDimensionByColumn($i + 1)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($ss) {
            (new Xlsx($ss))->save('php://output');
        }, $filename.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
