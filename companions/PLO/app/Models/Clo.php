<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Clo extends Model
{

    protected $fillable = ['module_id', 'clo_number', 'clo_desc'];

    // Relationship to module
    public function module()
    {
        return $this->belongsTo(Module::class);
    }

    // Get display name like "CLO1"
    public function getDisplayNameAttribute()
    {
        return "CLO{$this->clo_number}";
    }
    public function assessments()
    {
        return $this->belongsToMany(Assessment::class, 'assessment_clo');
    }
    public function plos()
    {
        return $this->belongsToMany(Plo::class, 'clo_plo');
    }
}
