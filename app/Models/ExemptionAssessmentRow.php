<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExemptionAssessmentRow extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['additional_sources' => 'array'];
    }

    public static function sources(array $row): array
    {
        return [\Illuminate\Support\Arr::only($row, ['source_code', 'source_title', 'source_credits', 'source_grade', 'source_scale']),
            ...($row['additional_sources'] ?? [])];
    }

    public function module()
    {
        return $this->belongsTo(Module::class);
    }
}
