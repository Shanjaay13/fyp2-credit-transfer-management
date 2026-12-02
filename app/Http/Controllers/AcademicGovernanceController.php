<?php

namespace App\Http\Controllers;

use App\Models\AcademicRecord;
use App\Models\AcademicRequest;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\CreditAward;
use App\Models\CreditImportDraft;
use App\Models\CreditPolicy;
use App\Models\CreditPrecedent;
use App\Models\ExemptionAssessment;
use App\Models\Program;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\Academic\Awards;
use App\Services\Academic\Eligibility;
use App\Services\TabularFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AcademicGovernanceController extends Controller
{
    private function owner(): void
    {
        abort_unless(auth()->user()->isAdmin() || auth()->user()->isDean(), 403);
    }

    public function index()
    {
        $u = auth()->user();
        $owner = $u->isAdmin() || $u->isDean();
        abort_unless($owner || $u->isPD() || $u->canManageApplications() || $u->isStudent(), 403);
        $cases = Application::with('pic')->when(! $owner, fn ($q) => $u->isStudent() ? $q->where('user_id', $u->id) : ($u->isPD() ? $q->where('assigned_pic_id', $u->id) : $q))->latest('id')->paginate(12);
        $policies = $owner ? CreditPolicy::latest('id')->get() : collect();
        $programs = $owner ? Program::where('is_active', true)->get() : collect();
        $reviewers = User::where(fn ($q) => $q->where('role_id', 1)->orWhere(fn ($d) => $d->where('role_id', 2)->where('staff_position', 'dean')))->where('id', '!=', $u->id)->orderBy('name')->get();
        $unverifiedCredits = $owner ? AcademicRecord::withoutGlobalScope('verified_source')->where('source_system', 'credit_transfer')->whereNull('credit_award_id')->with(['student', 'module'])->latest('id')->limit(50)->get() : collect();
        $requests = AcademicRequest::when(! $u->isAdmin(), fn ($q) => $q->where(fn ($p) => $p->where('created_by', $u->id)->orWhere('reviewer_id', $u->id)))->latest('id')->get();
        $imports = CreditImportDraft::when(! $owner, fn ($q) => $q->where('created_by', $u->id))->latest('id')->limit(10)->get();

        return view('workflows.academic-governance', compact('u', 'owner', 'cases', 'policies', 'programs', 'requests', 'imports', 'reviewers', 'unverifiedCredits'));
    }

    public function policy(Request $r)
    {
        $this->owner();
        $d = $r->validate(['program_code' => 'required|exists:programs,code', 'cohort' => 'nullable|string|max:100', 'authority_reference' => 'required|string|max:255', 'maximum_percent' => 'required|numeric|min:0|max:100', 'residency_credits' => 'required|integer|min:0|max:1000', 'passing_grades' => 'required|string|max:300', 'conversion_factor' => 'required|numeric|min:0.01|max:100', 'maximum_age_years' => 'nullable|integer|min:1|max:50', 'excluded_modules' => 'nullable|string|max:2000', 'transfer_types' => 'required|array|min:1', 'transfer_types.*' => 'in:vertical,horizontal', 'confirmed' => 'required|accepted', 'award_authorities' => 'required|array|min:1', 'award_authorities.*' => 'in:admin,dean']);
        $split = fn ($v) => array_values(array_unique(array_filter(array_map(fn ($x) => strtoupper(trim($x)), explode(',', $v ?? '')))));
        $grades = $split($d['passing_grades']);
        abort_if(array_intersect($grades, ['F', 'FAIL', 'FAILED', 'D', 'E', 'U', 'UNSATISFACTORY']), 422, 'A failing grade cannot be authorised as passing.');
        DB::transaction(function () use ($r, $d, $split, $grades) {
            Program::where('code', $d['program_code'])->lockForUpdate()->firstOrFail();
            CreditPolicy::create(['program_code' => $d['program_code'], 'cohort' => $d['cohort'] ?? null, 'version' => (CreditPolicy::where('program_code', $d['program_code'])->where('cohort', $d['cohort'] ?? null)->max('version') ?? 0) + 1, 'authority_reference' => $d['authority_reference'], 'rules' => ['award_authorities' => $d['award_authorities'], 'maximum_percent' => (float) $d['maximum_percent'], 'residency_credits' => (int) $d['residency_credits'], 'passing_grades' => $grades, 'conversion_factor' => (float) $d['conversion_factor'], 'maximum_age_years' => $d['maximum_age_years'] ?? null, 'excluded_modules' => $split($d['excluded_modules'] ?? ''), 'transfer_types' => $d['transfer_types']], 'approved_by' => $r->user()->id]);
            AuditLog::log($r->user()->id, 'Credit policy version approved', $d['program_code']);
        });

        return back()->with('success', 'Policy version retained. Existing decisions keep their recorded policy.');
    }

    public function award(Request $r, Application $application)
    {
        $this->owner();
        $d = $r->validate(['note' => 'required|string|max:4000', 'confirmed' => 'required|accepted']);
        $a = app(Awards::class)->approve($application, $r->user()->id, $d['note']);

        return back()->with('success', 'Formal award #'.$a->id.' recorded. Posting preserves original PLO results.');
    }

    public function stage(Request $r, string $field = 'file')
    {
        abort_unless(auth()->user()->isAdmin() || auth()->user()->isDean() || auth()->user()->isConsultant(), 403);
        $r->validate([$field => 'required|file|mimes:csv,txt,xlsx|max:5120']);
        $f = $r->file($field);
        $h = TabularFile::openCsv($f->getRealPath());
        $rows = [];
        while (($row = fgetcsv($h, 0, ',', '"', '')) !== false) {
            if (count($rows) >= 10000) {
                Eligibility::fail('Split imports into at most 10,000 rows.');
            }$rows[] = $row;
        }fclose($h);
        $path = $f->store('credit-import-drafts', 'local');
        abort_unless($path, 503, 'File storage is unavailable.');
        CreditImportDraft::create(['created_by' => $r->user()->id, 'original_name' => $f->getClientOriginalName(), 'path' => $path, 'rows' => $rows]);
        AuditLog::log($r->user()->id, 'Credit file staged for review', 'No academic results or student overrides changed.');

        return redirect()->route('academic.index')->with('success', 'File staged as a private review draft. Open the verified case to assess and authorise any credits.');
    }

    public function request(Request $r, Application $application)
    {
        $u = $r->user();
        abort_unless($u->isAdmin() || $u->isDean() || $u->canManageApplications() || $application->user_id === $u->id || ($u->isDeanPD() && $application->assigned_pic_id === $u->id), 404);
        $d = $r->validate(['reviewer_id' => 'required|integer|exists:users,id', 'kind' => 'required|in:appeal,amendment,revocation', 'reason' => 'required|string|max:4000', 'evidence' => 'nullable|file|mimes:pdf,jpg,jpeg,png,xlsx,docx|max:10240']);
        $reviewer = User::findOrFail($d['reviewer_id']);
        abort_unless(($reviewer->isAdmin() || $reviewer->isDean()) && $reviewer->id !== $u->id, 422, 'Choose another authorised reviewer.');
        $request = AcademicRequest::create(['reviewer_id' => $reviewer->id, 'application_id' => $application->id, 'created_by' => $u->id, 'kind' => $d['kind'], 'baseline_version' => (int) ($application->assessments()->where('status', 'reviewed')->max('version') ?? 0), 'reason' => $d['reason'], 'evidence_path' => $r->hasFile('evidence') ? $r->file('evidence')->store('academic-requests', 'local') : null]);
        SystemNotification::create(['user_id' => $reviewer->id, 'actor_id' => $u->id, 'priority' => 'high', 'title' => 'Academic review request assigned', 'message' => 'An academic review request needs your independent decision.', 'action_url' => route('academic.index')]);
        AuditLog::log($u->id, 'Academic request opened', 'Application #'.$application->id);

        return back()->with('success', 'Request recorded for an independent authorised review. Original decisions remain retained.');
    }

    public function evidence(AcademicRequest $academicRequest)
    {
        $u = auth()->user();
        abort_unless($u->isAdmin() || $academicRequest->reviewer_id === $u->id || $academicRequest->created_by === $u->id, 404);
        abort_unless($academicRequest->evidence_path, 404);

        return Storage::disk('local')->download($academicRequest->evidence_path, basename($academicRequest->evidence_path), ['Cache-Control' => 'private, no-store']);
    }

    public function resolve(Request $r, AcademicRequest $academicRequest)
    {
        $this->owner();
        abort_unless($r->user()->isAdmin() || $academicRequest->reviewer_id === $r->user()->id, 404);
        abort_if($academicRequest->created_by === $r->user()->id, 403, 'A different authorised reviewer must decide this request.');
        $d = $r->validate(['outcome' => 'required|string|max:4000', 'decision' => 'required|in:accepted,rejected', 'confirmed' => 'required|accepted']);
        DB::transaction(function () use ($r, $academicRequest, $d) {
            $q = AcademicRequest::lockForUpdate()->findOrFail($academicRequest->id);
            abort_unless($q->status === 'open', 422);
            if ($d['decision'] === 'accepted' && $q->kind === 'revocation') {
                foreach (CreditAward::where('application_id', $q->application_id)->where('status', 'approved')->get() as $award) {
                    app(Awards::class)->revoke($award, $r->user()->id, $d['outcome']);
                }
            }if ($d['decision'] === 'accepted' && in_array($q->kind, ['appeal', 'amendment'])) {
                Application::lockForUpdate()->findOrFail($q->application_id)->suspendHandoff();
            }
            $q->update(['status' => $d['decision'], 'resolved_by' => $r->user()->id, 'outcome' => $d['outcome']]);
            AuditLog::log($r->user()->id, 'Academic request resolved', 'Request #'.$q->id);
            SystemNotification::create(['user_id' => $q->created_by, 'priority' => 'high', 'title' => 'Academic request outcome', 'message' => 'Your '.$q->kind.' request was '.$d['decision'].'. Read the retained decision.', 'action_url' => route('academic.index')]);
        });

        return back()->with('success', 'Request outcome retained. Accepted appeals/amendments authorise a new evidence review; they never silently change grades.');
    }

    public function precedent(Request $r, ExemptionAssessment $assessment)
    {
        $this->owner();
        abort_unless(CreditAward::where('exemption_assessment_id', $assessment->id)->where('status', 'approved')->exists(), 422, 'A precedent must come from a formally approved award.');
        $d = $r->validate(['row_id' => 'required|integer', 'expires_on' => 'required|date|after:today', 'rationale' => 'required|string|max:2000']);
        $row = $assessment->rows()->where('decision', 'recommend')->findOrFail($d['row_id']);
        if ($row->additional_sources) {
            throw ValidationException::withMessages(['row_id' => 'A combined mapping needs all its source modules and cannot be saved as a single-module precedent.']);
        }
        CreditPrecedent::create(['program_code' => $assessment->application->program_code, 'institution' => $assessment->application->source_institution ?? '', 'source_title' => $row->source_title, 'module_id' => $row->module_id, 'expires_on' => $d['expires_on'], 'rationale' => $d['rationale'], 'assessment_id' => $assessment->id, 'study_plan_id' => $assessment->study_plan_id, 'approved_by' => $r->user()->id]);

        return back()->with('success','Scoped precedent retained for suggestions only; each later case still needs review.');
    }
}
