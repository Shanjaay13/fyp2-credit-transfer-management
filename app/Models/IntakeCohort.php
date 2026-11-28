<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IntakeCohort extends Model
{
    use \App\Models\Concerns\ExcludesDemoData;
    use SoftDeletes;
    protected $fillable = [
        'code',
        'name',
        'intake_month',
        'year',
        'is_active'
    ];

    public function students(): HasMany
    {
        return $this->hasMany(User::class, 'intake_semester', 'code');
    }
}
