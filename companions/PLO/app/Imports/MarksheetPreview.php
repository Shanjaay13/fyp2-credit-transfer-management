<?php

namespace App\Imports;

use App\Models\Student;
use App\Models\Semester;
use App\Models\Programme;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToCollection;

class MarksheetPreview implements ToCollection
{
    protected $extractedData = [];
    protected $processedSheets = 0;

    public function collection(Collection $rows)
    {
        if (!$this->hasStudentData($rows)) {
            Log::info('Skipping preview sheet - no student data found');
            return;
        }

        if ($this->processedSheets > 0) {
            Log::info('Preview already processed, skipping additional sheets');
            return;
        }

        $this->processedSheets++;

        $moduleDetails = $this->extractModuleDetails($rows);
        $assessments = $this->extractAssessments($rows);
        $students = $this->extractStudents($rows,$moduleDetails['num_assessments']);

        $this->extractedData = [
            'module' => $moduleDetails,
            'assessments' => $assessments,
            'students' => $students
        ];

        Log::info('Preview extraction completed', [
            'module' => $moduleDetails['module_code'] ?? 'unknown',
            'assessments' => count($assessments),
            'students' => count($students)
        ]);
    }

    private function hasStudentData(Collection $rows): bool
    {
        $hasModuleCode = false;
        $hasStudentData = false;

        for ($i = 0; $i < min(20, count($rows)); $i++) {
            $row = $rows[$i];

            foreach ($row as $cellValue) {
                $cellValue = strtolower(trim($cellValue ?? ''));
                if (str_contains($cellValue, 'module code')) {
                    $hasModuleCode = true;
                    break;
                }
            }

            if (isset($row[0])) {
                $firstCol = $row[0];
                if (
                    is_numeric($firstCol) && isset($row[1]) && isset($row[2]) &&
                    !empty(trim($row[1]))
                ) {
                    $hasStudentData = true;
                }
            }

            if ($hasModuleCode && $hasStudentData) {
                break;
            }
        }

        return $hasModuleCode && $hasStudentData;
    }

    private function extractModuleDetails(Collection $rows): array
    {
        $details = [
            'module_code' => '',
            'module_name' => '',
            'semester' => '',
            'semester_id' => null,
            'semester_exists' => false,
            'num_assessments' => 3
        ];

        // Extract from label:value format (rows 1-8)
        for ($i = 0; $i < min(15, count($rows)); $i++) {
            $row = $rows[$i];

            for ($j = 0; $j < min(9, count($row)); $j++) {
                $label = trim($row[$j] ?? '');
                $value = trim($row[$j + 1] ?? '');

                if (!empty($label) && !empty($value)) {
                    $labelLower = strtolower($label);

                    if (str_contains($labelLower, 'semester')) {
                        $details['semester'] = $value;
                        $semester = Semester::where('name', $value)->first();
                        if ($semester) {
                            $details['semester_id'] = $semester->id;
                            $details['semester_exists'] = true;
                        }
                    } elseif (str_contains($labelLower, 'module code')) {
                        $details['module_code'] = $value;
                    } elseif (str_contains($labelLower, 'module name')) {
                        $details['module_name'] = $value;
                    } elseif (str_contains($labelLower, 'number of assessment')) {
                        $details['num_assessments'] = (int) $value;
                    }
                }
            }
        }


        // Update num_assessments based on what we actually found
        $extractedAssessments = $this->extractAssessments($rows);
        $details['num_assessments'] = count($extractedAssessments);

        return $details;
    }

    private function extractAssessments(Collection $rows): array
    {
        $assessments = [];
        $foundAssessments = [];

        // First pass: Find all assessment weightings
        for ($i = 0; $i < min(15, count($rows)); $i++) {
            $row = $rows[$i];

            for ($j = 0; $j < count($row); $j++) {
                $cellValue = trim($row[$j] ?? '');

                if (str_contains(strtolower($cellValue), 'assessment') && str_contains($cellValue, ':')) {
                    preg_match('/Assessment\s*(\d+)/i', $cellValue, $matches);
                    $assessmentNum = $matches[1] ?? null;

                    if ($assessmentNum) {
                        $weight = (int) ($row[$j + 1] ?? 0);

                        if ($weight > 0) {
                            $foundAssessments[(int)$assessmentNum] = [
                                'name' => "Assessment $assessmentNum",
                                'weight' => $weight,
                                'is_final' => str_contains(strtolower($cellValue), 'final')
                            ];
                        }
                    }
                }
            }
        }

        // Sort assessments by number and determine which is final
        if (!empty($foundAssessments)) {
            ksort($foundAssessments);

            // Mark the last assessment as final if no assessment is explicitly marked as final
            $hasExplicitFinal = false;
            foreach ($foundAssessments as $assessment) {
                if ($assessment['is_final']) {
                    $hasExplicitFinal = true;
                    break;
                }
            }

            if (!$hasExplicitFinal && count($foundAssessments) > 0) {
                $lastKey = array_key_last($foundAssessments);
                $foundAssessments[$lastKey]['is_final'] = true;
            }

            return array_values($foundAssessments);
        }

        // Fallback: Return default 3 assessments if none found
        return [
            ['name' => 'Assessment 1', 'weight' => 20, 'is_final' => false],
            ['name' => 'Assessment 2', 'weight' => 20, 'is_final' => false],
            ['name' => 'Assessment 3', 'weight' => 60, 'is_final' => true]
        ];
    }

    private function extractStudents(Collection $rows,$numAssesment): array
    {
        $students = [];
        $studentDataStart = $this->findStudentDataStart($rows);

        if ($studentDataStart == -1) {
            return $students;
        }

        $assessmentColumns = $this->findAssessmentColumns($rows,$numAssesment);

        for ($i = $studentDataStart; $i < count($rows); $i++) {
            $row = $rows[$i];

            if (empty(array_filter($row->toArray()))) {
                continue;
            }

            $studentName = trim($row[1] ?? '');
            $studentId = trim($row[2] ?? '');

            if (empty($studentId) || empty($studentName)) {
                continue;
            }

            $marks = [];
            //inez hide
            /*foreach ($assessmentColumns as $index => $column) {
                $mark = $row[$column] ?? '';
                $marks[$index] = is_numeric($mark) ? (float) $mark : null;
            }*/
            foreach ($assessmentColumns as $index => $column) {
                if ($index >= $numAssesment ) break; 
                $mark = $row[$column] ?? '';
               // $marks[$index] = is_numeric($mark) ? (float) $mark : null;
				 $rawMark = str_replace(',', '.', $mark); // handle 75,5 -> 75.5
				$rawMark = ltrim($rawMark, '=');   

				// --- Case 1: Numeric value directly ---
				if (is_numeric($rawMark)) {
					$marks[$index] = round((float) $rawMark, 1);
					continue;
				}

				// --- Case 2: Formula-like value (e.g. "73-5", "80/2", "70 + 2") ---
				if ($rawMark !== '' && preg_match('/^[0-9\.\-\+\*\/\s]+$/', $rawMark)) {
					try {
						// Evaluate safely (no variables, no functions)
						$evaluated = eval("return $rawMark;");
						$marks[$index] = round((float) $evaluated, 1);
					} catch (\Throwable $e) {
						Log::warning("Cannot evaluate mark expression '{$rawMark}' for row index {$index}");
						$marks[$index] = null;
					}
				} else {
					// --- Case 3: Invalid or empty ---
					$marks[$index] = null;
				}
            }
            $students[] = [
                'student_id' => $studentId,
                'student_name' => $studentName,
                'marks' => $marks,
                'exists_in_db' => Student::where('student_id', $studentId)->exists()
            ];
        }

        return $students;
    }

    private function findStudentDataStart(Collection $rows): int
    {
        for ($i = 0; $i < count($rows); $i++) {
            $row = $rows[$i];

            if (isset($row[0])) {
                $firstCol = $row[0];
                if (
                    is_numeric($firstCol) && isset($row[1]) && isset($row[2]) &&
                    !empty(trim($row[1]))
                ) {
                    return $i;
                }
            }
        }

        return -1;
    }

    private function findAssessmentColumns(Collection $rows,$numAssesment): array
    {
        $columns = [];
        $totalCourseworkColumn = null;
        $assessmentHeaders = [];

        // First pass: find all assessment columns and total coursework column
        for ($i = 0; $i < min(20, count($rows)); $i++) {
            $row = $rows[$i];

            for ($j = 0; $j < count($row); $j++) {
                $cellValue = strtolower(trim($row[$j] ?? ''));

                // Look for individual assessments
                if (preg_match('/assessment\s*(\d+)/i', $cellValue, $matches)) {
                    $assessmentNum = (int)$matches[1];
                    $assessmentHeaders[$assessmentNum] = $j;
                    Log::info('Found assessment column:', [
                        'assessment' => $assessmentNum,
                        'column' => $j,
                        'header' => $cellValue
                    ]);
                }

                // Look for total coursework column to identify where final assessment starts
                if (
                    str_contains($cellValue, 'total coursework') ||
                    str_contains($cellValue, 'coursework total') ||
                    (str_contains($cellValue, 'total') && str_contains($cellValue, 'course'))
                ) {
                      $totalCourseworkColumn = $j;
          
                 
                    Log::info('Found total coursework column:', ['column' => $j]);
                }
            }
        }

        // Get the extracted assessments to know how many we have
        $extractedAssessments = $this->extractAssessments($rows);
       //inez hide $numAssessments = count($extractedAssessments);
        $numAssessments = $numAssesment;
        Log::info('Number of assessments detected:', ['count' => $numAssessments]);

        // Sort assessment headers by assessment number
        ksort($assessmentHeaders);

        // Build columns array based on found assessments
        $orderedColumns = [];
        $assessmentIndex = 0;

        foreach ($assessmentHeaders as $assessmentNum => $columnIndex) {
            // For coursework assessments (all except the last one which is final)
            if ($assessmentIndex < $numAssessments - 1) {
                $orderedColumns[$assessmentIndex] = $columnIndex;
            } else {
                // This is the final assessment - look for it after total coursework if possible
                if ($totalCourseworkColumn !== null) {
                    // Look for the final assessment column after total coursework
                    $finalColumn = $this->findFinalAssessmentColumn($rows, $totalCourseworkColumn);
                    $orderedColumns[$assessmentIndex] = $finalColumn ?? $columnIndex;
                } else {
                    $orderedColumns[$assessmentIndex] = $columnIndex;
                }
            }
            $assessmentIndex++;
        }

        // Fallback: if no assessment headers found, use default pattern
        if (empty($orderedColumns)) {
            Log::warning('No assessment columns found, using default pattern based on number of assessments');

            // Generate default columns (D, F, H, J, L...)
            for ($i = 0; $i < $numAssessments; $i++) {
                $orderedColumns[$i] = 3 + ($i * 2); // 3, 5, 7, 9, 11...
            }
        }

        Log::info('Final assessment column mapping:', $orderedColumns);

        return array_values($orderedColumns);
    }

    private function findFinalAssessmentColumn(Collection $rows, int $totalCourseworkColumn): ?int
    {
        for ($i = 0; $i < min(20, count($rows)); $i++) {
            $row = $rows[$i];

            for ($j = $totalCourseworkColumn + 1; $j < count($row); $j++) {
                $cellValue = strtolower(trim($row[$j] ?? ''));

                // Look for final assessment indicators
                if (
                    str_contains($cellValue, 'final') ||
                    str_contains($cellValue, 'exam') ||
                    preg_match('/assessment\s*\d+/i', $cellValue)
                ) {
                    Log::info('Found final assessment after coursework:', [
                        'column' => $j,
                        'header' => $cellValue
                    ]);
                    return $j;
                }
            }
        }

        return null;
    }

    public function getExtractedData(): array
    {
        return $this->extractedData;
    }
}
