<?php

namespace App\Support;

use Carbon\CarbonImmutable;

class StudyPlanMatrix
{
    public static function standardYears(iterable $rows): array
    {
        $groups = collect($rows)->groupBy('semester');
        $semesters = [];
        for ($semester = 1; $semester <= 9; $semester++) {
            $modules = $groups->get($semester, collect());
            $terms = $modules->pluck('cohort_terms')->filter()->flatten()->unique();
            $number = ($semester - 1) % 3 + 1;
            $date = $terms->count() === 1 ? CarbonImmutable::createFromFormat('!Y-m', $terms->first())->format('M-y') : null;
            $semesters[] = ['semester' => $semester, 'label' => 'Sem '.$number.($date ? ' ('.$date.')' : ''),
                'rows' => $modules->values()->all(), 'credits' => $modules->sum('credits')];
        }

        return array_chunk($semesters, 3);
    }

    public static function years(array $proposal, array $availableTerms = []): array
    {
        $scheduled = collect($proposal['allocations'] ?? [])->groupBy('term')->sortKeys();
        if ($scheduled->isEmpty()) {
            return [];
        }

        $requestedTerms = $scheduled->keys()->merge($availableTerms)->unique()->sort()->values();
        $start = min($proposal['start'] ?? $requestedTerms->first(), $requestedTerms->first());
        $last = $requestedTerms->last();
        $cursor = CarbonImmutable::createFromFormat('!Y-m', $start);
        $terms = [];
        while ($cursor->format('Y-m') <= $last) {
            $terms[] = $cursor->format('Y-m');
            $cursor = $cursor->addMonthsNoOverflow(4);
        }
        // Older plans can use a different teaching calendar.
        $slots = max(9, (int) ceil(count($terms) / 3) * 3);
        if ($requestedTerms->diff($terms)->isNotEmpty()) {
            $terms = $requestedTerms->all();
            $slots = max(9, (int) ceil(count($terms) / 3) * 3);
        } else {
            while (count($terms) < $slots) {
                $terms[] = $cursor->format('Y-m');
                $cursor = $cursor->addMonthsNoOverflow(4);
            }
        }

        $semesters = [];
        foreach (array_pad($terms, $slots, null) as $index => $term) {
            $rows = $scheduled->get($term, collect());
            $label = 'Sem '.($index % 3 + 1);
            if ($term) {
                $label .= ' ('.CarbonImmutable::createFromFormat('!Y-m', $term)->format('M-y').')';
            }
            $semesters[] = ['label' => $label, 'term' => $term, 'rows' => $rows->all(), 'credits' => $rows->sum('credits')];
        }

        return array_chunk($semesters, 3);
    }

    public static function moduleLabel(array $row): string
    {
        $label = $row['code'].' · '.$row['name'];
        if (! empty($row['projected'])) {
            $label .= ' (Projected)';
        }
        if (! empty($row['conditional'])) {
            $label .= ' (Conditional · pass '.implode(', ', $row['conditional']).' first)';
        }

        return $label;
    }

    public static function write($file, array $proposal, bool $scheduleOnly = false): void
    {
        foreach (self::years($proposal) as $year => $semesters) {
            $headings = ['Year '.($year + 1)];
            foreach ($semesters as $semester) {
                array_push($headings, $semester['label'], $scheduleOnly ? 'Credit hours' : 'Credit');
            }
            fputcsv($file, $headings, ',', '"', '');
            $rowCount = max(array_map(fn ($semester) => count($semester['rows']), $semesters));
            for ($index = 0; $index < $rowCount; $index++) {
                $cells = [''];
                foreach ($semesters as $semester) {
                    $row = $semester['rows'][$index] ?? null;
                    $label = '';
                    if ($row) {
                        $label = $scheduleOnly ? $row['code'].' · '.$row['name'] : self::moduleLabel($row);
                    }
                    array_push($cells, $label, $row['credits'] ?? '');
                }
                fputcsv($file, $cells, ',', '"', '');
            }
            $totals = [''];
            foreach ($semesters as $semester) {
                array_push($totals, 'Semester total', $semester['credits']);
            }
            fputcsv($file, $totals, ',', '"', '');
            if ($scheduleOnly) {
                fputcsv($file, [''], ',', '"', '');
            }
        }
        if ($scheduleOnly) {
            fputcsv($file, ['Total scheduled credits', collect($proposal['allocations'] ?? [])->sum('credits')], ',', '"', '');

            return;
        }
        fputcsv($file, ['Scheduled credits', $proposal['scheduled_credits'] ?? 0], ',', '"', '');
        if (! empty($proposal['exempted'])) {
            fputcsv($file, ['Exempted modules', implode(', ', $proposal['exempted'])], ',', '"', '');
        }
        foreach ($proposal['unallocated'] ?? [] as $row) {
            fputcsv($file, ['Unallocated', $row['code'].' · '.$row['reason']], ',', '"', '');
        }
    }
}
