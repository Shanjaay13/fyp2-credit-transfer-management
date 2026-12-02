<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ApplicationDocument extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    public function previewFormat(): ?string
    {
        $extension = strtolower(pathinfo($this->original_name, PATHINFO_EXTENSION));

        return match ($extension) {
            'pdf', 'jpg', 'jpeg', 'png' => 'inline',
            'xlsx', 'csv', 'docx' => $extension,
            default => null,
        };
    }

    public function application()
    {
        return $this->belongsTo(Application::class);
    }
}
