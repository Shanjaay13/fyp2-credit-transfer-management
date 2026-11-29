<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentClo extends Model
{
    protected $table = 'assessment_clo';

    protected $fillable = [
        'assessment_id',
        'clo_id',
    ];

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'module_id');
    }

    public function plos()
    {
        return $this->belongsToMany(Plo::class, 'clo_plo', 'clo_id', 'plo_id');
    }
}
