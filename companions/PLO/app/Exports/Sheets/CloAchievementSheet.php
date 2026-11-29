<?php

namespace App\Exports\Sheets;

use App\Models\Clo;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

class CloAchievementSheet implements WithEvents, WithTitle
{
    protected $module;
    protected $data;
    protected $clos;
    protected $assessments;
    protected $assessment_clo_mappings;
    protected $assessment_pass_rates;
    protected $clo_achievement;

    public function __construct($module, $data, $clos, $assessments, $assessment_clo_mappings, $assessment_pass_rates, $clo_achievement)
    {
        $this->module = $module;
        $this->data = $data;
        $this->clos = $clos;
        $this->assessments = $assessments;
        $this->assessment_clo_mappings = $assessment_clo_mappings;
        $this->assessment_pass_rates = $assessment_pass_rates;
        $this->clo_achievement = $clo_achievement;
    }

    public function title(): string
    {
        return 'CLO Analysis';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // Set title
                $sheet->setCellValue('A1', 'CLO Achievement Analysis');
                $sheet->mergeCells('A1:' . \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($this->assessments) + 2) . '1');
                $sheet->getStyle('A1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 16, 'color' => ['argb' => 'FFFF7F00']],
                    'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
                ]);

                // Description
                $sheet->setCellValue('A2', 'Percentage represents the average pass rate of students in assessments mapping to each CLO');
                $sheet->mergeCells('A2:' . \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($this->assessments) + 2) . '2');
                $sheet->getStyle('A2')->applyFromArray([
                    'font' => ['size' => 11, 'color' => ['argb' => 'FF6B7280']],
                    'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
                ]);

                // Header row
                $sheet->setCellValue('A4', 'CLO');

                $col = 'B';
                foreach ($this->assessments as $assessment) {
                    $sheet->setCellValue("{$col}4", $assessment->assessment_name);
                    $col++;
                }

                $sheet->setCellValue("{$col}4", 'Average');
                $lastCol = $col;

                $row = 5;
                $overall_total_pass_rate = 0;
                $overall_count = 0;

                foreach ($this->clos as $clo) {
                    $sheet->setCellValue("A{$row}", 'CLO'. $clo->clo_number);

                    $col = 'B';
                    $total_pass_rate = 0;
                    $count = 0;

                    foreach ($this->assessments as $assessment) {
                        $show_pass_rate = isset($this->assessment_clo_mappings[$assessment->id]) &&
                            in_array($clo->id, $this->assessment_clo_mappings[$assessment->id]);

                        if ($show_pass_rate) {
                            $sheet->setCellValue("{$col}{$row}", $this->assessment_pass_rates[$assessment->id] . '%');
                            $total_pass_rate += $this->assessment_pass_rates[$assessment->id];
                            $count++;
                        } else {
                            $sheet->setCellValue("{$col}{$row}", '-');
                        }
                        $col++;
                    }

                    $clo_average = $count > 0 ? round($total_pass_rate / $count) : 0;
                    $sheet->setCellValue("{$col}{$row}", $clo_average . '%');

                    if ($count > 0) {
                        $overall_total_pass_rate += $clo_average;
                        $overall_count++;
                    }

                    $row++;
                }

                // Overall row
                $overall_achievement = $overall_count > 0 ? round($overall_total_pass_rate / $overall_count) : 0;

                // Determine overall grade
                $overall_grade = '';
                if ($overall_achievement >= 85) {
                    $overall_grade = 'A*';
                } elseif ($overall_achievement >= 75) {
                    $overall_grade = 'A';
                } elseif ($overall_achievement >= 65) {
                    $overall_grade = 'B';
                } elseif ($overall_achievement >= 55) {
                    $overall_grade = 'C';
                } elseif ($overall_achievement >= 45) {
                    $overall_grade = 'D';
                } else {
                    $overall_grade = 'F';
                }

                $sheet->setCellValue("A{$row}", "CLOs Overall Achievement");
                $sheet->setCellValue("{$lastCol}{$row}", $overall_achievement );

                // Merge cells for overall row - FIXED VERSION
                $lastColIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($lastCol);
                $lastMergeCol = $lastColIndex - 1; // The column before the last column

                // Merge cells from A to the column before the last column
                $sheet->mergeCells("A{$row}:" . \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($lastMergeCol) . $row);

                $highestRow = $row;

                // === Styling ===
                // Header style
                $headerRange = "A4:{$lastCol}4";
                $sheet->getStyle($headerRange)->applyFromArray([
                    'font' => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FFFFFFFF']],
                    'fill' => [
                        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                        'startColor' => ['argb' => 'FF4472C4'], // Excel blue
                    ],
                    'alignment' => [
                        'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                        'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                    ],
                ]);

                // Borders
                $dataRange = "A4:{$lastCol}{$highestRow}";
                $sheet->getStyle($dataRange)->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                            'color' => ['argb' => 'FF000000'],
                        ],
                    ],
                ]);

                // Auto-size columns
                for ($i = 0; $i <= ord($lastCol[0]) - ord('A'); $i++) {
                    $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
                    $sheet->getColumnDimension($col)->setAutoSize(true);
                }

                // Zebra striping
                for ($r = 5; $r < $highestRow; $r++) {
                    if ($r % 2 == 0) {
                        $range = "A{$r}:{$lastCol}{$r}";
                        $sheet->getStyle($range)
                            ->getFill()
                            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                            ->getStartColor()->setARGB('FFF2F2F2');
                    }
                }

                // Center align assessment data
                $assessmentDataRange = "B5:" . \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(ord($lastCol[0]) - ord('A')) . ($highestRow - 1);
                $sheet->getStyle($assessmentDataRange)->getAlignment()
                    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                // Overall row styling
                $overallRange = "A{$highestRow}:{$lastCol}{$highestRow}";
                $sheet->getStyle($overallRange)->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => [
                        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                        'startColor' => ['argb' => 'FFF3F4F6'], // Light gray
                    ],
                ]);

                // Orange color for overall achievement
                $sheet->getStyle("{$lastCol}{$highestRow}")->applyFromArray([
                    'font' => ['color' => ['argb' => 'FFFF7F00']], // Orange
                ]);

                // Conditional formatting: achievements < 50% red
                for ($r = 5; $r < $highestRow; $r++) {
                    $valueCell = $sheet->getCell("{$lastCol}{$r}");
                    $value = $valueCell->getValue();
                    if (is_numeric($value) && $value < 50) {
                        $sheet->getStyle("{$lastCol}{$r}")->applyFromArray([
                            'font' => ['color' => ['argb' => 'FFFF0000']],
                        ]);
                    }
                }

                // === Chart ===
                $sheetTitle = $event->sheet->getTitle();

                // Build safe range strings (escape $ and quote the sheet name)
                $labelRange = "'{$sheetTitle}'!\${$lastCol}\$4";
                $xRange     = sprintf("'%s'!\$A\$5:\$A\$%d", $sheetTitle, $highestRow - 1);
                $yRange     = sprintf("'%s'!\${$lastCol}\$5:\${$lastCol}\$%d", $sheetTitle, $highestRow - 1);

                $dataSeriesLabels = [new DataSeriesValues('String', $labelRange, null, 1)];
                $xAxisTickValues  = [new DataSeriesValues('String', $xRange,   null, 4)];
                $dataSeriesValues = [new DataSeriesValues('Number', $yRange,   null, 4)];

                $series = new DataSeries(
                    DataSeries::TYPE_BARCHART,
                    DataSeries::GROUPING_CLUSTERED,
                    range(0, count($dataSeriesValues) - 1),
                    $dataSeriesLabels,
                    $xAxisTickValues,
                    $dataSeriesValues
                );
                $series->setPlotDirection(DataSeries::DIRECTION_COL);

                $plotArea = new PlotArea(null, [$series]);
                $legend   = new Legend(Legend::POSITION_RIGHT, null, false);
                $title    = new Title('CLO Achievement (%)');

                $chart = new Chart('clo_chart', $title, $legend, $plotArea, true, 0, null, null);

                // Position chart to the right of the data
                $chartCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(ord($lastCol[0]) - ord('A') + 2);
                $chart->setTopLeftPosition($chartCol . '5');
                $chart->setBottomRightPosition(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(ord($chartCol[0]) - ord('A') + 8) . '25');

                $sheet->addChart($chart);
            }
        ];
    }
}
