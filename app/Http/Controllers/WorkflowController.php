<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\AuditLog;
use App\Models\CreditAward;
use App\Models\FollowUpTask;
use App\Models\IntakeCohort;
use App\Models\PlanRevision;
use App\Models\Program;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\Academic\Awards;
use App\Services\OutboundMail;
use App\Support\ApplicationChecklist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WorkflowController extends Controller
{
    private function administration(): void
    {
        abort_unless(auth()->user()->canManageApplications(), 403);
    }

    private function academic(): void
    {
        abort_unless(auth()->user()->isDeanPD(), 403);
    }

    private function access(Application $application): void
    {
        $u = auth()->user();
        abort_unless($u->canManageApplications() || $application->user_id === $u->id || ($u->isDeanPD() && $application->assigned_pic_id === $u->id && $application->handoffIsCurrent()) || ($u->isLecturer() && $application->assigned_pic_id === $u->id), 404);
    }

    public function index(Request $r)
    {
        if ($r->user()->isAdmin()) {
            return app(AdminApplicationController::class)->index($r);
        }
        $u = $r->user();
        abort_unless(in_array((int) $u->role_id, [1, 2, 3, 4, 5, 6], true), 403);
        $q = Application::with(['documents', 'proposal', 'pic'])->where('student_type', 'Credit Transfer');
        if ($u->isStudent()) {
            $q->where('user_id', $u->id);
        } elseif ($u->isLecturer() || $u->isDeanPD()) {
            $q->where('assigned_pic_id', $u->id);
        }
        $r->validate(['q' => 'nullable|string|max:120', 'status' => 'nullable|in:submitted,review,enrolled']);
        if ($r->filled('q')) {
            $q->where(fn ($b) => $b->whereLike('name', '%'.$r->q.'%')->orWhereLike('student_id', '%'.$r->q.'%')->orWhereLike('reference', '%'.$r->q.'%'));
        }
        if ($r->filled('status')) {
            $q->where('status', $r->status);
        }
        $applications = $q->latest('id')->paginate(12)->withQueryString();
        if ($u->isDeanPD()) {
            $applications->setCollection($applications->getCollection()->filter(fn ($a) => $a->handoffIsCurrent()));
        }
        $pics = $u->canAssignExemptionCases() ? User::where('role_id', 2)->orderBy('name')->get() : collect();
        $proposals = $u->isDeanPD() ? PlanRevision::where('status', 'published')->with('plan')->get() : collect();

        $programs = Program::where('is_active', true)->orderBy('code')->get();
        $existingStudents = $u->canManageApplications() ? User::where('role_id', 4)->orderBy('name')->get() : collect();
        $intakes = IntakeCohort::where('is_active', true)->orderBy('year', 'desc')->get();

        return view('workflows.applications', compact('u', 'applications', 'pics', 'proposals', 'programs', 'intakes', 'existingStudents'));
    }

    public function store(Request $r)
    {
        $this->administration();
        if ($r->filled('existing_student_id')) {
            $existing = User::where('role_id', 4)->findOrFail($r->input('existing_student_id'));
            abort_if(Application::withTrashed()->where('user_id', $existing->id)->exists(), 422, 'This student already has a retained case. Use its amendment request for later changes.');
            $r->merge(['name' => $existing->name, 'email' => $existing->email, 'student_id' => $existing->student_id, 'program_code' => $existing->program_code]);
        }
        $r->merge(['email' => strtolower(trim((string) $r->email))]);
        $d = $r->validate(['existing_student_id' => 'nullable|integer|exists:users,id', 'name' => 'required|string|max:255', 'email' => 'required|email|max:255', 'student_id' => 'nullable|string|max:100', 'program_code' => ['required', Rule::exists('programs', 'code')->whereNull('deleted_at')->where('is_active', true)], 'intake' => ['required', Rule::exists('intake_cohorts', 'code')->whereNull('deleted_at')->where('is_active', true)], 'source_institution' => 'required|string|max:255', 'source_qualification' => 'required|string|max:255', 'requirements' => 'nullable|string|max:2000', 'application_checklist_file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240', 'application_form_file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240', 'credit_transfer_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,docx,xlsx|max:10240', 'transcript_file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240', 'syllabus_file' => 'nullable|file|mimes:pdf,docx|max:10240']);
        $paths = [];
        try {
            DB::transaction(function () use ($r, $d, &$paths) {
                $values = collect($d)->except(['existing_student_id', 'application_checklist_file', 'application_form_file', 'credit_transfer_file', 'transcript_file', 'syllabus_file'])->all();
                $a = Application::create($values + ['user_id' => $d['existing_student_id'] ?? null, 'reference' => (string) Str::uuid(), 'created_by' => $r->user()->id, 'student_type' => 'Credit Transfer', 'intake_type' => 'pending']);
                foreach (['application_checklist' => 'application_checklist_file', 'registration' => 'application_form_file', 'credit_transfer' => 'credit_transfer_file', 'transcript' => 'transcript_file', 'syllabus' => 'syllabus_file'] as $kind => $field) {
                    if ($r->hasFile($field)) {
                        $path = $r->file($field)->store('application-documents', 'local');
                        abort_unless($path, 503, 'Unable to store evidence.');
                        $paths[] = $path;
                        $a->documents()->create(['kind' => $kind, 'path' => $path, 'original_name' => $r->file($field)->getClientOriginalName(), 'uploaded_by' => $r->user()->id]);
                    }
                }
                AuditLog::log($r->user()->id, 'Credit transfer application created', 'Application #'.$a->id);
            });
        } catch (\Throwable $e) {
            foreach ($paths as $path) {
                Storage::disk('local')->delete($path);
            } throw $e;
        }

        return back()->with('success', 'Credit transfer application and evidence saved for verification.');
    }

    public function update(Request $r, Application $application)
    {
        $this->administration();
        abort_if($application->status === 'enrolled' && ! $application->amendmentAllowed(), 422, 'Open an amendment request and obtain an independent review before changing an enrolled case.');
        $d = $r->validate(['student_id' => 'nullable|string|max:100', 'requirements' => 'nullable|string|max:2000', 'assigned_pic_id' => 'prohibited']);
        $application->update($d);
        AuditLog::log($r->user()->id, 'Application updated', 'Application #'.$application->id);

        return back()->with('success', 'Application saved. Reviewer assignment uses the completed-case handoff.');
    }

    public function checklist(Request $r, Application $application)
    {
        $this->administration();
        abort_if($application->status === 'enrolled' && ! $application->amendmentAllowed(), 422, 'Open an amendment request and obtain an independent review before changing an enrolled case.');
        $rules = ['checklist' => 'required|array'];
        foreach (ApplicationChecklist::items() as $key => $item) {
            $rules['checklist.'.$key.'.status'] = $item['mandatory'] ? 'required|in:pending,verified' : 'required|in:pending,verified,not_applicable';
            $rules['checklist.'.$key.'.remark'] = 'nullable|string|max:1000';
        }
        $d = $r->validate($rules);
        $items = [];
        foreach (ApplicationChecklist::items() as $key => $item) {
            $entry = $d['checklist'][$key];
            if ($entry['status'] === 'not_applicable' && blank($entry['remark'] ?? null)) {
                throw ValidationException::withMessages(['checklist.'.$key.'.remark' => 'Record why this item is not applicable.']);
            }$items[$key] = ['status' => $entry['status'], 'remark' => $entry['remark'] ?? null, 'checked_by' => $r->user()->id, 'checked_at' => now()->toISOString()];
        }
        DB::transaction(function () use ($application, $items, $r) {
            $a = Application::lockForUpdate()->findOrFail($application->id);
            $a->update(['application_checklist' => $items]);
            $a->suspendHandoff();
            AuditLog::log($r->user()->id, 'Application checklist reviewed', 'Application #'.$a->id);
        });

        return back()->with('success', 'Checklist saved. A changed checklist requires a fresh consultant handoff.');
    }

    public function assign(Request $r, Application $application)
    {
        abort_unless($r->user()->canAssignExemptionCases(), 403);
        $d = $r->validate(['assigned_pic_id' => ['required', Rule::exists('users', 'id')->whereNull('deleted_at')->where('role_id', 2)], 'confirmed' => 'accepted']);
        DB::transaction(function () use ($r, $application, $d) {
            $a = Application::lockForUpdate()->findOrFail($application->id);
            abort_if($a->status === 'enrolled' && ! $a->amendmentAllowed(), 422);
            abort_unless($a->student_type === 'Credit Transfer', 422);
            if ($missing = $a->handoffRequirements()) {
                throw ValidationException::withMessages(['assigned_pic_id' => 'Complete before assignment: '.implode('; ', $missing)]);
            }
            $a->update(['assigned_pic_id' => $d['assigned_pic_id'], 'assigned_by' => $r->user()->id, 'assigned_at' => now(), 'handoff_fingerprint' => $a->handoffFingerprint(), 'status' => $a->status === 'enrolled' ? 'enrolled' : 'review']);
            AuditLog::log($r->user()->id, 'Completed case assigned for exemption assessment', 'Application #'.$a->id.', reviewer #'.$d['assigned_pic_id']);
            SystemNotification::create(['user_id' => $d['assigned_pic_id'], 'actor_id' => $r->user()->id, 'title' => 'Completed case ready for exemption assessment', 'message' => 'A verified application and payment have been handed to you for academic assessment.', 'priority' => 'high', 'action_url' => route('exemptions.show', $a)]);
        });
        try {
            OutboundMail::assertDeliverable();
            Mail::raw('A completed and paid application has been assigned to you for exemption assessment. Review securely at '.route('exemptions.show', $application), fn ($m) => $m->to($application->fresh()->pic->email)->subject('Exemption assessment case assigned'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Handoff saved and a private notification sent. Email could not be delivered; check SMTP.');
        }

        return back()->with('success', 'Completed case assigned to the selected PD / Dean.');
    }

    public function upload(Request $r, Application $application)
    {
        $this->access($application);
        $u = $r->user();
        abort_unless($u->isAdmin() || $u->isOfficer() || $u->isAdmissionsAdmin() || $application->user_id === $u->id, 403);
        abort_if($application->status === 'enrolled' && ! $application->amendmentAllowed(), 422, 'Open an amendment request and obtain an independent review before changing an enrolled case.');
        $r->validate(['kind' => 'required|in:application_checklist,registration,payment,credit_transfer,transcript,syllabus,supporting']);
        $formats = match ($r->input('kind')) {
            'credit_transfer', 'supporting' => 'pdf,jpg,jpeg,png,docx,xlsx',
            'syllabus' => 'pdf,docx',
            default => 'pdf,jpg,jpeg,png',
        };
        $d = $r->validate(['kind' => 'required|string', 'document' => 'required|file|mimes:'.$formats.'|max:10240']);
        $path = $r->file('document')->store('application-documents', 'local');
        abort_unless($path, 503, 'Document storage failed. Try again or contact IT.');
        try {
            DB::transaction(function () use ($application, $r, $d, $path) {
                $case = Application::query()->lockForUpdate()->findOrFail($application->id);
                $this->access($case);
                abort_if($case->status === 'enrolled' && ! $case->amendmentAllowed(), 422, 'Open an amendment request and obtain an independent review before changing an enrolled case.');

                $case->documents()->where('kind', $d['kind'])->delete();
                $case->documents()->create([
                    'kind' => $d['kind'],
                    'path' => $path,
                    'original_name' => $r->file('document')->getClientOriginalName(),
                    'uploaded_by' => $r->user()->id,
                ]);

                $case->suspendHandoff();
                if ($d['kind'] === 'application_checklist') {
                    $case->update(['application_checklist' => null]);
                }
                if ($d['kind'] === 'payment') {
                    $case->update(['payment_reference' => null, 'payment_verified_by' => null, 'payment_verified_at' => null]);
                }
                AuditLog::log($r->user()->id, 'Application document uploaded', 'Application #'.$case->id.', '.$d['kind']);
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);

            throw $e;
        }

        return back()->with('success', 'Document uploaded. A new upload must be verified again. Previous copies are archived.');
    }

    public function document(ApplicationDocument $document)
    {
        $this->access($document->application);
        abort_if(auth()->user()->isDeanPD() && ! in_array($document->kind, ['credit_transfer', 'transcript', 'syllabus'], true), 403);

        return Storage::disk('local')->download($document->path, $document->original_name, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function preview(ApplicationDocument $document)
    {
        $this->access($document->application);
        abort_if(auth()->user()->isDeanPD() && ! in_array($document->kind, ['credit_transfer', 'transcript', 'syllabus'], true), 403);
        abort_unless(Storage::disk('local')->exists($document->path), 404);
        $mime = Storage::disk('local')->mimeType($document->path);
        abort_unless(in_array($mime, ['application/pdf', 'image/png', 'image/jpeg'], true), 422, 'Download the original file to view this format.');

        return response()->file(Storage::disk('local')->path($document->path), ['Content-Type' => $mime, 'Content-Disposition' => 'inline; filename="evidence.'.($mime === 'application/pdf' ? 'pdf' : ($mime === 'image/png' ? 'png' : 'jpg')).'"', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'X-Frame-Options' => 'SAMEORIGIN']);
    }

    public function verify(Request $r, ApplicationDocument $document)
    {
        $this->administration();
        abort_if($document->application->status === 'enrolled' && ! $document->application->amendmentAllowed(), 422);
        $document->update(['verified_by' => $r->user()->id, 'verified_at' => now()]);
        AuditLog::log($r->user()->id, 'Application document verified', 'Document #'.$document->id);

        return back()->with('success', 'Document marked verified after your review.');
    }

    public function payment(Request $r, Application $application)
    {
        $this->administration();
        abort_if($application->status === 'enrolled' && ! $application->amendmentAllowed(), 422, 'Open an amendment request and obtain an independent review before changing an enrolled case.');
        $r->merge(['payment_reference' => strtoupper(trim((string) $r->payment_reference))]);
        $d = $r->validate(['payment_reference' => ['required', 'string', 'min:4', 'max:100', Rule::unique('applications')->ignore($application->id)], 'confirmed' => 'accepted']);
        abort_unless($application->documents()->where('kind', 'payment')->whereNotNull('verified_at')->exists(), 422, 'Verify the payment evidence document first.');
        $application->suspendHandoff();
        $application->update(['payment_reference' => $d['payment_reference'], 'payment_verified_by' => $r->user()->id, 'payment_verified_at' => now()]);
        AuditLog::log($r->user()->id, 'Payment reference verified', 'Application #'.$application->id);

        return back()->with('success', 'Payment reference verified against the evidence you reviewed.');
    }

    public function proposal(Request $r, Application $application)
    {
        $this->academic();
        $this->access($application);
        abort_if($application->status === 'enrolled' && ! $application->amendmentAllowed(), 422, 'Open an amendment request and obtain an independent review before changing an enrolled case.');
        $d = $r->validate(['plan_revision_id' => 'required|integer']);
        $p = PlanRevision::with('plan')->where('status', 'published')->findOrFail($d['plan_revision_id']);
        abort_unless($p->plan && $p->plan->program_code === $application->program_code, 422, 'Select a published plan for the same programme.');
        $application->update($d + ['status' => 'review']);
        AuditLog::log($r->user()->id, 'Application proposal assigned', 'Application #'.$application->id.', revision #'.$p->id);

        return back()->with('success', 'Published proposal assigned.');
    }

    public function enroll(Request $r, Application $application)
    {
        $this->administration();
        DB::transaction(function () use ($r, $application) {
            $a = Application::with(['documents', 'proposal'])->lockForUpdate()->findOrFail($application->id);
            abort_if($a->status === 'enrolled', 422);
            abort_if(count($a->outstanding()), 422, 'Complete every outstanding requirement before enrollment.');
            $v = Validator::make(['email' => $a->email, 'student_id' => $a->student_id], ['email' => [Rule::unique('users', 'email')->ignore($a->user_id)], 'student_id' => [Rule::unique('users', 'student_id')->ignore($a->user_id)]]);
            $v->validate();
            $evidence = [];
            foreach (['registration', 'credit_transfer'] as $kind) {
                $doc = $a->documents->firstWhere('kind', $kind);
                if ($doc) {
                    $path = 'verified-applications/'.$a->id.'/'.$kind.'.'.pathinfo($doc->path, PATHINFO_EXTENSION);
                    abort_unless(Storage::disk('local')->put($path, Storage::disk('local')->get($doc->path)), 503, 'Unable to retain enrollment evidence.');
                    $evidence[$kind] = $path;
                }
            }
            $personal = $a->currentPersonalPlan();
            $studentData = ['name' => $a->name, 'email' => $a->email, 'student_id' => $a->student_id, 'password' => Hash::make(Str::random(64)), 'role_id' => 4, 'program_code' => $a->program_code, 'intake_semester' => $a->intake, 'intake_type' => 'Intake '.($personal?->proposal['track'] ?? $a->assessments()->latest('id')->value('intake_track') ?: 'pending'), 'student_type' => $a->student_type, 'study_plan_id' => $personal?->proposal['base_plan_id'] ?? $a->proposal->study_plan_id, 'assigned_pic_id' => $a->assigned_pic_id, 'payment_status' => 'paid', 'registration_file' => $evidence['registration'] ?? null, 'credit_transfer_file' => $evidence['credit_transfer'] ?? null, 'credit_transfer_status' => $a->student_type === 'Credit Transfer' ? 'pending' : null, 'registration_notes' => 'Verified application '.$a->reference];
            if ($a->user_id) {
                $student = User::where('role_id', 4)->lockForUpdate()->findOrFail($a->user_id);
                abort_unless($student->program_code === $a->program_code, 422, 'Review the receiving programme before completing this case.');
                unset($studentData['password']);
                $student->update($studentData);
            } else {
                $student = User::create($studentData);
            }

            $a->update(['user_id' => $student->id, 'status' => 'enrolled']);
            foreach (CreditAward::where('application_id', $a->id)->where('status', 'approved')->get() as $award) {
                app(Awards::class)->post($award, $student->id);
            }
            if (CreditAward::where('application_id', $a->id)->where('status', 'approved')->exists()) {
                $student->update(['credit_transfer_status' => 'approved']);
            }
            AuditLog::log($r->user()->id, 'Verified application enrolled', 'Application #'.$a->id.', student #'.$student->id);
            SystemNotification::create(['user_id' => $student->id, 'title' => 'Enrollment complete', 'message' => 'Your verified application is enrolled. Review your progress and outstanding requirements.', 'action_url' => route('applications.index')]);
        });

        return back()->with('success', 'Student enrolled. The student can use Forgot password to establish their password through the configured email service.');
    }

    public function tasks(Request $r)
    {
        $u = $r->user();
        abort_unless($u->isLecturer() || $u->isStudent(), 403);
        $tasks = FollowUpTask::with(['student', 'lecturer'])->when($u->isStudent(), fn ($q) => $q->where('student_id', $u->id)->where('student_visible', true), fn ($q) => $q->where('lecturer_id', $u->id))->orderByRaw('completed_at IS NOT NULL')->orderBy('due_date')->paginate(20);
        $advisees = $u->isLecturer() ? User::where('role_id', 4)->where('assigned_pic_id', $u->id)->orderBy('name')->get() : collect();

        return view('workflows.tasks', compact('u', 'tasks', 'advisees'));
    }

    public function taskStore(Request $r)
    {
        abort_unless($r->user()->isLecturer(), 403);
        $d = $r->validate(['student_id' => 'required|integer', 'title' => 'required|string|max:160', 'details' => 'nullable|string|max:2000', 'due_date' => 'required|date|after_or_equal:today', 'student_visible' => 'nullable|boolean']);
        $s = User::where('role_id', 4)->where('assigned_pic_id', $r->user()->id)->findOrFail($d['student_id']);
        $t = FollowUpTask::create($d + ['lecturer_id' => $r->user()->id]);
        AuditLog::log($r->user()->id, 'Follow-up task created', 'Task #'.$t->id);
        if ($t->student_visible) {
            SystemNotification::create(['user_id' => $s->id, 'title' => 'New follow-up task', 'message' => $t->title, 'priority' => 'high', 'action_url' => route('tasks.index')]);
        }

        return back()->with('success', 'Follow-up task created.');
    }

    public function taskComplete(Request $r, FollowUpTask $task)
    {
        abort_unless($r->user()->isLecturer() && $task->lecturer_id === $r->user()->id, 404);
        $task->update(['completed_at' => now()]);
        AuditLog::log($r->user()->id, 'Follow-up task completed', 'Task #'.$task->id);

        return back()->with('success', 'Task completed.');
    }
}
