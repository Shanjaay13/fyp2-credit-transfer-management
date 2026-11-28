<?php

namespace App\Services;

use App\Models\Program;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class AcademicScope
{
    public static function programmes(User $user): Builder
    {
        $programmes = Program::query();
        if ($user->isAdmin()) {
            return $programmes;
        }
        if ($user->isDean() && filled($user->staff_faculty)) {
            return $programmes->where('department', $user->staff_faculty);
        }
        if ($user->isPD()) {
            return $programmes->whereIn('code', array_filter($user->assigned_programmes ?? [$user->program_code]));
        }

        return $programmes->whereRaw('1 = 0');
    }

    public static function includes(User $user, string $programme): bool
    {
        return self::programmes($user)->where('code', $programme)->exists();
    }

    public static function officer(User $user, string $task): void
    {
        abort_unless($user->isOfficer() && (! $user->delegated_by || in_array($task, $user->delegated_tasks ?? [], true)), 403);
    }
}
