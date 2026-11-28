<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentModuleOverride extends Model
{
    use SoftDeletes;
    protected $table = 'student_module_overrides';
    protected $fillable = ['student_id', 'module_id', 'override_type', 'semester_no', 'transfer_institution'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'module_id');
    }
}
