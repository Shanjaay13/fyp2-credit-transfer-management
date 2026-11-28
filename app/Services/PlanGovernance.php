<?php

namespace App\Services;

use App\Models\CurriculumImport;
use App\Models\PlanRevision;
use App\Models\StudyPlan;

class PlanGovernance
{
    public static function assertEditable(StudyPlan $plan): void
    {
        abort_if($plan->curriculum_import_id && CurriculumImport::whereKey($plan->curriculum_import_id)->where('status', 'approved')->exists(), 422, 'This confirmed curriculum is versioned. Import and confirm a new version instead of editing its modules.');
        abort_if(in_array($plan->publication_status, ['approved', 'published'], true), 422, 'This plan is locked. Duplicate it to create a new draft.');
    }

    public static function editable(StudyPlan $plan): void
    {
        self::assertEditable($plan);
        PlanRevision::where('study_plan_id', $plan->id)->where('status', 'draft')->update(['status' => 'superseded']);
    }
}
