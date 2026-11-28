<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcademicRecord extends Model
{
    use SoftDeletes;

    protected $table = 'academic_records';

    protected $fillable = [
        'credit_award_id', 'source_system', 'source_reference', 'source_payload_hash', 'source_synced_at',
        'student_id',
        'module_id',
        'grade',
        'grade_points',
        'completion_semester',
        'is_latest_passing_attempt',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('verified_source', function (Builder $query) {
            $query->where(function ($sources) {
                $sources->whereIn('academic_records.source_system', ['plo_api', 'plo_database'])->orWhere(function ($awarded) {
                    $awarded->where('academic_records.source_system', 'credit_transfer')->whereIn('credit_award_id', CreditAward::where('status', 'approved')->select('id'));
                });
                if (app()->environment(['local', 'testing'])) {
                    $sources->orWhere(function ($test) {
                        $test->where('academic_records.source_system', 'local_test')->whereIn('student_id', User::withoutGlobalScopes()
                            ->whereIn('data_origin', ['demo_account', 'local_test'])->whereNull('deleted_at')->select('id'));
                    });
                }
            });
        });
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'module_id');
    }
}
