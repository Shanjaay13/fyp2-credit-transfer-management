<?php

namespace App\Services;

use App\Models\Application;
use App\Models\User;
use Illuminate\Support\Str;

class TransferReviewQueue
{
    public const ACTIONS = [
        'notes' => 'Dean review notes', 'evidence' => 'Review evidence', 'assessment' => 'Complete assessment',
        'blockers' => 'Resolve placement blockers', 'review' => 'Review draft', 'activate' => 'Waiting for activation',
        'publish' => 'Publication', 'generate' => 'Generate or update plan', 'published' => 'Published',
    ];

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
