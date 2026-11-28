<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Module;
use App\Models\Program;
use App\Models\Role;
use App\Models\SpecialStatus;
use App\Models\StudyPlan;
use App\Models\SystemNotification;
use App\Models\User;
use App\Models\AcademicRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AdmissionsAdminController extends Controller
{
    /**
     * Admissions & Credit Transfer Administrator Dashboard
     */
    public function index(Request $request)
    {
        $admin = Auth::user();

        $search = trim($request->input('search', ''));
        $programFilter = $request->input('program_code', 'all');
        $intakeFilter = $request->input('intake_semester', 'all');
        $typeFilter = $request->input('student_type', 'all');

        // Query special admissions and credit transfer candidates
        $query = User::where('role_id', 4)->with(['specialStatus', 'studyPlan', 'assignedPic', 'creditTransferReviewer', 'academicRecords.module']);

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%")
                  ->orWhereLike('student_id', "%{$search}%")
                  ->orWhereLike('email', "%{$search}%");
            });
        }

        if ($programFilter !== 'all') {
            $query->where('program_code', $programFilter);
        }

        if ($intakeFilter !== 'all') {
            $query->where('intake_semester', $intakeFilter);
        }

        if ($typeFilter === 'credit_transfer') {
            $query->where(function ($q) {
                $q->where('student_type', 'Credit Transfer')
                  ->orWhere('special_status_id', 1)
                  ->orWhereNotNull('credit_transfer_file')
                  ->orWhereNotNull('credit_transfer_status');
            });
        } elseif ($typeFilter === 'international') {
            $query->where(function ($q) {
                $q->where('student_type', 'International')
                  ->orWhere('special_status_id', 2);
            });
        } elseif ($typeFilter !== 'all') {
            $query->where('student_type', $typeFilter);
        }

        $statusFilter = $request->input('status', 'all');
        $categoryFilter = $request->input('category', 'all');

        // Apply status filter if explicitly requested
        if ($statusFilter === 'pending') {
            $query->where(function ($q) {
                $q->where('credit_transfer_status', 'pending')
                  ->orWhere(function ($sub) {
                      $sub->whereNull('credit_transfer_status')
                          ->where(function ($c) {
                              $c->where('student_type', '!=', 'Normal')
                                ->orWhereNotNull('special_status_id');
                          });
                  });
            });
        } elseif ($statusFilter === 'approved' || $statusFilter === 'endorsed') {
            $query->where('credit_transfer_status', 'approved');
        } elseif ($statusFilter === 'rejected' || $statusFilter === 'declined') {
            $query->where('credit_transfer_status', 'rejected');
        }

        if ($categoryFilter !== 'all') {
            if ($categoryFilter === 'credit_transfer') {
                $query->where(function ($q) {
                    $q->where('student_type', 'Credit Transfer')
                      ->orWhere('special_status_id', 1)
                      ->orWhereNotNull('credit_transfer_file');
                });
            } elseif ($categoryFilter === 'international') {
                $query->where(function ($q) {
                    $q->where('student_type', 'International')
                      ->orWhere('special_status_id', 2);
                });
            } elseif ($categoryFilter === 'exchange') {
                $query->where('student_type', 'Exchange');
            } elseif ($categoryFilter === 'direct_entry') {
                $query->where('student_type', 'Direct Entry');
            }
        }

        $students = $query->latest('id')->get();

        // Department Statistics & KPIs
        $allSpecialQuery = User::where('role_id', 4);
        $totalRegistered = (clone $allSpecialQuery)->count();
        $totalCreditTransfer = (clone $allSpecialQuery)->where(function ($q) {
            $q->where('student_type', 'Credit Transfer')
              ->orWhere('special_status_id', 1)
              ->orWhereNotNull('credit_transfer_file');
        })->count();
        $totalInternational = (clone $allSpecialQuery)->where(function ($q) {
            $q->where('student_type', 'International')
              ->orWhere('special_status_id', 2);
        })->count();
        $totalEndorsed = (clone $allSpecialQuery)->where('credit_transfer_status', 'approved')->count();
        $totalDeclined = (clone $allSpecialQuery)->where('credit_transfer_status', 'rejected')->count();
        
        $pendingReviews = (clone $allSpecialQuery)->where(function ($q) {
            $q->where('credit_transfer_status', 'pending')
              ->orWhere(function ($sub) {
                  $sub->whereNull('credit_transfer_status')
                      ->where(function ($c) {
                          $c->where('student_type', '!=', 'Normal')
                            ->orWhereNotNull('special_status_id');
                      });
              });
        })->count();

        // Pending category breakdown counts
        $pendingQuery = (clone $allSpecialQuery)->where(function ($q) {
            $q->where('credit_transfer_status', 'pending')
              ->orWhere(function ($sub) {
                  $sub->whereNull('credit_transfer_status')
                      ->where(function ($c) {
                          $c->where('student_type', '!=', 'Normal')
                            ->orWhereNotNull('special_status_id');
                      });
              });
        });

        $pendingCreditTransfer = (clone $pendingQuery)->where(function ($q) {
            $q->where('student_type', 'Credit Transfer')
              ->orWhere('special_status_id', 1)
              ->orWhereNotNull('credit_transfer_file');
        })->count();

        $pendingInternational = (clone $pendingQuery)->where(function ($q) {
            $q->where('student_type', 'International')
              ->orWhere('special_status_id', 2);
        })->count();

        $pendingExchange = (clone $pendingQuery)->where('student_type', 'Exchange')->count();
        $pendingDirectEntry = (clone $pendingQuery)->where('student_type', 'Direct Entry')->count();
        $pendingOther = max(0, $pendingReviews - ($pendingCreditTransfer + $pendingInternational + $pendingExchange + $pendingDirectEntry));

        $programs = Program::all();
        $intakes = User::whereNotNull('intake_semester')->distinct()->pluck('intake_semester');
        $specialStatuses = SpecialStatus::all();
        $studyPlans = StudyPlan::all();

        // Activity Trail for Admissions & Credit Transfer
        $auditLogs = AuditLog::with('user.role')
            ->where(function ($q) {
                $q->whereLike('action', '%Credit Transfer%')
                  ->orWhereLike('action', '%Admissions%')
                  ->orWhereLike('action', '%Status%')
                  ->orWhereLike('action', '%Ingested%');
            })
            ->latest('id')
            ->take(10)
            ->get();

        return view('admissions.dashboard', compact(
            'admin', 'students', 'totalRegistered', 'totalCreditTransfer',
            'totalInternational', 'totalEndorsed', 'totalDeclined', 'pendingReviews',
            'pendingCreditTransfer', 'pendingInternational', 'pendingExchange', 'pendingDirectEntry', 'pendingOther',
            'programs', 'intakes', 'specialStatuses', 'studyPlans',
            'search', 'programFilter', 'intakeFilter', 'typeFilter', 'statusFilter', 'categoryFilter', 'auditLogs'
        ));
    }

    /**
     * Upload & Ingest Credit Transfer CSV Spreadsheet
     */
    public function importCreditTransfer(Request $request)
    {
        return app(AcademicGovernanceController::class)->stage($request, 'csv_file');
    }

    /**
     * Endorse / Update Credit Transfer Dossier
     */
    public function endorseCreditTransfer(Request $request, $id)
    {
        $student = User::where('id', $id)->where('role_id', 4)->firstOrFail();
        $admin = Auth::user();

        if(str_contains(strtolower($student->student_type??''),'credit'))return redirect()->route('academic.index')->with('error','Use the formal award workflow after PD / Dean assessment.');
        abort_if(\App\Models\CreditAward::where('student_id',$student->id)->where('status','approved')->exists(),422,'Use an independently reviewed revocation for awarded credits.');
        $action = $request->input('action', 'approve');
        $remarks = trim($request->input('remarks', ''));

        if ($action === 'approve') {
            $student->update([
                'credit_transfer_status' => 'approved',
                'credit_transfer_reviewed_by' => $admin->id,
                'credit_transfer_reviewed_at' => now(),
                'credit_transfer_remarks' => $remarks ?: 'Endorsed by Admissions & SAS Office.',
            ]);

            AuditLog::log(
                $admin->id,
                'Endorsed Credit Transfer Application',
                "Admissions Administrator endorsed credit transfer application for {$student->name} ({$student->student_id}). Remarks: " . ($remarks ?: 'None')
            );

            SystemNotification::create([
                'user_id' => auth()->id(),
                'actor_id' => $admin->id,
                'title' => 'Admissions Endorsed Credit Transfer: ' . $student->student_id,
                'message' => "Admissions & SAS Office endorsed credit transfer records for {$student->name} ({$student->student_id}).",
                'type' => 'status_update'
            ]);

            return back()->with('success', "Credit transfer successfully endorsed for {$student->name}.");
        } else {
            $student->update([
                'credit_transfer_status' => 'rejected',
                'credit_transfer_reviewed_by' => $admin->id,
                'credit_transfer_reviewed_at' => now(),
                'credit_transfer_remarks' => $remarks ?: 'Declined by Admissions Office.',
            ]);

            AuditLog::log(
                $admin->id,
                'Declined Credit Transfer Dossier',
                "Admissions Administrator declined credit transfer dossier for {$student->name} ({$student->student_id}). Remarks: " . ($remarks ?: 'None')
            );

            return back()->with('success', "Application updated to declined status for {$student->name}.");
        }
    }

    /**
     * Upload official transcript or credit transfer document for student
     */
    public function uploadForm(Request $request, $id)
    {
        $request->validate([
            'credit_transfer_file' => 'required|file|mimes:pdf,jpg,png,doc,docx|max:10240',
        ]);

        $student = User::where('id', $id)->where('role_id', 4)->firstOrFail();
        $admin = Auth::user();

        $file = $request->file('credit_transfer_file');
        $path = $file->store('credit_transfers', 'public');

        $student->update([
            'credit_transfer_file' => $path,
            'credit_transfer_status' => 'pending',
        ]);

        AuditLog::log(
            $admin->id,
            'Uploaded Credit Transfer Document',
            "Admissions Administrator uploaded endorsed credit transfer documentation for {$student->name} ({$student->student_id})."
        );

        return back()->with('success', "Document uploaded and attached to {$student->name}'s dossier.");
    }
}
