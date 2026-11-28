<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Module;
use App\Models\AcademicRecord;
use App\Models\MqaClassification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\PloSyncService;

class DeanController extends Controller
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

        $students = User::where('role_id', 4)->with('specialStatus', 'studyPlan', 'academicRecords.module')->get();
        
        // 1. Fetch Special Status Applications for Dean Approvals Overview & Review Queue
        $applicationsQuery = User::where('role_id', 4)
            ->where(function($q) {
                $q->where(function($sub) {
                    $sub->whereNotNull('student_type')
                        ->where('student_type', '!=', 'Normal');
                })
                ->orWhere(function($sub) {
                    $sub->whereNotNull('special_status_id')
                        ->where('special_status_id', '!=', 0);
                })
                ->orWhereNotNull('credit_transfer_file')
                ->orWhereNotNull('credit_transfer_status');
            })
            ->with(['specialStatus', 'studyPlan', 'assignedPic', 'creditTransferReviewer', 'academicRecords.module']);

        $allApplications = $applicationsQuery->get();
        $approvedCount = $allApplications->filter(fn($u) => $u->credit_transfer_status === 'approved')->count();
        $rejectedCount = $allApplications->filter(fn($u) => $u->credit_transfer_status === 'rejected')->count();
        $pendingCount = $allApplications->filter(fn($u) => empty($u->credit_transfer_status) || $u->credit_transfer_status === 'pending')->count();
        $pendingApprovalsCount = $pendingCount;

        // Pending breakdown by category dynamically
        $pendingCtCount = $allApplications->filter(fn($u) => (empty($u->credit_transfer_status) || $u->credit_transfer_status === 'pending') && (str_contains(strtolower($u->student_type ?? ''), 'credit') || $u->special_status_id == 1))->count();
        $pendingIntlCount = $allApplications->filter(fn($u) => (empty($u->credit_transfer_status) || $u->credit_transfer_status === 'pending') && (str_contains(strtolower($u->student_type ?? ''), 'international') || $u->special_status_id == 2))->count();
        $pendingExchangeCount = $allApplications->filter(fn($u) => (empty($u->credit_transfer_status) || $u->credit_transfer_status === 'pending') && (str_contains(strtolower($u->student_type ?? ''), 'exchange') || $u->special_status_id == 3))->count();
        $pendingDirectCount = $allApplications->filter(fn($u) => (empty($u->credit_transfer_status) || $u->credit_transfer_status === 'pending') && (str_contains(strtolower($u->student_type ?? ''), 'direct') || $u->special_status_id == 4))->count();

        $specialStatusApplications = $allApplications->map(function($student) {
            $exemptionRecords = AcademicRecord::where('student_id', $student->id)
                ->where('grade', 'EX')
                ->with('module')
                ->get();
            
            $exemptionCredits = $exemptionRecords->sum(fn($r) => $r->module ? $r->module->credit_hours : 0);
            $exemptionModules = $exemptionRecords->map(fn($r) => $r->module ? $r->module->module_code : '')->filter()->values()->toArray();

            $cat = $student->student_type;
            if (!$cat || $cat === 'Normal') {
                $cat = $student->specialStatus ? $student->specialStatus->name : ($student->credit_transfer_file ? 'Credit Transfer' : 'Special Status');
            }

            return [
                'student' => $student,
                'category' => $cat,
                'exemption_count' => $exemptionRecords->count(),
                'exemption_credits' => $exemptionCredits,
                'exemption_modules' => $exemptionModules,
                'status' => $student->credit_transfer_status ?: 'pending',
                'study_plan_name' => $student->studyPlan ? ($student->studyPlan->program_code . ' - ' . $student->studyPlan->track) : 'Unassigned',
            ];
        });

        // Filter active directory to only approved special students + normal students
        $directoryStudents = $students;
        if (request('view') === 'students' && !$request->boolean('show_all', true)) {
            $directoryStudents = $directoryStudents->filter(function($student) {
                return $student->isSpecialStatusApproved();
            });
        }

        // Calculate Cross-Semester Module Performance Analytics
        $moduleStats = AcademicRecord::select('module_id')
            ->selectRaw('count(*) as total_attempts')
            ->selectRaw("sum(case when grade = 'F' then 1 else 0 end) as failed_attempts")
            ->selectRaw("sum(case when grade != 'F' then 1 else 0 end) as passed_attempts")
            ->groupBy('module_id')
            ->with('module')
            ->get()
            ->map(function ($stat) {
                $total = $stat->total_attempts;
                $failed = $stat->failed_attempts;
                $failRate = $total > 0 ? round(($failed / $total) * 100, 2) : 0;
                
                return [
                    'module_code' => $stat->module->module_code ?? 'N/A',
                    'module_name' => $stat->module->module_name ?? 'N/A',
                    'total_attempts' => $total,
                    'failed_attempts' => $failed,
                    'passed_attempts' => $stat->passed_attempts,
                    'fail_rate' => $failRate
                ];
            })->sortByDesc('fail_rate');

        return view('dean.dashboard', compact(
            'students',
            'directoryStudents',
            'moduleStats',
            'specialStatusApplications',
            'pendingApprovalsCount',
            'pendingCtCount',
            'pendingIntlCount',
            'pendingExchangeCount',
            'pendingDirectCount',
            'approvedCount',
            'rejectedCount',
            'pendingCount'
        ));
    }

    /**
     * Dean approves a student's special status application.
     */
    public function approveSpecialStatus(Request $request, $id)
    {
        $student = User::where('role_id', 4)->findOrFail($id);
        $type = $student->student_type ?: 'Special Status';

        if(str_contains(strtolower($type),'credit'))return redirect()->route('academic.index')->with('error','Use the verified academic case and formal credit award.');

        // Strict verification: If this is a credit transfer application, make sure the file upload exists on disk
        if ((str_contains(strtolower($type), 'credit') || (int)$student->special_status_id === 1)) {
            if (!empty($student->credit_transfer_file) && !\Illuminate\Support\Facades\Storage::disk('public')->exists($student->credit_transfer_file)) {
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
            'credit_transfer_remarks' => $request->input('remarks', "{$type} application verified and endorsed by Dean of Faculty.")
        ]);

        $reviewer = auth()->user();
        $reviewerName = $reviewer->name ?? 'Dean of Faculty';

        // Notify Student
        \App\Models\SystemNotification::create([
            'user_id' => $student->id,
            'actor_id' => $reviewer->id,
            'type' => 'approval',
            'title' => "Special Status Endorsed: {$type}",
            'message' => "Dean of Faculty {$reviewerName} has officially reviewed and approved your {$type} application.",
            'action_url' => route('student.dashboard'),
        ]);

        // Notify Admin & PD roles
        \App\Models\SystemNotification::create([
            'user_id' => auth()->id(),
            'actor_id' => $reviewer->id,
            'type' => 'approval',
            'title' => "Dean Approved: {$student->name}",
            'message' => "Faculty Dean {$reviewerName} approved {$type} for {$student->name} ({$student->student_id}).",
            'action_url' => route('dashboard'),
        ]);

        \App\Models\AuditLog::create([
            'user_id' => auth()->id(),
            'action' => "Dean Approved {$type} Application",
            'description' => "Faculty Dean {$reviewerName} approved {$type} application for {$student->name} ({$student->student_id}).",
            'ip_address' => $request->ip()
        ]);

        return back()->with('success', "{$type} application for {$student->name} ({$student->student_id}) has been successfully APPROVED by Dean.");
    }

    /**
     * Dean rejects a student's special status application.
     */
    public function rejectSpecialStatus(Request $request, $id)
    {
        $student = User::where('role_id', 4)->findOrFail($id);
        abort_if(\App\Models\CreditAward::where('student_id',$student->id)->where('status','approved')->exists(),422,'Use an independently reviewed revocation for awarded credits.');
        $type = $student->student_type ?: 'Special Status';
        $remarks = $request->input('remarks', "{$type} application does not meet faculty requirements.");

        $student->update([
            'credit_transfer_status' => 'rejected',
            'credit_transfer_reviewed_by' => auth()->id(),
            'credit_transfer_reviewed_at' => now(),
            'credit_transfer_remarks' => $remarks
        ]);

        \App\Models\SystemNotification::create([
            'user_id'=>$student->id, 'actor_id'=>auth()->id(), 'type'=>'rejection',
            'title'=>'Application requires attention', 'message'=>$remarks,
            'priority'=>'high', 'action_url'=>route('student.dashboard'),
        ]);

        \App\Models\AuditLog::create([
            'user_id' => auth()->id(),
            'action' => "Dean Rejected {$type} Application",
            'description' => "Dean rejected {$type} application for {$student->name} ({$student->student_id}). Remarks: {$remarks}",
            'ip_address' => $request->ip()
        ]);

        return back()->with('warning', "{$type} application for {$student->name} ({$student->student_id}) has been REJECTED by Dean.");
    }

    /**
     * View a specific student's transcript in view-only mode for the Dean.
     */
    public function showStudentTranscript($id)
    {
        // Automatically sync latest results from PLO
        $this->syncService->sync();

        $student = User::where('id', $id)->where('role_id', 4)->with('specialStatus', 'studyPlan')->firstOrFail();
        
        // Fetch academic records sorted chronologically by completion semester
        $records = AcademicRecord::where('student_id', $id)
            ->with('module.classification')
            ->get()
            ->sortBy(function ($rec) {
                // Return a sortable key for semesters like "Jan 22", "May 25", etc.
                // We'll write a small helper to rank them
                return $this->parseSemesterSortKey($rec->completion_semester);
            });

        // Calculate GPA and credit completions
        $complianceData = $this->calculateStudentCompliance($student, $records);

        return view('dean.transcript', compact('student', 'records', 'complianceData'));
    }

    private function parseSemesterSortKey($semName): string
    {
        // e.g. "Jan 22" -> "2022-01", "May 25" -> "2025-05"
        $parts = explode(' ', $semName);
        if (count($parts) < 2) return '9999-99';
        
        $month = match (strtolower($parts[0])) {
            'jan' => '01',
            'may' => '05',
            'sept', 'sep' => '09',
            default => '12',
        };
        
        $year = '20' . $parts[1];
        return $year . '-' . $month;
    }

    private function calculateStudentCompliance($student, $records): array
    {
        // 1. Group records by classification and count credits
        $classifications = MqaClassification::all();
        $completedCredits = [];
        $totalCompleted = 0;
        
        // We sum credits for passing attempts and credit transfer exemptions to prevent double-counting failures
        $activePassingRecords = $records->filter(function($r) {
            return $r->is_latest_passing_attempt || $r->grade === 'EX';
        });

        foreach ($classifications as $class) {
            $credits = $activePassingRecords->filter(function ($rec) use ($class) {
                return $rec->module && (int) $rec->module->classification_id === (int) $class->id;
            })->sum(function ($rec) {
                return $rec->module->credit_hours;
            });

            $completedCredits[$class->id] = [
                'name' => $class->name,
                'required' => $class->min_credits,
                'completed' => $credits,
                'met' => $credits >= $class->min_credits
            ];

            $totalCompleted += $credits;
        }

        // 2. CGPA calculations (excluding non-graded EX credit transfers):
        $totalGPEarned = 0;
        $totalGPAHours = 0;

        foreach ($records as $rec) {
            if ($rec->module && $rec->grade !== 'EX') {
                $totalGPEarned += $rec->grade_points * $rec->module->credit_hours;
                $totalGPAHours += $rec->module->credit_hours;
            }
        }

        $cgpa = $totalGPAHours > 0 ? round($totalGPEarned / $totalGPAHours, 2) : 0.00;

        $program = \App\Models\Program::where('code', $student->program_code)->first();
        $programLevel = $program ? $program->level : ($student->program_code === 'BAI' ? 'Bachelor Degree' : 'Diploma');
        $requiredCredits = $student->requiredCreditTotal();
        $mqfLevelLabel = $programLevel === 'Bachelor Degree' ? 'Bachelor Degree Threshold (MQF Level 6)' : 'Diploma Threshold (MQF Level 4)';

        return [
            'classifications' => $completedCredits,
            'total_completed' => $totalCompleted,
            'required_credits' => $requiredCredits,
            'program_level_label' => $mqfLevelLabel,
            'cgpa' => number_format($cgpa, 2),
            'graduation_eligible' => $requiredCredits > 0 && $totalCompleted >= $requiredCredits && collect($completedCredits)->every(function ($c) {
                return $c['met'];
            })
        ];
    }
}
