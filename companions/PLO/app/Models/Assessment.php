<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assessment extends Model
{
    protected $table = 'assessments';

    protected $fillable = [
        'module_id',
        'assessment_name',
        'weightage',
        'is_final' // Add this line

    ];

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'module_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(Result::class, 'assessment_id');
    }

    public function clos()
    {
        return $this->belongsToMany(Clo::class, 'assessment_clo');
    }

    protected $casts = [
        'o_marks' => 'float',
        'w_marks' => 'float',
    ];
}
