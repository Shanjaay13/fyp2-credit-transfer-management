<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExemptionAssessment extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['automatically_prepared' => 'boolean', 'policy_snapshot' => 'array', 'eligibility_checks' => 'array', 'reviewed_at' => 'datetime', 'exemptions_approved_at' => 'datetime'];
    }

    public function rows()
    {
        return $this->hasMany(ExemptionAssessmentRow::class);
    }

    public function application()
    {
        return $this->belongsTo(Application::class);
    }

    public function plan()
    {
        return $this->belongsTo(StudyPlan::class, 'study_plan_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
