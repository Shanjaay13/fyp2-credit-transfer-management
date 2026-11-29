<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasFactory;

    protected $table = 'students';

    protected $fillable = [
        'student_id',
        'student_name',
        'semester_id',
        'programme',
    ];

    public function results(): HasMany
    {
        return $this->hasMany(Result::class, 'std_id');
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function programme()
    {
        return $this->belongsTo(Programme::class, 'programme');
    }
}
