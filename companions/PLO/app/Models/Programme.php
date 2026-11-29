<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Programme extends Model
{
    public $incrementing = false; // Because your primary key is a string (like "DIT")
    protected $keyType = 'string'; // Tell Eloquent the primary key is string-based

    protected $fillable = ['id', 'full_name']; // Or ['id', 'full_name'] depending on your column name

    public function students()
    {
        return $this->hasMany(Student::class, 'programme', 'short_form');
    }

    public function modules()
    {
        return $this->hasMany(Module::class, 'programme', 'short_form');
    }
}
