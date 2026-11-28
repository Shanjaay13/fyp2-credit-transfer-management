<?php

namespace App\Services;

class StudyPlanBlockers
{
    public function for(array $snapshot, array $proposal, string $code, ?string $requested = null): ?array
    {
        $tracks = collect($snapshot['confirmed']['tracks'] ?? [])->where('program_code', $snapshot['programme'] ?? null);
        $base = $tracks->firstWhere('study_plan_id', $proposal['base_plan_id'] ?? null);
        $modules = collect($base['modules'] ?? [])->keyBy('code');
        $module = $modules->get($code);
        if (! $module) {
            return null;
        }

        $start = $proposal['start'];
        $cap = $proposal['max_credits'];
        $placements = collect($proposal['allocations'])->keyBy('code')->except([$code]);
        $fulfilled = ($snapshot['rules']['external_prerequisites'] ?? true)
            ? [...$proposal['completed'], ...$proposal['exempted']] : $proposal['completed'];
        $creditCodes = [...$proposal['completed'], ...$proposal['exempted']];
        $scheduledTerms = $placements->pluck('term', 'code');
        $offerings = $tracks->flatMap(fn ($track) => $track['modules'])->where('code', $code)
            ->pluck('offerings')->flatten()->unique()->sort()->filter(fn ($term) => $term >= $start);
        $check = function (string $term) use ($code, $module, $modules, $cap, $snapshot, $placements, $scheduledTerms, $fulfilled, $creditCodes): ?string {
            if ($module['credits'] > $cap) {
                return 'Its '.$module['credits'].' credits exceed the '.$cap.'-credit term limit.';
            }
            foreach (array_diff($module['prerequisites'], $fulfilled) as $prerequisite) {
                $prerequisiteTerm = $scheduledTerms->get($prerequisite);
                if (! $prerequisiteTerm) {
                    return 'Prerequisite '.$prerequisite.' has no eligible result or placement in this draft.';
                }
                if ($prerequisiteTerm >= $term) {
                    return 'Prerequisite '.$prerequisite.' is scheduled in '.$prerequisiteTerm.' and must be taken before '.$term.'.';
                }
            }
            $dependent = $placements->first(fn ($row) => $row['term'] <= $term
                && in_array($code, $modules->get($row['code'])['prerequisites'] ?? [], true));
            if ($dependent) {
                return 'Dependent module '.$dependent['code'].' is scheduled in '.$dependent['term'].' and needs this module in an earlier term.';
            }
            $prior = $scheduledTerms->filter(fn ($scheduled) => $scheduled < $term)->keys()->merge($creditCodes)->unique();
            $minimum = $snapshot['rules']['minimum_prior_credits'][$code] ?? 0;
            if ($modules->only($prior->all())->sum('credits') < $minimum) {
                return 'It requires '.$minimum.' credits completed before '.$term.'.';
            }
            if ($placements->where('term', $term)->sum('credits') + $module['credits'] > $cap) {
                return 'Adding this module would exceed the '.$cap.'-credit limit in '.$term.'.';
            }

            return null;
        };

        $first = $requested ?? $offerings->first();
        $reason = match (true) {
            ! $first => 'No offering is available on or after '.$start.'.',
            $first < $start => 'This plan starts in '.$start.'. Choose an offering on or after that term.',
            ! $offerings->contains($first) => 'This module is not offered in '.$first.'.',
            default => $check($first),
        };
        $upcoming = $offerings->filter(fn ($term) => $requested === null || $term > $requested);
        $available = $upcoming->first(fn ($term) => $check($term) === null);
        $projected = $snapshot['projected'][$code] ?? [];

        return [
            'reason' => $reason,
            'available' => $available,
            'projected' => $available && in_array($available, $projected, true),
            'next_confirmed' => $upcoming->first(fn ($term) => ! in_array($term, $projected, true)),
        ];
    }
}
