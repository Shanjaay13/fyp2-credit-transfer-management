<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CreditImportDraft extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['rows' => 'array'];
    }
}
