<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Module;
use App\Models\StudyPlan;
use App\Models\AcademicRecord;
use App\Models\StudentModuleOverride;
use Illuminate\Http\Request;
use App\Services\PloSyncService;

class LecturerController extends Controller
{
    protected $syncService;

    public function __construct(PloSyncService $syncService)
    {
        $this->syncService = $syncService;
    }

    /**
     * View-Only Dashboard for Lecturers.
     */
    public function index(Request $request)
    {
        $this->syncService->sync();

        $search = $request->input('search');
        $intakeFilter = $request->input('intake_filter');

        $query = User::where('role_id', 4);

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->whereLike('name', "%{$search}%")
                  ->orWhereLike('student_id', "%{$search}%");
            });
        }

        if ($intakeFilter) {
            $query->where('intake_semester', $intakeFilter);
        }

        $students = $query->with('studyPlan', 'specialStatus')->get();
        $studyPlans = StudyPlan::with('modules')->get();

        // Calculate credit completion summary for students (view-only)
        $studentSummaries = $students->map(function($student) {
            $completedCredits = app(\App\Services\Academic\DegreeAudit::class)->applicable($student, app(\App\Services\Academic\DegreeAudit::class)->records($student))->sum(function($rec) {
                    return $rec->module ? $rec->module->credit_hours : 0;
                });

            return [
                'model' => $student,
                'completed_credits' => $completedCredits,
                'study_plan' => $student->studyPlan ? ($student->studyPlan->program_code . ' - ' . $student->studyPlan->track) : 'Unassigned',
            ];
        });

        return view('lecturer.dashboard', compact('studentSummaries', 'studyPlans', 'search', 'intakeFilter'));
    }

    /**
     * View student profile in view-only mode.
     */
    public function showStudent($id)
    {
        $this->syncService->sync();

        $student = User::where('id', $id)->where('role_id', 4)->with('specialStatus', 'studyPlan.modules')->firstOrFail();
        $overrides = StudentModuleOverride::where('student_id', $student->id)->with('module')->get();
        $masterModules = $student->studyPlan ? $student->studyPlan->modules : collect();

        $activePlanModules = collect();

        foreach ($masterModules as $mod) {
            $isRemoved = $overrides->where('module_id', $mod->id)->where('override_type', 'removed')->isNotEmpty();
            if (!$isRemoved) {
                $activePlanModules->push([
                    'module' => $mod,
                    'semester_no' => $mod->pivot->semester_no,
                    'source' => 'Master Plan'
                ]);
            }
        }

        foreach ($overrides->where('override_type', 'added') as $override) {
            $activePlanModules->push([
                'module' => $override->module,
                'semester_no' => $override->semester_no,
                'source' => 'Individualized Override'
            ]);
        }

        $activePlanModules = $activePlanModules->sortBy('semester_no');
        $records = AcademicRecord::where('student_id', $student->id)->with('module')->get();

        return view('lecturer.student-detail', compact('student', 'activePlanModules', 'records'));
    }

    /**
     * View-Only Study Plan 3x3 Matrix for each intake/track.
     */
    public function showStudyPlan($id)
    {
        $studyPlan = StudyPlan::with('modules.classification', 'modules.prerequisite')->findOrFail($id);
        $matrix = ProgramDirectorController::build3x3MatrixData($studyPlan, false);

        return view('lecturer.study-plan', compact('studyPlan', 'matrix'));
    }
}
