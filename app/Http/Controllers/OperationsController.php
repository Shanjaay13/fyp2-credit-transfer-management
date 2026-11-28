<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\PortalBackup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OperationsController extends Controller
{
    private function admin(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);
    }

    public function index()
    {
        $this->admin();
        DB::select('SELECT 1');
        $checks = DB::table('operational_checks')->latest('id')->limit(12)->get();
        $failed = DB::table('failed_jobs')->count();
        $heartbeat = DB::table('operational_checks')->where('kind', 'scheduler')->latest('id')->first();
        $backup = DB::table('operational_checks')->where('kind', 'backup')->where('status', 'ok')->latest('id')->first();
        $staff = User::where('role_id', '!=', 4)->count();
        $mfa = User::where('role_id', '!=', 4)->whereNotNull('mfa_confirmed_at')->count();
        $people = User::orderBy('name')->get();

        $localBackup = DB::connection()->getDriverName() === 'sqlite';

        return view('workflows.operations', compact('checks', 'failed', 'heartbeat', 'backup', 'staff', 'mfa', 'people', 'localBackup'));
    }

    public function backup(Request $r, PortalBackup $service)
    {
        $this->admin();
        if (DB::connection()->getDriverName() !== 'sqlite') {
            return back()->with('error', 'Check backups in the university database backup service.');
        }

        try {
            $result = $service->create();
            AuditLog::log($r->user()->id, 'Backup verified', 'Encrypted backup created; restored '.$result['verified_files'].' files and checked database integrity.');

            return back()->with('success', 'Encrypted backup created and restored to a temporary location for verification.');
        } catch (\Throwable $e) {
            DB::table('operational_checks')->insert(['kind' => 'backup', 'status' => 'failed', 'details' => json_encode(['exception' => get_class($e)]), 'created_at' => now(), 'updated_at' => now()]);
            report($e);

            return back()->with('error', 'Backup failed. Check the server log and storage permissions.');
        }
    }

    public function link(Request $r)
    {
        $this->admin();
        $d = $r->validate(['user_id' => 'required|integer', 'sso_subject' => 'required|string|max:255|unique:users,sso_subject', 'password' => 'required|current_password']);
        $u = User::findOrFail($d['user_id']);
        abort_unless(filter_var(config('portal.sso.issuer'), FILTER_VALIDATE_URL) && str_starts_with(config('portal.sso.issuer'), 'https://'), 422, 'Configure the university HTTPS issuer before linking accounts.');
        $u->forceFill(['sso_subject' => $d['sso_subject'], 'sso_issuer' => config('portal.sso.issuer')])->save();
        AuditLog::log($r->user()->id, 'University SSO linked', 'Local account #'.$u->id.' explicitly linked to an identity supplied by university IT.');

        return back()->with('success', 'University identity linked. Local account permissions remain authoritative.');
    }
}
