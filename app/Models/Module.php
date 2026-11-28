<?php

namespace App\Models;

use App\Models\Concerns\ExcludesDemoData;
use App\Services\PlanGovernance;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Module extends Model
{
    use ExcludesDemoData;
    use SoftDeletes;

    protected $fillable = ['module_code', 'module_name', 'credit_hours', 'classification_id', 'prerequisite_module_id'];

    protected $appends = ['code', 'name'];

    protected static function booted(): void
    {
        static::updating(function ($module) {
            foreach ($module->studyPlans()->withTrashed()->get() as $plan) {
                PlanGovernance::editable($plan);
            }
        });
        static::deleting(function ($module) {
            foreach ($module->studyPlans()->withTrashed()->get() as $plan) {
                PlanGovernance::editable($plan);
            }
        });
    }

    public function getCodeAttribute(): ?string
    {
        return $this->attributes['module_code'] ?? null;
    }

    public function getNameAttribute(): ?string
    {
        return $this->attributes['module_name'] ?? null;
    }

    public function classification(): BelongsTo
    {
        return $this->belongsTo(MqaClassification::class, 'classification_id');
    }

    public function prerequisite(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'prerequisite_module_id');
    }

    public function studyPlans(): BelongsToMany
    {
        return $this->belongsToMany(StudyPlan::class, 'study_plan_module')
            ->withPivot('semester_no')->wherePivotNull('deleted_at');
    }

    public function academicRecords(): HasMany
    {
        return $this->hasMany(AcademicRecord::class);
    }
}
