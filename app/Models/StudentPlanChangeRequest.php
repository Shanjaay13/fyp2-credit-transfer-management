<?php

namespace App\Models;

use App\Services\AcademicScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentPlanChangeRequest extends Model
{
    protected $guarded = ['id'];

    public function scopeForReviewer(Builder $query, User $actor): Builder
    {
        return $query->where('reviewer_id', $actor->id)
            ->whereIn('program_code', AcademicScope::programmes($actor)->select('code'))
            ->whereHas('student', fn ($student) => $student->where('role_id', 4)
                ->whereColumn('users.program_code', 'student_plan_change_requests.program_code'));
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class)->withTrashed();
    }
}
