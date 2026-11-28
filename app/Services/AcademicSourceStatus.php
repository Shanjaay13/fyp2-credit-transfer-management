<?php

namespace App\Services;

use App\Models\AcademicRecord;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AcademicSourceStatus
{
    public function get(): array
    {
        $latest = DB::table('plo_sync_runs')->latest('id')->first();
        $success = DB::table('plo_sync_runs')->whereIn('status', ['success', 'partial'])->latest('id')->first();

        return ['configured' => config('services.plo.source') === 'database' ? (bool) config('database.connections.plo_source.username') : (bool) config('services.plo.url'), 'status' => $latest->status ?? 'not_checked', 'last_verified' => $success->created_at ?? null, 'fresh' => $success && in_array($latest->status ?? '', ['success', 'partial'], true) && Carbon::parse($success->created_at)->gt(now()->subHours(2)), 'unverified_count' => AcademicRecord::withoutGlobalScope('verified_source')->where('source_system', 'legacy_unverified')->count()];
    }
}
