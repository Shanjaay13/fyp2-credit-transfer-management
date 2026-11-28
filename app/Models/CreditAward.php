<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CreditAward extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['items' => 'array', 'policy_snapshot' => 'array', 'revoked_at' => 'datetime'];
    }
}
