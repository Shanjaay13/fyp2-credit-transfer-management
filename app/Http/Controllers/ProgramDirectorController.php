<?php

namespace App\Http\Controllers;

use App\Models\AcademicRecord;
use App\Models\AuditLog;
use App\Models\CreditAward;
use App\Models\IntakeCohort;
use App\Models\Module;
use App\Models\MqaClassification;
use App\Models\Program;
use App\Models\SpecialStatus;
use App\Models\StudentModuleOverride;
use App\Models\StudyPlan;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\Academic\DegreeAudit;
use App\Services\AcademicExport;
use App\Services\CurriculumTemplateImporter;
use App\Services\OutboundMail;
use App\Services\PlanGovernance;
use App\Services\PloSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProgramDirectorController extends Controller
{
    protected $syncService;

    public function __construct(PloSyncService $syncService)
    {
        $this->syncService = $syncService;
    }

    public function index(Request $request)
    {
        // Automatically sync latest results from PLO
        $this->syncService->sync();

        // Ensure all students have a valid mapped study plan ID
        $this->autoSyncStudentStudyPlans();

        $search = $request->input('search');
        $programFilter = $request->input('program_filter', $request->input('prog_filter', $request->input('program_code', 'all')));
        $intakeFilter = $request->input('intake_filter', $request->input('intake', 'all'));
        $studentTypeFilter = $request->input('student_type_filter', $request->input('student_type', 'all'));

        $query = User::where('role_id', 4);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%")
                    ->orWhereLike('student_id', "%{$search}%")
                    ->orWhereLike('email', "%{$search}%");
            });
        }

        if ($programFilter && $programFilter !== 'all') {
            $query->where('program_code', $programFilter);
        }

        if ($intakeFilter && $intakeFilter !== 'all') {
            $query->where('intake_semester', $intakeFilter);
        }

        if ($studentTypeFilter && $studentTypeFilter !== 'all') {
            if ($studentTypeFilter === 'credit_transfer') {
                $query->where(function ($q) {
                    $q->where('student_type', 'Credit Transfer')
                        ->orWhere('special_status_id', 1)
                        ->orWhereNotNull('credit_transfer_file')
                        ->orWhereNotNull('credit_transfer_status');
                });
            } elseif ($studentTypeFilter === 'international') {
                $query->where(function ($q) {
                    $q->where('student_type', 'International')
                        ->orWhere('special_status_id', 2);
                });
            } elseif ($studentTypeFilter === 'normal' || $studentTypeFilter === 'local') {
                $query->where(function ($q) {
                    $q->where('student_type', 'Normal')
                        ->orWhereNull('student_type');
                });
            } else {
                $query->where('student_type', $studentTypeFilter);
            }
        }

        $students = $query->with(['specialStatus', 'studyPlan', 'academicRecords.module'])->get();

        // 1. Fetch all Special Status Applications for dedicated PD/Dean Review Queue
        $applicationsQuery = User::where('role_id', 4)
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNotNull('student_type')
                        ->where('student_type', '!=', 'Normal');
                })
                    ->orWhere(function ($sub) {
                        $sub->whereNotNull('special_status_id')
                            ->where('special_status_id', '!=', 0);
                    })
                    ->orWhereNotNull('credit_transfer_file')
                    ->orWhereNotNull('credit_transfer_status');
            })
            ->with(['specialStatus', 'studyPlan', 'assignedPic', 'creditTransferReviewer', 'academicRecords.module']);

        if ($search) {
            $applicationsQuery->where(function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%")
                    ->orWhereLike('student_id', "%{$search}%")
                    ->orWhereLike('email', "%{$search}%");
            });
        }

        $allApplications = $applicationsQuery->get();
        $approvedCount = $allApplications->filter(fn ($u) => $u->credit_transfer_status === 'approved')->count();
        $rejectedCount = $allApplications->filter(fn ($u) => $u->credit_transfer_status === 'rejected')->count();
        $pendingCount = $allApplications->filter(fn ($u) => empty($u->credit_transfer_status) || $u->credit_transfer_status === 'pending')->count();
        $pendingApprovalsCount = $pendingCount;

        // Pending breakdown by category dynamically
        $pendingCtCount = $allApplications->filter(fn ($u) => (empty($u->credit_transfer_status) || $u->credit_transfer_status === 'pending') && (str_contains(strtolower($u->student_type ?? ''), 'credit') || $u->special_status_id == 1))->count();
        $pendingIntlCount = $allApplications->filter(fn ($u) => (empty($u->credit_transfer_status) || $u->credit_transfer_status === 'pending') && (str_contains(strtolower($u->student_type ?? ''), 'international') || $u->special_status_id == 2))->count();
        $pendingExchangeCount = $allApplications->filter(fn ($u) => (empty($u->credit_transfer_status) || $u->credit_transfer_status === 'pending') && (str_contains(strtolower($u->student_type ?? ''), 'exchange') || $u->special_status_id == 3))->count();
        $pendingDirectCount = $allApplications->filter(fn ($u) => (empty($u->credit_transfer_status) || $u->credit_transfer_status === 'pending') && (str_contains(strtolower($u->student_type ?? ''), 'direct') || $u->special_status_id == 4))->count();

        $specialStatusApplications = $allApplications->map(function ($student) {
            $exemptionRecords = AcademicRecord::where('student_id', $student->id)
                ->where('grade', 'EX')
                ->with('module')
                ->get();

            $exemptionCredits = $exemptionRecords->sum(fn ($r) => $r->module ? $r->module->credit_hours : 0);
            $exemptionModules = $exemptionRecords->map(fn ($r) => $r->module ? $r->module->module_code : '')->filter()->values()->toArray();

            $cat = $student->student_type;
            if (! $cat || $cat === 'Normal') {
                $cat = $student->specialStatus ? $student->specialStatus->name : ($student->credit_transfer_file ? 'Credit Transfer' : 'Special Status');
            }

            return [
                'student' => $student,
                'category' => $cat,
                'exemption_count' => $exemptionRecords->count(),
                'exemption_credits' => $exemptionCredits,
                'exemption_modules' => $exemptionModules,
                'status' => $student->credit_transfer_status ?: 'pending',
                'study_plan_name' => $student->studyPlan ? ($student->studyPlan->program_code.' - '.$student->studyPlan->track) : 'Unassigned',
            ];
        });

        $creditTransferApplications = $specialStatusApplications;

        // 2. For the Student Directory: only show approved special status students and normal students
        // (Pending & unreviewed applications reside in the dedicated Approvals review section)
        $directoryStudents = $students;
        if (request('view') === 'students' && ! $request->boolean('show_all', true)) {
            $directoryStudents = $directoryStudents->filter(function ($student) {
                return $student->isSpecialStatusApproved();
            });
        }

        // Calculate credit metrics for each student in the directory
        $studentsWithMetrics = $directoryStudents->map(function ($student) {
            // Count completed credits from passing records or exemptions
            $completedCredits = app(DegreeAudit::class)->applicable($student, app(DegreeAudit::class)->records($student))->sum(function ($rec) {
                return $rec->module ? $rec->module->credit_hours : 0;
            });

            return [
                'model' => $student,
                'completed_credits' => $completedCredits,
                'target_credits' => $student->requiredCreditTotal(),
                'study_plan_name' => $student->studyPlan ? ($student->studyPlan->program_code.' - '.$student->studyPlan->track) : 'Unassigned',
            ];
        });

        $studyPlans = StudyPlan::withCount('modules')->get();
        $modules = Module::with('classification', 'prerequisite')->get();
        $specialStatuses = SpecialStatus::all();

        $programs = Program::pluck('code')->merge(User::whereNotNull('program_code')->distinct()->pluck('program_code'))->unique()->values();
        $cohortModels = IntakeCohort::all();
        $intakes = User::whereNotNull('intake_semester')->distinct()->pluck('intake_semester');
        $recentAuditLogs = AuditLog::with('user.role')->latest('id')->take(8)->get();
        $recentPlanChanges = AuditLog::with('user.role')
            ->where(function ($q) {
                $q->whereLike('action', '%Plan%')
                    ->orWhereLike('action', '%Module%')
                    ->orWhereLike('description', '%plan%')
                    ->orWhereLike('description', '%module%');
            })
            ->latest('id')
            ->take(10)
            ->get();

        if ($recentPlanChanges->isEmpty()) {
            $recentPlanChanges = $recentAuditLogs;
        }

        return view('pd.dashboard', compact(
            'studentsWithMetrics',
            'studyPlans',
            'modules',
            'specialStatuses',
            'programs',
            'cohortModels',
            'intakes',
            'search',
            'programFilter',
            'intakeFilter',
            'studentTypeFilter',
            'pendingApprovalsCount',
            'pendingCtCount',
            'pendingIntlCount',
            'pendingExchangeCount',
            'pendingDirectCount',
            'specialStatusApplications',
            'creditTransferApplications',
            'approvedCount',
            'rejectedCount',
            'pendingCount',
            'recentAuditLogs',
            'recentPlanChanges'
        ));
    }

    public function storeStudyPlan(Request $request)
    {
        $data = $request->validate([
            'track' => 'required|string',
            'year' => 'required|integer|min:2000',
            'program_code' => 'required|string',
        ]);

        $plan = StudyPlan::create($data + ['is_active' => true]);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Created Study Plan',
            'description' => "Created new study plan track: {$plan->program_code} - {$plan->track} ({$plan->year}).",
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', 'Intake Study plan track created successfully.');
    }

    /**
     * Edit / Update Study Plan details.
     */
    public function updateStudyPlan(Request $request, $id)
    {
        $studyPlan = StudyPlan::findOrFail($id);

        $data = $request->validate([
            'track' => 'required|string',
            'year' => 'required|integer|min:2000',
            'program_code' => 'required|string',
            'is_active' => 'nullable|boolean',
        ]);

        $data['is_active'] = $request->has('is_active') ? (bool) $request->is_active : $studyPlan->is_active;

        $studyPlan->update($data);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Updated Study Plan',
            'description' => "Updated study plan track ID {$studyPlan->id}: {$studyPlan->program_code} - {$studyPlan->track} ({$studyPlan->year}).",
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', 'Study plan track updated successfully.');
    }

    /**
     * Import Matrix Curriculum Spreadsheet (e.g. DIT Intake A / Intake B).
     */
    public function importStudyPlanMatrix(Request $request)
    {
        // Keep older bookmarks/forms, with the same mandatory review as new uploads.
        return app(CurriculumImportController::class)->store($request, app(CurriculumTemplateImporter::class));
    }

    /**
     * Duplicate master study plan track from prior semester (e.g. Intake A to Intake B).
     */
    public function duplicateStudyPlan(Request $request)
    {
        $data = $request->validate([
            'source_plan_id' => 'required|exists:study_plans,id',
            'track' => 'required|string',
            'year' => 'required|integer|min:2000',
            'program_code' => 'required|string',
        ]);

        DB::transaction(function () use ($data) {
            $newPlan = StudyPlan::create([
                'track' => $data['track'],
                'year' => $data['year'],
                'program_code' => $data['program_code'],
                'is_active' => true,
            ]);

            $sourcePlan = StudyPlan::findOrFail($data['source_plan_id']);
            foreach ($sourcePlan->modules as $module) {
                $newPlan->linkModule($module->id, [
                    'semester_no' => $module->pivot->semester_no,
                    'prerequisites' => $module->pivot->prerequisites ? json_decode($module->pivot->prerequisites, true) : ($module->prerequisite ? [$module->prerequisite->module_code] : []),
                    'offered_terms' => $module->pivot->offered_terms ? json_decode($module->pivot->offered_terms, true) : [],
                ]);
            }

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'Duplicated Study Plan',
                'description' => "Duplicated study plan track from source ID {$sourcePlan->id} to new track: {$newPlan->program_code} - {$newPlan->track} ({$newPlan->year}).",
                'ip_address' => request()->ip(),
            ]);
        });

        return back()->with('success', 'Study plan track cloned/duplicated successfully across semesters.');
    }

    /**
     * Show study plan details & manage its module sequence.
     */
    public function manageStudyPlanModules($id)
    {
        $studyPlan = StudyPlan::with('modules.classification', 'modules.prerequisite')->findOrFail($id);
        $allModules = Module::with('classification', 'prerequisite')->get();
        $matrix = self::build3x3MatrixData($studyPlan, false);

        $linkedModuleIds = $studyPlan->modules->pluck('id')->toArray();
        $availableModules = $allModules->whereNotIn('id', $linkedModuleIds)->values();

        return view('pd.manage-plan', compact('studyPlan', 'allModules', 'availableModules', 'matrix'));
    }

    public function updateModuleSemester(Request $request, $id)
    {
        $request->validate([
            'module_id' => 'required|exists:modules,id',
            'semester_no' => 'required|integer|min:1|max:9',
        ]);

        $studyPlan = StudyPlan::with('modules')->findOrFail($id);
        PlanGovernance::editable($studyPlan);
        $moduleId = (int) $request->module_id;
        $newSem = (int) $request->semester_no;

        $pivot = DB::table('study_plan_module')
            ->where('study_plan_id', $id)
            ->where('module_id', $moduleId)
            ->first();

        $oldSem = $pivot ? $pivot->semester_no : null;

        if ($pivot) {
            DB::table('study_plan_module')
                ->where('study_plan_id', $id)
                ->where('module_id', $moduleId)
                ->update(['semester_no' => $newSem, 'deleted_at' => null]);
        } else {
            $studyPlan->linkModule($moduleId, ['semester_no' => $newSem]);
        }

        $module = Module::with('classification', 'prerequisite')->find($moduleId);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Moved Module via 3x3 Matrix',
            'description' => 'Moved module '.($module->module_code ?? $moduleId)." from Sem {$oldSem} to Sem {$newSem} in study plan ID {$id}.",
            'ip_address' => $request->ip(),
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Successfully moved '.($module->module_code ?? 'Module')." to Semester {$newSem}.",
                'module_id' => $moduleId,
                'semester_no' => $newSem,
                'credit_hours' => $module->credit_hours ?? 0,
                'module' => $module,
            ]);
        }

        return back()->with('success', 'Moved '.($module->module_code ?? 'Module')." to Semester {$newSem}.");
    }

    public function addModuleToStudyPlan(Request $request, $id)
    {
        $request->validate([
            'module_id' => 'required|exists:modules,id',
            'semester_no' => 'required|integer|min:1|max:9',
        ]);

        $studyPlan = StudyPlan::findOrFail($id);

        $studyPlan->linkModule($request->module_id, [
            'semester_no' => $request->semester_no,
        ]);

        $module = Module::with('classification', 'prerequisite')->find($request->module_id);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Linked Module to Study Plan',
            'description' => "Linked module {$module->module_code} to Sem {$request->semester_no} in study plan ID {$id}.",
            'ip_address' => $request->ip(),
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Module {$module->module_code} linked to Semester {$request->semester_no}.",
                'module' => $module,
                'semester_no' => (int) $request->semester_no,
            ]);
        }

        return back()->with('success', 'Module added to intake study plan sequence.');
    }

    public function removeModuleFromStudyPlan($id, $moduleId)
    {
        $studyPlan = StudyPlan::findOrFail($id);
        $module = Module::with('classification', 'prerequisite')->find($moduleId);
        $studyPlan->unlinkModule((int) $moduleId);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Unlinked Module from Study Plan',
            'description' => 'Unlinked module '.($module->module_code ?? $moduleId)." from study plan ID {$id}.",
            'ip_address' => request()->ip(),
        ]);

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Module '.($module->module_code ?? '').' unlinked and returned to catalog.',
                'module' => $module,
            ]);
        }

        return back()->with('success', 'Module removed from intake study plan sequence.');
    }

    /**
     * Edit module sequence number, credit hours, code, and name in Study Plan.
     * Computes change diff payload for instant preview.
     */
    public function updateModuleInStudyPlan(Request $request, $id, $moduleId)
    {
        $request->validate([
            'semester_no' => 'required|integer|min:1|max:9',
            'credit_hours' => 'required|integer|min:1|max:12',
            'module_name' => 'required|string',
            'module_code' => 'required|string',
        ]);

        $studyPlan = StudyPlan::with('modules')->findOrFail($id);
        PlanGovernance::editable($studyPlan);
        $module = Module::findOrFail($moduleId);

        $pivot = DB::table('study_plan_module')
            ->where('study_plan_id', $id)
            ->where('module_id', $moduleId)
            ->first();

        if (! $pivot) {
            return back()->withErrors(['Module is not linked to this study plan.']);
        }

        $oldSem = $pivot->semester_no;
        $newSem = (int) $request->semester_no;

        $oldCredits = $module->credit_hours;
        $newCredits = (int) $request->credit_hours;

        $oldCode = $module->module_code;
        $newCode = trim($request->module_code);

        $oldName = $module->module_name;
        $newName = trim($request->module_name);

        $diffs = [];
        if ($oldSem !== $newSem) {
            $diffs[] = "Semester: Sem {$oldSem} → Sem {$newSem}";
        }
        if ($oldCredits !== $newCredits) {
            $diffs[] = "Credits: {$oldCredits} Cr → {$newCredits} Cr";
        }
        if ($oldCode !== $newCode) {
            $diffs[] = "Code: {$oldCode} → {$newCode}";
        }
        if ($oldName !== $newName) {
            $diffs[] = "Name: '{$oldName}' → '{$newName}'";
        }

        // If snapshot doesn't exist yet, save current state before modification
        if (empty($studyPlan->original_matrix_snapshot)) {
            $snapshotData = [];
            foreach ($studyPlan->modules as $mod) {
                $snapshotData[] = [
                    'module_code' => $mod->module_code,
                    'module_name' => $mod->module_name,
                    'credit_hours' => $mod->credit_hours,
                    'semester_no' => $mod->pivot->semester_no,
                ];
            }
            $studyPlan->update(['original_matrix_snapshot' => json_encode($snapshotData)]);
        }

        // Apply modifications
        DB::table('study_plan_module')
            ->where('study_plan_id', $id)
            ->where('module_id', $moduleId)
            ->update(['semester_no' => $newSem, 'deleted_at' => null]);

        $module->update([
            'module_code' => $newCode,
            'module_name' => $newName,
            'credit_hours' => $newCredits,
        ]);

        $diffSummary = count($diffs) > 0 ? implode(' | ', $diffs) : 'No attributes modified';

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Edited Study Plan Module Sequence',
            'description' => "Edited module '{$newCode}' in plan ID {$id}: {$diffSummary}.",
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', "Module sequence updated for {$newCode}. ({$diffSummary})")
            ->with('change_diff', [
                'module_code' => $newCode,
                'diffs' => $diffs,
            ]);
    }

    /**
     * Revert Study Plan modules to original CSV baseline matrix snapshot.
     */
    public function revertStudyPlanToOriginal(Request $request, $id)
    {
        $studyPlan = StudyPlan::findOrFail($id);

        if (empty($studyPlan->original_matrix_snapshot)) {
            return back()->withErrors(['No original CSV matrix baseline snapshot found for this study plan.']);
        }

        $snapshot = json_decode($studyPlan->original_matrix_snapshot, true);

        if (! is_array($snapshot) || count($snapshot) === 0) {
            return back()->withErrors(['Baseline matrix snapshot data is invalid or empty.']);
        }

        DB::transaction(function () use ($studyPlan, $snapshot) {
            $coreClassification = MqaClassification::firstOrCreate(
                ['name' => 'Core'],
                ['min_credits' => 30]
            );

            $attached = [];
            foreach ($snapshot as $item) {
                $mod = Module::firstOrCreate(
                    ['module_code' => $item['module_code']],
                    [
                        'module_name' => $item['module_name'],
                        'credit_hours' => $item['credit_hours'],
                        'classification_id' => $coreClassification->id,
                    ]
                );

                $mod->update([
                    'module_name' => $item['module_name'],
                    'credit_hours' => $item['credit_hours'],
                ]);

                $attached[$mod->id] = ['semester_no' => $item['semester_no']];
            }

            $studyPlan->replaceModules($attached);

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'Reverted Study Plan to CSV Baseline',
                'description' => "Reverted study plan ID {$studyPlan->id} ({$studyPlan->program_code} - {$studyPlan->track}) back to original CSV matrix baseline snapshot (".count($snapshot).' modules).',
                'ip_address' => request()->ip(),
            ]);
        });

        return back()->with('success', 'Study plan successfully reverted to original CSV baseline matrix state ('.count($snapshot).' modules restored).');
    }

    /**
     * Map student intakes to Study Plan.
     */
    public function mapIntakeToStudyPlan(Request $request)
    {
        $request->validate([
            'program_code' => 'required|string',
            'intake_semester' => 'required|string',
            'study_plan_id' => 'required|exists:study_plans,id',
        ]);

        $updated = User::where('role_id', 4)
            ->where('program_code', $request->program_code)
            ->where('intake_semester', $request->intake_semester)
            ->update(['study_plan_id' => $request->study_plan_id]);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Mapped Student Intake',
            'description' => "Mapped intake group [{$request->program_code} - {$request->intake_semester}] to Study Plan ID {$request->study_plan_id}. Affected {$updated} students.",
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', "Mapped intake group to study plan. Updated {$updated} students.");
    }

    /**
     * Credit Transfer Excel / CSV Ingestion.
     * Parses uploaded files to automatically populate transferred modules into student actual study plan / records.
     */
    public function importCreditTransfer(Request $request)
    {
        return app(AcademicGovernanceController::class)->stage($request, 'transfer_file');
    }

    /**
     * Show detailed student profile & study plan.
     */
    public function showStudentProfile($id)
    {
        $this->syncService->sync();

        $student = User::where('id', $id)->where('role_id', 4)->with('specialStatus', 'studyPlan.modules')->firstOrFail();
        $specialStatuses = SpecialStatus::all();
        $allModules = Module::with('prerequisite')->get();

        $overrides = StudentModuleOverride::where('student_id', $student->id)->with('module')->get();
        $masterModules = $student->studyPlan ? $student->studyPlan->modules : collect();
        $records = AcademicRecord::where('student_id', $student->id)->with('module')->get();

        $activePlanModules = collect();

        foreach ($masterModules as $mod) {
            $isRemoved = $overrides->where('module_id', $mod->id)->where('override_type', 'removed')->isNotEmpty();
            if (! $isRemoved) {
                $rec = $records->where('module_id', $mod->id)->first();
                $activePlanModules->push([
                    'module' => $mod,
                    'semester_no' => $mod->pivot->semester_no,
                    'source' => ($rec && $rec->grade === 'EX') ? 'Credit Transfer' : 'Master Plan',
                    'transfer_institution' => $overrides->where('module_id', $mod->id)->first()->transfer_institution ?? 'Prior Accredited Institution',
                ]);
            }
        }

        foreach ($overrides->where('override_type', 'added') as $override) {
            $activePlanModules->push([
                'module' => $override->module,
                'semester_no' => $override->semester_no ?? 1,
                'source' => 'Credit Transfer',
                'transfer_institution' => $override->transfer_institution ?? 'Prior Accredited Institution',
            ]);
        }

        // Calculate prerequisite compliance for each module
        $passedOrExemptIds = $records->filter(function ($r) {
            return $r->is_latest_passing_attempt || $r->grade === 'EX';
        })->pluck('module_id')->toArray();

        $activePlanModules = $activePlanModules->map(function ($item) use ($passedOrExemptIds) {
            $mod = $item['module'];
            $prereqMet = true;
            $prereqName = null;
            if ($mod->prerequisite) {
                $prereqName = $mod->prerequisite->module_code.' ('.$mod->prerequisite->module_name.')';
                if (! in_array($mod->prerequisite_module_id, $passedOrExemptIds)) {
                    $prereqMet = false;
                }
            }
            $item['prereq_met'] = $prereqMet;
            $item['prereq_name'] = $prereqName;

            return $item;
        });

        // Sort regular modules by semester_no first, and put all Credit Transfer / Exempted modules at the VERY BOTTOM
        $activePlanModules = $activePlanModules->sortBy(function ($item) use ($records) {
            $modId = $item['module']->id ?? null;
            $rec = $records->where('module_id', $modId)->first();
            $isExempted = ($rec && $rec->grade === 'EX') || str_contains($item['source'] ?? '', 'Credit');

            return ($isExempted ? 1000 : 0) + ($item['semester_no'] ?? 1);
        })->values();

        // Calculate Real CGPA
        $totalGPEarned = 0;
        $totalGPAHours = 0;
        foreach ($records as $rec) {
            if ($rec->module && $rec->grade && $rec->grade !== 'EX') {
                $totalGPEarned += $rec->grade_points * $rec->module->credit_hours;
                $totalGPAHours += $rec->module->credit_hours;
            }
        }
        $cgpa = $totalGPAHours > 0 ? round($totalGPEarned / $totalGPAHours, 2) : 0.00;

        // Calculate Latest Semester GPA
        $latestSem = $records->pluck('completion_semester')->filter(fn ($s) => $s && $s !== 'Credit Transfer')->last();
        $currentGpa = 0.00;
        $latestSemCredits = 0;
        if ($latestSem) {
            $semRecords = $records->where('completion_semester', $latestSem)->where('grade', '!=', 'EX');
            $semGp = $semRecords->sum(fn ($r) => $r->grade_points * ($r->module->credit_hours ?? 0));
            $latestSemCredits = $semRecords->sum(fn ($r) => $r->module->credit_hours ?? 0);
            $currentGpa = $latestSemCredits > 0 ? round($semGp / $latestSemCredits, 2) : 0.00;
        }

        // Determine Pending Retake Modules (attempted with F / 0 GP and not yet passed)
        $passedModuleIdsAll = $records->filter(function ($r) {
            return $r->is_latest_passing_attempt || $r->grade === 'EX' || in_array(strtoupper($r->grade ?? ''), ['A+', 'A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'P', 'EX']);
        })->pluck('module_id')->unique()->toArray();

        $pendingRetakes = $records->filter(function ($r) use ($passedModuleIdsAll) {
            return (strtoupper($r->grade ?? '') === 'F' || $r->grade_points == 0) && ! in_array($r->module_id, $passedModuleIdsAll);
        })->unique('module_id')->values();

        $passedRecords = app(DegreeAudit::class)->applicable($student, $records);
        $totalCreditsCompleted = $passedRecords->sum(function ($r) {
            return $r->module ? $r->module->credit_hours : 0;
        });

        return view('pd.student-profile', compact(
            'student', 'specialStatuses', 'allModules', 'overrides',
            'activePlanModules', 'records', 'cgpa', 'currentGpa',
            'latestSem', 'latestSemCredits', 'pendingRetakes', 'totalCreditsCompleted'
        ));
    }

    public function exportCompletenessCsv(Request $request)
    {
        $search = $request->input('search');
        $studentName = $request->input('studentname', $request->input('student_name'));
        $studentId = $request->input('studentid', $request->input('student_id'));
        $programFilter = $request->input('programme', $request->input('program_code', $request->input('program_filter')));
        $intakeFilter = $request->input('intake', $request->input('intake_semester', $request->input('intake_filter')));
        $studentTypeFilter = $request->input('student_type', $request->input('student_type_filter'));

        $query = User::where('role_id', 4)->with('specialStatus', 'studyPlan', 'assignedPic');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%")
                    ->orWhereLike('student_id', "%{$search}%")
                    ->orWhereLike('email', "%{$search}%");
            });
        }

        if ($studentName) {
            $query->whereLike('name', "%{$studentName}%");
        }

        if ($studentId) {
            $query->whereLike('student_id', "%{$studentId}%");
        }

        if ($programFilter && $programFilter !== 'all') {
            $query->where('program_code', $programFilter);
        }

        if ($intakeFilter && $intakeFilter !== 'all') {
            $query->where('intake_semester', $intakeFilter);
        }

        if ($studentTypeFilter && $studentTypeFilter !== 'all') {
            $query->where('student_type', $studentTypeFilter);
        }

        $students = $query->get();

        $filename = 'student_completeness_master_list_'.date('Y-m-d_His').'.csv';

        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=$filename",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($students) {
            $file = fopen('php://output', 'w');
            fputcsv($file, [
                'Student ID', 'Student Name', 'Email', 'Programme', 'Intake Cohort',
                'Intake Track', 'Student Category', 'Completed Credits', 'Target Credits',
                'Statutory Graduation Status', 'Assigned PIC',
            ]);

            foreach ($students as $st) {
                $completedCredits = app(DegreeAudit::class)->applicable($st, app(DegreeAudit::class)->records($st))->sum(fn ($r) => $r->module ? $r->module->credit_hours : 0);

                $target = $st->requiredCreditTotal();
                $status = ! $target ? 'Programme requirement not configured' : ($completedCredits >= $target ? 'Credit total met (classification review required)' : 'In Progress ('.($target - $completedCredits).' cr remaining)');
                $pic = $st->assignedPic ? $st->assignedPic->name : 'Unassigned';

                fputcsv($file, [
                    $st->student_id,
                    $st->name,
                    $st->email,
                    $st->program_code,
                    $st->intake_semester,
                    $st->intake_type,
                    $st->student_type,
                    $completedCredits,
                    $target,
                    $status,
                    $pic,
                ]);
            }

            fclose($file);
        };

        return AcademicExport::respond($callback, $filename, $headers);
    }

    public function printCompleteness(Request $request)
    {
        $search = $request->input('search');
        $studentName = $request->input('studentname', $request->input('student_name'));
        $studentId = $request->input('studentid', $request->input('student_id'));
        $programFilter = $request->input('programme', $request->input('program_code', $request->input('program_filter')));
        $intakeFilter = $request->input('intake', $request->input('intake_semester', $request->input('intake_filter')));
        $studentTypeFilter = $request->input('student_type', $request->input('student_type_filter'));

        $query = User::where('role_id', 4)->with('specialStatus', 'studyPlan', 'assignedPic');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%")
                    ->orWhereLike('student_id', "%{$search}%")
                    ->orWhereLike('email', "%{$search}%");
            });
        }

        if ($studentName) {
            $query->whereLike('name', "%{$studentName}%");
        }

        if ($studentId) {
            $query->whereLike('student_id', "%{$studentId}%");
        }

        if ($programFilter && $programFilter !== 'all') {
            $query->where('program_code', $programFilter);
        }

        if ($intakeFilter && $intakeFilter !== 'all') {
            $query->where('intake_semester', $intakeFilter);
        }

        if ($studentTypeFilter && $studentTypeFilter !== 'all') {
            $query->where('student_type', $studentTypeFilter);
        }

        $students = $query->get();

        $studentsWithMetrics = $students->map(function ($st) {
            $completedCredits = app(DegreeAudit::class)->applicable($st, app(DegreeAudit::class)->records($st))->sum(fn ($r) => $r->module ? $r->module->credit_hours : 0);

            return [
                'model' => $st,
                'completed_credits' => $completedCredits,
                'target_credits' => $st->requiredCreditTotal(),
            ];
        });

        return view('exports.completeness-print', compact('studentsWithMetrics', 'search', 'programFilter', 'intakeFilter', 'studentTypeFilter'));
    }

    public static function calculateSemesterLabels(string $intakeSemester): array
    {
        if (! preg_match('/^(Jan|May|Sep|Sept)[\s\/-]+\d{2}(?:\d{2})?$/i', trim($intakeSemester))) {
            return array_combine(range(1, 9), array_map(fn ($sem) => 'Semester '.$sem, range(1, 9)));
        }
        $months = ['Jan', 'May', 'Sep'];
        $parts = explode('-', str_replace([' ', '/'], '-', $intakeSemester));
        $startMonth = ucfirst(strtolower($parts[0] ?? 'Sep'));
        if ($startMonth === 'Sept') {
            $startMonth = 'Sep';
        }
        $startYear = intval($parts[1] ?? '23');
        if ($startYear < 100) {
            $startYear += 2000;
        }

        $monthIndex = array_search($startMonth, $months);
        if ($monthIndex === false) {
            $monthIndex = 2; // Default to Sep
        }

        $labels = [];
        for ($sem = 1; $sem <= 9; $sem++) {
            $currMonth = $months[$monthIndex];
            $currYearShort = substr((string) $startYear, -2);
            $semInYear = (($sem - 1) % 3) + 1;
            $labels[$sem] = "Sem {$semInYear} ({$currMonth}-{$currYearShort})";

            $monthIndex++;
            if ($monthIndex >= 3) {
                $monthIndex = 0;
                $startYear++;
            }
        }

        return $labels;
    }

    public static function build3x3MatrixData($entity, bool $isStudent = false): array
    {
        $title = $isStudent ? ($entity->name.'*') : ($entity->program_code.' - '.$entity->track.'*');
        $intakeSemester = $isStudent ? ($entity->intake_semester ?? '') : '';

        $semLabels = self::calculateSemesterLabels($intakeSemester);

        $semModules = [];
        for ($s = 1; $s <= 9; $s++) {
            $semModules[$s] = collect();
        }

        $exemptionsCount = 0;

        if ($isStudent) {
            $student = $entity;
            $overrides = StudentModuleOverride::where('student_id', $student->id)->with('module.classification')->get();
            $masterModules = $student->studyPlan ? $student->studyPlan->modules()->with('classification')->get() : collect();
            $records = AcademicRecord::where('student_id', $student->id)->with('module')->get();

            foreach ($masterModules as $mod) {
                $isRemoved = $overrides->where('module_id', $mod->id)->where('override_type', 'removed')->isNotEmpty();
                if (! $isRemoved) {
                    $rec = $records->where('module_id', $mod->id)->first();
                    $isEx = ($rec && $rec->grade === 'EX');
                    if ($isEx) {
                        $exemptionsCount += $mod->credit_hours;
                    } else {
                        $semNo = $mod->pivot->semester_no ?? 1;
                        if ($semNo >= 1 && $semNo <= 9) {
                            $semModules[$semNo]->push($mod);
                        }
                    }
                }
            }

            foreach ($overrides->where('override_type', 'added') as $ov) {
                if ($ov->module) {
                    $rec = $records->where('module_id', $ov->module_id)->first();
                    $isEx = ($rec && $rec->grade === 'EX');
                    if ($isEx) {
                        $exemptionsCount += $ov->module->credit_hours;
                    } else {
                        $semNo = $ov->semester_no ?? 1;
                        if ($semNo >= 1 && $semNo <= 9) {
                            $semModules[$semNo]->push($ov->module);
                        }
                    }
                }
            }

            $passedOrExemptIds = $records->filter(function ($r) {
                return $r->is_latest_passing_attempt || $r->grade === 'EX' || in_array(strtoupper($r->grade ?? ''), ['A+', 'A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'P', 'EX']);
            })->pluck('module_id')->toArray();

            for ($s = 1; $s <= 9; $s++) {
                $semModules[$s] = $semModules[$s]->map(function ($m) use ($passedOrExemptIds) {
                    if ($m->prerequisite_module_id) {
                        $m->prereq_met = in_array($m->prerequisite_module_id, $passedOrExemptIds);
                        $m->prereq_name = $m->prerequisite ? $m->prerequisite->module_code : 'Pre';
                    } else {
                        $m->prereq_met = true;
                        $m->prereq_name = null;
                    }

                    return $m;
                });
            }
        } else {
            $plan = $entity;
            foreach ($plan->modules as $mod) {
                $semNo = $mod->pivot->semester_no ?? 1;
                if ($semNo >= 1 && $semNo <= 9) {
                    $semModules[$semNo]->push($mod);
                }
            }
        }

        $years = [];
        $totalEnrolledCredits = 0;

        for ($y = 1; $y <= 3; $y++) {
            $s1 = ($y - 1) * 3 + 1;
            $s2 = ($y - 1) * 3 + 2;
            $s3 = ($y - 1) * 3 + 3;

            $m1 = $semModules[$s1];
            $m2 = $semModules[$s2];
            $m3 = $semModules[$s3];

            $c1 = $m1->sum('credit_hours');
            $c2 = $m2->sum('credit_hours');
            $c3 = $m3->sum('credit_hours');

            $totalEnrolledCredits += ($c1 + $c2 + $c3);

            $rowCount = max($m1->count(), $m2->count(), $m3->count(), 1);
            $rows = [];

            for ($r = 0; $r < $rowCount; $r++) {
                $rows[] = [
                    'sem1' => $m1->get($r),
                    'sem2' => $m2->get($r),
                    'sem3' => $m3->get($r),
                ];
            }

            $years[$y] = [
                'year_num' => $y,
                'sem1_label' => $semLabels[$s1],
                'sem2_label' => $semLabels[$s2],
                'sem3_label' => $semLabels[$s3],
                'sem1_credits' => $c1,
                'sem2_credits' => $c2,
                'sem3_credits' => $c3,
                'rows' => $rows,
                'row_count' => $rowCount,
            ];
        }

        $grandTotal = $totalEnrolledCredits + $exemptionsCount;

        $targetCredits = 0;
        if ($isStudent) {
            $prog = Program::where('code', $entity->program_code)->first();
            $targetCredits = $entity->requiredCreditTotal();
        } elseif ($entity instanceof StudyPlan) {
            $prog = Program::where('code', $entity->program_code)->first();
            $targetCredits = $entity->requiredCreditTotal();
        }

        return [
            'title' => $title,
            'entity' => $entity,
            'is_student' => $isStudent,
            'intake_semester' => $intakeSemester,
            'years' => $years,
            'total_enrolled_credits' => $totalEnrolledCredits,
            'exemptions_count' => $exemptionsCount,
            'grand_total' => $grandTotal > 0 ? $grandTotal : $targetCredits,
        ];
    }

    public function exportStudyPlans3x3Csv(Request $request)
    {
        $programFilter = $request->input('programme', $request->input('program_filter'));
        $search = $request->input('search');
        $studentName = $request->input('studentname', $request->input('student_name'));
        $studentId = $request->input('studentid', $request->input('student_id'));
        $type = $request->input('type');

        $isStudentMode = ($type === 'student') || ! empty($studentName) || ! empty($studentId) || $request->has('for_students');

        if ($isStudentMode) {
            $studentQuery = User::where('role_id', 4)->with(['studyPlan.modules.classification', 'studyPlan.modules.prerequisite']);

            if ($studentName) {
                $studentQuery->whereLike('name', "%{$studentName}%");
            }
            if ($studentId) {
                $studentQuery->whereLike('student_id', "%{$studentId}%");
            }
            if ($programFilter && $programFilter !== 'all') {
                $studentQuery->where('program_code', $programFilter);
            }
            if ($search) {
                $studentQuery->where(function ($q) use ($search) {
                    $q->whereLike('name', "%{$search}%")
                        ->orWhereLike('student_id', "%{$search}%")
                        ->orWhereLike('email', "%{$search}%");
                });
            }

            $students = $studentQuery->get();

            $filename = 'master_student_study_plans_3x3_'.date('Y-m-d_His').'.csv';

            $headers = [
                'Content-type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=$filename",
                'Pragma' => 'no-cache',
                'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
                'Expires' => '0',
            ];

            $callback = function () use ($students) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['MASTER LIST OF STUDENT STUDY PLANS (3X3 FORMAT) - SUBJECT TO CHANGE']);
                fputcsv($file, []);

                foreach ($students as $student) {
                    $matrix = self::build3x3MatrixData($student, true);

                    fputcsv($file, ['STUDENT:', $student->name, 'ID:', $student->student_id, 'PROGRAMME:', $student->program_code, 'INTAKE:', $student->intake_semester]);
                    fputcsv($file, ['', $matrix['title'].' (PROPOSED STUDY PLAN - SUBJECT TO CHANGE)', '', '', '', '', '']);

                    foreach ($matrix['years'] as $yNum => $yearData) {
                        fputcsv($file, [
                            'Year '.$yNum,
                            $yearData['sem1_label'],
                            'Credit',
                            $yearData['sem2_label'],
                            'Credit',
                            $yearData['sem3_label'],
                            'Credit',
                        ]);

                        foreach ($yearData['rows'] as $row) {
                            $m1 = $row['sem1'];
                            $m2 = $row['sem2'];
                            $m3 = $row['sem3'];
                            fputcsv($file, [
                                '',
                                $m1 ? ($m1->module_code.' '.$m1->module_name.(isset($m1->prereq_met) && ! $m1->prereq_met ? ' [PREREQ UNMET: '.$m1->prereq_name.']' : '')) : '',
                                $m1 ? $m1->credit_hours : '',
                                $m2 ? ($m2->module_code.' '.$m2->module_name.(isset($m2->prereq_met) && ! $m2->prereq_met ? ' [PREREQ UNMET: '.$m2->prereq_name.']' : '')) : '',
                                $m2 ? $m2->credit_hours : '',
                                $m3 ? ($m3->module_code.' '.$m3->module_name.(isset($m3->prereq_met) && ! $m3->prereq_met ? ' [PREREQ UNMET: '.$m3->prereq_name.']' : '')) : '',
                                $m3 ? $m3->credit_hours : '',
                            ]);
                        }

                        fputcsv($file, [
                            '',
                            '',
                            $yearData['sem1_credits'],
                            '',
                            $yearData['sem2_credits'],
                            '',
                            $yearData['sem3_credits'],
                        ]);
                        fputcsv($file, []);
                    }

                    fputcsv($file, ['*This table is subject to change.', '', '', '', '', 'TOTAL ENROLLED', $matrix['total_enrolled_credits']]);
                    fputcsv($file, ['', '', '', '', '', 'Exemptions', $matrix['exemptions_count']]);
                    fputcsv($file, ['', '', '', '', '', 'GRAND TOTAL', $matrix['grand_total']]);
                    fputcsv($file, []);
                    fputcsv($file, ['--------------------------------------------------------------------------------']);
                    fputcsv($file, []);
                }

                fclose($file);
            };

            return AcademicExport::respond($callback, $filename, $headers);
        }

        $query = StudyPlan::with(['modules.classification', 'modules.prerequisite']);

        if ($programFilter && $programFilter !== 'all') {
            $query->where('program_code', $programFilter);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereLike('track', "%{$search}%")
                    ->orWhereLike('program_code', "%{$search}%");
            });
        }

        $studyPlans = $query->get();

        $filename = 'master_study_plans_3x3_matrix_'.date('Y-m-d_His').'.csv';

        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=$filename",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($studyPlans) {
            $file = fopen('php://output', 'w');

            foreach ($studyPlans as $plan) {
                $matrix = self::build3x3MatrixData($plan, false);

                fputcsv($file, ['', $matrix['title'], '', '', '', '', '']);
                foreach ($matrix['years'] as $yNum => $yearData) {
                    fputcsv($file, [
                        'Year '.$yNum,
                        $yearData['sem1_label'],
                        'Credit',
                        $yearData['sem2_label'],
                        'Credit',
                        $yearData['sem3_label'],
                        'Credit',
                    ]);

                    foreach ($yearData['rows'] as $row) {
                        $m1 = $row['sem1'];
                        $m2 = $row['sem2'];
                        $m3 = $row['sem3'];
                        fputcsv($file, [
                            '',
                            $m1 ? $m1->module_name : '',
                            $m1 ? $m1->credit_hours : '',
                            $m2 ? $m2->module_name : '',
                            $m2 ? $m2->credit_hours : '',
                            $m3 ? $m3->module_name : '',
                            $m3 ? $m3->credit_hours : '',
                        ]);
                    }

                    fputcsv($file, [
                        '',
                        '',
                        $yearData['sem1_credits'],
                        '',
                        $yearData['sem2_credits'],
                        '',
                        $yearData['sem3_credits'],
                    ]);
                    fputcsv($file, []);
                }

                fputcsv($file, ['*This table is subject to change.', '', '', '', '', 'TOTAL', $matrix['total_enrolled_credits']]);
                fputcsv($file, ['', '', '', '', '', 'Exemptions', $matrix['exemptions_count']]);
                fputcsv($file, ['', '', '', '', '', '', $matrix['grand_total']]);
                fputcsv($file, []);
                fputcsv($file, ['--------------------------------------------------------------------------------']);
                fputcsv($file, []);
            }

            fclose($file);
        };

        return AcademicExport::respond($callback, $filename, $headers);
    }

    public function printStudyPlans3x3(Request $request)
    {
        $programFilter = $request->input('programme', $request->input('program_filter'));
        $search = $request->input('search');
        $studentName = $request->input('studentname', $request->input('student_name'));
        $studentId = $request->input('studentid', $request->input('student_id'));
        $type = $request->input('type');

        $isStudentMode = ($type === 'student') || ! empty($studentName) || ! empty($studentId) || $request->has('for_students');

        if ($isStudentMode) {
            $studentQuery = User::where('role_id', 4)->with(['studyPlan.modules.classification', 'studyPlan.modules.prerequisite']);

            if ($studentName) {
                $studentQuery->whereLike('name', "%{$studentName}%");
            }
            if ($studentId) {
                $studentQuery->whereLike('student_id', "%{$studentId}%");
            }
            if ($programFilter && $programFilter !== 'all') {
                $studentQuery->where('program_code', $programFilter);
            }
            if ($search) {
                $studentQuery->where(function ($q) use ($search) {
                    $q->whereLike('name', "%{$search}%")
                        ->orWhereLike('student_id', "%{$search}%")
                        ->orWhereLike('email', "%{$search}%");
                });
            }

            $students = $studentQuery->get();
            $matrices = $students->map(fn ($st) => self::build3x3MatrixData($st, true));

            return view('exports.study-plan-3x3-print', compact('matrices', 'search', 'programFilter', 'studentName', 'studentId'));
        }

        $query = StudyPlan::with(['modules.classification', 'modules.prerequisite']);

        if ($programFilter && $programFilter !== 'all') {
            $query->where('program_code', $programFilter);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereLike('track', "%{$search}%")
                    ->orWhereLike('program_code', "%{$search}%");
            });
        }

        $studyPlans = $query->get();
        $matrices = $studyPlans->map(fn ($p) => self::build3x3MatrixData($p, false));

        return view('exports.study-plan-3x3-print', compact('matrices', 'search', 'programFilter'));
    }

    public function printStudentProposal($id)
    {
        $student = User::where('id', $id)->where('role_id', 4)->with('specialStatus', 'studyPlan.modules', 'assignedPic')->firstOrFail();
        $matrix = self::build3x3MatrixData($student, true);

        return view('exports.study-plan-3x3-print', [
            'matrices' => collect([$matrix]),
            'student' => $student,
            'search' => null,
            'programFilter' => null,
        ]);
    }

    public function graduationDossier($id)
    {
        $student = User::where('id', $id)->where('role_id', 4)->with(['specialStatus', 'studyPlan.modules', 'academicRecords.module.classification'])->firstOrFail();

        $records = AcademicRecord::where('student_id', $student->id)
            ->with('module.classification')
            ->get();

        $classifications = MqaClassification::all();
        $completedCredits = [];
        $totalCreditsCompleted = 0;

        $passingRecords = app(DegreeAudit::class)->applicable($student, $records);

        foreach ($classifications as $class) {
            $credits = $passingRecords->filter(function ($rec) use ($class) {
                return $rec->module && (int) $rec->module->classification_id === (int) $class->id;
            })->sum(function ($rec) {
                return $rec->module->credit_hours;
            });

            $completedCredits[] = [
                'name' => $class->name,
                'required' => $class->min_credits,
                'completed' => $credits,
                'met' => $credits >= $class->min_credits,
            ];

            $totalCreditsCompleted += $credits;
        }

        $program = Program::where('code', $student->program_code)->first();
        $programLevel = $program ? $program->level : ($student->program_code === 'BAI' ? 'Bachelor Degree' : 'Diploma');
        $targetTotalCredits = $student->requiredCreditTotal();

        $totalGPEarned = 0;
        $totalGPAHours = 0;
        foreach ($records as $rec) {
            if ($rec->module && $rec->grade !== 'EX') {
                $totalGPEarned += $rec->grade_points * $rec->module->credit_hours;
                $totalGPAHours += $rec->module->credit_hours;
            }
        }
        $cgpa = $totalGPAHours > 0 ? round($totalGPEarned / $totalGPAHours, 2) : 0.00;

        return view('exports.graduation-clearance-dossier', compact(
            'student',
            'programLevel',
            'targetTotalCredits',
            'totalCreditsCompleted',
            'completedCredits',
            'cgpa',
            'records'
        ));
    }

    public function batchApprovals(Request $request)
    {
        $request->validate([
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'required|integer|distinct|exists:users,id',
            'action' => 'required|in:approve,reject',
        ]);

        $selectedStudents = User::whereIn('id', $request->student_ids)->get();
        if ($selectedStudents->count() !== count($request->student_ids) || $selectedStudents->contains(fn ($st) => ! $st->isStudent())) {
            throw ValidationException::withMessages(['student_ids' => 'Select active student applications only.']);
        }
        if ($selectedStudents->contains(fn ($st) => str_contains(strtolower($st->student_type ?? ''), 'credit'))) {
            throw ValidationException::withMessages(['student_ids' => 'Credit transfer decisions require individual verified assessments and formal awards.']);
        }
        if ($request->action === 'approve') {
            foreach ($selectedStudents as $candidate) {
                if ((str_contains(strtolower($candidate->student_type ?? ''), 'credit') || (int) $candidate->special_status_id === 1)
                    && (! $candidate->credit_transfer_file || ! Storage::disk('public')->exists($candidate->credit_transfer_file))) {
                    throw ValidationException::withMessages(['student_ids' => 'Approval blocked: every selected CT application must have an existing submitted form.']);
                }
            }
        }
        $count = 0;
        $action = $request->action;
        $reviewerId = Auth::id() ?? auth()->id();
        $now = now();

        foreach ($request->student_ids as $sid) {
            $st = User::find($sid);
            if ($st && $st->role_id === 4) {
                $type = $st->student_type ?: 'Special Status';
                if ($action === 'approve') {
                    $st->update([
                        'credit_transfer_status' => 'approved',
                        'credit_transfer_reviewed_by' => $reviewerId,
                        'credit_transfer_reviewed_at' => $now,
                        'credit_transfer_remarks' => "{$type} application batch verified and approved by Program Director.",
                    ]);
                    AuditLog::create([
                        'user_id' => $reviewerId,
                        'action' => 'Batch Approved Student Applications',
                        'description' => "Bulk approved special status candidate {$st->name} ({$st->student_id})",
                        'ip_address' => $request->ip(),
                    ]);
                    SystemNotification::create([
                        'user_id' => $st->id,
                        'actor_id' => $reviewerId,
                        'type' => 'approval',
                        'title' => "Application Approved: {$type}",
                        'message' => "Congratulations, your {$type} application has been approved by the Academic Directorate. Your academic records and course exemptions are now active.",
                        'action_url' => route('student.dashboard'),
                    ]);
                } else {
                    $st->update([
                        'credit_transfer_status' => 'rejected',
                        'credit_transfer_reviewed_by' => $reviewerId,
                        'credit_transfer_reviewed_at' => $now,
                        'credit_transfer_remarks' => "{$type} application batch rejected by Program Director.",
                    ]);
                    AuditLog::create([
                        'user_id' => $reviewerId,
                        'action' => 'Batch Rejected Student Applications',
                        'description' => "Bulk rejected candidate application {$st->name} ({$st->student_id})",
                        'ip_address' => $request->ip(),
                    ]);
                    SystemNotification::create([
                        'user_id' => $st->id,
                        'actor_id' => $reviewerId,
                        'type' => 'rejection',
                        'title' => "Application Update: {$type}",
                        'message' => "Your {$type} application could not be approved at this time. Please check your academic dossier or contact your academic advisor.",
                        'action_url' => route('student.dashboard'),
                    ]);
                }
                $count++;
            }
        }

        if ($count > 0) {
            SystemNotification::create([
                'user_id' => auth()->id(),
                'actor_id' => $reviewerId,
                'type' => 'batch_approval',
                'title' => 'Batch Applications '.ucfirst($action).'ed',
                'message' => "Program Director processed {$count} student application(s) in batch as ".strtoupper($action).'.',
                'action_url' => route('dashboard'),
            ]);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => "Batch action completed successfully. Processed {$count} student application(s) as ".strtoupper($action).'.',
                'count' => $count,
            ]);
        }

        return redirect()->route('pd.dashboard', ['view' => 'approvals'])->with('success', "Batch action completed successfully. Processed {$count} student application(s) as ".strtoupper($action).'.');
    }

    public function exportStudentProposal($id)
    {
        $student = User::where('id', $id)->where('role_id', 4)->with('specialStatus', 'studyPlan.modules', 'assignedPic')->firstOrFail();
        $matrix = self::build3x3MatrixData($student, true);

        $filename = 'proposed_study_plan_3x3_'.$student->student_id.'.csv';

        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=$filename",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($matrix) {
            $file = fopen('php://output', 'w');

            fputcsv($file, ['', $matrix['title'].' (PROPOSED STUDY PLAN - SUBJECT TO CHANGE)', '', '', '', '', '']);
            fputcsv($file, ['STATUS', 'Credit Transfer Proposal - Subject to Faculty Endorsement', '', '', '', '', '']);
            foreach ($matrix['years'] as $yNum => $yearData) {
                fputcsv($file, [
                    'Year '.$yNum,
                    $yearData['sem1_label'],
                    'Credit',
                    $yearData['sem2_label'],
                    'Credit',
                    $yearData['sem3_label'],
                    'Credit',
                ]);

                foreach ($yearData['rows'] as $row) {
                    $m1 = $row['sem1'];
                    $m2 = $row['sem2'];
                    $m3 = $row['sem3'];
                    fputcsv($file, [
                        '',
                        $m1 ? $m1->module_name : '',
                        $m1 ? $m1->credit_hours : '',
                        $m2 ? $m2->module_name : '',
                        $m2 ? $m2->credit_hours : '',
                        $m3 ? $m3->module_name : '',
                        $m3 ? $m3->credit_hours : '',
                    ]);
                }

                fputcsv($file, [
                    '',
                    '',
                    $yearData['sem1_credits'],
                    '',
                    $yearData['sem2_credits'],
                    '',
                    $yearData['sem3_credits'],
                ]);
                fputcsv($file, []);
            }

            fputcsv($file, ['*This table is subject to change.', '', '', '', '', 'TOTAL', $matrix['total_enrolled_credits']]);
            fputcsv($file, ['', '', '', '', '', 'Exemptions', $matrix['exemptions_count']]);
            fputcsv($file, ['', '', '', '', '', '', $matrix['grand_total']]);

            fclose($file);
        };

        return AcademicExport::respond($callback, $filename, $headers);
    }

    public function updateSpecialStatus(Request $request, $id)
    {
        $request->validate([
            'special_status_id' => 'nullable|exists:special_statuses,id',
        ]);

        $student = User::where('id', $id)->where('role_id', 4)->firstOrFail();

        if ($request->filled('special_status_id') && (int) $request->special_status_id !== 0) {
            $statusRecord = SpecialStatus::find($request->special_status_id);
            $categoryName = $statusRecord ? $statusRecord->name : 'Special Status';

            // Clean display category mapping
            $cleanType = $categoryName;
            if (str_contains($categoryName, 'Credit Transfer')) {
                $cleanType = 'Credit Transfer';
            } elseif (str_contains($categoryName, 'International')) {
                $cleanType = 'International';
            } elseif (str_contains($categoryName, 'Exchange')) {
                $cleanType = 'Exchange';
            } elseif (str_contains($categoryName, 'Direct Entry')) {
                $cleanType = 'Direct Entry';
            }

            $updateData = [
                'special_status_id' => $statusRecord ? $statusRecord->id : $request->special_status_id,
                'student_type' => $cleanType,
                'credit_transfer_status' => 'pending', // Queue application for PD & Dean review
                'credit_transfer_reviewed_by' => null,
                'credit_transfer_reviewed_at' => null,
                'credit_transfer_remarks' => null,
            ];
        } else {
            $updateData = [
                'special_status_id' => null,
                'student_type' => 'Normal',
                'credit_transfer_status' => null,
                'credit_transfer_reviewed_by' => null,
                'credit_transfer_reviewed_at' => null,
                'credit_transfer_remarks' => null,
            ];
        }

        $student->update($updateData);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Updated Special Status',
            'description' => "Updated special status for Student ID {$student->student_id} to {$updateData['student_type']}.",
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', "Student special status updated to {$updateData['student_type']}. Application is now queued for Program Director & Dean review.");
    }

    public function addOverride(Request $request, $id)
    {
        $request->validate([
            'module_id' => 'required|exists:modules,id',
            'override_type' => 'required|in:added,removed',
            'semester_no' => 'required_if:override_type,added|nullable|integer|min:1',
        ]);

        $student = User::where('id', $id)->where('role_id', 4)->firstOrFail();

        StudentModuleOverride::where('student_id', $student->id)
            ->where('module_id', $request->module_id)
            ->delete();

        StudentModuleOverride::create([
            'student_id' => $student->id,
            'module_id' => $request->module_id,
            'override_type' => $request->override_type,
            'semester_no' => $request->override_type === 'added' ? $request->semester_no : null,
        ]);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Applied Student Override',
            'description' => "Applied override '{$request->override_type}' for Module ID {$request->module_id} to Student {$student->name}.",
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', 'Individualized study plan override applied.');
    }

    public function removeOverride($id, $overrideId)
    {
        $override = StudentModuleOverride::where('student_id', $id)->with('module')->findOrFail($overrideId);
        $student = User::findOrFail($id);

        // Also delete associated EX academic record if this was a credit transfer
        AcademicRecord::where('student_id', $student->id)
            ->where('module_id', $override->module_id)
            ->where('grade', 'EX')->whereNull('credit_award_id')
            ->delete();

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Removed Student Override',
            'description' => 'Removed override & credit transfer for Module '.($override->module->module_code ?? 'N/A')." from Student {$student->name}.",
            'ip_address' => request()->ip(),
        ]);

        $override->delete();

        return back()->with('success', 'Individualized override & credit transfer removed successfully.');
    }

    public function resetCreditTransfers($id)
    {
        $student = User::where('id', $id)->where('role_id', 4)->firstOrFail();

        // 1. Delete all EX academic records for this student
        abort_if(CreditAward::where('student_id', $student->id)->where('status', 'approved')->exists(), 422, 'Use an independently approved revocation request for awarded credits.');
        AcademicRecord::withoutGlobalScope('verified_source')->where('student_id', $student->id)->where('source_system', 'credit_transfer')->whereNull('credit_award_id')->delete();

        // 2. Delete all credit transfer overrides for this student
        StudentModuleOverride::where('student_id', $student->id)
            ->where(function ($q) {
                $q->whereNotNull('transfer_institution')->orWhere('override_type', 'added');
            })
            ->delete();

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Reset Credit Transfers',
            'description' => "Reset and wiped all credit transfer exemptions for Student {$student->name} ({$student->student_id}).",
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', "Successfully reset all credit transfer exemptions for {$student->name}. Study plan reverted to original baseline.");
    }

    public function deleteStudyPlan($id)
    {
        $studyPlan = StudyPlan::findOrFail($id);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Deleted Study Plan',
            'description' => "Soft deleted study plan track: {$studyPlan->program_code} - {$studyPlan->track} ({$studyPlan->year}).",
            'ip_address' => request()->ip(),
        ]);

        $studyPlan->delete(); // Soft delete

        return back()->with('success', 'Intake study plan track deleted successfully.');
    }

    /**
     * Program Director requests info regarding a student's special status application.
     */
    public function requestInfo(Request $request, $id)
    {
        $student = User::where('role_id', 4)->findOrFail($id);
        $message = $request->input('message') ?: "Additional documentation or clarification requested regarding your {$student->student_type} application.";
        $reviewer = auth()->user();
        $reviewerName = $reviewer->name ?? 'Program Director';

        // 1. Dispatch System Notification to the Student
        SystemNotification::create([
            'user_id' => $student->id,
            'actor_id' => $reviewer->id,
            'type' => 'info_request',
            'title' => 'Information Requested: Special Status Application',
            'message' => "Program Director {$reviewerName} requested additional information: \"{$message}\". Please upload the required documents in your portal.",
            'action_url' => route('student.dashboard', ['view' => 'overview']),
        ]);

        // 2. Dispatch System Notification to Academic Advisor / Assigned PIC if present
        if ($student->assigned_pic_id) {
            SystemNotification::create([
                'user_id' => $student->assigned_pic_id,
                'actor_id' => $reviewer->id,
                'type' => 'info_request',
                'title' => "Advisee Info Request: {$student->name}",
                'message' => "Program Director {$reviewerName} requested additional documentation from {$student->name} ({$student->student_id}): \"{$message}\". Please assist the student.",
                'action_url' => User::find($student->assigned_pic_id)?->isDeanPD() ? route('pd.student-profile', $student->id) : route('lecturer.student-detail', $student->id),
            ]);
        }

        // 3. Dispatch System Notification to Admin role
        SystemNotification::create([
            'user_id' => auth()->id(),
            'actor_id' => $reviewer->id,
            'type' => 'info_request',
            'title' => "Special Status Info Requested: {$student->student_id}",
            'message' => "Program Director {$reviewerName} issued an information request for {$student->name} ({$student->student_id}).",
            'action_url' => route('dashboard'),
        ]);

        // 4. Report mail acceptance separately from in-app delivery.
        $mailSent = false;
        try {
            OutboundMail::assertDeliverable();
            if ($student->email) {
                Mail::raw(
                    "Dear {$student->name},\n\nProgram Director {$reviewerName} has requested additional information regarding your {$student->student_type} application:\n\n\"{$message}\"\n\nPlease log in to the Raffles University Academic Portal to upload the required supporting documents.\n\nBest regards,\nRaffles University Academic Board",
                    function ($mail) use ($student) {
                        $mail->to($student->email)
                            ->subject('Action Required: Supporting Information Requested - Raffles University');
                    }
                );
                $mailSent = true;
            }
        } catch (\Throwable $e) {
            Log::warning('Application information-request email was not accepted.', ['exception' => get_class($e)]);
        }

        // 5. Audit Log
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Requested Application Information',
            'description' => "Program Director {$reviewerName} requested information from student {$student->name} ({$student->student_id}). Note: {$message}",
            'ip_address' => $request->ip(),
        ]);

        if ($request->wantsJson() || $request->ajax() || $request->header('Accept') === 'application/json') {
            return response()->json([
                'success' => true,
                'message' => "In-app information request saved for {$student->name}.".($mailSent ? ' Email accepted by the mail service.' : ' Email could not be sent; check university SMTP settings.'),
                'mail_sent' => $mailSent,
                'student' => $student,
            ]);
        }

        if (! $mailSent) {
            session()->flash('warning', 'In-app request saved. Email could not be sent; check university SMTP settings.');
        }

        return back()->with('success', "In-app information request saved for {$student->name}.");
    }

    /**
     * Program Director approves a student's special status application.
     */
    public function approveCreditTransfer(Request $request, $id)
    {
        $student = User::where('role_id', 4)->findOrFail($id);
        $type = $student->student_type ?: 'Special Status';
        if (str_contains(strtolower($type), 'credit')) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Use the verified case and formal credit award.'], 422);
            }

return redirect()->route('academic.index')->with('error', 'Use the verified case and formal credit award. A directory approval cannot award credits.');
        }

        // Strict verification: If this is a credit transfer application, make sure the file upload exists and is valid
        if ((str_contains(strtolower($type), 'credit') || (int) $student->special_status_id === 1)) {
            if (! empty($student->credit_transfer_file) && ! Storage::disk('public')->exists($student->credit_transfer_file)) {
                $errorMsg = "Approval blocked: The uploaded credit transfer file was not found on disk for {$student->name}. Please ensure the official document matches.";
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $errorMsg], 422);
                }

                return back()->with('error', $errorMsg);
            }
            if (empty($student->credit_transfer_file)) {
                $errorMsg = "Approval blocked: No valid submitted credit transfer form found for {$student->name}. A verified document must be uploaded before approval.";
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $errorMsg], 422);
                }

                return back()->with('error', $errorMsg);
            }
        }

        $student->update([
            'credit_transfer_status' => 'approved',
            'credit_transfer_reviewed_by' => auth()->id(),
            'credit_transfer_reviewed_at' => now(),
            'credit_transfer_remarks' => $request->input('remarks', "{$type} application verified and approved by Program Director."),
        ]);

        $reviewer = auth()->user();
        $reviewerName = $reviewer->name ?? 'Program Director';

        // Notify Student
        SystemNotification::create([
            'user_id' => $student->id,
            'actor_id' => $reviewer->id,
            'type' => 'approval',
            'title' => "Application Approved: {$type}",
            'message' => "Congratulations, your {$type} application has been approved by Program Director {$reviewerName}. Your academic records and course exemptions are now active.",
            'action_url' => route('student.dashboard'),
        ]);

        // Notify Admin role
        SystemNotification::create([
            'user_id' => auth()->id(),
            'actor_id' => $reviewer->id,
            'type' => 'approval',
            'title' => "Special Status Approved: {$student->name}",
            'message' => "Program Director {$reviewerName} approved {$type} for {$student->name} ({$student->student_id}). Directory record unlocked.",
            'action_url' => route('dashboard'),
        ]);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => "Approved {$type} Application",
            'description' => "Program Director {$reviewerName} approved {$type} application for {$student->name} ({$student->student_id}).",
            'ip_address' => $request->ip(),
        ]);

        if ($request->wantsJson() || $request->ajax() || $request->header('Accept') === 'application/json') {
            return response()->json([
                'success' => true,
                'message' => "{$student->name} approved — profile unlocked into the Student Directory.",
                'student' => [
                    'id' => $student->id,
                    'name' => $student->name,
                    'student_id' => $student->student_id,
                    'status' => 'approved',
                ],
            ]);
        }

        return back()->with('success', "{$type} application for {$student->name} ({$student->student_id}) has been successfully APPROVED and unlocked into the active directory.");
    }

    /**
     * Program Director rejects a student's special status application.
     */
    public function rejectCreditTransfer(Request $request, $id)
    {
        $student = User::where('role_id', 4)->findOrFail($id);
        abort_if(CreditAward::where('student_id', $student->id)->where('status', 'approved')->exists(), 422, 'Use an independently reviewed revocation for awarded credits.');
        $type = $student->student_type ?: 'Special Status';
        $remarks = $request->input('remarks', "{$type} application does not satisfy standard eligibility criteria.");

        $student->update([
            'credit_transfer_status' => 'rejected',
            'credit_transfer_reviewed_by' => auth()->id(),
            'credit_transfer_reviewed_at' => now(),
            'credit_transfer_remarks' => $remarks,
        ]);

        SystemNotification::create([
            'user_id' => $student->id, 'actor_id' => auth()->id(), 'type' => 'rejection',
            'title' => 'Application requires attention', 'message' => $remarks,
            'priority' => 'high', 'action_url' => route('student.dashboard'),
        ]);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => "Rejected {$type} Application",
            'description' => "Program Director rejected {$type} application for {$student->name} ({$student->student_id}). Remarks: {$remarks}",
            'ip_address' => $request->ip(),
        ]);

        if ($request->wantsJson() || $request->ajax() || $request->header('Accept') === 'application/json') {
            return response()->json([
                'success' => true,
                'message' => "Application for {$student->name} ({$student->student_id}) returned / rejected.",
                'student' => [
                    'id' => $student->id,
                    'name' => $student->name,
                    'student_id' => $student->student_id,
                    'status' => 'rejected',
                ],
            ]);
        }

        return back()->with('warning', "{$type} application for {$student->name} ({$student->student_id}) has been REJECTED.");
    }

    /**
     * Auto-assign StudyPlan IDs to students with unmapped study plan IDs.
     */
    private function autoSyncStudentStudyPlans()
    {
        $unmappedStudents = User::where('role_id', 4)->whereNull('study_plan_id')->get();
        foreach ($unmappedStudents as $st) {
            $program = $st->program_code;
            if (! $program) {
                continue;
            }
            $track = $st->intake_type ?: 'Intake A';

            $plan = StudyPlan::where('program_code', $program)->where('track', $track)->first()
                 ?? StudyPlan::where('program_code', $program)->first();

            if ($plan) {
                $st->update(['study_plan_id' => $plan->id]);
            }
        }
    }
}
