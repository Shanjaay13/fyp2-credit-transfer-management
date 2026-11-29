<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Module;
use App\Models\Semester;
use App\Models\Assessment;
use App\Models\Result;
use App\Models\Clo;
use App\Models\Plo;
use App\Models\AssessmentClo;
use App\Models\CloPlo;
use App\Models\Programme;
use App\Models\Student;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class AchievementController extends Controller
{
    /**
     * Show filter page
     */
    public function index(Request $request)
    {
        $semesters = Semester::all();
        $programmes = Programme::all();
        $modules = Module::selectRaw('MIN(id) as id, module_code, module_name')
            ->groupBy('module_code', 'module_name')
            ->get();

        // Build student query
        $studentsQuery = Student::query();

        if ($request->filled('semester')) {
            $studentsQuery->where('semester_id', $request->semester);
        }

        if ($request->filled('programme')) {
            $studentsQuery->where('programme_id', $request->programme);
        }

        if ($request->filled('module')) {
            $studentsQuery->whereHas('results.assessment.module', function ($q) use ($request) {
                $q->where('id', $request->module);
            });
        }

        $students = $studentsQuery->orderBy('id')->get();

        return view('admin.achievement.index', compact('semesters', 'modules', 'programmes', 'students'));
    }

    /**
     * Handle filtering of achievement data
     */
    public function filter(Request $request)
    {
        // 1) Build student query
        $studentQuery = Student::query();

        if ($request->semester_id) {
            $studentQuery->where('semester_id', $request->semester_id);
        }
        if ($request->programme_id) {
            $studentQuery->where('programme', $request->programme_id);
        }

        // Dropdown list of all students matching filters
        $studentsList = $studentQuery->get();

        // If specific student selected, narrow query
        if ($request->student_id) {
            $studentQuery->where('id', $request->student_id);
        }

        $students = $studentQuery->pluck('id');

        if ($students->isEmpty()) {
            return view('admin.achievement.result', [
                'modulePerformance' => [],
                'moduleClos' => [],
                'modulePlos' => [],
                'moduleAssessments' => [],
                'students' => $studentsList,
                'filterInfo' => $this->getFilterInfo($request),
                'message' => 'No students found for the selected criteria.'
            ]);
        }

        // 2) Get results for those students
        $results = Result::whereIn('std_id', $students)->get();
        if ($results->isEmpty()) {
            return view('admin.achievement.result', [
                'modulePerformance' => [],
                'moduleClos' => [],
                'modulePlos' => [],
                'moduleAssessments' => [],
                'students' => $studentsList,
                'filterInfo' => $this->getFilterInfo($request),
                'message' => 'No results found for the selected criteria.'
            ]);
        }

        $assessmentIds = $results->pluck('assessment_id')->unique();

        // 3) Assessments & modules
        $assessments = Assessment::whereIn('id', $assessmentIds)->get();
        $moduleIds = $assessments->pluck('module_id')->unique();

        if ($request->module_id) {
            $moduleIds = $moduleIds->intersect([$request->module_id]);
            $assessments = $assessments->whereIn('module_id', $moduleIds);
        }

        $modules = Module::whereIn('id', $moduleIds)
            ->with(['semester', 'lecturer'])
            ->get();

        if ($modules->isEmpty()) {
            return view('admin.achievement.result', [
                'modulePerformance' => [],
                'moduleClos' => [],
                'modulePlos' => [],
                'moduleAssessments' => [],
                'students' => $studentsList,
                'filterInfo' => $this->getFilterInfo($request),
                'message' => 'No modules found for the selected criteria.'
            ]);
        }

        // 4) Load CLOs and mappings
        $clos = Clo::whereIn('module_id', $moduleIds)->get();
        $assessmentCloMappings = AssessmentClo::whereIn('assessment_id', $assessmentIds)->get();
        $cloPloMappings = CloPlo::whereIn('clo_id', $clos->pluck('id'))->get();
        $plos = Plo::all();

        // Step 5: Calculate assessment pass rates
        $assessmentPassRates = [];
        foreach ($assessments as $assessment) {
            $resultQuery = Result::where('assessment_id', $assessment->id)
                ->whereIn('std_id', $students);

            $totalStudents = $resultQuery->distinct('std_id')->count();
            $passedStudents = (clone $resultQuery)->where('o_marks', '>=', 50)
                ->distinct('std_id')->count();

            $passRate = $totalStudents > 0 ? round(($passedStudents / $totalStudents) * 100) : 0;

            $assessmentPassRates[$assessment->id] = [
                'name' => $assessment->assessment_name,
                'pass_rate' => $passRate,
                'total_students' => $totalStudents,
                'passed_students' => $passedStudents,
            ];
        }

        // Step 6: Process module performance
        $modulePerformance = [];
        $moduleClos = [];
        $modulePlos = [];
        $moduleAssessments = [];

        foreach ($modules as $module) {
            $moduleAssessmentsList = $assessments->where('module_id', $module->id);

            $studentsCount = Result::whereIn('assessment_id', $moduleAssessmentsList->pluck('id'))
                ->whereIn('std_id', $students)
                ->distinct('std_id')->count();

            /* inez hide $failedCount = Result::whereIn('assessment_id', $moduleAssessmentsList->pluck('id'))
                ->whereIn('std_id', $students)
                ->where('o_marks', '<', 50)
                ->distinct('std_id')->count();*/
			
			
			$failedCount = Result::whereIn('assessment_id', $moduleAssessmentsList->pluck('id'))
			->whereIn('std_id', $students)
			->selectRaw('std_id, SUM(w_marks) as total_marks')
			->groupBy('std_id')
			->having('total_marks', '<', 50)
			->count();

            $failPercent = $studentsCount > 0 ? round(($failedCount / $studentsCount) * 100, 1) : 0;

            $modulePerformance[] = [
                'id' => $module->id,
                'module' => $module->module_name,
                'type' => $module->type ?? 'N/A',
                'code' => $module->module_code,
                'semester' => $module->semester->name ?? 'N/A',
                'programme' => $request->programme_id
                    ? (Programme::find($request->programme_id)->full_name ?? 'N/A')
                    : 'N/A',
                'lecturer' => $module->lecturer->name ?? 'N/A',
                'final_exam' => $moduleAssessmentsList->where('is_final', 1)->count() > 0 ? 'Y' : 'N',
                'total_students' => $studentsCount,
                'failed_students' => $failedCount,
                'fail_percent' => $failPercent,
                'has_plo' => Clo::where('module_id', $module->id)->exists() ? 'Y' : 'N',
                'resit_final' => 0,
                'resubmit_assessment' => 0,
                'repeat_module' => 0,
                'remarks' => '',
            ];

            $moduleClos[$module->module_code] = $this->getModuleClos(
                $module,
                $clos,
                $assessmentPassRates,
                $assessmentCloMappings
            );

            $modulePlos[$module->module_code] = $this->getModulePlos(
                $module,
                $plos,
                $cloPloMappings,
                $moduleClos[$module->module_code]
            );

            $moduleAssessments[$module->module_code] = array_values(array_filter(
                $assessmentPassRates,
                fn($key) => $moduleAssessmentsList->contains('id', $key),
                ARRAY_FILTER_USE_KEY
            ));
        }

        return view('admin.achievement.result', [
            'modulePerformance' => $modulePerformance,
            'moduleClos' => $moduleClos,
            'modulePlos' => $modulePlos,
            'moduleAssessments' => $moduleAssessments,
            'students' => $studentsList,
            'filterInfo' => $this->getFilterInfo($request),
        ]);
    }

    /**
     * Calculate CLO achievements
     */
    private function getModuleClos($module, $clos, $assessmentPassRates, $assessmentCloMappings)
    {
        $moduleClos = [];

        foreach ($clos->where('module_id', $module->id) as $clo) {
            $relatedAssessments = $assessmentCloMappings->where('clo_id', $clo->id);

            $totalPassed = 0;
            $totalStudents = 0;

            foreach ($relatedAssessments as $mapping) {
                if (isset($assessmentPassRates[$mapping->assessment_id])) {
                    $totalPassed += $assessmentPassRates[$mapping->assessment_id]['passed_students'];
                    $totalStudents += $assessmentPassRates[$mapping->assessment_id]['total_students'];
                }
            }

            $achievement = $totalStudents > 0 ? round(($totalPassed / $totalStudents) * 100) : 0;

            $moduleClos[] = [
                'id' => $clo->id,
                'name' => $clo->clo_number,
                'desc' => $clo->clo_desc,
                'average' => $achievement,
                'status' => $this->getAchievementStatus($achievement),
            ];
        }

        return $moduleClos;
    }

    /**
     * Calculate PLO achievements
     */
    private function getModulePlos($module, $plos, $cloPloMappings, $moduleClos)
    {
        $modulePloData = [];

        foreach ($plos as $plo) {
            $relatedClos = $cloPloMappings->where('plo_id', $plo->id);

            $total = 0;
            $count = 0;

            foreach ($relatedClos as $mapping) {
                foreach ($moduleClos as $clo) {
                    if ($clo['id'] == $mapping->clo_id) {
                        $total += $clo['average'];
                        $count++;
                    }
                }
            }

            if ($count > 0) {
                $average = round($total / $count);
                $modulePloData[] = [
                    'id' => $plo->id,
                    'name' => $plo->code,
                    'desc' => $plo->description,
                    'average' => $average,
                    'status' => $this->getAchievementStatus($average),
                ];
            }
        }

        return $modulePloData;
    }

    /**
     * Export summary as Excel
     */
    public function export(Request $request)
    {
        $modules = Module::where('semester_id', $request->semester_id)->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $headers = [
            'Module',
            'Type',
            'Module Code',
            'Lecturer',
            'Final Exam',
            'Total Students',
            'No of Students Failed',
            'Fail (%)',
            'Resit Final',
            'Resubmit Assessment',
            'Repeat Module',
            'PLO Analysis',
            'Remarks'
        ];
        $sheet->fromArray($headers, null, 'A1');

        $sheet->getStyle('A1:M1')->getFont()->setBold(true);
        $sheet->getStyle('A1:M1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFD700');
        $sheet->getStyle('A1:M1')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        $row = 2;
        foreach ($modules as $module) {
            $assessments = Assessment::where('module_id', $module->id)->pluck('id');
            $students = Result::whereIn('assessment_id', $assessments)->distinct('std_id')->count();
            $failed = Result::whereIn('assessment_id', $assessments)->where('o_marks', '<', 50)->distinct('std_id')->count();
            $failPercent = $students > 0 ? round(($failed / $students) * 100, 1) : 0;

            $ploAnalysis = Clo::where('module_id', $module->id)->exists() ? 'Y' : 'N';

            $sheet->fromArray([
                $module->module_name,
                $module->type ?? 'N/A',
                $module->module_code,
                $module->lecturer->name ?? '',
                $assessments->count() > 0 ? 'Y' : 'N',
                $students,
                $failed,
                $failPercent . '%',
                0,
                0,
                0,
                $ploAnalysis,
                ''
            ], null, 'A' . $row);

            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'Student_Performance_' . now()->format('Ymd') . '.xlsx';
        $tempFile = storage_path($filename);
        $writer->save($tempFile);

        return response()->download($tempFile)->deleteFileAfterSend(true);
    }

    /**
     * Prepare filter info for the view
     */
    private function getFilterInfo($request)
    {
        $info = [];
        if ($request->semester_id) {
            $semester = Semester::find($request->semester_id);
            $info['semester'] = $semester ? $semester->name : 'Unknown Semester';
        }
        if ($request->programme_id) {
            $programme = Programme::find($request->programme_id);
            $info['programme'] = $programme ? $programme->full_name : 'Unknown Programme';
        }
        if ($request->module_id) {
            $module = Module::find($request->module_id);
            $info['module'] = $module ? $module->module_name : 'Unknown Module';
        }
        if ($request->student_id) {
            $student = Student::find($request->student_id);
            $info['student'] = $student ? ($student->std_id . ' - ' . $student->name) : 'Unknown Student';
        }
        return $info;
    }

    /**
     * Show student filter page
     */
    public function studentIndex()
    {
        $semesters = Semester::all();
        $programmes = Programme::all();
        $students = Student::with('semester', 'programme')->get();

        return view('admin.achievement.student-index', compact('semesters', 'programmes', 'students'));
    }

    /**
     * Show individual student achievement
     */
    public function studentAchievement(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id'
        ]);

        $student = Student::with('semester', 'programme')->findOrFail($request->student_id);

        // Step 1: Get all results of this student
        $results = Result::where('std_id', $student->id)->get();

        if ($results->isEmpty()) {
            return view('admin.achievement.student-result', [
                'student' => $student,
                'modules' => [],
                'moduleClos' => [],
                'modulePlos' => [],
                'moduleAssessments' => [],
                'ploSummary' => [],
                'message' => 'No results found for this student.'
            ]);
        }

        $assessmentIds = $results->pluck('assessment_id')->unique();
        $assessments = Assessment::whereIn('id', $assessmentIds)->get();
        $moduleIds = $assessments->pluck('module_id')->unique();
        $modules = Module::whereIn('id', $moduleIds)->with('semester', 'lecturer')->get();

        $clos = Clo::whereIn('module_id', $moduleIds)->get();
        $assessmentCloMappings = AssessmentClo::whereIn('assessment_id', $assessmentIds)->get();
        $cloPloMappings = CloPlo::whereIn('clo_id', $clos->pluck('id'))->get();
        $plos = Plo::all();

        $moduleData = [];
        $moduleClos = [];
        $modulePlos = [];
        $moduleAssessments = [];
        $ploTotals = [];

        foreach ($modules as $module) {
            $moduleAssessmentsList = $assessments->where('module_id', $module->id);

            // Calculate assessment pass rates for this module
            $assessmentPassRates = [];
            foreach ($moduleAssessmentsList as $assessment) {
                $result = $results->where('assessment_id', $assessment->id)->first();
                $passRate = $result ? ($result->o_marks >= 50 ? 100 : 0) : 0;

                $assessmentPassRates[$assessment->id] = [
                    'name' => $assessment->assessment_name,
                    'pass_rate' => $passRate,
                    'total_students' => 1,
                    'passed_students' => $result && $result->o_marks >= 50 ? 1 : 0,
                ];
            }

            $moduleAssessments[$module->module_code] = array_values($assessmentPassRates);

            // CLO achievement for this student
            $moduleClosData = [];
            foreach ($clos->where('module_id', $module->id) as $clo) {
                $relatedAssessments = $assessmentCloMappings->where('clo_id', $clo->id);

                $marksAchieved = 0;
                $marksTotal = 0;

                foreach ($relatedAssessments as $mapping) {
                    $res = $results->where('assessment_id', $mapping->assessment_id)->first();
                    if ($res) {
                        $marksAchieved += $res->o_marks;
                        $marksTotal += 100; // assuming out of 100 for now
                    }
                }

                $achievement = $marksTotal > 0 ? round(($marksAchieved / $marksTotal) * 100) : 0;

                $moduleClosData[] = [
                    'id' => $clo->id,
                    'name' => $clo->clo_number,
                    'desc' => $clo->clo_desc,
                    'average' => $achievement,
                    'status' => $this->getAchievementStatus($achievement)
                ];
            }

            $moduleClos[$module->module_code] = $moduleClosData;

            // PLO achievement for this module
            $modulePlosData = [];
            foreach ($plos as $plo) {
                $relatedClos = $cloPloMappings->where('plo_id', $plo->id);
                $total = 0;
                $count = 0;

                foreach ($relatedClos as $mapping) {
                    foreach ($moduleClosData as $clo) {
                        if ($clo['id'] == $mapping->clo_id) {
                            $total += $clo['average'];
                            $count++;
                        }
                    }
                }

                if ($count > 0) {
                    $average = round($total / $count);
                    $modulePlosData[] = [
                        'id' => $plo->id,
                        'name' => $plo->code,
                        'desc' => $plo->description,
                        'average' => $average,
                        'status' => $this->getAchievementStatus($average)
                    ];

                    // Add to overall PLO summary
                    if (!isset($ploTotals[$plo->id])) {
                        $ploTotals[$plo->id] = ['total' => 0, 'count' => 0, 'name' => $plo->code, 'desc' => $plo->description];
                    }
                    $ploTotals[$plo->id]['total'] += $average;
                    $ploTotals[$plo->id]['count']++;
                }
            }

            $modulePlos[$module->module_code] = $modulePlosData;

            $moduleData[] = [
                'id' => $module->id,
                'name' => $module->module_name,
                'code' => $module->module_code,
                'semester' => $module->semester->name ?? 'N/A',
            ];
        }

        // Final PLO summary (across all modules)
        $ploSummary = [];
        for ($i = 1; $i <= 11; $i++) {
            if (isset($ploTotals[$i])) {
                $data = $ploTotals[$i];
                $average = round($data['total'] / $data['count']);
                $ploSummary['PLO' . $i] = [
                    'id' => $i,
                    'name' => 'PLO' . $i,
                    'desc' => $data['desc'],
                    'average' => $average,
                    'status' => $this->getAchievementStatus($average)
                ];
            } else {
                // Ensure missing PLOs still appear
                $ploSummary['PLO' . $i] = [
                    'id' => $i,
                    'name' => 'PLO' . $i,
                    'desc' => null,
                    'average' => null,
                    'status' => [
                        'class' => 'text-gray-400',
                        'level' => 'N/A'
                    ]
                ];
            }
        }

        return view('admin.achievement.student-result', [
            'student' => $student,
            'modules' => $moduleData,
            'moduleClos' => $moduleClos,
            'modulePlos' => $modulePlos,
            'moduleAssessments' => $moduleAssessments,
            'ploSummary' => $ploSummary
        ]);
    }

    private function getAchievementStatus($percentage)
    {
        if ($percentage >= 50) {
            return ['level' => 'Achieved', 'class' => 'text-green-600 bg-green-100'];
        } else {
            return ['level' => 'Fail', 'class' => 'text-red-600 bg-red-100'];
        }
    }
}
