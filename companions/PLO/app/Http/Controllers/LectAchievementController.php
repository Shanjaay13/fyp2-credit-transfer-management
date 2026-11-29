<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Module;
use App\Models\Semester;
use App\Models\Assessment;
use App\Models\Student;
use App\Models\Result;
use App\Models\Clo;
use App\Models\Plo;
use App\Models\AssessmentClo;
use App\Models\CloPlo;
use App\Models\Programme;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Log;

class LectAchievementController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:lecturer');
    }

    public function index()
    {
        $lecturer = auth('lecturer')->user() ?? auth()->user();
        abort_unless($lecturer, 403);

        $modules = Module::where('lect_id', $lecturer->id)
            ->selectRaw('MIN(id) as id, module_code, module_name')
            ->groupBy('module_code', 'module_name')
            ->get();

        $semesters = Semester::all();
        $programmes = Programme::all();

        return view('achievement.index', compact('semesters', 'modules', 'programmes'));
    }

    public function filter(Request $request)
    {
        $lecturer = auth('lecturer')->user() ?? auth()->user();
        abort_unless($lecturer, 403);

        $moduleQuery = Module::where('lect_id', $lecturer->id);

        if ($request->semester_id) {
            $moduleQuery->where('semester_id', $request->semester_id);
        }
        if ($request->programme_id) {
            $moduleQuery->where('programme_id', $request->programme_id);
        }
        if ($request->module_id) {
            $selectedModule = Module::find($request->module_id);
            if ($selectedModule) {
                $moduleQuery->where('module_code', $selectedModule->module_code);
            }
        }

        $modules = $moduleQuery->get();

        if ($modules->isEmpty()) {
            return view('achievement.result', [
                'modulePerformance' => [],
                'filterInfo' => $this->getFilterInfo($request),
                'message' => 'No modules found for the selected criteria.'
            ]);
        }

        // Get all related data
        $assessments = Assessment::whereIn('module_id', $modules->pluck('id'))->get();
        $clos = Clo::whereIn('module_id', $modules->pluck('id'))->get();
        $assessmentCloMappings = AssessmentClo::whereIn('assessment_id', $assessments->pluck('id'))->get();
        $cloPloMappings = CloPlo::whereIn('clo_id', $clos->pluck('id'))->get();
        $plos = Plo::all();

        // Build filtered student list (used for all pass/fail calculations)
        $studentQuery = Student::query();

        if ($request->semester_id) {
            $studentQuery->where('semester_id', $request->semester_id);
        }
        if ($request->programme_id) {
            // use same column name as you used for modules; moduleQuery used 'programme_id'
            $studentQuery->where('programme_id', $request->programme_id);
        }

        // If the user selected a specific module, restrict students to those who have results for that module code
        if (isset($selectedModule) && $selectedModule) {
            $studentQuery->whereHas('results.assessment.module', function ($q) use ($selectedModule) {
                $q->where('module_code', $selectedModule->module_code);
            });
        }

        $students = $studentQuery->pluck('id');

        // If no students matched the filters, short-circuit the view (like your other controller)
        if ($students->isEmpty()) {
            return view('achievement.result', [
                'modulePerformance' => [],
                'filterInfo' => $this->getFilterInfo($request),
                'message' => 'No students found for the selected criteria.'
            ]);
        }


        // Process assessment pass rates
        $assessmentPassRates = [];
        foreach ($assessments as $assessment) {
            $totalStudents = Result::where('assessment_id', $assessment->id)
                ->whereIn('std_id', $students)
                ->distinct('std_id')->count();

            $passedStudents = Result::where('assessment_id', $assessment->id)
                ->whereIn('std_id', $students)
                ->where('o_marks', '>=', 50)
                ->distinct('std_id')->count();

            $passRate = $totalStudents > 0 ? round(($passedStudents / $totalStudents) * 100) : 0;

            $assessmentPassRates[$assessment->id] = [
                'name' => $assessment->assessment_name,
                'pass_rate' => $passRate,
                'total_students' => $totalStudents,
                'passed_students' => $passedStudents
            ];
        }


        // Process module performance
        $modulePerformance = [];
        $moduleClos = [];
        $modulePlos = [];
        $moduleAssessments = [];

        foreach ($modules as $module) {
            // Get assessments for this module
            $moduleAssessmentsList = $assessments->where('module_id', $module->id);

            $studentsCount = Result::whereIn('assessment_id', $moduleAssessmentsList->pluck('id'))
                ->distinct('std_id')->count();
            /* inez hide $failedCount = Result::whereIn('assessment_id', $moduleAssessmentsList->pluck('id'))
                ->where('o_marks', '<', 50)
                ->distinct('std_id')->count();*/
			$failedCount = Result::whereIn('assessment_id', $moduleAssessmentsList->pluck('id'))
			->whereIn('std_id', $students)
			->selectRaw('std_id, SUM(w_marks) as total_marks')
			->groupBy('std_id')
			->having('total_marks', '<', 50)
			->count();
            $failPercent = $studentsCount > 0 ? round(($failedCount / $studentsCount) * 100) : 0;

            $modulePerformance[] = [
                'id' => $module->id,
                'module' => $module->module_name,
                'code' => $module->module_code,
                'lecturer' => $module->lecturer->name ?? '',
                'semester' => $module->semester->name ?? 'N/A', // <-- add this
                'total_students' => $studentsCount,
                'failed_students' => $failedCount,
                'fail_percent' => $failPercent,
                'has_plo' => Clo::where('module_id', $module->id)->exists() ? 'Y' : 'N'
            ];

            // CLOs for this module
            $moduleClos[$module->module_code] = $this->getModuleClos(
                $module,
                $clos,
                $assessmentPassRates,
                $assessmentCloMappings
            );

            // PLOs for this module
            $modulePlos[$module->module_code] = $this->getModulePlos(
                $module,
                $plos,
                $cloPloMappings,
                $moduleClos[$module->module_code]
            );

            // Assessments for this module (filter pass rates by this module's assessment IDs)
            $moduleAssessments[$module->module_code] = array_values(array_filter(
                $assessmentPassRates,
                function ($value, $assessmentId) use ($moduleAssessmentsList) {
                    return $moduleAssessmentsList->contains('id', $assessmentId);
                },
                ARRAY_FILTER_USE_BOTH
            ));
        }

        return view('achievement.result', [
            'modulePerformance' => $modulePerformance,
            'moduleClos' => $moduleClos,
            'modulePlos' => $modulePlos,
            'moduleAssessments' => $moduleAssessments,
            'filterInfo' => $this->getFilterInfo($request)
        ]);
    }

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
