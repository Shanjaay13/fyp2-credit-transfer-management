<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MqaClassification extends Model
{
    protected $table = 'mqa_classifications';
    protected $fillable = ['id', 'name', 'min_credits'];

    public function modules(): HasMany
    {
        return $this->hasMany(Module::class, 'classification_id');
    }
}
