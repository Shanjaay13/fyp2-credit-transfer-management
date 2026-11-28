<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\AuditLog;
use App\Models\IntakeCohort;
use App\Models\Program;
use App\Models\User;
use App\Services\AcademicScope;
use App\Services\IntakeRotation;
use App\Services\OutboundMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class IntakeCaseController extends Controller
{
    public const CATEGORIES = ['Credit Transfer' => 'Credit Transfer', 'Normal' => 'Normal', 'Exchange' => 'Exchange Student', 'International' => 'International'];
    public const EVIDENCE_KINDS = ['application_checklist', 'registration', 'credit_transfer', 'transcript', 'syllabus', 'supporting'];
    private const EVIDENCE_MIMES = [
        'application_checklist' => 'pdf',
        'registration' => 'pdf',
        'credit_transfer' => 'pdf,png,jpg,jpeg,docx,xlsx,csv',
        'transcript' => 'pdf,png,jpg,jpeg',
        'syllabus' => 'pdf,docx',
        'supporting' => 'pdf,png,jpg,jpeg,docx,xlsx,csv',
    ];

    public function index(Request $request)
    {
        abort_unless($request->user()->isOfficer(), 403);
        $search = $request->validate(['q' => 'nullable|string|max:120'])['q'] ?? '';
        $cases = Application::with(['pic', 'student'])
            ->where(fn ($q) => $q->whereNull('user_id')->orWhereHas('student'))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->whereLike('name', "%{$search}%")
                ->orWhereLike('student_id', "%{$search}%")->orWhereLike('reference', "%{$search}%")))
            ->orderByDesc('id')->paginate(20)->withQueryString();

        return view('roles.cases', compact('cases'));
    }

    public function create(Request $request)
    {
        AcademicScope::officer($request->user(), 'entry');

        return view('roles.case-form', ['programmes' => Program::where('is_active', true)->orderBy('name')->get(),
            'intakes' => IntakeCohort::where('is_active', true)->latest('year')->get()]);
    }

    public function intakeGroups(Request $request, IntakeRotation $rotation)
    {
        AcademicScope::officer($request->user(), 'entry');
        $data = $request->validate([
            'programme' => ['required', Rule::exists('programs', 'code')->whereNull('deleted_at')->where('is_active', true)],
            'cohort' => ['required', Rule::exists('intake_cohorts', 'code')->whereNull('deleted_at')->where('is_active', true)],
        ]);
        $choices = $rotation->choices($data['programme'], $data['cohort']);

        return response()->json([
            'automatic' => count($choices) === 1 ? $choices[0] : ($choices ? null : $rotation->group($data['cohort'])),
            'choices' => $choices ?: ['A', 'B'],
        ]);
    }

    public function store(Request $request, IntakeRotation $rotation)
    {
        AcademicScope::officer($request->user(), 'entry');
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => 'required|string|max:255', 'email' => 'required|email|max:255', 'student_id' => 'nullable|string|max:100',
            'program_code' => ['required', Rule::exists('programs', 'code')->whereNull('deleted_at')->where('is_active', true)],
            'intake' => ['required', Rule::exists('intake_cohorts', 'code')->whereNull('deleted_at')->where('is_active', true)],
            'intake_group' => ['nullable', 'regex:/^[A-Z0-9_-]{1,20}$/'], 'student_type' => ['required', Rule::in(array_keys(self::CATEGORIES))],
            'source_institution' => 'nullable|string|max:255', 'source_qualification' => 'nullable|string|max:255',
            ...array_map(fn ($types) => 'nullable|file|mimes:'.$types.'|max:10240', self::EVIDENCE_MIMES),
        ]);
        $group = $this->intakeGroup($rotation, $data);
        $documents = array_intersect(self::EVIDENCE_KINDS, array_keys($data), array_keys($request->allFiles()));
        if ($documents) {
            AcademicScope::officer($request->user(), 'documents');
        }
        $paths = [];
        try {
            $case = DB::transaction(function () use ($data, $group, $request, $documents, &$paths) {
                if (DB::connection()->getDriverName() === 'pgsql') {
                    DB::select('select pg_advisory_xact_lock(117694621)');
                }
                $duplicate = fn ($query) => $query->whereRaw('lower(email) = ?', [$data['email']])
                    ->when(filled($data['student_id'] ?? null), fn ($q) => $q->orWhere('student_id', $data['student_id']));
                abort_if(User::withTrashed()->where($duplicate)->exists() || Application::withTrashed()->where($duplicate)->exists(), 422, 'A student or provisional case already has this email or student ID. Search existing and archived records.');
                $case = Application::create(collect($data)->except(['intake_group', ...self::EVIDENCE_KINDS])->all() + [
                    'reference' => (string) Str::uuid(), 'intake_type' => 'Intake '.$group,
                    'created_by' => $request->user()->id, 'status' => 'submitted',
                ]);
                foreach ($documents as $kind) {
                    $this->saveDocument($case, $request, $kind, $paths);
                }
                AuditLog::log($request->user()->id, 'Provisional student record created', 'Application #'.$case->id);
                return $case;
            });
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($paths);
            throw $error;
        }

        return redirect()->route('portal.cases.show', $case)->with('success', 'Provisional record saved.');
    }

    public function show(Request $request, Application $application)
    {
        $this->caseAccess($request, $application);
        $application->load(['documents', 'pic']);
        $pics = User::where('role_id', 2)->orderBy('name')->get()
            ->filter(fn (User $user) => $user->isPD() && AcademicScope::includes($user, $application->program_code));
        $history = DB::table('case_assignments')->join('users as pics', 'pics.id', '=', 'case_assignments.pic_id')
            ->join('users as officers', 'officers.id', '=', 'case_assignments.assigned_by')
            ->where('application_id', $application->id)->orderByDesc('case_assignments.id')
            ->get(['case_assignments.*', 'pics.name as pic', 'officers.name as officer']);
        $plans = $application->personalPlans()->where(fn ($q) => $q->where('status', 'approved')->orWhereNotNull('published_at'))->latest('version')->get();
        $hasDraft = $application->personalPlans()->where('status', 'draft')->exists();
        $registrationPlan = null;
        $registrationBlocker = null;
        if (! $application->registered_at && $application->status !== 'enrolled' && $application->student_type === 'Credit Transfer') {
            $handoffCurrent = $application->handoffIsCurrent() && $pics->contains('id', $application->assigned_pic_id);
            $assessment = $handoffCurrent ? $application->reviewedAssessment() : null;
            $registrationPlan = $assessment ? $application->currentPersonalPlan() : null;
            $registrationBlocker = match (true) {
                ! preg_match('/^Intake [A-Z0-9_-]{1,20}$/', $application->intake_type) => 'Set an intake group under Edit provisional details before continuing.',
                $registrationPlan !== null => null,
                $application->planReviewNotes()->whereNull('resolved_at')->exists() => 'The Programme Director must address the Dean’s open review notes before activation.',
                ! $application->documents->contains('kind', 'credit_transfer') => 'Upload the credit transfer form in the Document checklist.',
                $pics->isEmpty() => 'Ask the System Administrator to assign a Programme Director to this programme.',
                ! $handoffCurrent => 'Assign the case to a Programme Director using the assignment section above.',
                ! $assessment => 'The assigned Programme Director must finish and save the exemption assessment as reviewed.',
                ! $assessment->exemptions_approved_at => 'The Programme Director must approve the exemptions for planning.',
                $hasDraft => 'A draft exists. Ask academic staff to select Review for registration in Personalised planning.',
                $plans->isNotEmpty() => 'The previous plan is out of date. Academic staff must generate and review a current version.',
                default => 'Academic staff must generate a personalised plan from the module offering calendar and select Review for registration.',
            };
        }

        return view('roles.case', compact('application', 'pics', 'history', 'plans', 'hasDraft', 'registrationPlan', 'registrationBlocker') + ['programmes' => Program::where('is_active', true)->orderBy('name')->get(), 'intakes' => IntakeCohort::where('is_active', true)->latest('year')->get()]);
    }

    public function update(Request $request, Application $application, IntakeRotation $rotation)
    {
        $this->caseAccess($request, $application);
        AcademicScope::officer($request->user(), 'entry');
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate(['name' => 'required|string|max:255', 'email' => 'required|email|max:255',
            'student_id' => 'nullable|string|max:100', 'intake_group' => ['nullable', 'regex:/^[A-Z0-9_-]{1,20}$/'],
            'program_code' => ['required', Rule::exists('programs', 'code')->whereNull('deleted_at')->where('is_active', true)],
            'intake' => ['required', Rule::exists('intake_cohorts', 'code')->whereNull('deleted_at')->where('is_active', true)],
            'student_type' => ['required', Rule::in(array_keys(self::CATEGORIES))]]);
        DB::transaction(function () use ($request, $data, $application, $rotation) {
            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::select('select pg_advisory_xact_lock(117694621)');
            }
            $case = Application::lockForUpdate()->findOrFail($application->id);
            abort_if($case->registered_at || $case->status === 'enrolled', 422, 'An administrator edits active student records.');
            $other = fn ($q) => $q->whereRaw('lower(email) = ?', [$data['email']])
                ->when(filled($data['student_id'] ?? null), fn ($q) => $q->orWhere('student_id', $data['student_id']));
            abort_if(User::withTrashed()->when($case->user_id, fn ($q, $id) => $q->whereKeyNot($id))->where($other)->exists()
                || Application::withTrashed()->whereKeyNot($case->id)->where($other)->exists(), 422, 'Another record already uses this email or ID.');
            $sameCohort = $case->intake === $data['intake'] && $case->program_code === $data['program_code'];
            $group = $sameCohort && empty($data['intake_group']) && preg_match('/^Intake ([A-Z0-9_-]{1,20})$/', $case->intake_type, $existing)
                ? $existing[1] : $this->intakeGroup($rotation, $data, $sameCohort);
            unset($data['intake_group']);
            $case->fill($data + ['intake_type' => 'Intake '.$group]);
            $fields = array_keys($case->getDirty());
            if (! $fields) {
                return;
            }
            $changes = AuditLog::changes($case->getOriginal(), $case->only(['program_code', 'intake', 'intake_type', 'student_type']));
            $case->save();
            if (array_intersect($fields, ['program_code', 'intake', 'intake_type', 'student_type'])) {
                $case->suspendHandoff();
            }
            AuditLog::log($request->user()->id, 'Provisional student record updated', 'Application #'.$case->id.'. Changed: '.implode(', ', $fields), changes: $changes);
        });

        return redirect()->route('portal.cases.show', $application)
            ->withFragment('edit-provisional-details')
            ->with('case_details_saved', $application->id);
    }

    public function upload(Request $request, Application $application)
    {
        $this->caseAccess($request, $application);
        AcademicScope::officer($request->user(), 'documents');
        $data = $request->validate(['kind' => ['required', Rule::in(self::EVIDENCE_KINDS)]]);
        $request->validate(['document' => 'required|file|mimes:'.self::EVIDENCE_MIMES[$data['kind']].'|max:10240']);
        $paths = [];
        try {
            DB::transaction(function () use ($request, $application, $data, &$paths) {
                $case = Application::lockForUpdate()->findOrFail($application->id);
                if (($case->registered_at || $case->status === 'enrolled') && ! $case->amendmentAllowed()) {
                    throw ValidationException::withMessages(['document' => 'Approve an amendment before changing an enrolled student’s evidence.']);
                }
                $case->documents()->where('kind', $data['kind'])->delete();
                $this->saveDocument($case, $request, $data['kind'], $paths, 'document');
                $case->suspendHandoff();
            });
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($paths);
            throw $error;
        }

        return back()->with('success', 'Document saved. Previous files remain in the upload history.');
    }

    public function assign(Request $request, Application $application)
    {
        $this->caseAccess($request, $application);
        AcademicScope::officer($request->user(), 'assign');
        $data = $request->validate(['pic_id' => 'required|integer']);
        $assignment = DB::transaction(function () use ($application, $data, $request) {
            $case = Application::lockForUpdate()->findOrFail($application->id);
            if (($case->registered_at || $case->status === 'enrolled') && ! $case->amendmentAllowed()) {
                throw ValidationException::withMessages(['pic_id' => 'Approve an amendment before reassigning an enrolled case.']);
            }
            $pic = User::lockForUpdate()->findOrFail($data['pic_id']);
            abort_unless($pic->isPD() && AcademicScope::includes($pic, $case->program_code), 422, 'Select a PD assigned to this programme.');
            abort_unless($case->student_type === 'Credit Transfer' && $case->documents()->where('kind', 'credit_transfer')->exists(), 422, 'Upload the credit transfer form before assigning the case.');
            $oldPic = $case->assigned_pic_id;
            $log = DB::table('case_assignments')->insertGetId(['application_id' => $case->id, 'pic_id' => $pic->id,
                'assigned_by' => $request->user()->id, 'email_status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
            $case->assigned_pic_id = $pic->id;
            $case->update(['assigned_by' => $request->user()->id, 'assigned_at' => now(),
                'handoff_fingerprint' => $case->handoffFingerprint(), 'status' => $case->registered_at ? 'enrolled' : 'review']);
            AuditLog::log($request->user()->id, $oldPic ? 'Credit transfer case reassigned' : 'Credit transfer case assigned',
                'Application #'.$case->id.', previous PIC '.($oldPic ?? 'none').', new PIC '.$pic->id,
                changes: AuditLog::changes(['reviewer_account_id' => $oldPic], ['reviewer_account_id' => $pic->id]));
            return $log;
        });

        return $this->sendAssignment($application->fresh(), $assignment);
    }

    public function retry(Request $request, Application $application)
    {
        $this->caseAccess($request, $application);
        AcademicScope::officer($request->user(), 'assign');
        $assignment = DB::table('case_assignments')->where('application_id', $application->id)->latest('id')->first();
        abort_unless($assignment && in_array($assignment->email_status, ['failed', 'pending']) && $assignment->pic_id === $application->assigned_pic_id && $application->handoffIsCurrent(), 422);
        return $this->sendAssignment($application, $assignment->id);
    }

    private function sendAssignment(Application $case, int $assignment)
    {
        $pic = $case->pic;
        $attempt = DB::table('case_assignments')->where('id', $assignment)->whereIn('email_status', ['failed', 'pending']);
        abort_unless($attempt->update(['email_status' => 'sending', 'email_attempted_at' => now(), 'updated_at' => now()]) === 1, 422);
        try {
            OutboundMail::assertDeliverable();
            abort_unless($pic?->isPD() && AcademicScope::includes($pic, $case->program_code), 422);
            $message = "Case: {$case->reference}\nStudent: {$case->name}\nProgramme: {$case->program_code}\nSign in to review: ".route('exemptions.show', $case);
            Mail::raw($message, fn ($mail) => $mail->to($pic->email)->subject('Credit transfer case assignment'));
            $status = 'sent';
        } catch (\Throwable) {
            $status = 'failed';
        }
        DB::transaction(function () use ($assignment, $case, $status) {
            DB::table('case_assignments')->where('id', $assignment)->update(['email_status' => $status, 'updated_at' => now()]);
            AuditLog::log(auth()->id(), 'Assignment email '.$status, 'Application #'.$case->id.', assignment #'.$assignment);
        });

        return back()->with($status === 'sent' ? 'success' : 'error', $status === 'sent' ? 'Assignment email sent.' : 'Assignment saved. Email failed and can be retried.');
    }

    public function activate(Request $request, Application $application, IntakeRotation $rotation)
    {
        $this->caseAccess($request, $application);
        AcademicScope::officer($request->user(), 'activate');
        $transfer = $application->student_type === 'Credit Transfer';
        $data = $request->validate([
            'student_id' => 'required|string|max:100', 'payment_reference' => 'required|string|max:100',
            'registered' => 'required|accepted', 'paid' => 'required|accepted',
            'plan_id' => $transfer ? 'required|integer' : 'nullable',
            'registration_plan' => $transfer ? 'required|file|mimes:pdf,xlsx|max:10240' : 'nullable',
        ]);
        $paths = [];
        try {
            DB::transaction(function () use ($request, $application, $rotation, $transfer, $data, &$paths) {
                if (DB::connection()->getDriverName() === 'pgsql') {
                    DB::select('select pg_advisory_xact_lock(117694621)');
                }
                $case = Application::lockForUpdate()->findOrFail($application->id);
                abort_if($case->registered_at || $case->status === 'enrolled', 422, 'This student is already activated.');
                abort_unless(preg_match('/^Intake ([A-Z0-9_-]{1,20})$/', $case->intake_type, $match), 422, 'Set the admission intake group first.');
                $group = $match[1];
                $default = $rotation->template($case->program_code, $case->intake, $group);
                $plan = null;
                $document = null;
                abort_unless($transfer === ($case->student_type === 'Credit Transfer'), 422, 'The case category changed. Reopen the case before activating the student.');
                if ($transfer) {
                    $reviewer = $case->pic;
                    abort_unless($reviewer?->isPD() && AcademicScope::includes($reviewer, $case->program_code) && $case->assessmentIsReviewed(),
                        422, 'The assigned PD must complete the transfer assessment.');
                    $plan = $case->currentPersonalPlan();
                    abort_unless($plan && $plan->id === (int) $data['plan_id'], 422, 'A current reviewed plan is required. Reopen the case to check the available version.');
                    $document = $this->saveDocument($case, $request, 'registration_plan', $paths);
                }
                abort_if(Application::withTrashed()->whereKeyNot($case->id)->where('student_id', $data['student_id'])->exists(), 422, 'This student ID is already on another case.');
                $default ??= $case->student?->studyPlan ?? ($plan ? \App\Models\StudyPlan::find($plan->proposal['base_plan_id']) : null);
                abort_unless($default, 422, 'Publish an intake template for this student before registration.');
                $idRule = Rule::unique('users', 'student_id')->ignore($case->user_id);
                validator($data, ['student_id' => [$idRule], 'payment_reference' => [Rule::unique('applications', 'payment_reference')->ignore($case->id)]])->validate();
                validator(['email' => $case->email], ['email' => [Rule::unique('users', 'email')->ignore($case->user_id)]])->validate();
                $student = $case->user_id ? User::where('role_id', 4)->lockForUpdate()->findOrFail($case->user_id) : new User;
                $student->fill(['name' => $case->name, 'email' => $case->email, 'student_id' => $data['student_id'],
                    'program_code' => $case->program_code, 'intake_semester' => $case->intake, 'intake_type' => $case->intake_type,
                    'role_id' => 4, 'student_type' => $case->student_type, 'payment_status' => 'paid',
                    'study_plan_id' => $default->id, 'assigned_pic_id' => $case->assigned_pic_id]);
                if (! $student->exists) {
                    $student->password = Hash::make(Str::random(64));
                }
                $student->save();
                $case->update(['student_id' => $student->student_id, 'user_id' => $student->id, 'status' => 'enrolled',
                    'registered_at' => now(), 'payment_verified_at' => now(), 'payment_verified_by' => $request->user()->id,
                    'payment_reference' => $data['payment_reference'], 'registration_plan_id' => $plan?->id,
                    'registration_document_id' => $document?->id]);
                AuditLog::log($request->user()->id, 'Student registration and payment confirmed',
                    'Application #'.$case->id.', student #'.$student->id.($plan ? ', study plan version '.$plan->version : ''));
            });
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($paths);
            throw $error;
        }

        return back()->with('success', 'Student activated from the provisional case.');
    }

    public function document(Request $request, ApplicationDocument $document)
    {
        $case = Application::findOrFail($document->application_id);
        $officer = $request->user()->isOfficer();
        if ($officer) {
            AcademicScope::officer($request->user(), 'documents');
            $this->caseAccess($request, $case);
        } else {
            $actor = $request->user();
            abort_unless(! $document->trashed() && $actor->isDeanPD() && AcademicScope::includes($actor, $case->program_code)
                && ($actor->isDean() || $case->assigned_pic_id === $actor->id) && $case->handoffIsCurrent()
                && (! $case->user_id || $case->student()->exists())
                && in_array($document->kind, ['credit_transfer', 'transcript', 'syllabus', 'supporting'], true), 404);
        }
        $disk = Storage::disk('local');
        abort_unless($disk->fileExists($document->path), 404);
        $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];
        $preview = $request->routeIs('applications.preview');
        if ($preview) {
            $mime = $disk->mimeType($document->path);
            abort_unless(in_array($mime, ['application/pdf', 'image/png', 'image/jpeg'], true), 422);
            $headers['Content-Type'] = $mime;
        }
        AuditLog::log($request->user()->id, $preview ? 'Restricted document previewed' : 'Restricted document downloaded',
            'Application #'.$case->id.', document #'.$document->id);
        return $preview ? response()->file($disk->path($document->path), $headers)
            : $disk->download($document->path, \App\Support\StudentDownload::filename($case->name, $document->original_name), $headers);
    }

    public function verifyDocument(Request $request, Application $application, ApplicationDocument $document)
    {
        $this->caseAccess($request, $application);
        AcademicScope::officer($request->user(), 'documents');
        DB::transaction(function () use ($request, $application, $document) {
            $case = Application::lockForUpdate()->findOrFail($application->id);
            $current = $case->documents()->lockForUpdate()->findOrFail($document->id);
            abort_unless(in_array($current->kind, self::EVIDENCE_KINDS, true) && Storage::disk('local')->fileExists($current->path), 404);
            if ($current->verified_at === null) {
                $current->update(['verified_at' => now(), 'verified_by' => $request->user()->id]);
                AuditLog::log($request->user()->id, 'Application document verified', 'Application #'.$case->id.', document #'.$current->id);
            }
        });

        return redirect()->route('portal.cases.show', $application)->withFragment('case-documents')->with('success', 'Document verified.');
    }

    private function caseAccess(Request $request, Application $case): void
    {
        abort_unless($request->user()->isOfficer(), 403);
        abort_if($case->user_id && ! $case->student()->exists(), 404);
    }

    private function intakeGroup(IntakeRotation $rotation, array $data, bool $existing = false): string
    {
        $choices = $rotation->choices($data['program_code'], $data['intake']);
        $manual = $data['intake_group'] ?? null;
        if (count($choices) === 1) {
            return $choices[0];
        }
        if ($choices) {
            abort_unless(in_array($manual, $choices, true), 422, 'Choose a published intake group for this programme and cohort: '.implode(', ', $choices).'.');

            return $manual;
        }
        $group = ($existing ? $manual : null) ?? $rotation->group($data['intake']) ?? $manual;
        abort_unless(in_array($group, ['A', 'B'], true), 422, 'Choose A or B, or publish a programme calendar for this admission cohort.');

        return $group;
    }

    private function saveDocument(Application $case, Request $request, string $kind, array &$paths, ?string $field = null): ApplicationDocument
    {
        $file = $request->file($field ?? $kind);
        $path = $file->store('application-documents', 'local');
        abort_unless($path, 503, 'The document could not be saved.');
        $paths[] = $path;
        $document = $case->documents()->create(['kind' => $kind, 'path' => $path, 'original_name' => $file->getClientOriginalName(), 'uploaded_by' => $request->user()->id]);
        AuditLog::log($request->user()->id, 'Case document uploaded', 'Application #'.$case->id.', document #'.$document->id);
        return $document;
    }
}
