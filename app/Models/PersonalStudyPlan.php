<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PersonalStudyPlan extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['publish_on_activation' => 'boolean', 'inputs' => 'array', 'proposal' => 'array', 'approved_at' => 'datetime', 'published_at' => 'datetime'];
    }

    public function reviewFingerprint(): string
    {
        return hash('sha256', json_encode([$this->input_hash, $this->proposal, $this->status]));
    }

    public function application()
    {
        return $this->belongsTo(Application::class);
    }

    public function curriculum()
    {
        return $this->belongsTo(CurriculumImport::class, 'curriculum_import_id');
    }

    public function assessment()
    {
        return $this->belongsTo(ExemptionAssessment::class, 'exemption_assessment_id');
    }

    public function reviewNotes()
    {
        return $this->hasMany(StudyPlanReviewNote::class);
    }
}
