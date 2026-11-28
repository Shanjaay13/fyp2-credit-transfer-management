<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Program extends Model
{
    use \App\Models\Concerns\ExcludesDemoData;
    use SoftDeletes;
    protected $fillable = [
        'code',
        'name',
        'level',
        'department',
        'total_required_credits',
        'is_active'
    ];

    protected $casts = ['planning_rules' => 'array'];

    public function studyPlans(): HasMany
    {
        return $this->hasMany(StudyPlan::class, 'program_code', 'code');
    }

    public function students(): HasMany
    {
        return $this->hasMany(User::class, 'program_code', 'code');
    }
}
