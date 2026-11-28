<?php

namespace App\Services;

use App\Models\PersonalStudyPlan;
use App\Models\StudyPlan;
use Carbon\CarbonImmutable;

class StudyPlanComparison
{
    public function for(StudyPlan $default, ?string $admission, PersonalStudyPlan $version): array
    {
        $proposal = $version->proposal;
        $standard = $default->modules->keyBy('module_code');
        $scheduled = collect($proposal['allocations'] ?? [])->keyBy('code');
        $unallocated = collect($proposal['unallocated'] ?? [])->keyBy('code');
        $snapshotOfferings = collect($version->inputs['confirmed']['tracks'] ?? [])->flatMap(fn ($track) =>
            collect($track['modules'])->map(fn ($module) => ['code' => $module['code'], 'terms' => $module['offerings'], 'track' => $track['key']]))
            ->groupBy('code');
        $trackIds = $scheduled->pluck('offering_track')
            ->merge($snapshotOfferings->flatten(1)->pluck('track'))->filter(fn ($key) => ctype_digit((string) $key))->unique();
        $tracks = StudyPlan::withTrashed()->whereIn('id', $trackIds)->get()->keyBy('id');
        $transfer = collect($version->inputs['rows'] ?? [])->where('decision', 'recommend')->groupBy('code');
        $changes = [];
        foreach ($standard->keys()->merge($scheduled->keys())->merge($unallocated->keys())->unique() as $code) {
            $module = $standard->get($code);
            $placement = $scheduled->get($code);
            $semester = (int) ($module?->pivot->semester_no ?? 0);
            $calendar = json_decode($module?->pivot->cohort_offerings ?? '[]', true) ?? [];
            $defaultTerms = $calendar[$admission] ?? [];
            $estimatedTerm = ! $defaultTerms && $admission && $semester > 0 && in_array(substr($admission, 5), ['01', '05', '09'], true);
            if ($estimatedTerm) {
                $defaultTerms = [CarbonImmutable::createFromFormat('!Y-m', $admission)->addMonthsNoOverflow(4 * ($semester - 1))->format('Y-m')];
            }
            $baseTrack = isset($version->inputs['portal_version']) ? (string) $default->id : ($default->intakeKey() ?? $proposal['track'] ?? null);
            $actualTracks = $snapshotOfferings->get($code, collect())
                ->filter(fn ($offering) => $placement && in_array($placement['term'], $offering['terms'], true))->pluck('track');
            $newTrack = $actualTracks->contains($baseTrack) ? $baseTrack : ($actualTracks->first() ?? $placement['offering_track'] ?? null);
            $differentTrack = $newTrack !== null && (string) $newTrack !== (string) $baseTrack;
            $offering = $tracks->get($newTrack);
            $credit = $transfer->get($code, collect())->sum('credits');
            $exempted = in_array($code, $proposal['exempted'] ?? [], true);
            $completed = in_array($code, $proposal['completed'] ?? [], true);
            $moved = $placement && $defaultTerms && ! in_array($placement['term'], $defaultTerms, true);
            $reasons = array_filter([
                $exempted ? 'Exempted' : null,
                $completed ? 'Already completed' : null,
                $placement && $module && $credit > 0 && $credit < $module->credit_hours ? 'Partial credit' : null,
                $moved ? 'Moved to another term' : null,
                $differentTrack ? 'Different teaching track' : null,
                $unallocated->has($code) ? 'Unallocated' : null,
                ! $module && $placement ? 'Added to the plan' : null,
                $module && ! $placement && ! $exempted && ! $completed && ! $unallocated->has($code) ? 'Missing from saved plan' : null,
            ]);
            if (! $reasons) {
                continue;
            }

            $changes[] = [
                'code' => $code, 'name' => $module?->module_name ?? $placement['name'] ?? $unallocated->get($code)['name'] ?? $code,
                'reasons' => $reasons, 'semester' => $semester, 'default_terms' => $defaultTerms,
                'estimated_term' => $estimatedTerm,
                'moved' => $moved,
                'term' => $placement['term'] ?? null, 'credit' => $credit,
                'offering' => $differentTrack ? ($offering
                    ? implode(' · ', array_filter([$offering->program_code, $offering->track, $offering->admission_intake]))
                    : (ctype_digit((string) $newTrack) ? 'Another intake template' : $newTrack)) : null,
                'note' => $unallocated->get($code)['reason'] ?? null,
            ];
        }

        return $changes;
    }
}
