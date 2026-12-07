<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\AuditLog;
use App\Models\CreditAward;
use App\Models\CreditPrecedent;
use App\Models\ExemptionAssessment;
use App\Models\StudyPlan;
use App\Services\Academic\Eligibility;
use App\Services\ExemptionRevisionRemarks;
use App\Services\ExemptionTemplateReader;
use App\Services\ExemptionWorksheet;
use App\Services\IntakeRotation;
use App\Services\ModuleMappingSuggestions;
use App\Services\SyllabusEvidenceReader;
use App\Services\TranscriptReader;
use App\Services\TransferReviewQueue;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ExemptionAssessmentController extends Controller
{
    private function scope()
    {
        $u = auth()->user();
        abort_unless($u->isDeanPD(), 403);

        return Application::where('student_type', 'Credit Transfer')->whereNotNull('assigned_at')
            ->where('assigned_pic_id', $u->id)
            ->whereIn('program_code', \App\Services\AcademicScope::programmes($u)->select('code'))
            ->where(fn ($q) => $q->whereNull('user_id')->orWhereHas('student'));
    }

    private function application(Application $application): Application
    {
        $a = $this->scope()->findOrFail($application->id);
        abort_unless($a->handoffIsCurrent(), 404);

        return $a;
    }

    public function index(Request $request, TransferReviewQueue $queue)
    {
        $filters = $request->validate([
            'name' => 'nullable|string|max:120', 'programme' => 'nullable|string|max:50', 'level' => 'nullable|string|max:100',
            'intake' => 'nullable|string|max:50',
            'track' => 'nullable|string|max:50', 'action' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(TransferReviewQueue::ACTIONS))],
            'from' => 'nullable|date_format:Y-m-d', 'to' => ['nullable', 'date_format:Y-m-d', \Illuminate\Validation\Rule::when($request->filled('from'), 'after_or_equal:from')],
        ]);
        $catalogue = $this->scope();
        $choices = collect(['programme' => 'program_code', 'intake' => 'intake', 'track' => 'intake_type'])->map(fn ($column) =>
            (clone $catalogue)->select($column)->distinct()->orderBy($column)->pluck($column)->filter());
        $programmeScope = \App\Services\AcademicScope::programmes($request->user());
        $choices['level'] = (clone $programmeScope)->select('level')->distinct()->orderBy('level')->pluck('level')->filter();
        $all = $catalogue->withExists(['planReviewNotes as has_open_review_notes' => fn ($query) => $query->whereNull('resolved_at')])
            ->when($filters['name'] ?? null, fn ($q, $value) => $q->whereLike('name', '%'.$value.'%'))
            ->when($filters['programme'] ?? null, fn ($q, $value) => $q->where('program_code', $value))
            ->when($filters['level'] ?? null, fn ($q, $value) => $q->whereIn('program_code', (clone $programmeScope)->where('level', $value)->select('code')))
            ->when($filters['intake'] ?? null, fn ($q, $value) => $q->where('intake', $value))
            ->when($filters['track'] ?? null, fn ($q, $value) => $q->where('intake_type', $value))
            ->when($filters['from'] ?? null, fn ($q, $value) => $q->whereDate('created_at', '>=', $value))
            ->when($filters['to'] ?? null, fn ($q, $value) => $q->whereDate('created_at', '<=', $value))
            ->orderByDesc('has_open_review_notes')->latest('id')->get()->filter(fn ($a) => $a->handoffIsCurrent())->values();
        $actions = collect();
        if ($filters['action'] ?? null) {
            $actions = $all->mapWithKeys(fn ($case) => [$case->id => $queue->next($case, $request->user())]);
            $all = $all->filter(fn ($case) => $actions[$case->id]['key'] === $filters['action'])->values();
        }
        $page = LengthAwarePaginator::resolveCurrentPage();
        $items = $all->forPage($page, 12)->values();
        $applications = (new LengthAwarePaginator($items, $all->count(), 12, $page, ['path' => $request->url()]))->withQueryString();
        if ($actions->isEmpty()) {
            $actions = $items->mapWithKeys(fn ($case) => [$case->id => $queue->next($case, $request->user())]);
        }

        return view('roles.exemptions', compact('applications', 'actions', 'choices', 'filters'));
    }

    public function show(Application $application)
    {
        $application = $this->application($application)->load('documents');
        $assessments = $application->assessments()->with(['rows.module', 'plan', 'reviewer'])->latest('version')->latest('id')->get();
        $term = app(IntakeRotation::class)->cohortTerm($application->intake);
        $group = preg_match('/^Intake ([A-Z0-9_-]+)$/', $application->intake_type, $match) ? $match[1] : null;
        $programmeName = \App\Models\Program::where('code', $application->program_code)->value('name');
        $plans = StudyPlan::where('program_code', $application->program_code)->where('publication_status', 'published')->where('is_active', true)
            ->where(fn ($q) => $q->where('admission_intake', $application->intake)->orWhereNull('admission_intake'))
            ->with('modules.prerequisite')->latest('updated_at')->latest('id')->get()->filter(fn (StudyPlan $plan) =>
                $plan->intakeKey() && $plan->matchesAdmission($application->intake, $term)
                && (! $group || $plan->intakeKey() === $group))
            ->sortByDesc(fn (StudyPlan $plan) => $plan->admission_intake === $application->intake ? 2
                : (in_array($term, $plan->scheduledAdmissionTerms(), true) ? 1 : 0))
            ->unique(fn (StudyPlan $plan) => $plan->intakeKey())->values();

        $selected = request()->filled('version') ? $assessments->firstWhere('id', (int) request('version')) : $assessments->first(fn ($item) => $item->reviewer_id === $application->assigned_pic_id && $item->handoff_fingerprint === $application->handoff_fingerprint);
        abort_if(request()->filled('version') && ! $selected, 404);
        AuditLog::log(auth()->id(), 'Restricted transfer assessment opened', 'Application #'.$application->id);
        $worksheet = app(ExemptionWorksheet::class)->data($application, $selected);
        if (request()->boolean('embedded')) {
            return response()->view('workflows.exemption-window-document', $worksheet)->header('Cache-Control', 'private, no-store');
        }

        $policy = app(Eligibility::class)->policyFor($application);
        $revisions = app(ExemptionRevisionRemarks::class);
        $revisionRemarks = $assessments->mapWithKeys(fn ($assessment, $index) => [
            $assessment->id => $revisions->compare($assessment, $assessments->get($index + 1)),
        ]);
        return response()->view('workflows.exemption-form', compact('application', 'assessments', 'plans', 'worksheet', 'selected', 'policy', 'programmeName', 'group', 'revisionRemarks'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function export(Application $application, string $format)
    {
        $a = $this->application($application);
        abort_unless(in_array($format, ['xlsx', 'csv'], true), 404);
        AuditLog::log(auth()->id(), 'Restricted exemption worksheet exported', 'Application #'.$a->id);
        $query = $a->assessments()->with(['rows.module', 'plan.modules', 'reviewer']);
        $assessment = request()->filled('version') ? $query->findOrFail(request('version')) : $query->where('reviewer_id', $a->assigned_pic_id)->where('handoff_fingerprint', $a->handoff_fingerprint)->latest('id')->first();
        $service = app(ExemptionWorksheet::class);
        $data = $service->data($a, $assessment);
        $filename = \App\Support\StudentDownload::filename($a->name, 'Exemption Assessment'.($assessment ? ' - Version '.$assessment->version : '').'.'.$format);
        if ($format === 'xlsx') {
            return response($service->xlsx($data), 200, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Content-Disposition' => \App\Support\StudentDownload::disposition($filename), 'Cache-Control' => 'private, no-store']);
        }

        return response()->streamDownload(function () use ($a, $assessment) {
            $h = fopen('php://output', 'w');
            fputcsv($h, ['Applicant', 'Course', 'Intake', 'Version', 'Source code', 'Source title', 'Source credits', 'Original grade', 'Grade scale', 'Receiving module', 'Mapped grade', 'Recognition type', 'Recommended credits', 'Decision', 'Rationale', 'Case reference', 'Previous institution', 'Previous qualification', 'Study from', 'Study to', 'Prior study status', 'CGPA', 'Form reference', 'Assessment status', 'Additional prior modules']);
            $exportRows = $assessment?->rows ?? collect();
            if ($exportRows->isEmpty()) {
                $exportRows = collect([null]);
            }
            foreach ($exportRows as $row) {
                $cells = [$a->name, $a->program_code, $a->intake, $assessment?->version, $row?->source_code, $row?->source_title, $row?->source_credits, $row?->source_grade, $row?->source_scale, $row?->module?->module_code, $row?->mapped_grade, $row?->credit_kind, $row?->exempted_credits, $row?->decision, $row?->rationale, $a->reference, $a->source_institution, $a->source_qualification, $assessment?->study_from, $assessment?->study_to, $assessment?->prior_study_status, $assessment?->source_cgpa, $assessment?->form_reference, $assessment?->status ?? 'not started'];
                $cells[] = $row ? collect($row->additional_sources)->map(fn ($source) => implode(' · ', [
                    $source['source_code'], $source['source_title'], $source['source_grade'] ?? '',
                    $source['source_scale'] ?? '', $source['source_credits'] ?? '',
                ]))->implode("\n") : '';
                fputcsv($h, array_map(fn ($v) => preg_match('/^[=+@\-\t\r]/', (string) $v) ? "'".$v : $v, $cells));
            }fclose($h);
        }, $filename, ['Content-Type' => 'text/csv', 'Cache-Control' => 'private, no-store']);
    }

    private function plan(Application $application, int $id, ?string $track = null): StudyPlan
    {
        $plan = StudyPlan::with('modules')->where('program_code', $application->program_code)->where(fn ($q) => $q->where('admission_intake', $application->intake)->orWhereNull('admission_intake'))->findOrFail($id);
        $key = $plan->intakeKey();
        if ($plan->publication_status !== 'published' || ! $plan->is_active || ! $key
            || (preg_match('/^Intake ([A-Z0-9_-]+)$/', $application->intake_type, $match) && $key !== $match[1])) {
            throw ValidationException::withMessages(['study_plan_id' => 'Choose a published plan for the applicant’s assigned intake group.']);
        }
        abort_unless($plan->matchesAdmission($application->intake, app(IntakeRotation::class)->cohortTerm($application->intake)), 422,
            'Choose a receiving plan for the applicant’s admission cohort.');
        if ($track !== null && $track !== $key) {
            throw ValidationException::withMessages(['study_plan_id' => 'Choose an intake plan matching the selected track.']);
        }
        if (app(IntakeRotation::class)->template($application->program_code, $application->intake, $key)?->id !== $plan->id) {
            throw ValidationException::withMessages(['study_plan_id' => 'The receiving plan changed. Reopen the assessment to use the latest published template.']);
        }

        return $plan;
    }

    public function suggest(Request $r, Application $application, ModuleMappingSuggestions $suggestions)
    {
        $application = $this->application($application);
        $d = $r->validate(['study_plan_id' => 'required|integer', 'intake_track' => 'nullable|string|regex:/^[A-Z0-9_-]{1,20}$/',
            'source_code' => 'nullable|string|max:100', 'source_title' => 'required|string|max:255', 'source_credits' => 'required|numeric|min:0.01|max:100',
            'source_outline' => 'nullable|string|max:4000', 'source_outcomes' => 'nullable|string|max:4000',
            'components' => 'sometimes|array|list|max:9', 'components.*' => 'required|array:source_title,source_credits',
            'components.*.source_title' => 'required|string|max:255', 'components.*.source_credits' => 'required|numeric|min:0.01|max:100']);
        $plan = $this->plan($application, (int) $d['study_plan_id'], $d['intake_track'] ?? null);
        $modules = $plan->modules->keyBy('id');
        $precedents = collect();
        if (empty($d['components']) && filled($application->source_institution) && filled($application->source_qualification) && filled($d['source_code'] ?? null)) {
            $precedents = CreditPrecedent::where('program_code', $application->program_code)
                ->where('institution', $application->source_institution)
                ->where('study_plan_id', $plan->id)
                ->whereIn('assessment_id', CreditAward::where('status', 'approved')->select('exemption_assessment_id'))
                ->whereIn('assessment_id', ExemptionAssessment::query()
                    ->whereHas('application', fn ($query) => $query->where('source_qualification', $application->source_qualification))
                    ->whereHas('rows', fn ($query) => $query->whereNull('additional_sources')
                        ->whereRaw('LOWER(source_code) = ?', [mb_strtolower($d['source_code'])])
                        ->whereColumn('module_id', 'credit_precedents.module_id')
                        ->where('decision', 'recommend'))->select('id'))
                ->whereRaw('LOWER(source_title) = ?', [mb_strtolower($d['source_title'])])
                ->whereDate('expires_on', '>=', today())
                ->whereIn('module_id', $modules->keys())
                ->latest('id')->limit(3)->get(['module_id', 'expires_on'])
                ->map(fn ($precedent) => [
                    'module_id' => $precedent->module_id, 'rationale' => 'An approved precedent matches the source module, institution and qualification.', 'expires_on' => $precedent->expires_on,
                    'code' => $modules[$precedent->module_id]->module_code, 'title' => $modules[$precedent->module_id]->module_name,
                ]);
        }

        return response()->json([
            'method' => 'evidence_weighted_matching', 'automated_credit_award' => false,
            'precedents' => $precedents,
            'suggestions' => $suggestions->suggest($plan, $d, $precedents),
            'template_url' => route('portal.templates.show', $plan),
            'missing_source' => array_values(array_filter([
                blank($d['source_outline'] ?? null) ? 'Previous module outline excerpt' : null,
                blank($d['source_outcomes'] ?? null) ? 'Previous learning outcomes excerpt' : null,
            ])),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function extractTranscript(Request $request, Application $application, TranscriptReader $reader)
    {
        $application = $this->application($application);
        $data = $request->validate(['document_id' => 'required|integer']);
        $document = $application->documents()->where('kind', 'transcript')->whereNotNull('verified_at')->findOrFail($data['document_id']);
        $disk = Storage::disk('local');
        $extension = strtolower(pathinfo($document->original_name, PATHINFO_EXTENSION));
        if (! $disk->fileExists($document->path) || ! in_array($extension, ['pdf', 'xlsx', 'csv'], true)) {
            throw ValidationException::withMessages(['transcript' => 'Choose a verified searchable PDF, Excel workbook or CSV. Use the preview to enter values from image files manually.']);
        }

        $result = $reader->read($disk->path($document->path), $extension, $application->name);
        AuditLog::log($request->user()->id, 'Transcript rows extracted for review', 'Application #'.$application->id.', document #'.$document->id);

        return response()->json($result)->header('Cache-Control', 'private, no-store');
    }

    public function extractSyllabus(Request $request, Application $application, SyllabusEvidenceReader $reader)
    {
        $application = $this->application($application);
        $data = $request->validate(['document_id' => 'required|integer']);
        $document = $application->documents()->where('kind', 'syllabus')->whereNotNull('verified_at')->findOrFail($data['document_id']);
        $disk = Storage::disk('local');
        $extension = strtolower(pathinfo($document->original_name, PATHINFO_EXTENSION));
        if (! $disk->fileExists($document->path) || ! in_array($extension, ['pdf', 'docx'], true)) {
            throw ValidationException::withMessages(['syllabus' => 'Choose a verified searchable PDF or Word syllabus.']);
        }

        $result = $reader->read($disk->path($document->path), $extension);
        AuditLog::log($request->user()->id, 'Syllabus excerpts extracted for review', 'Application #'.$application->id.', document #'.$document->id);

        return response()->json($result)->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $r, Application $application)
    {
        $application = $this->application($application);
        abort_unless($r->user()->isDeanPD(), 403);
        if ($r->filled('mapping_payload')) {
            $encoded = $r->validate(['mapping_payload' => 'required|string|max:1000000'])['mapping_payload'];
            $rows = json_decode($encoded, true, 32);
            if (is_array($rows)) {
                array_walk_recursive($rows, function (&$value) {
                    if (is_string($value)) {
                        $value = trim($value);
                        $value = $value === '' ? null : $value;
                    }
                });
            }
            $r->merge(['rows' => $rows]);
        }
        $d = $r->validate([
            'form_reference' => 'required|string|max:100',
            'study_from' => 'required_if:status,reviewed|nullable|date_format:Y-m',
            'study_to' => ['required_if:status,reviewed', 'nullable', 'date_format:Y-m',
                \Illuminate\Validation\Rule::when($r->filled('study_from'), 'after_or_equal:study_from')],
            'prior_study_status' => 'required_if:status,reviewed|nullable|in:completed,partially_completed,withdrawn',
            'source_cgpa' => 'nullable|string|max:30',
            'study_plan_id' => 'required|integer',
            'intake_track' => 'nullable|string|regex:/^[A-Z0-9_-]{1,20}$/',
            'remarks' => 'nullable|string|max:4000',
            'status' => 'required|in:draft,reviewed',
            'confirmed' => 'exclude_unless:status,reviewed|required|accepted',
            'rows' => 'required|array|min:1|max:100',
            'rows.*.source_code' => 'required|string|max:100',
            'rows.*.source_title' => 'required|string|max:255',
            'rows.*.source_credits' => 'required_if:rows.*.decision,recommend|nullable|numeric|min:0.01|max:100',
            'rows.*.source_grade' => 'required_if:rows.*.decision,recommend|nullable|string|max:30',
            'rows.*.source_scale' => 'required_if:rows.*.decision,recommend|nullable|string|max:100',
            'rows.*.module_id' => 'required_if:rows.*.decision,recommend|nullable|integer',
            'rows.*.mapped_grade' => 'required_if:rows.*.decision,recommend|nullable|string|max:30',
            'rows.*.credit_kind' => 'sometimes|required|in:credit,noncredit_waiver,unresolved',
            'rows.*.decision' => 'required|in:recommend,decline,clarify',
            'rows.*.exempted_credits' => 'required|numeric|min:0|max:100',
            'rows.*.rationale' => 'required_if:rows.*.decision,recommend|nullable|string|max:2000',
            'rows.*.additional_sources' => 'nullable|array|max:9',
            'rows.*.additional_sources.*' => 'required|array:source_code,source_title,source_credits,source_grade,source_scale',
            'rows.*.additional_sources.*.source_code' => 'required|string|max:100',
            'rows.*.additional_sources.*.source_title' => 'required|string|max:255',
            'rows.*.additional_sources.*.source_credits' => 'nullable|numeric|min:0.01|max:100',
            'rows.*.additional_sources.*.source_grade' => 'nullable|string|max:30',
            'rows.*.additional_sources.*.source_scale' => 'nullable|string|max:100',
        ]);
        $eligibility = app(Eligibility::class);
        $policy = $eligibility->policyFor($application);
        $transferType = $policy && $d['status'] === 'reviewed'
            ? $r->validate(['transfer_type' => 'required|in:horizontal,vertical'])['transfer_type'] : null;
        $d['rows'] = array_map(function ($row) {
            if ($row['decision'] === 'recommend' && in_array('Not recorded', [$row['source_grade'], $row['source_scale'], $row['mapped_grade']], true)) {
                throw ValidationException::withMessages(['assessment' => 'Enter the original grade, grading scale and mapped grade before recommending an exemption.']);
            }
            foreach (['source_grade', 'source_scale', 'mapped_grade'] as $field) {
                $row[$field] ??= 'Not recorded';
            }
            $row['source_credits'] ??= 0;
            $row['module_id'] ??= null;
            $row['rationale'] ??= '';
            $row['additional_sources'] = array_values($row['additional_sources'] ?? []) ?: null;
            foreach ($row['additional_sources'] ?? [] as $source) {
                if ($row['decision'] === 'recommend' && (! ($source['source_credits'] ?? null)
                    || blank($source['source_grade'] ?? null) || blank($source['source_scale'] ?? null)
                    || in_array('Not recorded', [$source['source_grade'] ?? null, $source['source_scale'] ?? null], true))) {
                    throw ValidationException::withMessages(['assessment' => 'Enter original credits, grade and grading scale for every source module in a recommended composite mapping.']);
                }
            }

            return $row;
        }, $d['rows']);
        Eligibility::rows($d['rows'], (float) ($policy?->rules['conversion_factor'] ?? 1));
        $plan = $this->plan($application, (int) $d['study_plan_id'], $d['intake_track'] ?? null);
        $ids = $plan->modules->pluck('id');
        $targets = array_filter(array_column($d['rows'], 'module_id'), fn ($id) => $id !== null);
        if (count($targets) !== count(array_unique($targets))) {
            throw ValidationException::withMessages(['assessment' => 'Use one mapping per RU module. Combine prior modules within that mapping.']);
        }
        foreach ($d['rows'] as $i => $row) {
            if ($row['module_id'] !== null && ! $ids->contains((int) $row['module_id'])) {
                throw ValidationException::withMessages(['rows.'.$i.'.module_id' => 'The target module must belong to the selected programme intake plan.']);
            }
        }
        foreach ($d['rows'] as $i => $row) {
            $credits = (float) $plan->modules->firstWhere('id', (int) $row['module_id'])?->credit_hours;
            if ((float) $row['exempted_credits'] > $credits || ($row['decision'] !== 'recommend' && (float) $row['exempted_credits'] > 0) || ($row['decision'] === 'recommend' && ($row['credit_kind'] ?? 'credit') === 'credit' && (float) $row['exempted_credits'] <= 0) || (($row['credit_kind'] ?? 'credit') !== 'credit' && (float) $row['exempted_credits'] > 0)) {
                throw ValidationException::withMessages(['rows.'.$i.'.exempted_credits' => 'Recommended credits cannot exceed RU module credits; declined or clarification rows must be zero.']);
            }
        }
        $d['rows'] = array_map(fn ($row) => Arr::only($row, ['source_code', 'source_title', 'source_credits', 'source_grade', 'source_scale', 'module_id', 'mapped_grade', 'credit_kind', 'decision', 'exempted_credits', 'rationale', 'additional_sources']), $d['rows']);
        DB::transaction(function () use ($r, $application, $plan, $d, $eligibility, $policy, $transferType) {
            $a = Application::lockForUpdate()->findOrFail($application->id);
            abort_unless($a->assigned_pic_id === $r->user()->id && $a->handoffIsCurrent(), 403);
            if (! hash_equals($application->handoff_fingerprint, $a->handoff_fingerprint) || $application->program_code !== $a->program_code
                || $application->intake !== $a->intake || $application->intake_type !== $a->intake_type) {
                throw ValidationException::withMessages(['assessment' => 'The case evidence or intake changed while saving. Review the current case and save again.']);
            }
            $assessment = $a->assessments()->create(['handoff_fingerprint' => $a->handoff_fingerprint, 'form_reference' => $d['form_reference'], 'study_from' => $d['study_from'] ?? null, 'study_to' => $d['study_to'] ?? null, 'prior_study_status' => $d['prior_study_status'] ?? null, 'source_cgpa' => $d['source_cgpa'] ?? null, 'template_version' => 'RU-ADM-FR-095-v1.0', 'reviewer_id' => $r->user()->id, 'study_plan_id' => $plan->id, 'intake_track' => $plan->intakeKey(), 'status' => $d['status'], 'remarks' => $d['remarks'] ?? null, 'version' => ($a->assessments()->max('version') ?? 0) + 1, 'reviewed_at' => $d['status'] === 'reviewed' ? now() : null]);
            $assessment->rows()->createMany($d['rows']);
            if ($d['status'] === 'reviewed') {
                if ($policy && collect($d['rows'])->contains('decision', 'recommend')) {
                    $checks = ['recognition' => true, 'equivalence' => true, 'grade_scale' => true,
                        'source_status' => true, 'transfer_type' => $transferType];
                    $snapshot = $eligibility->check($assessment, $checks, allowPending: true);
                    $assessment->update(['credit_policy_id' => $snapshot['id'], 'policy_snapshot' => $snapshot, 'eligibility_checks' => $checks]);
                }
                $assessment->update([
                    'exemptions_approved_at' => now(), 'exemptions_approved_by' => $r->user()->id,
                    'approval_note' => 'Accepted mappings confirmed by the assigned academic reviewer.',
                ]);
                if (($a->automatic_plan_state['status'] ?? null) === 'assessment_ready') {
                    $a->update(['automatic_plan_state' => null]);
                }
            }
            AuditLog::log($r->user()->id, 'Exemption assessment saved', 'Application #'.$a->id.', assessment #'.$assessment->id.', '.$d['status']);
        });

        return redirect()->route('exemptions.show', [$application, 'mapping' => 1])
            ->with('success', $d['status'] === 'reviewed'
                ? 'Assessment reviewed. Download the Excel form or continue to personalised planning.'
                : 'Assessment draft saved. Download the Excel form or continue reviewing the mappings.');
    }

    public function importForm(Request $r, Application $application, ExemptionTemplateReader $reader)
    {
        $application = $this->application($application);
        abort_unless($r->user()->isDeanPD(), 403);
        $d = $r->validateWithBag('exemptionImport', ['document_id' => 'required|integer', 'study_plan_id' => 'required|integer', 'intake_track' => 'nullable|string|regex:/^[A-Z0-9_-]{1,20}$/', 'confirmed' => 'required|accepted']);
        $doc = $application->documents()->where('kind', 'credit_transfer')->whereNotNull('verified_at')->find($d['document_id']);
        if (! $doc || ! Storage::disk('local')->fileExists($doc->path)) {
            throw ValidationException::withMessages(['document_id' => 'Choose an available, verified exemption form attached to this case.'])->errorBag('exemptionImport');
        }
        $ext = strtolower(pathinfo($doc->original_name, PATHINFO_EXTENSION));
        if (! in_array($ext, ExemptionTemplateReader::FORM_EXTENSIONS, true)) {
            throw ValidationException::withMessages(['document_id' => 'Choose a completed Raffles exemption form in Excel, CSV or searchable PDF format. Use manual entry for other evidence files.'])->errorBag('exemptionImport');
        }
        try {
            $plan = $this->plan($application, (int) $d['study_plan_id'], $d['intake_track'] ?? null);
            $data = $reader->read(Storage::disk('local')->path($doc->path), $ext, $plan, $application->name);
        } catch (ValidationException $error) {
            throw $error->errorBag('exemptionImport');
        }
        AuditLog::log($r->user()->id, 'Exemption form extracted for review', 'Application #'.$application->id.', document #'.$doc->id.'. No approval or credit awarded.');

        return redirect()->route('exemptions.show', $application)->withInput(array_merge($data, ['study_plan_id' => $plan->id, 'intake_track' => $plan->intakeKey(), 'status' => 'draft']))
            ->with('success', 'Exemption rows loaded for review. Complete source codes, grade scales and missing transcript details, resolve target matches, and explicitly save your assessment. '.implode(' ', $data['warnings']));
    }
}
