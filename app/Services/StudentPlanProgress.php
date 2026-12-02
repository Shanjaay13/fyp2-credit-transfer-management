<?php

namespace App\Services;

use App\Models\Application;
use App\Models\User;

class StudentPlanProgress
{
    public function for(User $student): array
    {
        $case = Application::where('user_id', $student->id)->latest('id')->first();
        $rotation = app(IntakeRotation::class);
        $admissionTerm = $student->intake_semester ? $rotation->cohortTerm($student->intake_semester) : null;
        $group = \Illuminate\Support\Str::after((string) $student->intake_type, 'Intake ');
        $plan = $student->intake_semester && $student->program_code && $group
            ? $rotation->template($student->program_code, $student->intake_semester, $group) : null;
        $plan ??= $student->studyPlan;
        $published = $case?->publishedPersonalPlan();
        $modules = $plan?->modules()->with('prerequisite')->orderByPivot('semester_no')->get() ?? collect();
        $results = $student->academicRecords()->with('module')->latest('id')->get()->groupBy('module_id');
        $assessment = $case?->reviewedAssessment();
        $mappings = $assessment?->status === 'reviewed' && $assessment->exemptions_approved_at
            ? $assessment->rows()->get()->keyBy('module_id') : collect();
        $passedCodes = [];
        $earned = $transferred = 0;
        $rows = [];
        foreach ($modules as $module) {
            $attempts = $results->get($module->id, collect());
            $passed = $attempts->first(fn ($row) => $row->source_system !== 'credit_transfer' && $row->is_latest_passing_attempt && $row->grade !== 'F' && $row->grade !== 'EX');
            $mapped = $mappings->get($module->id);
            $credited = $mapped
                ? ($mapped->decision === 'recommend' && $mapped->credit_kind === 'credit' ? (float) $mapped->exempted_credits : 0)
                : ($attempts->contains('source_system', 'credit_transfer') ? (float) $module->credit_hours : 0);
            $credited = min($module->credit_hours, $credited);
            if ($passed || $credited >= $module->credit_hours) {
                $passedCodes[] = $module->module_code;
            }
            if ($passed) {
                $earned += $module->credit_hours;
            } else {
                $transferred += $credited;
            }
            $status = match (true) {
                (bool) $passed => 'Passed',
                $credited >= $module->credit_hours => 'Credit Transferred',
                $mapped?->decision === 'clarify' => 'Pending further information',
                $credited > 0 => 'Partial transfer',
                $attempts->contains(fn ($attempt) => in_array(strtoupper($attempt->grade), ['IP','IN PROGRESS'], true)) => 'In Progress',
                $attempts->contains('grade', 'F') => 'Failed / outstanding',
                default => 'Planned',
            };
            $cohortOfferings = json_decode($module->pivot->cohort_offerings ?? '[]', true);
            $rows[] = ['module' => $module, 'status' => $status, 'transfer' => $passed ? 0 : $credited,
                'cohort_terms' => $cohortOfferings[$admissionTerm] ?? [],
                'grade' => $passed?->grade ?? $attempts->first()?->grade,
                'prerequisites' => $module->pivot->prerequisites === null ? array_filter([$module->prerequisite?->module_code]) : json_decode($module->pivot->prerequisites, true)];
        }

        foreach ($rows as &$row) {
            $row['unmet'] = array_values(array_diff($row['prerequisites'], $passedCodes));
        }
        unset($row);
        $draft = (bool) $case?->personalPlans()->whereNull('published_at')->whereIn('status', ['draft', 'approved'])->exists();
        $stale = $published && ! $case->personalPlanMatches($published);

        return ['case' => $case, 'modules' => $rows, 'default' => $plan, 'personal' => $published,
            'earned' => $earned, 'transferred' => $transferred, 'counted' => $earned + $transferred,
            'remaining' => max(0, $student->requiredCreditTotal() - $earned - $transferred),
            'status' => $published ? ($stale ? 'Published · review needed' : 'Published') : ($draft ? 'Draft' : ($student->student_type !== 'Credit Transfer' && $plan ? 'Default intake plan' : 'Unpublished'))];
    }
}
