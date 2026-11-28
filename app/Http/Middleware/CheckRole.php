<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  $role
     * @return mixed
     */
    public function handle(Request $request, Closure $next, string $role)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        $hasRole = match ($role) {
            'admin' => $user->isAdmin(),
            'officer', 'administration_officer' => $user->isAdministrationOfficer(),
            'admin_or_officer' => $user->isAdmin() || $user->isAdministrationOfficer(),
            'ct_admin', 'credit_transfer_admin', 'admissions_admin', 'admissions' => $user->isCreditTransferAdmin(),
            'admin_or_ct_admin' => $user->isAdmin() || $user->isCreditTransferAdmin(),
            'dean', 'pd', 'dean_pd' => $user->isDeanPD(),
            'lecturer' => $user->isLecturer(),
            'student' => $user->isStudent(),
            default => false
        };

        if (!$hasRole) {
            return redirect()->route('dashboard')->withErrors([
                'email' => "Access Denied: You do not have " . strtoupper($role) . " privileges."
            ]);
        }

        return $next($request);
    }
}
