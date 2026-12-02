<?php

namespace App\Models;

use App\Services\PersonalStudyPlanner;
use App\Support\ApplicationChecklist;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Application extends Model
{
    use SoftDeletes;

    public const INTAKE_CASE_STATUSES = ['Registration only', 'Awaiting officer assignment',
        'Awaiting officer reassignment', 'Awaiting PD assessment', 'Assessment reviewed'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['automatic_plan_state' => 'array', 'registered_at' => 'datetime', 'reviewed_at' => 'datetime', 'application_checklist' => 'array', 'assigned_at' => 'datetime', 'deadline' => 'date', 'payment_verified_at' => 'datetime'];
    }

    public function publishedPersonalPlan(): ?PersonalStudyPlan
    {
        return $this->personalPlans()->whereNotNull('published_at')->latest('version')->first();
    }

    public function assessments()
    {
        return $this->hasMany(ExemptionAssessment::class);
    }

    public function personalPlans()
    {
        return $this->hasMany(PersonalStudyPlan::class);
    }

    public function planReviewNotes()
    {
        return $this->hasMany(StudyPlanReviewNote::class);
    }

    public function amendmentAllowed(): bool
    {
        $latest = (int) ($this->assessments()->where('status', 'reviewed')->max('version') ?? 0);

        return AcademicRequest::where('application_id', $this->id)->whereIn('kind', ['appeal', 'amendment'])->where('status', 'accepted')->where('baseline_version', '>=', $latest)->exists();
    }

    public function hasCurrentAward(): bool
    {
        return (bool) $this->reviewedAssessment() && CreditAward::where('application_id', $this->id)->where('exemption_assessment_id', $this->reviewedAssessment()->id)->where('status', 'approved')->exists();
    }

    /** Caller holds the application lock. A returned or published plan remains an audit record. */
    public function saveWorkingDraft(array $attributes): PersonalStudyPlan
    {
        $plans = $this->personalPlans()->whereNull('published_at')->whereIn('status', ['draft', 'approved']);
        $working = (clone $plans)->latest('version')->first();
        $attributes += ['status' => 'draft', 'approved_at' => null, 'approved_by' => null,
            'publish_on_activation' => false, 'review_note' => null];
        if ($working && ! $working->reviewNotes()->exists()) {
            (clone $plans)->whereKeyNot($working->id)->update(['status' => 'superseded']);
            $working->update($attributes);

            return $working;
        }

        $plans->update(['status' => 'superseded']);

        return $this->personalPlans()->create($attributes + [
            'version' => ($this->personalPlans()->max('version') ?? 0) + 1,
        ]);
    }

    public function lastApprovedPersonalPlan(): ?PersonalStudyPlan
    {
        return $this->personalPlans()->where('status', 'approved')->latest('version')->first();
    }

    public function currentPersonalPlan(): ?PersonalStudyPlan
    {
        $p = $this->personalPlans()->where('status', 'approved')->latest('version')->first();
        return $p && ! $p->reviewNotes()->exists()
            && ! $this->planReviewNotes()->whereNull('resolved_at')->exists()
            && $this->personalPlanMatches($p) ? $p : null;
    }

    public function personalPlanMatches(PersonalStudyPlan $plan): bool
    {
        try {
            $snapshot = isset($plan->inputs['portal_version'])
                ? app(\App\Services\PortalPlanningSnapshot::class)->build($this, $plan->assessment)
                : app(PersonalStudyPlanner::class)->snapshot($this, $plan->assessment, $plan->curriculum);

            return hash_equals($plan->input_hash, app(PersonalStudyPlanner::class)->hash($snapshot));
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface|\Illuminate\Validation\ValidationException|\Illuminate\Database\Eloquent\ModelNotFoundException|\TypeError) {
            return false;
        }
    }

    public function documents()
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function pic()
    {
        return $this->belongsTo(User::class, 'assigned_pic_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function proposal()
    {
        return $this->belongsTo(PlanRevision::class, 'plan_revision_id');
    }

    public function requiredDocuments(): array
    {
        return $this->student_type === 'Credit Transfer' ? ['application_checklist', 'registration', 'payment', 'transcript'] : ['registration', 'payment'];
    }

    public function handoffRequirements(): array
    {
        $missing = [];
        foreach ($this->requiredDocuments() as $kind) {
            if (! $this->documents()->where('kind', $kind)->whereNotNull('verified_at')->exists()) {
                $missing[] = 'Verified '.self::documentLabel($kind);
            }
        }
        if (! $this->payment_verified_at || ! $this->payment_reference) {
            $missing[] = 'Verified payment reference';
        }
        foreach (ApplicationChecklist::items() as $key => $item) {
            $entry = $this->application_checklist[$key] ?? [];
            $state = $entry['status'] ?? 'pending';
            if ($state !== 'verified' && ! (! $item['mandatory'] && $state === 'not_applicable' && filled($entry['remark'] ?? null))) {
                $missing[] = $item['label'];
            }
        }

        return $missing;
    }

    public static function documentLabel(string $kind): string
    {
        return ['application_checklist' => '1.0 Application checklist', 'registration' => '1.1 Application form', 'payment' => 'Payment evidence', 'transcript' => 'Official transcript', 'credit_transfer' => 'Credit transfer / exemption form', 'syllabus' => 'Module outlines / syllabus', 'supporting' => 'Other application evidence'][$kind] ?? ucfirst(str_replace('_', ' ', $kind));
    }

    public function handoffFingerprint(bool $bindApplicant = false): string
    {
        if (DB::table('case_assignments')->where('application_id', $this->id)->exists()) {
            $documents = $this->documents()->whereIn('kind', ['credit_transfer', 'transcript', 'syllabus', 'supporting'])
                ->orderBy('kind')->orderBy('id')->get(['id', 'kind'])->toArray();

            $inputs = [$documents, $this->assigned_pic_id];
            if ($bindApplicant || str_starts_with((string) $this->handoff_fingerprint, 'v2:')) {
                $inputs[] = [$this->name, $this->program_code, $this->intake, $this->intake_type];

                return 'v2:'.substr(hash('sha256', json_encode($inputs)), 0, 61);
            }

            return hash('sha256', json_encode($inputs));
        }
        $documents = $this->documents()->orderBy('kind')->orderBy('id')->get(['id', 'kind', 'verified_by', 'verified_at'])->toArray();

        return hash('sha256', json_encode([$documents, $this->application_checklist, $this->payment_reference, $this->payment_verified_at?->toISOString()]));
    }

    public function handoffIsCurrent(): bool
    {
        return $this->assigned_pic_id && $this->assigned_at && $this->handoff_fingerprint && (DB::table('case_assignments')->where('application_id', $this->id)->exists() || ! $this->handoffRequirements()) && hash_equals($this->handoff_fingerprint, $this->handoffFingerprint());
    }

    public function assignmentIsCurrent(): bool
    {
        return $this->picAssignmentLabel() === 'Assigned'
            && ($this->student_type !== 'Credit Transfer' || $this->handoffIsCurrent());
    }

    public function picAssignmentLabel(): string
    {
        return match (true) {
            ! $this->assigned_pic_id => 'Unassigned',
            ! $this->assigned_at || ! ($this->student_type === 'Credit Transfer' ? $this->pic?->isDeanPD() : $this->pic?->isPD()) => 'Reassignment required',
            default => 'Assigned',
        };
    }

    public function suspendHandoff(): void
    {
        if ($this->assigned_at || $this->handoff_fingerprint) {
            $this->update(['assigned_at' => null, 'handoff_fingerprint' => null, 'status' => $this->status === 'enrolled' ? 'enrolled' : 'submitted']);
        }
    }

    public function reviewedAssessment()
    {
        return $this->assessments()->where('status', 'reviewed')->where('reviewer_id', $this->assigned_pic_id)->where('handoff_fingerprint', $this->handoff_fingerprint)->latest('id')->first();
    }

    public function preparedAssessment(): ?ExemptionAssessment
    {
        $latest = $this->assessments()->where('handoff_fingerprint', $this->handoff_fingerprint)->latest('id')->first();

        return $latest?->automatically_prepared && $latest->status === 'draft' ? $latest : null;
    }

    public function assessmentIsReviewed(): bool
    {
        return $this->handoffIsCurrent() && $this->reviewedAssessment()?->status === 'reviewed';
    }

    public function intakeCaseStatusLabel(): string
    {
        if ($this->student_type !== 'Credit Transfer') {
            return 'Registration only';
        }

        if (! $this->handoffIsCurrent()) {
            return $this->assigned_pic_id ? 'Awaiting officer reassignment' : 'Awaiting officer assignment';
        }

        return $this->reviewedAssessment() ? 'Assessment reviewed' : 'Awaiting PD assessment';
    }

    public function outstanding(): array
    {
        $items = [];
        foreach ($this->requiredDocuments() as $kind) {
            if (! $this->documents->contains(fn ($d) => $d->kind === $kind && $d->verified_at)) {
                $items[] = 'Verified '.str_replace('_', ' ', $kind).' document';
            }
        }
        if (! $this->payment_verified_at) {
            $items[] = 'Payment reference verification';
        }
        if ($this->student_type === 'Credit Transfer') {
            if (! $this->handoffIsCurrent()) {
                $items[] = 'Completed application checklist and consultant handoff';
            }
            if (! $this->assessmentIsReviewed()) {
                $items[] = 'Current PD / Dean exemption assessment';
            }
        }
        if ((! $this->proposal || $this->proposal->status !== 'published') && ! $this->currentPersonalPlan()) {
            $items[] = 'Published study plan';
        }
        if ($this->reviewedAssessment()?->plan?->curriculum_import_id && ! $this->currentPersonalPlan()) {
            $items[] = 'Approved current personalised semester plan';
        }
        if ($this->student_type === 'Credit Transfer' && ! $this->hasCurrentAward()) {
            $items[] = 'Authorised formal credit award decision';
        }
        if (! $this->student_id) {
            $items[] = 'University student ID';
        }

        return $items;
    }

    public function nextReviewStep(): string
    {
        if ($this->status === 'enrolled') {
            return 'enrollment';
        }
        foreach ($this->requiredDocuments() as $kind) {
            if (! $this->documents->contains('kind', $kind)) {
                return 'documents';
            }
        }
        if ($this->handoffRequirements()) {
            return 'review';
        }
        $progress = $this->progress();
        $keys = ['overview', 'documents', 'review', 'assignment', 'assessment', 'study-plan', 'award', 'enrollment'];

        return $keys[$progress['current'] === false ? 7 : $progress['current']];
    }

    public function progress(): array
    {
        $documentsReady = collect($this->requiredDocuments())->every(fn ($kind) => $this->documents->contains(fn ($doc) => $doc->kind === $kind && $doc->verified_at));
        $needsPersonalPlan = (bool) $this->reviewedAssessment()?->plan?->curriculum_import_id;
        $planReady = (bool) $this->currentPersonalPlan() || (! $needsPersonalPlan && $this->proposal?->status === 'published');
        $stages = [['label' => 'Submitted', 'done' => true], ['label' => 'Documents verified', 'done' => $documentsReady], ['label' => 'Payment verified', 'done' => (bool) $this->payment_verified_at], ['label' => 'Assigned to PD / Dean', 'done' => (bool) $this->handoffIsCurrent()], ['label' => 'Assessment reviewed', 'done' => $this->assessmentIsReviewed()], ['label' => $needsPersonalPlan ? 'Personal plan approved' : 'Plan published', 'done' => $planReady], ['label' => 'Formal credit award', 'done' => $this->hasCurrentAward()], ['label' => 'Enrolled', 'done' => $this->status === 'enrolled']];
        $missing = collect($this->requiredDocuments())->first(fn ($kind) => ! $this->documents->contains('kind', $kind));
        if ($this->status === 'enrolled') {
            $next = ['actor' => 'Student', 'action' => 'Open your study plan and review any shared follow-up tasks.'];
        } elseif ($missing) {
            $next = ['actor' => 'Administration / applicant support', 'action' => 'Upload the missing '.str_replace('_', ' ', $missing).' document for review.'];
        } elseif (! $documentsReady) {
            $next = ['actor' => 'Administration Officer', 'action' => 'Review the uploaded documents and verify each required checklist item.'];
        } elseif (! $this->payment_verified_at) {
            $next = ['actor' => 'Administration Officer', 'action' => 'Confirm a unique payment reference against university finance records.'];
        } elseif ($this->handoffRequirements()) {
            $next = ['actor' => 'Consultant / Administration', 'action' => 'Complete the application checklist before academic assignment.'];
        } elseif (! $this->handoffIsCurrent()) {
            $next = ['actor' => 'Consultant', 'action' => 'Assign this completed and paid case to a Programme Director or Dean.'];
        } elseif (! $this->assessmentIsReviewed()) {
            $next = ['actor' => 'Assigned PD / Dean', 'action' => 'Complete the exemption assessment using the supplied academic form.'];
        } elseif (! $planReady) {
            $next = $needsPersonalPlan
                ? ['actor' => 'Assigned PD / Dean', 'action' => 'Approve the reviewed exemption set, generate a personalised semester proposal and review it for approval.']
                : ['actor' => 'Dean', 'action' => 'Assign a published study plan for this programme.'];
        } elseif ($this->student_type === 'Credit Transfer' && ! $this->hasCurrentAward()) {
            $next = ['actor' => 'Authorised academic decision maker', 'action' => 'Record the formal credit award under the approved university policy.'];
        } elseif (! $this->student_id) {
            $next = ['actor' => 'Administration Officer', 'action' => 'Record the issued university student ID.'];
        } else {
            $next = ['actor' => 'Administration Officer / System Administrator', 'action' => 'All checks are ready. Complete enrollment for this applicant.'];
        }
        $current = collect($stages)->search(fn ($stage) => ! $stage['done']);

        return compact('stages', 'next', 'current');
    }
}
