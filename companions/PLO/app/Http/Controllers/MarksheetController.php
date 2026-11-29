<?php

namespace App\Http\Controllers;

use App\Imports\MarksheetImport;
use App\Imports\MarksheetPreview;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\Models\Module;
use App\Models\Assessment;
use App\Models\Student;
use App\Models\Result;
use App\Models\Semester;
use App\Models\Programme;

class MarksheetController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:lecturer');
    }

    public function showImportForm()
    {
        $modules = Module::all();
        return view('marksheet.import', compact('modules'));
    }

    public function downloadTemplate()
    {
        $templatePath = public_path('templates/marksheet_template.xlsx');

        if (file_exists($templatePath)) {
            return response()->download($templatePath, 'marksheet_template.xlsx');
        }

        return back()->with('error', 'Template file not found.');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls|max:10240' // 10MB max
        ]);

        if (!Auth::guard('lecturer')->check()) {
            return back()->with('error', 'You must be logged in as a lecturer to import marks.');
        }

        try {
            Log::info('Starting marksheet preview for lecturer: ' . Auth::guard('lecturer')->id());

            $import = new MarksheetPreview();
            Excel::import($import, $request->file('file'));

            $extractedData = $import->getExtractedData();

            if (empty($extractedData)) {
                return back()->with('error', 'No valid data found in the Excel file.');
            }

            // Store the file temporarily for later processing
            $filePath = $request->file('file')->store('temp_imports');
            $semesters = Semester::all();


            return view('marksheet.preview', [
                'extractedData' => $extractedData,
                'filePath' => $filePath,
                'semesters' => $semesters
            ]);
        } catch (\Exception $e) {
            Log::error('Marksheet preview failed: ' . $e->getMessage(), [
                'file' => $request->file('file')->getClientOriginalName() ?? 'unknown',
                'lecturer_id' => Auth::guard('lecturer')->id()
            ]);

            return back()->with('error', 'Error processing file: ' . $e->getMessage());
        }
    }

    public function confirmImport(Request $request)
    {
        if (!Auth::guard('lecturer')->check()) {
            return back()->with('error', 'You must be logged in as a lecturer to import marks.');
        }

        Log::debug('confirmImport input:', $request->all());

        try {
            $validator = Validator::make($request->all(), [
                'temp_file_path' => 'required|string',
                'module_code' => 'required|string',
                'module_name' => 'required|string',
                'semester' => 'required|string',
                'semester_id' => 'required|exists:semesters,id',
                'num_assessments' => 'required|integer|min:1|max:10',
                'assessments' => 'required|array|min:1',
                'assessments.*.name' => 'required|string',
                'assessments.*.weight' => 'required|numeric|min:0|max:100',
                'assessments.*.is_final' => 'nullable|boolean',
                'students' => 'required|array|min:1',
                'students.*.student_id' => 'required|string',
                'students.*.student_name' => 'required|string',
                'students.*.marks' => 'required|array',
                'students.*.marks.*' => 'nullable|numeric|min:0|max:100',
            ]);

            // Validate total assessment weights equal 100%
            $validator->after(function ($validator) use ($request) {
                $totalWeight = array_sum(array_column($request->input('assessments'), 'weight'));
                if ($totalWeight != 100) {
                    $validator->errors()->add(
                        'assessments',
                        "Total assessment weights must equal 100%. Current total: {$totalWeight}%"
                    );
                }

                // Check exactly one final assessment exists
                $finalCount = count(array_filter($request->input('assessments'), function ($a) {
                    return $a['is_final'] ?? false;
                }));

                if ($finalCount !== 1) {
                    $validator->errors()->add(
                        'assessments',
                        "Exactly one assessment must be marked as final. Found: {$finalCount}"
                    );
                }
            });

            if ($validator->fails()) {
                Log::error('Validation failed during confirmImport', [
                    'errors' => $validator->errors()->toArray(),
                    'input' => $request->except(['students', 'assessments']) // Don't log all student data
                ]);

                return back()
                    ->withErrors($validator)
                    ->withInput()
                    ->with('error', 'Please correct the validation errors.');
            }

            $validatedData = $validator->validated();

            Log::info('Processing confirmed import for lecturer: ' . Auth::guard('lecturer')->id(), [
                'module_code' => $validatedData['module_code'],
                'students_count' => count($validatedData['students'])
            ]);

            // Process the import
            $result = $this->processConfirmedImport($validatedData);

            // Clean up temp file
            Storage::delete($validatedData['temp_file_path']);

            $message = "Successfully imported marks for {$result['imported_count']} students.";
            if (!empty($result['skipped_students'])) {
                $message .= " Skipped " . count($result['skipped_students']) . " students (not found in system).";
            }

            return redirect()
                ->route('mapping.create', ['module_id' => $result['module_id']])
                ->with('success', $message)
                ->with('skipped_students', $result['skipped_students']);
        } catch (\Exception $e) {
            Log::error('Confirmed import failed: ' . $e->getMessage(), [
                'lecturer_id' => Auth::guard('lecturer')->id(),
                'trace' => $e->getTraceAsString()
            ]);

            // Clean up temp file if it exists
            if (!empty($request->input('temp_file_path'))) {
                try {
                    Storage::delete($request->input('temp_file_path'));
                } catch (\Exception $fileException) {
                    Log::error('Failed to delete temp file: ' . $fileException->getMessage());
                }
            }

            return back()
                ->with('error', 'Error saving data: ' . $e->getMessage())
                ->withInput();
        }
    }

    private function processConfirmedImport($data)
    {
        $lecturerId = Auth::guard('lecturer')->id();

        // Get semester from database
        $semester = Semester::find($data['semester_id']);
        if (!$semester) {
            throw new \Exception('Invalid semester selected');
        }

        // Create or update module
        $module = Module::updateOrCreate(
            [
                'module_code' => $data['module_code'],
                'semester_id' => $semester->id, // include semester_id in match
            ],
            [
                'lect_id' => $lecturerId,
                'module_name' => $data['module_name'],
                'semester' => $semester->name,
                'num_assessments' => $data['num_assessments']
            ]
        );

        Log::info('Module created/updated:', [
            'id' => $module->id,
            'semester_saved' => $module->semester
        ]);

        // Create assessments
        $assessmentIds = [];
        foreach ($data['assessments'] as $index => $assessmentData) {
            $assessment = Assessment::updateOrCreate(
                [
                    'module_id' => $module->id,
                    'assessment_name' => $assessmentData['name']
                ],
                [
                    'weightage' => $assessmentData['weight'],
                    'is_final' => $assessmentData['is_final'] ?? false
                ]
            );
            $assessmentIds[$index] = $assessment->id;

            Log::info('Assessment created/updated:', [
                'index' => $index,
                'id' => $assessment->id,
                'name' => $assessment->assessment_name,
                'weight' => $assessment->weightage
            ]);
        }

        // Process students and marks
        $importedCount = 0;
        $skippedStudents = [];

        Log::info('Total students to process:', [
            'count' => count($data['students']),
            'students_data_structure' => array_slice($data['students'], 0, 2) // First 2 for debugging
        ]);

        foreach ($data['students'] as $studentIndex => $studentData) {
            Log::info('Processing student:', [
                'index' => $studentIndex,
                'id' => $studentData['student_id'] ?? 'MISSING_ID',
                'name' => $studentData['student_name'] ?? 'MISSING_NAME',
                'marks' => $studentData['marks'] ?? [],
                'complete_student_data' => $studentData
            ]);

            $student = Student::where('student_id', $studentData['student_id'])->first();

            if (!$student) {
                $skippedStudents[] = $studentData['student_name'] . ' (ID: ' . $studentData['student_id'] . ')';
                Log::warning('Student not found in database:', [
                    'student_id' => $studentData['student_id']
                ]);
                continue;
            }

            // Process each assessment mark for this student
            $marksProcessed = 0;
            if (isset($studentData['marks']) && is_array($studentData['marks'])) {
                foreach ($studentData['marks'] as $assessmentIndex => $mark) {
                    Log::info('Processing mark:', [
                        'student_id' => $studentData['student_id'],
                        'assessment_index' => $assessmentIndex,
                        'mark' => $mark,
                        'assessment_exists' => isset($assessmentIds[$assessmentIndex])
                    ]);

                    if (!isset($assessmentIds[$assessmentIndex])) {
                        Log::warning('Assessment not found for index:', ['index' => $assessmentIndex]);
                        continue;
                    }

                    // Allow empty marks or valid numeric marks
                    if ($mark !== null && $mark !== '' && is_numeric($mark) && $mark >= 0 && $mark <= 100) {
                        $assessment = Assessment::find($assessmentIds[$assessmentIndex]);
                        $weightedMark = ($mark * $assessment->weightage) / 100;

                        $result = Result::updateOrCreate(
                            [
                                'std_id' => $student->id,
                                'assessment_id' => $assessmentIds[$assessmentIndex]
                            ],
                            [
                                'o_marks' => (float) $mark,
                                'w_marks' => $weightedMark,
                                'weightage' => $assessment->weightage
                            ]
                        );

                        $marksProcessed++;

                        Log::info('Result saved:', [
                            'result_id' => $result->id,
                            'student_id' => $student->id,
                            'assessment_id' => $assessmentIds[$assessmentIndex],
                            'o_marks' => $mark,
                            'w_marks' => $weightedMark
                        ]);
                    } else {
                        Log::info('Skipping invalid mark:', [
                            'mark' => $mark,
                            'student_id' => $studentData['student_id'],
                            'assessment_index' => $assessmentIndex
                        ]);
                    }
                }
            }

            Log::info('Student processing complete:', [
                'student_id' => $studentData['student_id'],
                'marks_processed' => $marksProcessed
            ]);

            $importedCount++;
        }

        Log::info('Import processing complete:', [
            'imported_count' => $importedCount,
            'skipped_count' => count($skippedStudents)
        ]);

        return [
            'module_id' => $module->id,
            'imported_count' => $importedCount,
            'skipped_students' => $skippedStudents
        ];
    }

    private function formatSemester($semesterRaw)
    {
        if (!$semesterRaw) return date('Y-m');

        Log::info('Formatting semester:', ['input' => $semesterRaw]);

        // If it's already in YYYYMM format, convert to Y-m
        if (preg_match('/^(\d{4})(\d{2})$/', $semesterRaw, $matches)) {
            $year = $matches[1];
            $month = $matches[2];
            $formatted = $year . '-' . $month;
            Log::info('Semester formatted from YYYYMM:', ['output' => $formatted]);
            return $formatted;
        }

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
            $formatted = $year . '-' . $monthNum;
            Log::info('Semester formatted from Month-YY:', ['output' => $formatted]);
            return $formatted;
        }

        // Try to parse as date
        $timestamp = strtotime($semesterRaw);
        if ($timestamp) {
            $formatted = date('Y-m', $timestamp);
            Log::info('Semester formatted from timestamp:', ['output' => $formatted]);
            return $formatted;
        }

        // Default to current date
        $formatted = date('Y-m');
        Log::info('Semester formatted to default:', ['output' => $formatted]);
        return $formatted;
    }
}
