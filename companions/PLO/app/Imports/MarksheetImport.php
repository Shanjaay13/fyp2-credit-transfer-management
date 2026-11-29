<?php

namespace App\Imports;

use App\Models\Assessment;
use App\Models\Module;
use App\Models\Result;
use App\Models\Student;
use App\Models\Semester;
use App\Models\Programme;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToCollection;

class MarksheetImport implements ToCollection
{
    protected $module;
    protected $assessments = [];
    protected $skippedStudents = [];
    protected $importedModuleId;
    protected $importedCount = 0;

    public function collection(Collection $rows)
    {
        // Skip sheets that don't contain student data
        if (!$this->hasStudentData($rows)) {
            Log::info('Skipping sheet - no student data found');
            return;
        }

        // Skip if module already processed
        if ($this->importedModuleId) {
            Log::info('Module already processed, skipping additional sheets');
            return;
        }

        // Extract module details
        $moduleDetails = $this->extractModuleDetails($rows);
        $this->validateModuleDetails($moduleDetails);

        $lecturerId = Auth::guard('lecturer')->id();
        if (!$lecturerId) {
            throw new \Exception('No authenticated lecturer found.');
        }

        // Create or update module
        $this->module = Module::updateOrCreate(
            ['module_code' => $moduleDetails['module_code']],
            [
                'lect_id' => $lecturerId,
                'module_name' => $moduleDetails['module_name'],
                'semester' => $this->formatSemester($moduleDetails['semester']),
                'num_assessments' => (int) ($moduleDetails['num_assessments'] ?? 3)
            ]
        );

        $this->importedModuleId = $this->module->id;

        // Extract and create assessments
        $this->extractAndCreateAssessments($rows);

        // Process all student data
        $this->processAllStudentData($rows);
    }

    /**
     * Enhanced student data processing to handle all students and assessments
     */
    private function processAllStudentData(Collection $rows)
    {
        $studentDataStart = $this->findStudentDataStart($rows);

        if ($studentDataStart == -1) {
            throw new \Exception('Could not find student data in the Excel file.');
        }

        // Get header row to map columns
        $headerRow = $this->findHeaderRow($rows);
        $columnMapping = $this->mapColumns($headerRow);

        Log::info('Column mapping:', $columnMapping);

        // Process each student row
        for ($i = $studentDataStart; $i < count($rows); $i++) {
            $row = $rows[$i];

            // Skip empty rows
            if (empty(array_filter($row->toArray()))) continue;

            $this->processStudentRow($row, $columnMapping);
        }
    }

    /**
     * Process individual student row with all assessment data
     */
    private function processStudentRow($row, $columnMapping)
    {
        $studentName = trim($row[1] ?? ''); // Column B
        $studentId = trim($row[2] ?? '');   // Column C

        if (!$studentId || !$studentName) {
            Log::warning('Skipping row - missing student ID or name');
            return;
        }

        // Find student in database
        $student = Student::where('student_id', $studentId)->first();

        if (!$student) {
            $this->skippedStudents[] = $studentName . ' (ID: ' . $studentId . ')';
            Log::warning('Student not found in database: ' . $studentId);
            return;
        }

        // Process each assessment for this student
        foreach ($this->assessments as $assessmentName => $assessmentData) {
            $this->processAssessmentForStudent($student, $assessmentData, $row, $columnMapping);
        }

        $this->importedCount++;
    }

    /**
     * Process assessment data for a specific student
     */
    private function processAssessmentForStudent($student, $assessmentData, $row, $columnMapping)
    {
        $assessmentId = $assessmentData['id'];
        $rawMarksColumn = $assessmentData['raw_marks_column'];
        $weightageColumn = $assessmentData['weightage_column'] ?? null;

        // Get raw marks
        // $rawMark = $row[$rawMarksColumn] ?? null;
		$rawMark = trim((string) ($row[$rawMarksColumn] ?? ''));

		// Only allow digits, decimal points, math symbols, or spaces
		if ($rawMark === '' || !preg_match('/^[0-9\.\-\+\*\/\s]+$/', $rawMark)) {
			Log::warning("Invalid mark format '{$rawMark}' for student {$student->student_id}");
			return;
		}

		try {
			// Evaluate safe math-like expressions (e.g. "73-5", "70+2", "80/2")
			// We restrict allowed chars to numeric and math symbols, so eval is safe here.
			$evaluated = eval("return $rawMark;");
			$rawMark = round((float) $evaluated, 1);

			// Handle invalid math results (NaN, infinity, etc.)
			if (!is_finite($rawMark)) {
				throw new \Exception("Non-finite result for mark '{$rawMark}'");
			}

		} catch (\Throwable $e) {
			Log::warning("Cannot evaluate mark expression '{$rawMark}' for student {$student->student_id}");
			return;
		}
		
		$rawMark = round((float) $rawMark, 1);
		

        // Get weightage (either from column or assessment model)
        $weightage = null;
        if ($weightageColumn && isset($row[$weightageColumn]) && is_numeric($row[$weightageColumn])) {
            $weightage = (float) $row[$weightageColumn];
        } else {
            $assessment = Assessment::find($assessmentId);
            $weightage = $assessment ? $assessment->weightage : 0;
        }

        // Calculate weighted marks
       // $weightedMark = $weightage > 0 ? ($rawMark * $weightage) / 100 : 0;
		$weightedMark = $weightage > 0 ? round(($rawMark * $weightage) / 100, 1) : 0.0;


        // Save or update result
        Result::updateOrCreate(
            [
                'std_id' => $student->id,
                'assessment_id' => $assessmentId
            ],
            [
                'o_marks' => (float) $rawMark,
                'w_marks' => $weightedMark,
                'weightage' => $weightage
            ]
        );

        Log::info('Saved result for student ' . $student->student_id . ': raw=' . $rawMark . ', weighted=' . $weightedMark);
    }

    /**
     * Find header row with assessment information
     */
    private function findHeaderRow(Collection $rows)
    {
        for ($i = 0; $i < min(20, count($rows)); $i++) {
            $row = $rows[$i];

            // Look for assessment headers
            for ($j = 0; $j < count($row); $j++) {
                $cellValue = strtolower(trim($row[$j] ?? ''));
                if (stripos($cellValue, 'assessment') !== false) {
                    return $row;
                }
            }
        }

        return null;
    }

    /**
     * Map columns to their purposes
     */
    private function mapColumns($headerRow)
    {
        $mapping = [
            'student_name' => 1,
            'student_id' => 2,
            'assessments' => []
        ];

        if (!$headerRow) return $mapping;

        for ($i = 0; $i < count($headerRow); $i++) {
            $cellValue = strtolower(trim($headerRow[$i] ?? ''));

            // Map assessment columns
            if (stripos($cellValue, 'assessment') !== false) {
                // Check if it's a raw mark or weightage column
                if (stripos($cellValue, 'raw') !== false || stripos($cellValue, 'mark') !== false) {
                    $mapping['assessments'][$cellValue] = ['type' => 'raw_marks', 'column' => $i];
                } elseif (stripos($cellValue, 'weight') !== false) {
                    $mapping['assessments'][$cellValue] = ['type' => 'weightage', 'column' => $i];
                } else {
                    $mapping['assessments'][$cellValue] = ['type' => 'marks', 'column' => $i];
                }
            }
        }

        return $mapping;
    }

    /**
     * Enhanced assessment extraction and creation
     */
    private function extractAndCreateAssessments(Collection $rows)
    {
        // Get semester from database
        $semester = Semester::find($this->module->semester_id);
        if (!$semester) {
            throw new \Exception('Invalid semester selected');
        }

        $assessmentData = $this->extractAssessmentData($rows);

        if (empty($assessmentData)) {
            // Use default assessments if none found
            $assessmentData = $this->getDefaultAssessments();
        }

        foreach ($assessmentData as $assessment) {
            $assessmentModel = Assessment::updateOrCreate(
                [
                    'module_id' => $this->module->id,
                    'assessment_name' => $assessment['name']
                ],
                [
                    'weightage' => $assessment['weight'],
                    'is_final' => $assessment['is_final'] ?? false
                ]
            );

            $this->assessments[$assessment['name']] = [
                'id' => $assessmentModel->id,
                'name' => $assessment['name'],
                'raw_marks_column' => $assessment['raw_marks_column'],
                'weightage_column' => $assessment['weightage_column'] ?? null,
                'weight' => $assessment['weight']
            ];
        }
    }

    /**
     * Extract assessment data from Excel
     */
    private function extractAssessmentData(Collection $rows)
    {
        $assessments = [];

        // Find assessment headers and weights
        $headerRow = $this->findHeaderRow($rows);
        if (!$headerRow) return $assessments;

        // Look for assessment columns
        for ($i = 3; $i < count($headerRow); $i++) {
            $cellValue = trim($headerRow[$i] ?? '');

            if (stripos($cellValue, 'assessment') !== false) {
                // Extract assessment number
                preg_match('/assessment\s*(\d+)/i', $cellValue, $matches);
                $assessmentNum = $matches[1] ?? count($assessments) + 1;

                $weight = $this->findAssessmentWeight($rows, $assessmentNum);
                $isFinal = $assessmentNum == '3' || stripos($cellValue, 'final') !== false;

                $assessments[] = [
                    'name' => 'Assessment ' . $assessmentNum,
                    'weight' => $weight,
                    'raw_marks_column' => $i,
                    'weightage_column' => $this->findWeightageColumn($headerRow, $i),
                    'is_final' => $isFinal
                ];
            }
        }

        return $assessments;
    }

    /**
     * Find weightage column for an assessment
     */
    private function findWeightageColumn($headerRow, $assessmentColumn)
    {
        // Look for weightage column near the assessment column
        for ($i = $assessmentColumn + 1; $i < min($assessmentColumn + 5, count($headerRow)); $i++) {
            $cellValue = strtolower(trim($headerRow[$i] ?? ''));
            if (stripos($cellValue, 'weight') !== false) {
                return $i;
            }
        }

        return null;
    }

    /**
     * Get default assessments structure
     */
    private function getDefaultAssessments()
    {
        return [
            [
                'name' => 'Assessment 1',
                'weight' => 20,
                'raw_marks_column' => 3,
                'is_final' => false
            ],
            [
                'name' => 'Assessment 2',
                'weight' => 20,
                'raw_marks_column' => 5,
                'is_final' => false
            ],
            [
                'name' => 'Assessment 3',
                'weight' => 60,
                'raw_marks_column' => 7,
                'is_final' => true
            ]
        ];
    }

    /**
     * Validate module details
     */
    private function validateModuleDetails($moduleDetails)
    {
        $required = ['module_code', 'module_name', 'semester'];

        foreach ($required as $field) {
            if (empty($moduleDetails[$field])) {
                throw new \Exception("Missing required field: $field. Please check the Excel file format.");
            }
        }

        // Add semester validation
        if (!$moduleDetails['semester_exists']) {
            throw new \Exception("Semester '{$moduleDetails['semester']}' not found in database. Please check the semester name.");
        }
    }

    /**
     * Extract module details using multiple strategies
     */
    private function extractModuleDetails(Collection $rows)
    {
        $details = [
            'module_code' => '',
            'module_name' => '',
            'semester' => '',
            'semester_id' => null,
            'semester_exists' => false,
            'num_assessments' => 3,
        ];

        // Strategy 1: Look for "Label: Value" format in cells
        for ($i = 0; $i < min(15, count($rows)); $i++) {
            $row = $rows[$i];

            for ($j = 0; $j < min(10, count($row)); $j++) {
                $cellValue = $row[$j] ?? '';

                if (is_string($cellValue) && !empty($cellValue)) {
                    $cellValue = trim($cellValue);

                    // Check for colon format (Label: Value)
                    if (stripos($cellValue, ':') !== false) {
                        if (stripos($cellValue, 'semester') !== false) {
                            $details['semester'] = $this->extractValue($cellValue);
                        } elseif (stripos($cellValue, 'module code') !== false) {
                            $details['module_code'] = $this->extractValue($cellValue);
                        } elseif (stripos($cellValue, 'module name') !== false) {
                            $details['module_name'] = $this->extractValue($cellValue);
                        } elseif (stripos($cellValue, 'number of assessment') !== false || stripos($cellValue, 'number of assement') !== false) {
                            $details['num_assessments'] = $this->extractValue($cellValue);
                        }
                    }
                }
            }
        }

        // Strategy 2: Look for labels in one column and values in the next
        for ($i = 0; $i < min(15, count($rows)); $i++) {
            $row = $rows[$i];

            for ($j = 0; $j < min(9, count($row)); $j++) {
                $label = trim($row[$j] ?? '');
                $value = trim($row[$j + 1] ?? '');

                if (!empty($label) && !empty($value)) {
                    $labelLower = strtolower($label);

                    if (stripos($labelLower, 'semester') !== false) {
                        $details['semester'] = $value;
                    } elseif (stripos($labelLower, 'module code') !== false) {
                        $details['module_code'] = $value;
                    } elseif (stripos($labelLower, 'module name') !== false) {
                        $details['module_name'] = $value;
                    } elseif (stripos($labelLower, 'number of assessment') !== false || stripos($labelLower, 'number of assement') !== false) {
                        $details['num_assessments'] = $value;
                    }
                }
            }
        }

        // Strategy 3: Fixed positions (fallback)
        if (!empty($details['semester'])) {
            $semester = Semester::where('name', $details['semester'])->first();
            if ($semester) {
                $details['semester_id'] = $semester->id;
                $details['semester_exists'] = true;
            }
        }



        return $details;
    }

    /**
     * Check if the sheet contains student data
     */
    private function hasStudentData(Collection $rows)
    {
        // Look for module code and student data indicators
        $hasModuleCode = false;
        $hasStudentData = false;

        for ($i = 0; $i < min(20, count($rows)); $i++) {
            $row = $rows[$i];

            // Check for module code
            for ($j = 0; $j < min(5, count($row)); $j++) {
                $cellValue = strtolower(trim($row[$j] ?? ''));
                if (stripos($cellValue, 'module code') !== false) {
                    $hasModuleCode = true;
                }
            }

            // Check for student data (numeric ID in first column + name in second)
            if (
                isset($row[0]) && is_numeric($row[0]) &&
                isset($row[1]) && !empty(trim($row[1])) &&
                isset($row[2]) && !empty(trim($row[2]))
            ) {
                $hasStudentData = true;
            }
        }

        return $hasModuleCode && $hasStudentData;
    }

    /**
     * Extract value from "Label: Value" format
     */
    private function extractValue($cellValue)
    {
        if (!$cellValue) return null;

        $cellValue = trim($cellValue);

        if (strpos($cellValue, ':') !== false) {
            $parts = explode(':', $cellValue, 2);
            return trim($parts[1]);
        }

        return $cellValue;
    }

    /**
     * Format semester string to Y-m format
     */
    private function formatSemester($semesterRaw)
    {
        if (!$semesterRaw) return date('Y-m');

        // Handle different semester formats
        if (preg_match('/(\w+)-(\d{2})/', $semesterRaw, $matches)) {
            $month = $matches[1];
            $year = '20' . $matches[2]; // Assuming 2-digit year

            $monthMap = [
                'Jan' => '01',
                'Feb' => '02',
                'Mar' => '03',
                'Apr' => '04',
                'May' => '05',
                'Jun' => '06',
                'Jul' => '07',
                'Aug' => '08',
                'Sep' => '09',
                'Oct' => '10',
                'Nov' => '11',
                'Dec' => '12'
            ];

            $monthNum = $monthMap[$month] ?? '01';
            return $year . '-' . $monthNum;
        }

        // Try to parse as date
        $timestamp = strtotime($semesterRaw);
        if ($timestamp) {
            return date('Y-m', $timestamp);
        }

        // Default to current date
        return date('Y-m');
    }

    /**
     * Find assessment weight from weight distribution section
     */
    private function findAssessmentWeight(Collection $rows, $assessmentNum)
    {
        // Search for weight in the first 15 rows
        for ($i = 0; $i < min(15, count($rows)); $i++) {
            $row = $rows[$i];

            for ($j = 0; $j < count($row); $j++) {
                $cellValue = trim($row[$j] ?? '');

                if (stripos($cellValue, "Assessment $assessmentNum") !== false) {
                    // Check next few cells for the weight
                    for ($k = $j + 1; $k < min($j + 5, count($row)); $k++) {
                        $weightCell = trim($row[$k] ?? '');
                        if (is_numeric($weightCell) && $weightCell > 0) {
                            return (int) $weightCell;
                        }
                    }
                }
            }
        }

        // Default weights
        switch ($assessmentNum) {
            case '1':
                return 20;
            case '2':
                return 20;
            case '3':
                return 60;
            default:
                return 0;
        }
    }

    /**
     * Find the starting row of student data
     */
    private function findStudentDataStart(Collection $rows)
    {
        for ($i = 0; $i < count($rows); $i++) {
            $row = $rows[$i];

            // Look for numeric values in first column (row numbers)
            if (isset($row[0]) && is_numeric($row[0])) {
                // Verify this looks like student data by checking for name and ID
                if (isset($row[1]) && isset($row[2]) && !empty($row[1]) && !empty($row[2])) {
                    return $i;
                }
            }
        }

        return -1;
    }

    public function getSkippedStudents()
    {
        return $this->skippedStudents;
    }

    public function getImportedModuleId()
    {
        return $this->importedModuleId;
    }

    public function getImportedCount()
    {
        return $this->importedCount;
    }
}
