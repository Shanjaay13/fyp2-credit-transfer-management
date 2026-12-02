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
        $proposed = $assessment->automatically_prepared && $assessment->id === $case->preparedAssessment()?->id;
        $reviewed = $case->reviewedAssessment()?->id === $assessment->id
            && $assessment->status === 'reviewed' && $assessment->exemptions_approved_at;
        abort_unless($assessment->application_id === $case->id && $case->handoffIsCurrent() && ($proposed || $reviewed),
            422, 'The case needs a current proposed or reviewed assessment.');
        $group = \Illuminate\Support\Str::after($case->intake_type, 'Intake ');
        $rotation = app(IntakeRotation::class);
        $earliestTerm = $rotation->cohortTerm($case->intake);
        $base = $rotation->template($case->program_code, $case->intake, $group);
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
        // The home intake defines requirements. Other active intake calendars can supply teaching terms
        // for those same modules, even when their students entered in a different cohort.
        $programmes = [$case->program_code, ...($rules['cross_programmes'] ?? [])];
        $published = StudyPlan::whereIn('program_code', $programmes)
            ->where('publication_status', 'published')->where('is_active', true)
            ->with('modules.prerequisite')->latest('updated_at')->latest('id')->get()
            ->unique(fn (StudyPlan $plan) => implode('|', [$plan->program_code, $plan->admission_intake ?? $plan->year, $plan->intakeKey() ?? $plan->track]));
        $baseOffers = $published->contains('id', $base->id);
        $homeCodes = $base->modules->pluck('module_code')->flip();
        $tracks = $published->reject(fn (StudyPlan $plan) => $plan->id === $base->id)->sortBy('id')
            ->prepend($base)->map(function (StudyPlan $plan) use ($base, $baseOffers, $homeCodes, $case) {
                $home = $plan->id === $base->id;
                $modules = $plan->modules->filter(fn ($module) => $home || $homeCodes->has($module->module_code))
                    ->sortBy('module_code')->map(function ($module) use ($home, $baseOffers) {
                        $pivot = $module->pivot;
                        $offerings = $home && ! $baseOffers ? [] : (json_decode($pivot->offered_terms ?? '[]', true) ?? []);
                        $offerings = array_values(array_filter(array_unique($offerings), fn ($term) =>
                            preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $term)));

                        return ['code' => $module->module_code, 'name' => $module->module_name, 'credits' => (int) $module->credit_hours,
                            'semester' => $pivot->semester_no, 'offerings' => $offerings,
                            'prerequisites' => $pivot->prerequisites !== null ? json_decode($pivot->prerequisites, true)
                                : array_values(array_filter([$module->prerequisite?->module_code]))];
                    });
                if (! $home) {
                    $modules = $modules->filter(fn ($module) => $module['offerings'] !== []);
                }

                return ['key' => (string) $plan->id, 'program_code' => $case->program_code, 'offering_programme' => $plan->program_code,
                    'study_plan_id' => $plan->id, 'modules' => $modules->values()->all()];
            })->filter(fn ($track) => $track['study_plan_id'] === $base->id || $track['modules'] !== [])
            ->sortBy('study_plan_id')->values()->all();
        $completed = $case->user_id ? AcademicRecord::where('student_id', $case->user_id)->where('source_system', '!=', 'credit_transfer')
            ->where('is_latest_passing_attempt', true)->whereNotIn('grade', ['F', 'EX'])->with('module')->orderBy('id')->get() : collect();

        return [
            'earliest_term' => $earliestTerm,
            'portal_version' => 1, 'application' => $case->id, 'programme' => $case->program_code, 'handoff' => $case->handoff_fingerprint,
            'assessment' => $assessment->id, 'base_plan_id' => $base->id, 'default_group' => $group,
            'rules' => $rules, 'projected' => [],
            'rows' => $assessment->rows()->with('module')->orderBy('id')->get()->map(fn ($row) => [
                'code' => $row->module?->module_code, 'credits' => $row->credit_kind === 'credit' ? (float) $row->exempted_credits : 0,
                'target_credits' => (float) $row->module?->credit_hours, 'decision' => $row->decision,
            ])->all(),
            'completed' => $completed->map(fn ($row) => ['code' => $row->module?->module_code, 'grade' => $row->grade])->all(),
            'confirmed' => ['tracks' => $tracks],
        ];
    }
}
