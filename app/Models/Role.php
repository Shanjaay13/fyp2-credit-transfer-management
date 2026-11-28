<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const ADMIN = 1;
    public const DEAN_PD = 2;
    public const PROGRAM_DIRECTOR = 2;
    public const LECTURER = 3;
    public const STUDENT = 4;
    public const OFFICER = 5;
    public const CREDIT_TRANSFER_ADMIN = 6;
    public const ADMISSIONS_ADMIN = 6;

    protected $fillable = ['id', 'name'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
