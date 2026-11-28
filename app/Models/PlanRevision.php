<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlanRevision extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['snapshot' => 'array', 'approved_at' => 'datetime', 'published_at' => 'datetime'];
    }

    public function plan()
    {
        return $this->belongsTo(StudyPlan::class, 'study_plan_id');
    }
}
