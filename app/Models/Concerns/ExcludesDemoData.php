<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait ExcludesDemoData
{
    public static function bootExcludesDemoData(): void
    {
        static::addGlobalScope('exclude_demo', fn (Builder $query) => $query->where($query->getModel()->qualifyColumn('data_origin'), '!=', 'confirmed_demo'));
    }
}
