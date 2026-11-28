<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;

class StudentPerformance
{
    public function semesters(User $student): array
    {
        $attempts = $student->academicRecords()->with('module')
            ->where('source_system', '!=', 'credit_transfer')->where('grade', '!=', 'EX')->orderBy('id')->get()
            ->filter(fn ($attempt) => $attempt->module);
        $points = $credits = 0;

        return $attempts->groupBy('completion_semester')->sortKeysUsing(fn ($a, $b) => $this->termKey($a) <=> $this->termKey($b))
            ->map(function ($results, $label) use (&$points, &$credits) {
                $graded = $results->filter(fn ($attempt) => preg_match('/^(?:[A-E][+-]?|F)$/i', $attempt->grade)
                    && is_numeric($attempt->grade_points) && $attempt->grade_points >= 0 && $attempt->grade_points <= 4);
                $hours = $graded->sum(fn ($attempt) => $attempt->module->credit_hours);
                $weighted = $graded->sum(fn ($attempt) => $attempt->grade_points * $attempt->module->credit_hours);
                $points += $weighted;
                $credits += $hours;

                return ['label' => $label ?: 'Unspecified semester', 'gpa' => $hours ? round($weighted / $hours, 2) : null,
                    'cgpa' => $credits ? round($points / $credits, 2) : null, 'results' => $results, 'attempted' => $hours,
                    'recorded' => $results->unique('module_id')->sum(fn ($attempt) => $attempt->module->credit_hours),
                    'earned' => $results->where('is_latest_passing_attempt', true)->unique('module_id')->sum(fn ($attempt) => $attempt->module->credit_hours)];
            })->values()->all();
    }

    private function termKey(string $label): string
    {
        $label = trim($label);
        if (preg_match('/^\d{4}-\d{2}$/', $label)) {
            return $label;
        }
        if (preg_match('/^([a-z]{3})[a-z]*[\s-]*(\d{2}|\d{4})$/i', $label, $match)) {
            $month = array_search(strtolower($match[1]), ['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'], true);
            if ($month !== false) {
                $year = (int) $match[2] + (strlen($match[2]) === 2 ? 2000 : 0);
                return sprintf('%04d-%02d', $year, $month + 1);
            }
        }
        if (preg_match('/^semester\s+(\d+)$/i', $label, $match)) {
            return sprintf('9998-%06d', (int) $match[1]);
        }

        return '9999-'.$label;
    }

    public function nextModules(array $summary): array
    {
        $modules = collect($summary['modules'])->whereNotIn('status', ['Passed', 'Credit Transferred'])->keyBy(fn ($row) => $row['module']->module_code);
        $today = now()->format('Y-m');
        if ($summary['personal']) {
            $placements = collect($summary['personal']->proposal['allocations'] ?? [])
                ->filter(fn ($row) => $row['term'] >= $today && $modules->has($row['code']))->sortBy('term');
        } else {
            $placements = $modules->flatMap(fn ($row, $code) => collect($row['cohort_terms'])
                ->filter(fn ($term) => $term >= $today)->map(fn ($term) => ['term' => $term, 'code' => $code]))->sortBy('term');
        }
        $first = $placements->first()['term'] ?? null;

        return ['term' => $first ? CarbonImmutable::createFromFormat('!Y-m', $first)->format('F Y') : null,
            'modules' => $placements->where('term', $first)->pluck('code')->unique()->map(fn ($code) => $modules[$code])->all()];
    }
}
