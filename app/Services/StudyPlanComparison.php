<?php

namespace App\Services;

use App\Models\PersonalStudyPlan;
use App\Models\StudyPlan;
use Carbon\CarbonImmutable;

class StudyPlanComparison
{
    public function for(?StudyPlan $default, ?string $admission, PersonalStudyPlan $version): ?array
    {
        $baseId = $version->inputs['base_plan_id'] ?? null;
        if ($baseId && ! $default) {
            $default = StudyPlan::withTrashed()->find($baseId);
        }
        if (! $default) {
            return null;
        }

        $proposal = $version->proposal;
        $standard = $default->modules->sortBy([['pivot.semester_no', 'asc'], ['module_code', 'asc']])->keyBy('module_code');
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
            $newTrack = $placement['offering_track'] ?? ($actualTracks->contains($baseTrack) ? $baseTrack : $actualTracks->first());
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
            $changes[] = [
                'code' => $code, 'name' => $module?->module_name ?? $placement['name'] ?? $unallocated->get($code)['name'] ?? $code,
                'reasons' => $reasons, 'semester' => $semester, 'default_terms' => $defaultTerms,
                'estimated_term' => $estimatedTerm,
                'moved' => $moved, 'in_default' => $module !== null,
                'credits' => $module?->credit_hours ?? $placement['credits'] ?? null,
                'status' => $exempted ? 'Exempted' : ($completed ? 'Already completed' : ($unallocated->has($code) ? 'Unallocated' : 'Not scheduled')),
                'offering_confirmed' => $placement && ! empty($newTrack) && $actualTracks->contains($newTrack)
                    && empty($placement['projected']) && ! in_array($placement['term'], $version->inputs['projected'][$code] ?? [], true),
                'projected' => $placement && ($placement['projected'] ?? false),
                'term' => $placement['term'] ?? null, 'credit' => $credit,
                'offering' => $newTrack !== null ? ($offering
                    ? implode(' · ', array_filter([$offering->program_code, $this->intakeLabel($offering), $offering->admission_intake]))
                    : (ctype_digit((string) $newTrack) ? 'Another intake template' : $newTrack)) : null,
                'note' => $unallocated->get($code)['reason'] ?? null,
            ];
        }

        return ['intake' => $this->intakeLabel($default) ?: 'Default intake',
            'admission' => $admission, 'rows' => $changes];
    }

    private function intakeLabel(StudyPlan $plan): string
    {
        return trim(preg_replace('/\s*·\s*import\s+#?\d+$/iu', '', (string) $plan->track));
    }
}
