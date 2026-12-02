<?php

namespace App\Services;

use App\Models\Application;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class TransferReviewQueue
{
    public const ACTIONS = [
        'notes' => 'Dean review notes', 'evidence' => 'Review evidence', 'assessment' => 'Complete assessment',
        'blockers' => 'Resolve placement blockers', 'review' => 'Review draft', 'activate' => 'Waiting for activation',
        'publish' => 'Publication', 'generate' => 'Generate or update plan', 'published' => 'Published',
    ];

    public function planning(User $actor): Collection
    {
        $cases = Application::where('student_type', 'Credit Transfer')
            ->whereIn('program_code', AcademicScope::programmes($actor)->select('code'))
            ->where(fn ($query) => $query->whereNull('user_id')->orWhereHas('student'))
            ->when($actor->isPD(), fn ($query) => $query->where('assigned_pic_id', $actor->id))
            ->where(fn ($query) => $query
                ->whereHas('assessments', fn ($assessment) => $assessment->where('status', 'reviewed')->orWhere('automatically_prepared', true))
                ->orWhereHas('personalPlans')
                ->orWhere(fn ($assigned) => $assigned->whereNotNull('assigned_at')->where('assigned_pic_id', $actor->id)))
            ->latest('id')->get();

        return $cases->map(function (Application $case) use ($actor) {
            $published = $case->publishedPersonalPlan();
            $affected = $published && ! $case->personalPlanMatches($published);
            $url = route($actor->isDean() ? 'personal-plans.review' : 'personal-plans.index', $case);

            if (! $case->handoffIsCurrent()) {
                return ['case' => $case, 'label' => 'Waiting for case handoff', 'url' => $url, 'priority' => null, 'affected' => $affected];
            }

            $next = $this->next($case, $actor);
            $needsPublisher = $next['key'] === 'publish' || ($next['key'] === 'review' && $case->preparedAssessment());
            $assigned = $case->assigned_pic_id === $actor->id;
            $priority = match ($next['key']) {
                'review', 'publish' => $needsPublisher && ! $actor->can_publish_academic_data ? null : 0,
                'notes', 'assessment', 'evidence' => $assigned ? 1 : null,
                'generate', 'blockers' => 2,
                default => null,
            };
            $label = match (true) {
                $needsPublisher && ! $actor->can_publish_academic_data => 'Awaiting an authorised approver',
                $actor->isDean() && ! $assigned && $next['key'] === 'notes' => 'Awaiting assigned reviewer response',
                $actor->isDean() && ! $assigned && in_array($next['key'], ['assessment', 'evidence'], true) => 'Awaiting assigned academic assessment',
                $next['key'] === 'review' => 'Review personalised plan',
                $affected && $next['key'] === 'generate' => 'Review changed plan inputs',
                default => $next['label'],
            };
            if ($assigned || in_array($next['key'], ['generate', 'blockers', 'publish'], true)) {
                $url = $next['url'];
            }

            return ['case' => $case, 'label' => $label, 'url' => $url, 'priority' => $priority, 'affected' => $affected];
        })->sortBy(fn (array $item) => $item['priority'] ?? PHP_INT_MAX)->values();
    }

    public function next(Application $case, User $actor): array
    {
        $planning = route('personal-plans.index', $case);
        $assessmentUrl = route('exemptions.show', [$case, 'mapping' => 1]);
        $openNotes = $case->planReviewNotes()->whereNull('resolved_at')->count();
        if ($openNotes) {
            return ['key' => 'notes', 'label' => 'Address '.$openNotes.' Dean review '.Str::plural('note', $openNotes), 'url' => $planning.'#review-notes'];
        }

        $assessment = $case->assessments()->where('reviewer_id', $case->assigned_pic_id)
            ->where('handoff_fingerprint', $case->handoff_fingerprint)->latest('id')->first();
        if (! $assessment) {
            $evidence = $case->documents()->where('kind', 'transcript')->exists() ? 'transcript' : 'academic evidence';
            return ['key' => 'evidence', 'label' => 'Review '.$evidence.' and start mappings', 'url' => $assessmentUrl.'#assessment-mappings'];
        }
        if ($assessment->automatically_prepared && $assessment->status === 'draft') {
            $prepared = $case->personalPlans()->where('exemption_assessment_id', $assessment->id)->where('status', 'draft')->latest('version')->first();
            if ($prepared && $case->personalPlanMatches($prepared)) {
                $remaining = count($prepared->proposal['unallocated'] ?? []);

                return $remaining
                    ? ['key' => 'blockers', 'label' => $remaining.' '.Str::plural('module', $remaining).' still need a valid placement',
                        'url' => $planning.'#planning-blockers-'.$prepared->version]
                    : ['key' => 'review', 'label' => 'Review automatically prepared study plan', 'url' => $planning.'#current-study-plan'];
            }
        }
        if ($assessment->status !== 'reviewed' || ! $assessment->exemptions_approved_at) {
            $pending = $assessment->rows()->where('decision', 'clarify')->count();
            return ['key' => 'assessment', 'label' => $pending ? 'Resolve '.$pending.' '.Str::plural('mapping', $pending).' needing clarification' : 'Complete the assessment review',
                'url' => $assessmentUrl.'#assessment-mappings'];
        }

        $draft = $case->personalPlans()->where('status', 'draft')->latest('version')->first();
        if ($draft && $draft->exemption_assessment_id === $assessment->id && $case->personalPlanMatches($draft)) {
            $remaining = count($draft->proposal['unallocated'] ?? []);
            return $remaining ? ['key' => 'blockers', 'label' => 'Resolve '.$remaining.' unallocated '.Str::plural('module', $remaining), 'url' => $planning.'#planning-blockers-'.$draft->version]
                : ['key' => 'review', 'label' => 'Review draft version '.$draft->version, 'url' => $planning.'#study-plan-'.$draft->version];
        }
        $approved = $case->currentPersonalPlan();
        if ($approved && ! $approved->published_at) {
            if ($case->registered_at) {
                return ['key' => 'publish', 'label' => $actor->can_publish_academic_data ? 'Publish reviewed plan' : 'Awaiting publication',
                    'url' => $planning.'#study-plan-'.$approved->version];
            }
            return ['key' => 'activate', 'label' => 'Waiting for student activation', 'url' => $planning.'#study-plan-'.$approved->version];
        }
        if ($draft) {
            return ['key' => 'generate', 'label' => 'Regenerate draft with current inputs', 'url' => $planning.'#generate-plan'];
        }
        if ($approved?->published_at) {
            return ['key' => 'published', 'label' => 'Published · view plan', 'url' => $planning.'#study-plan-'.$approved->version];
        }

        return ['key' => 'generate', 'label' => $case->personalPlans()->exists() ? 'Generate an updated personalised plan' : 'Generate personalised plan',
            'url' => $planning.'#generate-plan'];
    }
}
