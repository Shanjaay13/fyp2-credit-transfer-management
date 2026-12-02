<?php

namespace App\Services;

use App\Models\Application;
use App\Models\PersonalStudyPlan;
use App\Models\StudyPlan;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class StudyPlanReviewReasons
{
    public function for(Application $case, PersonalStudyPlan $plan): array
    {
        if (! $case->handoffIsCurrent()) {
            return ['The case assignment is out of date. Ask the Administration Officer to confirm the current evidence and assignment.'];
        }

        if ($case->personalPlanMatches($plan)) {
            return [];
        }

        $saved = $plan->inputs;
        $assessment = $case->preparedAssessment() ?? $case->reviewedAssessment();
        if (! $assessment || ($assessment->status === 'reviewed' && ! $assessment->exemptions_approved_at)) {
            return ['The transfer assessment needs academic approval before the plan can be updated.'];
        }

        try {
            $planner = app(PersonalStudyPlanner::class);
            $current = isset($saved['portal_version'])
                ? app(PortalPlanningSnapshot::class)->build($case, $assessment)
                : $planner->snapshot($case, $assessment, $plan->curriculum);
        } catch (HttpExceptionInterface $error) {
            if ($error->getStatusCode() !== 422) {
                throw $error;
            }

            return [$error->getMessage()];
        } catch (ValidationException $error) {
            return collect($error->errors())->flatten()->all();
        } catch (ModelNotFoundException|\TypeError) {
            return ['The curriculum or programme linked to this plan is unavailable. Check the current published template before replanning.'];
        }

        if (hash_equals($plan->input_hash, $planner->hash($current))) {
            return [];
        }

        $reasons = [];
        $scheduled = collect($plan->proposal['allocations'] ?? [])->keyBy('code');
        $before = collect($saved['completed'] ?? [])->pluck('grade', 'code');
        $after = collect($current['completed'] ?? [])->pluck('grade', 'code');
        foreach ($before->keys()->merge($after->keys())->filter()->unique()->sort() as $code) {
            $oldGrade = $before->get($code);
            $newGrade = $after->get($code);
            if ($oldGrade === $newGrade) {
                continue;
            }

            $reasons[] = match (true) {
                $oldGrade === null => "$code has a new passing result ($newGrade)."
                    .($scheduled->has($code) ? ' Remove it from the remaining schedule.' : ''),
                $newGrade === null => "$code no longer has a qualifying passing result. Check whether it must return to the schedule.",
                default => "The recorded passing grade for $code changed from $oldGrade to $newGrade.",
            };
        }

        $oldMappings = collect($saved['rows'] ?? [])->groupBy('code');
        $newMappings = collect($current['rows'] ?? [])->groupBy('code');
        $mappingsChanged = $oldMappings->keys()->merge($newMappings->keys())->filter()->unique()
            ->filter(fn ($code) => ($oldMappings->get($code)?->all() ?? []) != ($newMappings->get($code)?->all() ?? []));
        if ($mappingsChanged->isNotEmpty()) {
            $reasons[] = 'Transfer decisions or recognised credits changed for '.$mappingsChanged->sort()->join(', ').'.';
        } elseif (($saved['assessment'] ?? null) !== ($current['assessment'] ?? null)) {
            $reasons[] = 'A newer transfer assessment is on file. Check that the current plan uses it.';
        }

        if (($saved['base_plan_id'] ?? null) !== ($current['base_plan_id'] ?? null)) {
            $reasons[] = 'The default intake template changed. Check the remaining modules against the latest template.';
        }
        if (($saved['earliest_term'] ?? null) !== ($current['earliest_term'] ?? null)) {
            $reasons[] = 'The first eligible teaching term is now '.($current['earliest_term'] ?? 'missing from the admission record').'.';
        }
        if (($saved['rules']['max_credits'] ?? null) !== ($current['rules']['max_credits'] ?? null)) {
            $reasons[] = 'The term credit limit changed from '.($saved['rules']['max_credits'] ?? 'unset').' to '.($current['rules']['max_credits'] ?? 'unset').'.';
        }
        $oldRules = collect($saved['rules'] ?? [])->except('max_credits');
        $newRules = collect($current['rules'] ?? [])->except('max_credits');
        $ruleChanges = $oldRules->keys()->merge($newRules->keys())->unique()
            ->filter(fn ($key) => $oldRules->get($key) != $newRules->get($key))->map(fn ($key) => str_replace('_', ' ', $key));
        if ($ruleChanges->isNotEmpty()) {
            $reasons[] = 'Programme rules changed for '.$ruleChanges->join(', ').'.';
        }
        if (($saved['handoff'] ?? null) !== ($current['handoff'] ?? null)) {
            $reasons[] = 'The case evidence or assignment was updated after this plan was saved.';
        }

        $beforeTracks = collect($saved['confirmed']['tracks'] ?? [])->keyBy('key');
        $afterTracks = collect($current['confirmed']['tracks'] ?? [])->keyBy('key');
        $added = $afterTracks->keys()->diff($beforeTracks->keys());
        $removed = $beforeTracks->keys()->diff($afterTracks->keys());
        if ($added->isNotEmpty() || $removed->isNotEmpty()) {
            $plans = StudyPlan::withTrashed()->whereIn('id', $added->merge($removed)->filter(fn ($id) => ctype_digit((string) $id)))
                ->get()->keyBy('id');
            $intakes = fn ($ids) => $ids->map(fn ($id) => ($key = $plans->get($id)?->intakeKey()) ? 'Intake '.$key : 'another intake')
                ->unique()->join(', ', ' and ');
            if ($added->isNotEmpty()) {
                $reasons[] = 'The planner now checks confirmed offerings from '.$intakes($added).'.';
            }
            if ($removed->isNotEmpty()) {
                $reasons[] = 'The planner no longer uses a saved calendar from '.$intakes($removed).'.';
            }
        }

        $offerings = $afterTracks->flatMap(fn ($track) => $track['modules'])->groupBy('code');
        foreach ($scheduled as $row) {
            if ($after->has($row['code'])) {
                continue;
            }
            $terms = $offerings->get($row['code'], collect())->pluck('offerings')->flatten()->unique()->sort();
            if (! $terms->contains($row['term'])) {
                $next = $terms->first(fn ($term) => $term >= $row['term']);
                $reasons[] = $row['code'].' has no confirmed offering in its saved term ('.$row['term'].'). '
                    .($next ? 'Next confirmed offering is '.$next.'.' : 'No later offering is confirmed.');
            }
        }

        $calendarChanges = [];
        foreach ($beforeTracks->keys()->intersect($afterTracks->keys()) as $id) {
            $oldModules = collect($beforeTracks[$id]['modules'])->keyBy('code');
            $newModules = collect($afterTracks[$id]['modules'])->keyBy('code');
            foreach ($oldModules->keys()->merge($newModules->keys())->unique() as $code) {
                $old = $oldModules->get($code, []);
                $new = $newModules->get($code, []);
                $changes = array_filter([
                    $old === [] ? 'added to the calendar' : null,
                    $new === [] ? 'removed from the calendar' : null,
                    $old && $new && ($old['credits'] ?? null) != ($new['credits'] ?? null) ? 'credit hours' : null,
                    $old && $new && ($old['prerequisites'] ?? []) != ($new['prerequisites'] ?? []) ? 'prerequisites' : null,
                    $old && $new && ($old['semester'] ?? null) != ($new['semester'] ?? null) ? 'default semester' : null,
                    $old && $new && ($old['name'] ?? null) !== ($new['name'] ?? null) ? 'module name' : null,
                    $old && $new && ($old['offerings'] ?? []) != ($new['offerings'] ?? []) ? 'confirmed dates' : null,
                ]);
                if ($changes) {
                    $calendarChanges[$code] = array_unique(array_merge($calendarChanges[$code] ?? [], $changes));
                }
            }
        }
        if ($calendarChanges) {
            $reasons[] = 'Calendar changes · '.collect($calendarChanges)->sortKeys()
                ->map(fn ($changes, $code) => $code.' ('.implode(', ', $changes).')')->join(', ').'.';
        }

        return $reasons ?: ['The saved plan uses a different planning record. Refresh the schedule and check the placements before approving.'];
    }
}
