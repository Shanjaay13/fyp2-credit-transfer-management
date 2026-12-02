<?php

namespace App\Services;

use App\Models\Application;
use App\Models\ExemptionAssessment;
use App\Models\PersonalStudyPlan;
use App\Models\AuditLog;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\Academic\Eligibility;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class AutomaticTransferPreparation
{
    private const EVIDENCE = ['transcript', 'syllabus'];

    public function __construct(
        private ExemptionTemplateReader $forms,
        private TranscriptReader $transcripts,
        private IntakeRotation $rotation,
        private Eligibility $eligibility,
        private PortalPlanningSnapshot $snapshots,
        private PersonalStudyPlanner $planner,
    ) {}

    public function prepare(int $caseId, int $actorId): void
    {
        try {
            DB::transaction(function () use ($caseId, $actorId) {
                $case = Application::lockForUpdate()->find($caseId);
                if (! $case || $case->student_type !== 'Credit Transfer' || ($case->user_id && !$case->student()->exists())) {
                    return;
                }

                $documents = $case->documents()->whereIn('kind', [...self::EVIDENCE, 'credit_transfer'])->latest('id')->get()
                    ->unique('kind')->keyBy('kind');
                $missing = array_diff(self::EVIDENCE, $documents->keys()->all());
                if ($missing) {
                    $this->state($case, 'waiting', 'Upload '.implode(', ', array_map(Application::documentLabel(...), $missing)).' to prepare the academic assessment.');
                    return;
                }
                if ($case->handoffIsCurrent() && ($assessment = $case->assessments()
                    ->where('handoff_fingerprint', $case->handoff_fingerprint)->latest('id')->first())) {
                    $this->refreshUntouchedDraft($case, $assessment, $actorId);

                    return;
                }

                // Save failures outside this savepoint so incomplete draft records are never visible.
                try {
                    DB::transaction(fn () => $this->draft($case, $documents, $actorId));
                } catch (ValidationException $error) {
                    $this->state($case, 'blocked', collect($error->errors())->flatten()->first());
                } catch (HttpExceptionInterface $error) {
                    if ($error->getStatusCode() !== 422) {
                        throw $error;
                    }
                    $this->state($case, 'blocked', $error->getMessage());
                }
            });
        } catch (\Throwable $error) {
            Log::warning('Automatic transfer preparation failed', ['application_id' => $caseId, 'type' => $error::class]);
            Application::whereKey($caseId)->where('student_type', 'Credit Transfer')
                ->where(fn ($query) => $query->whereNull('automatic_plan_state')->orWhereNotIn('automatic_plan_state->status', ['ready', 'approved']))->update([
                'automatic_plan_state' => json_encode(['status' => 'blocked', 'message' => 'Automatic preparation could not finish. Verify the documents or use the manual review.']),
            ]);
        }
    }

    private function draft(Application $case, $documents, int $actorId): void
    {
        abort_unless(preg_match('/^Intake ([A-Z0-9_-]+)$/', $case->intake_type, $group), 422, 'Set the intake group before automatic preparation.');
        $plan = $this->rotation->template($case->program_code, $case->intake, $group[1]);
        abort_unless($plan, 422, 'Publish a template for this programme and intake.');
        $disk = Storage::disk('local');
        abort_unless($documents->only(self::EVIDENCE)->every(fn ($doc) => $disk->fileExists($doc->path)), 422, 'One of the required documents is unavailable.');
        $transcript = $documents['transcript'];
        $transcriptType = strtolower(pathinfo($transcript->original_name, PATHINFO_EXTENSION));
        abort_unless(in_array($transcriptType, ['pdf', 'xlsx', 'csv'], true), 422,
            'Upload a searchable PDF, Excel or CSV transcript. Image scans require a manual review.');

        $transcriptRows = $this->transcripts->read($disk->path($transcript->path), $transcriptType, $case->name);
        $form = $documents->get('credit_transfer');
        if (! $form || ! $disk->fileExists($form->path)) {
            $this->saveTranscriptAssessment($case, $plan, $transcriptRows, $actorId);

            return;
        }

        // Existing cases can still use the exemption evidence already on their record.
        $policy = $this->eligibility->policyFor($case);
        abort_unless($policy, 422, 'Configure the credit-transfer policy for this programme and intake.');
        $formType = strtolower(pathinfo($form->original_name, PATHINFO_EXTENSION));
        abort_unless(in_array($formType, ExemptionTemplateReader::FORM_EXTENSIONS, true), 422, 'Review the archived exemption form manually.');
        $request = $this->forms->read($disk->path($form->path), $formType, $plan, $case->name);
        $scale = $transcriptRows['scale'] ?? $request['source_scale'] ?? null;
        abort_unless($scale && ! empty($request['applicant_present']) && ! empty($request['study_from'])
            && ! empty($request['study_to']) && ! empty($request['prior_study_status']) && ! empty($request['form_reference']),
            422, 'The evidence must state the applicant, form reference, prior study dates and status, and original grading scale.');
        abort_if($request['study_from'] > $request['study_to'], 422, 'Check the prior study dates on the exemption form.');
        abort_if(empty($policy->rules['transfer_types']), 422, 'The transfer policy has no authorised transfer category.');
        abort_if(count($request['rows']) > 100 || !empty($request['warnings']), 422, 'The exemption form has too many rows or an unresolved receiving module.');
        $rows = $this->match($request['rows'], $transcriptRows['rows'], $plan, $scale, $policy->rules);

        $reviewer = $this->reviewer($case, $actorId);
        $assessment = $case->assessments()->create(Arr::only($request, [
            'form_reference', 'study_from', 'study_to', 'prior_study_status', 'source_cgpa',
        ]) + [
            'reviewer_id' => $reviewer->id, 'study_plan_id' => $plan->id, 'intake_track' => $plan->intakeKey(),
            'handoff_fingerprint' => $case->handoff_fingerprint, 'status' => 'draft', 'automatically_prepared' => true,
            'version' => ($case->assessments()->max('version') ?? 0) + 1,
            'remarks' => 'Automatically matched to the uploaded transcript. Academic approval is pending.',
        ]);
        $assessment->rows()->createMany($rows);
        $this->saveDraft($case, $assessment, $actorId);
    }

    private function saveTranscriptAssessment(Application $case, \App\Models\StudyPlan $plan, array $transcript, int $actorId): void
    {
        $reviewer = $this->reviewer($case, $actorId);
        $rows = collect($transcript['rows'])->reject('repeated')->map(fn ($row) =>
            Arr::only($row, ['source_code', 'source_title']) + [
                'source_credits' => $row['source_credits'] ?? 0,
                'source_grade' => $row['source_grade'] ?: 'Not recorded',
                'source_scale' => $transcript['scale'] ?? 'Not recorded',
                'mapped_grade' => 'Not recorded', 'decision' => 'clarify', 'credit_kind' => 'unresolved',
                'exempted_credits' => 0, 'rationale' => '',
            ])->all();
        $remarks = 'Transcript rows extracted. Confirm the source evidence and select receiving modules.';
        if (count($rows) !== count($transcript['rows']) || $transcript['skipped']) {
            $remarks .= ' Check repeated attempts and rows with unreadable columns against the original transcript.';
        }
        $assessment = $case->assessments()->create(Arr::only($transcript, ['study_from', 'study_to', 'prior_study_status', 'source_cgpa']) + [
            'form_reference' => 'RU/CT/'.$case->reference.'/'.$case->program_code,
            'template_version' => 'RU-ADM-FR-095-v1.0', 'reviewer_id' => $reviewer->id,
            'study_plan_id' => $plan->id, 'intake_track' => $plan->intakeKey(),
            'handoff_fingerprint' => $case->handoff_fingerprint, 'status' => 'draft',
            'version' => ($case->assessments()->max('version') ?? 0) + 1, 'remarks' => $remarks,
        ]);
        $assessment->rows()->createMany($rows);
        $this->state($case, 'assessment_ready', 'Transcript assessment saved. Academic staff can review the mappings and download the exemption form.');
        AuditLog::log($actorId, 'Transcript assessment prepared', 'Application #'.$case->id.', assessment #'.$assessment->id);
        SystemNotification::create(['user_id' => $reviewer->id, 'actor_id' => $actorId, 'type' => 'credit_transfer',
            'title' => 'Transcript assessment ready for review', 'message' => 'The portal created a draft from the uploaded transcript.',
            'action_url' => route('exemptions.show', $case).'#assessment-mappings']);
    }

    private function refreshUntouchedDraft(Application $case, ExemptionAssessment $assessment, int $actorId): void
    {
        if (! $assessment->automatically_prepared || $assessment->status !== 'draft'
            || $case->planReviewNotes()->whereNull('resolved_at')->exists()) {
            return;
        }
        $draft = $case->personalPlans()->latest('version')->first();
        if (! $draft || $draft->status !== 'draft' || $draft->exemption_assessment_id !== $assessment->id
            || ! ($draft->proposal['prepared_from_uploads'] ?? ($draft->created_by === $case->assigned_by))
            || $case->personalPlanMatches($draft)) {
            return;
        }

        try {
            DB::transaction(fn () => $this->saveDraft($case, $assessment, $actorId, $draft));
        } catch (ValidationException|HttpExceptionInterface $error) {
            if ($error instanceof HttpExceptionInterface && $error->getStatusCode() !== 422) {
                throw $error;
            }

            $this->state($case, 'blocked', $error instanceof ValidationException
                ? collect($error->errors())->flatten()->first() : $error->getMessage());
        }
    }

    private function saveDraft(Application $case, ExemptionAssessment $assessment, int $actorId, ?PersonalStudyPlan $prior = null): void
    {
        $snapshot = $this->snapshots->build($case, $assessment);
        $cap = $snapshot['rules']['max_credits'] ?? null;
        abort_unless($snapshot['earliest_term'] && $cap > 0, 422, 'Configure the admission term and term credit limit to prepare the academic assessment.');
        $proposal = $this->planner->propose($snapshot, $snapshot['earliest_term'], (int) $cap);
        $proposal['prepared_from_uploads'] = true;
        $version = $case->saveWorkingDraft([
            'exemption_assessment_id' => $assessment->id, 'curriculum_import_id' => $assessment->plan?->curriculum_import_id,
            'input_hash' => $this->planner->hash($snapshot),
            'inputs' => $snapshot, 'proposal' => $proposal, 'created_by' => $actorId, 'status' => 'draft',
        ]);
        $this->state($case, 'ready', $proposal['unallocated']
            ? 'The draft has modules that still need eligible, confirmed teaching terms.'
            : 'The system prepared the assessment and study plan for academic review.');
        AuditLog::log($actorId, $prior ? 'Transfer draft refreshed from the offering calendar' : 'Transfer plan prepared from uploaded evidence',
            'Application #'.$case->id.', version '.$version->version);
        SystemNotification::create(['user_id' => $assessment->reviewer_id, 'actor_id' => $actorId, 'type' => 'credit_transfer',
            'title' => $proposal['unallocated'] ? 'Study plan needs calendar attention' : 'Study plan ready for review',
            'message' => 'The portal prepared or updated a study plan for an assigned case.',
            'action_url' => route('personal-plans.index', $case)]);
    }

    private function match(array $requested, array $transcript, $plan, string $scale, array $rules): array
    {
        $normal = fn ($text) => mb_strtolower(trim(preg_replace('/\s+/u', ' ', $text)));
        $source = collect($transcript)->groupBy(fn ($row) => $normal($row['source_title']));
        $rows = [];
        foreach ($requested as $row) {
            $matches = $source->get($normal($row['source_title']), collect());
            $prior = $matches->first();
            $target = $plan->modules->find($row['module_id']);
            abort_unless($matches->count() === 1 && $target && empty($prior['missing']) && empty($prior['repeated'])
                && abs((float) $prior['source_credits'] - (float) $row['source_credits']) < .001
                && $normal($prior['source_grade']) === $normal($row['source_grade'])
                && abs((float) $target->credit_hours - (float) $row['exempted_credits']) < .001, 422,
                'An exemption could not be matched exactly to the transcript and receiving credits. Review the original evidence.');
            abort_unless(in_array(strtoupper($prior['source_grade']), $rules['passing_grades'] ?? [], true)
                && ! in_array($target->module_code, $rules['excluded_modules'] ?? [], true), 422,
                'A requested exemption falls outside the published credit policy.');
            abort_if(isset($rows[$target->id]), 422, 'A receiving module is listed more than once on the exemption form.');
            $rows[$target->id] = Arr::only($row, ['module_id', 'decision', 'exempted_credits', 'mapped_grade'])
                + Arr::only($prior, ['source_code', 'source_title', 'source_grade', 'source_credits'])
                + ['source_scale' => $scale, 'credit_kind' => 'credit',
                    'rationale' => 'The requested source title, grade and credits match one transcript row. Check the module outline before approval.'];
        }
        Eligibility::rows($rows, (float) ($rules['conversion_factor'] ?? 1));
        $credits = array_sum(array_column($rows, 'exempted_credits'));
        $total = $plan->requiredCreditTotal();
        abort_unless(isset($rules['maximum_percent'], $rules['residency_credits']) && $credits <= $total * $rules['maximum_percent'] / 100 + .001
            && $total - $credits >= $rules['residency_credits'] - .001, 422, 'The requested exemptions exceed the published transfer or residency limits.');

        return array_values($rows);
    }

    private function reviewer(Application $case, int $actorId): User
    {
        $reviewer = $case->pic;
        if ($case->assigned_pic_id) {
            abort_unless($reviewer?->isDeanPD() && AcademicScope::includes($reviewer, $case->program_code), 422,
                'Assign an eligible Programme Director before preparing the route.');
        } else {
            $eligible = User::where('role_id', 2)->get()->filter(fn (User $user) =>
                $user->isPD() && AcademicScope::includes($user, $case->program_code));
            abort_unless($eligible->count() === 1, 422, 'Choose a Programme Director for this programme before preparing the route.');
            $reviewer = $eligible->first();
        }
        if (! $case->handoffIsCurrent() || ! str_starts_with((string) $case->handoff_fingerprint, 'v2:')) {
            DB::table('case_assignments')->insert(['application_id' => $case->id, 'pic_id' => $reviewer->id,
                'assigned_by' => $actorId, 'email_status' => 'not_required', 'created_at' => now(), 'updated_at' => now()]);
            $case->assigned_pic_id = $reviewer->id;
            $case->update(['assigned_at' => now(), 'assigned_by' => $actorId, 'handoff_fingerprint' => $case->handoffFingerprint(bindApplicant: true),
                'status' => $case->registered_at ? 'enrolled' : 'review']);
        }

        return $reviewer;
    }

    private function state(Application $case, string $status, string $message): void
    {
        $state = ['status' => $status, 'message' => $message];
        if ($case->automatic_plan_state !== $state) {
            // Update only this field: a failed nested transaction can leave dirty model properties.
            $case->fresh()->update(['automatic_plan_state' => $state]);
        }
    }
}
