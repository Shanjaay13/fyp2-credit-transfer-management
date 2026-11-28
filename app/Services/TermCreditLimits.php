<?php

namespace App\Services;

use App\Models\Program;
use Illuminate\Support\Facades\DB;

class TermCreditLimits
{
    public function settings(bool $lock = false): array
    {
        $row = DB::table('term_credit_limits')->where('id', 1)
            ->when($lock, fn ($query) => $query->lockForUpdate())->first();

        return [
            'default_limit' => $row?->default_limit,
            'type_limits' => json_decode($row?->type_limits ?? '[]', true),
        ];
    }

    public function forProgramme(Program $programme): array
    {
        $settings = $this->settings();
        $typeLimit = $settings['type_limits'][mb_strtolower(trim((string) $programme->level))] ?? null;

        return match (true) {
            $typeLimit !== null => ['limit' => $typeLimit, 'source' => $programme->level.' credit limit'],
            $settings['default_limit'] !== null => ['limit' => $settings['default_limit'], 'source' => 'University-wide credit limit'],
            default => ['limit' => $programme->planning_rules['max_credits'] ?? null, 'source' => 'Programme credit limit'],
        };
    }
}
