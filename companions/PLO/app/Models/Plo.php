<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Plo extends Model
{
    protected $fillable = ['plo_code', 'description'];
    public function getCodeAttribute()
    {
        return $this->plo_code;
    }
    public function clos()
    {
        return $this->belongsToMany(Clo::class, 'clo_plo');
    }
}
