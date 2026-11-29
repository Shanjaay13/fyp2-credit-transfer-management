<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Module extends Model
{
    protected $table = 'modules';

    protected $fillable = [
        'module_code',
        'module_name',
        'semester_id',
        'num_assessments',
        'lect_id',
        'programme_id',
    ];

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class, 'lect_id');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class, 'module_id');
    }

    public function clos()
    {
        return $this->hasMany(Clo::class, 'module_id'); // Changed from AssessmentClo
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

        public function programmes()
    {
        return $this->belongsTo(Programme::class);
    }
}
