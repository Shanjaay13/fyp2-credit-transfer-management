<?php

namespace App\Exports\Sheets;

use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

class PloAchievementSheet implements WithEvents, WithTitle
{
    protected $module;
    protected $clos;
    protected $plos;
    protected $clo_achievement;
    protected $clo_plo_mappings;
    protected $plo_totals;
    protected $plo_counts;

    public function __construct($module, $clos, $plos, $clo_achievement, $clo_plo_mappings, $plo_totals, $plo_counts)
    {
        $this->module = $module;
        $this->clos = $clos;
        $this->plos = $plos;
        $this->clo_achievement = $clo_achievement;
        $this->clo_plo_mappings = $clo_plo_mappings;
        $this->plo_totals = $plo_totals;
        $this->plo_counts = $plo_counts;
    }

    public function title(): string
    {
        return 'PLO Analysis';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // Title
                $sheet->setCellValue('A1', 'CLO to PLO Achievement Analysis');
                $colCount = 2 + count($this->plos);
                $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colCount);
                $sheet->mergeCells("A1:{$lastCol}1");
                $sheet->getStyle('A1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 16, 'color' => ['argb' => 'FFFF7F00']],
                    'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
                ]);

                // Header row
                $sheet->setCellValue('A3', 'CLO');
                $sheet->setCellValue('B3', 'CLO Achievement');

                $colIndex = 3;
                foreach ($this->plos as $plo) {
                    $sheet->setCellValueByColumnAndRow($colIndex, 3, $plo->description);
                    $colIndex++;
                }

                // Fill CLO rows
                $row = 4;
                foreach ($this->clos as $clo) {
                    $sheet->setCellValue("A{$row}", 'CLO' . $clo->clo_number);
                    $clo_avg = $this->clo_achievement[$clo->id] ?? 0;
                    $sheet->setCellValue("B{$row}", $clo_avg . '%');

                    $colIndex = 3;
                    foreach ($this->plos as $plo) {
                        if (isset($this->clo_plo_mappings[$clo->id]) &&
                            in_array($plo->id, $this->clo_plo_mappings[$clo->id])) {
                            $sheet->setCellValueByColumnAndRow($colIndex, $row, $clo_avg . '%');
                        } else {
                            $sheet->setCellValueByColumnAndRow($colIndex, $row, '-');
                        }
                        $colIndex++;
                    }
                    $row++;
                }

                // PLO Overall Row
                $sheet->setCellValue("A{$row}", 'PLOs Overall Achievement');
                $sheet->setCellValue("B{$row}", '-');

                $colIndex = 3;
                foreach ($this->plos as $plo) {
                    $plo_avg = $this->plo_counts[$plo->id] > 0
                        ? round($this->plo_totals[$plo->id] / $this->plo_counts[$plo->id])
                        : 0;

                    $status = $plo_avg >= 50 ? 'Achieved' : 'Not achieved';
                    $sheet->setCellValueByColumnAndRow($colIndex, $row, $plo_avg . '% (' . $status . ')');
                    $colIndex++;
                }

                $highestRow = $row;

                // === Styling ===
                // Header style
                $sheet->getStyle("A3:{$lastCol}3")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FFFFFFFF']],
                    'fill' => [
                        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                        'startColor' => ['argb' => 'FF4472C4'],
                    ],
                    'alignment' => [
                        'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                        'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                    ],
                ]);

                // Borders
                $sheet->getStyle("A3:{$lastCol}{$highestRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                            'color' => ['argb' => 'FF000000'],
                        ],
                    ],
                ]);

                // Auto-size columns
                foreach (range(1, $colCount) as $col) {
                    $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
                }

                // Zebra striping for CLO rows
                for ($r = 4; $r < $highestRow; $r++) {
                    if ($r % 2 == 0) {
                        $sheet->getStyle("A{$r}:{$lastCol}{$r}")
                            ->getFill()
                            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                            ->getStartColor()->setARGB('FFF2F2F2');
                    }
                }

                // Overall row styling
                $sheet->getStyle("A{$highestRow}:{$lastCol}{$highestRow}")->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => [
                        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                        'startColor' => ['argb' => 'FFF3F4F6'],
                    ],
                ]);
            }
        ];
    }
}
