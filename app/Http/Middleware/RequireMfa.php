<?php

namespace App\Http\Middleware;

use App\Http\Controllers\SecurityController;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RequireMfa
{
    public function handle(Request $r, Closure $next)
    {
        $u = $r->user();
        if ($u) {
            if ($u->mfa_confirmed_at && $r->session()->get('mfa_verified_user') !== $u->id) {
                Auth::logout();

                return SecurityController::begin($r, $u);
            }if (config('portal.require_staff_mfa') && ! $u->isStudent() && ! $u->mfa_confirmed_at && ! $r->routeIs('security.*', 'logout')) {
                return redirect()->route('security.index')->with('error', 'University policy requires authenticator setup before accessing the portal.');
            }
        }$response = $next($r);
        if ($u) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }$response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
