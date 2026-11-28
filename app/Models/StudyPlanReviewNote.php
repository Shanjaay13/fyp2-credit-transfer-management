<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudyPlanReviewNote extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function plan()
    {
        return $this->belongsTo(PersonalStudyPlan::class, 'personal_study_plan_id')->withTrashed();
    }

    public function resolutionPlan()
    {
        return $this->belongsTo(PersonalStudyPlan::class, 'resolution_plan_id')->withTrashed();
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }
}
