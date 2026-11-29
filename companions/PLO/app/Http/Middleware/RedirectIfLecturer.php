<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfLecturer
{
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (Auth::guard($guard ?: 'lecturer')->check()) {
                // Redirect only if the route is for guests (login/register)
                return redirect()->route('lecturer.dashboard');
            }
        }

        return $next($request);
    }
}
