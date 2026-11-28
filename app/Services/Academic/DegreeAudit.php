<?php

namespace App\Services\Academic;

use App\Models\AcademicRecord;
use App\Models\CurriculumImport;
use App\Models\Module;
use App\Models\User;

class DegreeAudit
{
    public function records(User $student)
    {
        return AcademicRecord::where('student_id', $student->id)->with('module.classification', 'module.prerequisite')->get();
    }

    public function applicable(User $student, $records)
    {
        $ids = $student->studyPlan?->modules->pluck('id')->all() ?? [];

        return $records->filter(fn ($r) => in_array($r->module_id, $ids) && ($r->is_latest_passing_attempt || $r->grade === 'EX'))->unique('module_id');
    }

    public function prerequisites(User $student, Module $m, array $passed): array
    {
        $plan = $student->studyPlan;
        $import = $plan?->curriculum_import_id ? CurriculumImport::find($plan->curriculum_import_id) : null;
        $track = collect($import?->confirmed['tracks'] ?? [])->firstWhere('study_plan_id', $plan?->id);
        $definition = collect($track['modules'] ?? [])->firstWhere('code', $m->module_code);
        if ($definition) {
            $required = Module::whereIn('module_code', $definition['prerequisites'])->pluck('id', 'module_code')->all();

            return ['met' => count($required) === count($definition['prerequisites']) && ! array_diff(array_values($required), $passed), 'names' => implode(', ', $definition['prerequisites'])];
        }

        $link = $plan?->modules->firstWhere('id', $m->id);
        if ($link?->pivot->prerequisites !== null) {
            $codes = json_decode($link->pivot->prerequisites, true) ?? [];
            $ids = Module::whereIn('module_code', $codes)->pluck('id')->all();

            return ['met' => count($ids) === count($codes) && ! array_diff($ids, $passed), 'names' => implode(', ', $codes)];
        }

        return ['met' => ! $m->prerequisite_module_id || in_array($m->prerequisite_module_id, $passed), 'names' => $m->prerequisite?->module_code ?? ''];
    }
}
