<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Module;
use App\Models\MqaClassification;
use App\Models\AcademicRecord;
use App\Models\StudentModuleOverride;
use Illuminate\Support\Facades\Auth;
use App\Services\PloSyncService;

class StudentController extends Controller
{
    protected $syncService;

    public function __construct(PloSyncService $syncService)
    {
        $this->syncService = $syncService;
    }

    public function index()
    {
        // Automatically sync latest results from PLO
        $this->syncService->sync();

        $student = Auth::user();

        // 1. Fetch academic records sorted chronologically
        $records = AcademicRecord::where('student_id', $student->id)
            ->with('module.classification', 'module.prerequisite')
            ->get()
            ->sortBy(function ($rec) {
                return $this->parseSemesterSortKey($rec->completion_semester);
            });

        // Passed/Exempted module IDs list for prerequisite checking
        $passedOrExemptModuleIds = $records->filter(function($r) {
            return $r->is_latest_passing_attempt || $r->grade === 'EX';
        })->pluck('module_id')->toArray();

        // 2. Default Master Study Plan Modules (Standard Curriculum Progression)
        $masterModules = $student->studyPlan ? $student->studyPlan->modules()->with('classification', 'prerequisite')->get() : collect();

        $defaultPlanModules = $masterModules->map(function($mod) use ($student, $records, $passedOrExemptModuleIds) {
            $attempts = $records->where('module_id', $mod->id);
            $definitiveAttempt = $attempts->where('is_latest_passing_attempt', true)->first() 
                              ?? $attempts->where('grade', 'EX')->first() 
                              ?? $attempts->last();

            $prereq=app(\App\Services\Academic\DegreeAudit::class)->prerequisites($student,$mod,$passedOrExemptModuleIds);
            $prereqMet=$prereq['met'];$prereqName=$prereq['names'];

            return [
                'module_code' => $mod->module_code,
                'module_name' => $mod->module_name,
                'credit_hours' => $mod->credit_hours,
                'classification_name' => $mod->classification->name ?? 'N/A',
                'semester_no' => $mod->pivot->semester_no,
                'current_grade' => $definitiveAttempt->grade ?? 'Pending',
                'completion_semester' => $definitiveAttempt->completion_semester ?? '-',
                'prereq_met' => $prereqMet,
                'prereq_name' => $prereqName,
                'attempts' => $attempts
            ];
        })->sortBy('semester_no');

        // 3. Real / Actual Study Plan (Incorporating Overrides & Exemptions)
        $overrides = StudentModuleOverride::where('student_id', $student->id)->with('module.classification', 'module.prerequisite')->get();

        $actualPlanModulesRaw = collect();

        // Add master modules except removed ones
        foreach ($masterModules as $mod) {
            $isRemoved = $overrides->where('module_id', $mod->id)->where('override_type', 'removed')->isNotEmpty();
            if (!$isRemoved) {
                $actualPlanModulesRaw->push([
                    'module' => $mod,
                    'semester_no' => $mod->pivot->semester_no,
                    'source' => 'Master Plan'
                ]);
            }
        }

        // Add added overrides
        foreach ($overrides->where('override_type', 'added') as $override) {
            $actualPlanModulesRaw->push([
                'module' => $override->module,
                'semester_no' => $override->semester_no ?? 1,
                'source' => 'Credit Exemption / Override',
                'transfer_institution' => $override->transfer_institution ?? 'Prior Accredited Institution'
            ]);
        }

        $realPlanModules = $actualPlanModulesRaw->map(function ($item) use ($student, $records, $passedOrExemptModuleIds, $overrides) {
            $mod = $item['module'];
            $attempts = $records->where('module_id', $mod->id);
            $definitiveAttempt = $attempts->where('is_latest_passing_attempt', true)->first() 
                              ?? $attempts->where('grade', 'EX')->first() 
                              ?? $attempts->last();

            $prereq=app(\App\Services\Academic\DegreeAudit::class)->prerequisites($student,$mod,$passedOrExemptModuleIds);
            $prereqMet=$prereq['met'];$prereqName=$prereq['names'];

            $ovObj = $overrides->where('module_id', $mod->id)->first();

            return [
                'module_code' => $mod->module_code,
                'module_name' => $mod->module_name,
                'credit_hours' => $mod->credit_hours,
                'classification_name' => $mod->classification->name ?? 'N/A',
                'semester_no' => $item['semester_no'],
                'source' => $item['source'],
                'transfer_institution' => $item['transfer_institution'] ?? ($ovObj->transfer_institution ?? 'Prior Accredited Institution'),
                'current_grade' => $definitiveAttempt->grade ?? 'Pending',
                'completion_semester' => $definitiveAttempt->completion_semester ?? '-',
                'prereq_met' => $prereqMet,
                'prereq_name' => $prereqName,
                'attempts' => $attempts
            ];
        })->sortBy(function ($item) {
            $isExempted = ($item['current_grade'] ?? '') === 'EX' || str_contains($item['source'] ?? '', 'Credit');
            return ($isExempted ? 1000 : 0) + ($item['semester_no'] ?? 1);
        })->values();

        // 4. Progress Metrics: GPA, CGPA, Completed & Pending Credits
        $classifications = MqaClassification::all();
        $completedCredits = [];
        $totalCreditsCompleted = 0;
        
        $passingRecords = $records->filter(function($rec) {
            return $rec->is_latest_passing_attempt || $rec->grade === 'EX';
        });

        $passingRecords = app(\App\Services\Academic\DegreeAudit::class)->applicable($student,$passingRecords);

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
                'met' => $credits >= $class->min_credits
            ];

            $totalCreditsCompleted += $credits;
        }

        $program = \App\Models\Program::where('code', $student->program_code)->first();
        $programLevel = $program ? $program->level : ($student->program_code === 'BAI' ? 'Bachelor Degree' : 'Diploma');
        $targetTotalCredits = $student->requiredCreditTotal();
        $pendingCredits = max(0, $targetTotalCredits - $totalCreditsCompleted);

        // CGPA calculation
        $totalGPEarned = 0;
        $totalGPAHours = 0;

        foreach ($records as $rec) {
            if ($rec->module && $rec->grade !== 'EX') {
                $totalGPEarned += $rec->grade_points * $rec->module->credit_hours;
                $totalGPAHours += $rec->module->credit_hours;
            }
        }

        $cgpa = $totalGPAHours > 0 ? round($totalGPEarned / $totalGPAHours, 2) : 0.00;

        // Current semester GPA calculation (latest completion semester)
        $latestSem = $records->pluck('completion_semester')->filter(fn($s) => $s && $s !== 'Credit Transfer')->last();
        $semesterGpa = 0.00;
        if ($latestSem) {
            $semRecords = $records->where('completion_semester', $latestSem)->where('grade', '!=', 'EX');
            $semGp = $semRecords->sum(fn($r) => $r->grade_points * ($r->module->credit_hours ?? 0));
            $semHours = $semRecords->sum(fn($r) => $r->module->credit_hours ?? 0);
            $semesterGpa = $semHours > 0 ? round($semGp / $semHours, 2) : 0.00;
        }

        $matrix = \App\Http\Controllers\ProgramDirectorController::build3x3MatrixData($student, true);
        $defaultMatrix = $student->studyPlan ? \App\Http\Controllers\ProgramDirectorController::build3x3MatrixData($student->studyPlan, false) : null;
        $allStudyPlans = \App\Models\StudyPlan::with('modules.classification')->where('is_active', true)->get();
        $allAvailableModules = \App\Models\Module::with('classification', 'prerequisite')->get();

        $exemptedRecords = $records->filter(function($rec) {
            return $rec->grade === 'EX';
        })->unique('module_id');
        $totalExemptedCredits = $exemptedRecords->sum(function($rec) {
            return $rec->module ? $rec->module->credit_hours : 0;
        });
        $totalCreditsEarned = $totalCreditsCompleted;

        // Use the same weighted GPA policy as the official record summary.
        $cumulativePoints = 0;
        $cumulativeHours = 0;
        $performanceRows = $records->filter(fn ($r) => $r->module && $r->grade !== 'EX')
            ->groupBy('completion_semester')->map(function ($semesterRecords, $semester) use (&$cumulativePoints, &$cumulativeHours) {
                $hours = $semesterRecords->sum(fn ($r) => $r->module->credit_hours);
                $points = $semesterRecords->sum(fn ($r) => $r->grade_points * $r->module->credit_hours);
                $cumulativeHours += $hours;
                $cumulativePoints += $points;
                return [
                    'label' => $semester ?: 'Unspecified semester',
                    'attempted' => $hours,
                    'earned' => $semesterRecords->filter(fn ($r) => $r->is_latest_passing_attempt)->unique('module_id')->sum(fn ($r) => $r->module->credit_hours),
                    'gpa' => $hours ? round($points / $hours, 2) : 0,
                    'cgpa' => $cumulativeHours ? round($cumulativePoints / $cumulativeHours, 2) : 0,
                ];
            })->values()->all();


        return view('student.dashboard', compact(
            'student',
            'defaultPlanModules',
            'realPlanModules',
            'completedCredits',
            'totalCreditsCompleted',
            'totalCreditsEarned',
            'exemptedRecords',
            'totalExemptedCredits',
            'pendingCredits',
            'targetTotalCredits',
            'cgpa',
            'semesterGpa',
            'performanceRows',
            'matrix',
            'defaultMatrix',
            'records',
            'allStudyPlans',
            'allAvailableModules'
        ));
    }

    public function graduationDossier()
    {
        $student = Auth::user();
        $records = AcademicRecord::where('student_id', $student->id)
            ->with('module.classification')
            ->get();

        $classifications = MqaClassification::all();
        $completedCredits = [];
        $totalCreditsCompleted = 0;
        
        $passingRecords = $records->filter(function($rec) {
            return $rec->is_latest_passing_attempt || $rec->grade === 'EX';
        });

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
                'met' => $credits >= $class->min_credits
            ];

            $totalCreditsCompleted += $credits;
        }

        $program = \App\Models\Program::where('code', $student->program_code)->first();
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

    public function uploadCreditTransferForm(\Illuminate\Http\Request $request)
    {
        $request->validate([
            'credit_transfer_file' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx,xlsx,xls,csv|max:10240'
        ], [
            'credit_transfer_file.required' => 'Please select your credit transfer application or transcript document.',
            'credit_transfer_file.mimes' => 'The uploaded file must be a PDF document, image (PNG, JPG), Word document, or spreadsheet.',
            'credit_transfer_file.max' => 'The uploaded file size must not exceed 10MB.'
        ]);

        $student = Auth::user();
        $path = $request->file('credit_transfer_file')->store('credit_transfers', 'public');
        
        $updateData = [
            'credit_transfer_file' => $path,
            'credit_transfer_status' => 'pending',
            'credit_transfer_remarks' => 'Application documents submitted by student. Awaiting Program Director review.'
        ];

        if (empty($student->student_type) || $student->student_type === 'Normal') {
            $updateData['student_type'] = 'Credit Transfer';
            $updateData['special_status_id'] = 1;
        }

        $student->update($updateData);

        if ($student->assignedPic) {
            $pic = $student->assignedPic;
            \App\Models\SystemNotification::create([
                'user_id'=>$pic->id, 'actor_id'=>$student->id, 'type'=>'credit_transfer',
                'title'=>'Assigned student submitted a CT form',
                'message'=>"{$student->name} ({$student->student_id}) submitted a document for review.",
                'priority'=>'high', 'action_url'=>$pic->isDeanPD() ? route('pd.student-profile',$student->id) : route('lecturer.student-detail',$student->id),
            ]);
        }

        \App\Models\AuditLog::create([
            'user_id' => $student->id,
            'action' => 'Uploaded Credit Transfer Form',
            'description' => "Student {$student->name} ({$student->student_id}) uploaded credit transfer form: {$path}.",
            'ip_address' => $request->ip()
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Credit transfer application document uploaded successfully.',
                'file_url' => asset('storage/' . $path),
                'status' => 'pending'
            ]);
        }

        return back()->with('success', 'Credit transfer application document uploaded successfully.');
    }

    public function printProposal()
    {
        $student = Auth::user();
        $matrix = \App\Http\Controllers\ProgramDirectorController::build3x3MatrixData($student, true);

        return view('exports.study-plan-3x3-print', [
            'matrices' => collect([$matrix]),
            'student' => $student,
            'search' => null,
            'programFilter' => null
        ]);
    }

    public function exportProposal()
    {
        $student = Auth::user();
        return app(\App\Http\Controllers\ProgramDirectorController::class)->exportStudentProposal($student->id);
    }

    private function parseSemesterSortKey($semName): string
    {
        if (!preg_match('/^([A-Za-z]+)[\s-]+(\d{2}|\d{4})$/', trim($semName ?? ''), $parts)) {
            return '9999-99';
        }
        $month = ['jan'=>1,'feb'=>2,'mar'=>3,'apr'=>4,'may'=>5,'jun'=>6,'jul'=>7,'aug'=>8,'sep'=>9,'oct'=>10,'nov'=>11,'dec'=>12][strtolower(substr($parts[1], 0, 3))] ?? 12;
        $year = strlen($parts[2]) === 2 ? 2000 + (int) $parts[2] : (int) $parts[2];
        return sprintf('%04d-%02d', $year, $month);
    }
}
