<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class OperationalHealth
{
    public function check(): array
    {
        $items = [];
        try {
            DB::select('SELECT 1');
            $items['portal_database'] = 'ok';
            $items['failed_jobs'] = DB::table('failed_jobs')->count() === 0 ? 'ok' : 'attention';
            $heartbeat = DB::table('operational_checks')->where('kind', 'scheduler')->latest('id')->value('created_at');
            $items['scheduler'] = $heartbeat && Carbon::parse($heartbeat)->gt(now()->subMinutes(10)) ? 'ok' : 'stale';
            $items['backup'] = 'check_external_service';
            if (DB::connection()->getDriverName() === 'sqlite') {
                $backup = DB::table('operational_checks')->where('kind', 'backup')->where('status', 'ok')->latest('id')->value('created_at');
                $items['backup'] = $backup && Carbon::parse($backup)->gt(now()->subHours(26)) ? 'ok' : 'stale';
            }
            $run = DB::table('plo_sync_runs')->where('status', 'success')->latest('id')->value('created_at');
            $items['plo_verified'] = $run && Carbon::parse($run)->gt(now()->subHours(2)) ? 'ok' : 'unverified';
        } catch (\Throwable $e) {
            $items['portal_database'] = 'unavailable';
        }
        $items['storage'] = is_writable(storage_path('app/private')) ? 'ok' : 'unwritable';
        $items['mail'] = config('portal.mail_capture') ? 'local_capture' : (config('mail.mailers.smtp.host') && config('mail.from.address') ? 'configured_not_delivery_verified' : 'unconfigured');

        return ['status' => count(array_filter($items, fn ($v) => ! in_array($v, ['ok', 'configured_not_delivery_verified', 'check_external_service'], true))) ? 'attention' : 'ok', 'checks' => $items];
    }
}
