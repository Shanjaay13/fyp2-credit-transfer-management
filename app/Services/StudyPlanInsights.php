<?php

namespace App\Services;

use App\Models\Application;
use App\Models\PersonalStudyPlan;

class StudyPlanInsights
{
    public function __construct(private StudyPlanRevisionComparison $comparison, private LocalPlanningAssistant $assistant) {}

    public function for(Application $case, PersonalStudyPlan $plan, string $mode): array
    {
        $proposal = $plan->proposal;
        $baseline = $mode === 'revision'
            ? $case->personalPlans()->where('version', '<', $plan->version)
                ->where(fn ($query) => $query->whereNotNull('approved_at')->orWhereNotNull('published_at'))
                ->latest('version')->first()
            : null;

        $changes = [];
        $settings = [];
        $routes = [];
        $approval = [];
        $facts = [];
        $noteDetails = [];
        $add = function ($id, $type, $line) use (&$approval, &$facts) {
            $approval[$id] = $line;
            $facts[$id] = $type;
        };

        if ($case->planReviewNotes()->whereNull('resolved_at')->exists()) {
            $add('notes', 'open review notes', 'Resolve the open Dean review notes.');
        }
        if (! $case->personalPlanMatches($plan)) {
            $add('stale', 'saved inputs have changed', 'Check the saved plan against the current assessment, results and offering calendar.');
        }
        if (! empty($proposal['unallocated'])) {
            $count = count($proposal['unallocated']);
            $add('unallocated', 'unallocated modules', "Resolve {$count} unallocated module(s).");
        }
        if (! empty($proposal['provisional']) || collect($proposal['allocations'] ?? [])->contains(fn ($row) => ! empty($row['projected']))) {
            $add('projected', 'projected offerings', 'Confirm any projected offerings before relying on the schedule.');
        }
        if (! $plan->published_at) {
            if ($plan->status === 'draft') {
                $add('review', 'academic review pending', 'Academic review of this draft is pending.');
            } elseif ($plan->status === 'approved') {
                $add('publish', 'publication pending', $case->registered_at
                    ? 'Publication by authorised staff is pending.' : 'Student registration is required before publication.');
            }
        }

        $finish = $proposal['finish'] ?? 'Unresolved';
        $credits = $this->credits($proposal);
        $record = "Version {$plan->version} schedules {$credits} credits. Expected finish: {$finish}.";
        $heading = $mode === 'revision' ? "Version {$plan->version} · Revision summary" : "Version {$plan->version} · Draft explanation";
        if ($baseline) {
            $difference = $this->comparison->for($baseline, $plan);
            $settings = array_values(array_filter($difference['settings'], fn ($setting) =>
                ! in_array($setting['label'], ['Expected completion', 'Scheduled credits'], true)));
            $placements = collect($proposal['allocations'] ?? [])->keyBy('code');
            foreach ($difference['modules'] as $change) {
                $from = $change['from'];
                $to = $change['to'];
                $placement = $placements->get($change['code']);
                $reason = match (true) {
                    $to['lock'] && $to['lock'] === $to['placement'] => 'The saved plan fixes this module in the new term.',
                    ! empty($placement['reason']) => $placement['reason'],
                    default => 'The saved plan has no reason for this change.',
                };
                $trackOnly = $from['placement'] === $to['placement'] && $from['track'] !== $to['track'];
                $label = trim($change['code'].' '.$change['name']);
                $reason = $trackOnly ? 'The teaching track changed. '.$reason : $reason;
                $changes[] = ['label' => $label, 'from' => $from['placement'], 'to' => $to['placement'], 'reason' => $reason];
                if (count($noteDetails) < 8) {
                    $id = 'change_'.count($changes);
                    $facts[$id] = $trackOnly ? 'different teaching track in the same term' :
                        ($to['lock'] ? 'explicitly fixed placement' : 'module placement or status change');
                    $noteDetails[$id] = "{$change['code']}: {$from['placement']} → {$to['placement']}.";
                }
            }
            $oldCredits = $this->credits($baseline->proposal);
            $oldFinish = $baseline->proposal['finish'] ?? 'Unresolved';
            $record = "Version {$plan->version} compared with reviewed version {$baseline->version}. "
                .($oldCredits === $credits ? "Scheduled credits remain {$credits}. " : "Scheduled credits changed from {$oldCredits} to {$credits}. ")
                .($oldFinish === $finish ? "Expected finish remains {$finish}." : "Expected finish changed from {$oldFinish} to {$finish}.");
        } elseif ($mode === 'revision') {
            $record .= ' There is no earlier reviewed version to compare.';
        } else {
            foreach ($proposal['routes'] ?? [] as $label => $rows) {
                $loads = collect($rows)->groupBy('term')->map(fn ($term) => $term->sum('credits'));
                $routes[] = ['label' => $label, 'finish' => ! empty($proposal['unallocated']) ? 'Unresolved' : ($loads->keys()->max() ?? $finish),
                    'peak' => $loads->max() ?? 0, 'terms' => $loads->count()];
                if (count($routes) <= 3) {
                    $id = 'route_'.count($routes);
                    $latestRoute = $routes[array_key_last($routes)];
                    $facts[$id] = ['alternative schedule', 'finish' => $latestRoute['finish'],
                        'peak_credits' => $latestRoute['peak'], 'terms' => $latestRoute['terms']];
                    $noteDetails[$id] = "Alternative {$label}: finish {$latestRoute['finish']}, peak {$latestRoute['peak']} credits per term.";
                }
            }
            $recommended = $proposal['recommended_route'] ?? null;
            if ($recommended === 'Balanced workload') {
                $record .= ' The planner found a more balanced route with the same finish and no additional projected offerings.';
            } elseif ($recommended === 'Earliest feasible route') {
                $record .= ' The planner selected the earliest feasible route it found under the recorded constraints.';
            } else {
                $record .= ' This version has no saved automatic route recommendation.';
            }
            $record .= ' Module offerings, prerequisites and the term credit limit determine feasible placements.';
        }

        $facts = ['summary' => 'version comparison and schedule facts', ...$facts];
        [$order, $usedModel] = $this->assistant->order($mode, $facts);
        $sentences = [...$approval, ...$noteDetails];
        $note = implode(' ', [$record, ...array_map(fn ($id) => $sentences[$id],
            array_slice(array_values(array_diff($order, ['summary'])), 0, 5))]);

        return ['heading' => $heading, 'summary' => $record, 'baseline_version' => $baseline?->version, 'changes' => $changes, 'settings' => $settings, 'routes' => $routes,
            'review' => array_values($approval), 'draft_note' => $note,
            'model_used' => $usedModel];
    }

    private function credits(array $proposal): float
    {
        return (float) ($proposal['scheduled_credits'] ?? collect($proposal['allocations'] ?? [])->sum('credits'));
    }
}
