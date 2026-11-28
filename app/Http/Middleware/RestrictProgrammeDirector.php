<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RestrictProgrammeDirector
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->isPD()) {
            if ($request->routeIs('pd.dashboard', 'applications.index')) {
                return redirect()->route('exemptions.index');
            }
            if ($request->routeIs('global-search', 'summary')) {
                abort(403);
            }
            if ($request->routeIs('pd.*', 'dean.*', 'plans.*', 'applications.*') && ! $request->routeIs('applications.document')) {
                abort(403, 'Programme Directors use the assigned exemption assessment workflow.');
            }
        }

        return $next($request);
    }
}
