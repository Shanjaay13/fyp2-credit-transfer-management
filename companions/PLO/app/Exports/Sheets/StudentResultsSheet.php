<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Events\AfterSheet;

class StudentResultsSheet implements FromArray, WithHeadings, WithStyles, WithEvents
{
    protected $module;
    protected $grades;
    protected $total_students;
    protected $passing_rate;
    protected $assessments;

    public function __construct($module, $grades, $total_students, $passing_rate)
    {
        $this->module = $module->load(['assessments.results.student']);
        $this->grades = $grades;
        $this->total_students = $total_students;
        $this->passing_rate = $passing_rate;
        $this->assessments = $this->module->assessments;
    }

    public function array(): array
    {
        $data = [];

        // Group results by student
        $students = [];
        foreach ($this->assessments as $assessment) {
            foreach ($assessment->results as $result) {
                $sid = $result->student->student_id ?? 'N/A';
                $sname = $result->student->student_name ?? 'N/A';
                if (!isset($students[$sid])) {
                    $students[$sid] = [
                        'id' => $sid,
                        'name' => $sname,
                        'marks' => [],
                    ];
                }
                $students[$sid]['marks'][$assessment->id] = [
                    'o' => $result->o_marks ?? 0,
                    'w' => $result->w_marks ?? 0,
                ];
            }
        }

        // Build rows
        foreach ($students as $student) {
            $row = [$student['id'], $student['name']];
            foreach ($this->assessments as $assessment) {
                $marks = $student['marks'][$assessment->id] ?? ['o' => '-', 'w' => '-'];
                $row[] = $marks['o'];
                $row[] = $marks['w'];
            }
            $data[] = $row;
        }

        return $data;
    }

    public function headings(): array
    {
        $headings = ['Student ID', 'Student Name'];
        $subHeadings = ['', ''];

        foreach ($this->assessments as $assessment) {
            $headings[] = $assessment->assessment_name;
            $headings[] = '';
            $subHeadings[] = 'O_Marks';
            $subHeadings[] = 'W_Marks';
        }

        return [$headings, $subHeadings];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'size' => 12],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ],
            2 => [
                'font' => ['bold' => true, 'size' => 11],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                ],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // Add big title at the top
                $highestCol = $sheet->getHighestColumn();
                $sheet->insertNewRowBefore(1, 1);
                $sheet->setCellValue('A1', $this->module->module_name . ' - Student Results');
                $sheet->mergeCells("A1:{$highestCol}1");
                $sheet->getStyle('A1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 16, 'color' => ['argb' => 'FFFF7F00']],
                    'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
                ]);

                // Merge top-level assessment headers
                $col = 3; // Start from column C
                foreach ($this->assessments as $assessment) {
                    $sheet->mergeCellsByColumnAndRow($col, 2, $col + 1, 2);
                    $col += 2;
                }

                // Auto-size
                foreach (range('A', $sheet->getHighestColumn()) as $col) {
                    $sheet->getColumnDimension($col)->setAutoSize(true);
                }

                // Borders around student results table
                $highestRow = $sheet->getHighestRow();
                $sheet->getStyle("A2:{$highestCol}{$highestRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        ],
                    ],
                ]);

                // === Summary Section ===
                $summaryRow = $highestRow + 3;
                $sheet->setCellValue("A{$summaryRow}", "Grade Distribution Summary");
                $sheet->getStyle("A{$summaryRow}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14, 'color' => ['argb' => 'FF000000']],
                ]);

                $summaryRow++;
                $sheet->setCellValue("A{$summaryRow}", "Grade");
                $sheet->setCellValue("B{$summaryRow}", "Students");
                $sheet->setCellValue("C{$summaryRow}", "Percentage");

                $sheet->getStyle("A{$summaryRow}:C{$summaryRow}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                    'fill' => [
                        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                        'startColor' => ['argb' => 'FF4472C4'],
                    ],
                ]);

                $row = $summaryRow + 1;
                foreach ($this->grades as $grade => $count) {
                    $sheet->setCellValue("A{$row}", $grade);
                    $sheet->setCellValue("B{$row}", $count);
                    $sheet->setCellValue("C{$row}", $this->total_students > 0 ? round(($count / $this->total_students) * 100, 1) . '%' : '0%');
                    $row++;
                }

                // Add total and passing rate
                $sheet->setCellValue("A{$row}", "Total Students");
                $sheet->setCellValue("B{$row}", $this->total_students);
                $sheet->getStyle("A{$row}:B{$row}")->applyFromArray([
                    'font' => ['bold' => true],
                ]);

                $row++;
                $sheet->setCellValue("A{$row}", "Passing Rate");
                $sheet->setCellValue("B{$row}", $this->passing_rate . '%');
                $sheet->getStyle("A{$row}:B{$row}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['argb' => 'FF16A34A']], // Green
                ]);

                // Apply borders to summary
                $sheet->getStyle("A" . ($summaryRow) . ":C" . ($row - 1))->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        ],
                    ],
                ]);

                // Auto-size summary
                foreach (range('A', 'C') as $col) {
                    $sheet->getColumnDimension($col)->setAutoSize(true);
                }
            },
        ];
    }
}
