<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CurriculumImport extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['extracted' => 'array', 'confirmed' => 'array', 'approved_at' => 'datetime'];
    }

    public function plans()
    {
        return $this->hasMany(StudyPlan::class);
    }
}
