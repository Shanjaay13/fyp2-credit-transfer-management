<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CloPlo extends Model
{
    protected $table = 'clo_plo';
    public $timestamps = false;
    
    protected $fillable = [
        'clo_id',
        'plo_id'
    ];

    public function clo()
    {
        return $this->belongsTo(Clo::class);
    }

    public function plo()
    {
        return $this->belongsTo(Plo::class);
    }
}
