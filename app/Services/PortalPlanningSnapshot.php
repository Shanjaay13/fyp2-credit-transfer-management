<?php

namespace App\Services;

use App\Models\AcademicRecord;
use App\Models\Application;
use App\Models\ExemptionAssessment;
use App\Models\Program;
use App\Models\StudyPlan;

class PortalPlanningSnapshot
{
    public function build(Application $case, ExemptionAssessment $assessment): array
    {
        abort_unless($case->handoffIsCurrent() && $case->reviewedAssessment()?->id === $assessment->id
            && $assessment->status === 'reviewed' && $assessment->exemptions_approved_at, 422, 'The assigned PD must complete the current assessment.');
        $group = \Illuminate\Support\Str::after($case->intake_type, 'Intake ');
        $rotation = app(IntakeRotation::class);
        $earliestTerm = $rotation->cohortTerm($case->intake);
        $base = $case->student?->studyPlan ?? $rotation->template($case->program_code, $case->intake, $group);
        $base ??= $case->student?->studyPlan ?? $assessment->plan;
        abort_unless($base && $base->program_code === $case->program_code, 422, 'Publish a default plan for this intake group.');
        if (! $case->registered_at) {
            abort_unless($base->is_active && $base->publication_status === 'published' && $base->intakeKey() === $group
                && $base->matchesAdmission($case->intake, $earliestTerm), 422, 'Publish the receiving programme’s template for this intake group before generating the plan.');
        }
        abort_unless($assessment->rows()->where('decision', 'recommend')->get()->every(fn ($row) => $base->modules->contains('id', $row->module_id)),
            422, 'The default curriculum changed. Review accepted mappings against the current receiving plan.');
        $programme = Program::where('code', $case->program_code)->firstOrFail();
        $rules = $programme->planning_rules ?? [];
        $limit = app(TermCreditLimits::class)->forProgramme($programme)['limit'];
        if ($limit !== null) {
            $rules['max_credits'] = $limit;
        }
        $offeringProgrammes = [$case->program_code, ...($rules['cross_programmes'] ?? [])];
        $published = StudyPlan::whereIn('program_code', $offeringProgrammes)->where('publication_status', 'published')
            ->with('modules.prerequisite')->latest('id')->get()
            ->unique(fn ($plan) => implode('|', [$plan->program_code, $plan->admission_intake ?? $plan->year, $plan->curriculum_track_key ?? $plan->track]))
            ->filter(fn ($plan) => $plan->program_code !== $case->program_code || ($rules['cross_cohort'] ?? false)
                || (($plan->curriculum_track_key ?? $plan->track) === ($base->curriculum_track_key ?? $base->track)
                    && $plan->admission_intake === $base->admission_intake))
            ->sortBy('id')->values();
        $hasReplacement = $published->contains(fn ($plan) => $plan->program_code === $base->program_code
            && $plan->admission_intake === $base->admission_intake
            && ($plan->curriculum_track_key ?? $plan->track) === ($base->curriculum_track_key ?? $base->track));
        if (! $published->contains('id', $base->id)) {
            $published->prepend($base);
        }
        $withoutOldOfferings = $base->trashed() || ($hasReplacement && ! $published->slice(1)->isEmpty() && $published->slice(1)->contains(
            fn ($plan) => $plan->id > $base->id && $plan->program_code === $base->program_code && $plan->admission_intake === $base->admission_intake
                && ($plan->curriculum_track_key ?? $plan->track) === ($base->curriculum_track_key ?? $base->track)
        ));
        $tracks = [];
        $projected = [];
        foreach ($published as $plan) {
            $retainedOnly = $plan->id === $base->id && $withoutOldOfferings;
            $tracks[] = ['key' => (string) $plan->id, 'program_code' => $case->program_code, 'offering_programme' => $plan->program_code, 'study_plan_id' => $plan->id,
                'modules' => $plan->modules->sortBy('module_code')->map(function ($module) use ($rules, &$projected, $retainedOnly) {
                    $pivot = $module->pivot;
                    $offerings = ! $retainedOnly && $pivot->offered_terms ? json_decode($pivot->offered_terms, true) : [];
                    if (($rules['allow_projected'] ?? false) && $rules['confirmed_through'] && $offerings) {
                        $seed = array_values(array_filter($offerings, fn ($term) => $term <= $rules['confirmed_through']));
                        // Extend only known same-month patterns beyond the confirmed calendar.
                        foreach ($seed as $term) {
                            for ($offset = 1; $offset <= 3; $offset++) {
                                $future = ((int) substr($term, 0, 4) + $offset).substr($term, 4);
                                if ($future > $rules['confirmed_through'] && ! in_array($future, $offerings, true)) {
                                    $offerings[] = $future;
                                    $projected[$module->module_code][] = $future;
                                }
                            }
                        }
                    }
                    return ['code' => $module->module_code, 'name' => $module->module_name, 'credits' => (int) $module->credit_hours,
                        'semester' => $pivot->semester_no, 'offerings' => $offerings,
                        'prerequisites' => $pivot->prerequisites !== null ? json_decode($pivot->prerequisites, true) : array_values(array_filter([$module->prerequisite?->module_code]))];
                })->values()->all()];
        }
        $confirmed = [];
        foreach ($published as $plan) {
            if ($plan->id === $base->id && $withoutOldOfferings) {
                continue;
            }
            foreach ($plan->modules as $module) {
                foreach (json_decode($module->pivot->offered_terms ?? '[]', true) as $term) {
                    $confirmed[$module->module_code][] = $term;
                }
            }
        }
        foreach ($projected as $code => $terms) {
            $projected[$code] = array_values(array_unique(array_diff($terms, $confirmed[$code] ?? [])));
        }
        $completed = $case->user_id ? AcademicRecord::where('student_id', $case->user_id)->where('source_system', '!=', 'credit_transfer')
            ->where('is_latest_passing_attempt', true)->whereNotIn('grade', ['F', 'EX'])->with('module')->orderBy('id')->get() : collect();

        return [
            'earliest_term' => $earliestTerm,
            'portal_version' => 1, 'application' => $case->id, 'programme' => $case->program_code, 'handoff' => $case->handoff_fingerprint,
            'assessment' => $assessment->id, 'base_plan_id' => $base->id, 'default_group' => $group,
            'rules' => $rules, 'projected' => $projected,
            'rows' => $assessment->rows()->with('module')->orderBy('id')->get()->map(fn ($row) => [
                'code' => $row->module?->module_code, 'credits' => $row->credit_kind === 'credit' ? (float) $row->exempted_credits : 0,
                'target_credits' => (float) $row->module?->credit_hours, 'decision' => $row->decision,
            ])->all(),
            'completed' => $completed->map(fn ($row) => ['code' => $row->module?->module_code, 'grade' => $row->grade])->all(),
            'confirmed' => ['tracks' => $tracks],
        ];
    }
}
