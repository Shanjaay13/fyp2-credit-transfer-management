<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Result extends Model
{
    use HasFactory;
    
    protected $table = 'results';

    protected $fillable = [
        'std_id',
        'assessment_id',
        'o_marks',
        'w_marks',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'std_id');
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_id');
    }
}
