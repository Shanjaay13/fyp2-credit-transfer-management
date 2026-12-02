<?php

namespace App\Services;

use App\Models\IntakeCohort;
use App\Models\StudyPlan;
use Illuminate\Support\Facades\DB;

class IntakeRotation
{
    private const MONTHS = [1 => 0, 5 => 1, 9 => 2];

    public function group(string $cohort): ?string
    {
        $intake = IntakeCohort::where('code', $cohort)->first();
        $reference = DB::table('intake_rotations')->first();
        $month = $intake ? match (strtolower(substr((string) $intake->intake_month, 0, 3))) {
            'jan' => 1, 'may' => 5, 'sep' => 9, default => null,
        } : null;
        if (! $reference || $month === null) {
            return null;
        }

        [$year, $startMonth] = array_map('intval', explode('-', $reference->reference_term));
        $distance = 3 * ($intake->year - $year) + self::MONTHS[$month] - self::MONTHS[$startMonth];

        return $distance % 2 === 0 ? $reference->reference_group : ($reference->reference_group === 'A' ? 'B' : 'A');
    }

    public function template(string $programme, string $cohort, string $group): ?StudyPlan
    {
        $term = $this->cohortTerm($cohort);

        return $this->programmePlans($programme, $cohort, $term)
            ->filter(fn (StudyPlan $plan) => $plan->intakeKey() === $group)
            ->sortByDesc(fn (StudyPlan $plan) => $plan->admission_intake === $cohort ? 2 : ($term && in_array($term, $plan->scheduledAdmissionTerms(), true) ? 1 : 0))
            ->first();
    }

    public function choices(string $programme, string $cohort): array
    {
        $term = $this->cohortTerm($cohort);
        if (! $term) {
            return [];
        }

        return $this->programmePlans($programme, $cohort, $term)
            ->filter(fn (StudyPlan $plan) => $plan->admission_intake === $cohort || in_array($term, $plan->scheduledAdmissionTerms(), true))
            ->map(fn (StudyPlan $plan) => $plan->intakeKey())->filter()->unique()->sort()->values()->all();
    }

    public function cohortTerm(string $cohort): ?string
    {
        $intake = IntakeCohort::where('code', $cohort)->first();
        $month = $intake ? array_search(strtolower(substr((string) $intake->intake_month, 0, 3)), [
            1 => 'jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec',
        ], true) : false;

        return $month ? sprintf('%04d-%02d', $intake->year, $month) : null;
    }

    private function programmePlans(string $programme, string $cohort, ?string $term): \Illuminate\Support\Collection
    {
        return StudyPlan::with('modules')->where('program_code', $programme)
            ->where('publication_status', 'published')->where('is_active', true)
            ->where(fn ($query) => $query->where('admission_intake', $cohort)->orWhereNull('admission_intake'))
            ->latest('updated_at')->latest('id')->get()
            ->filter(fn (StudyPlan $plan) => $plan->matchesAdmission($cohort, $term));
    }
}
