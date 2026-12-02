<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class PortalRoleAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user || $request->routeIs('home', 'lobby', 'plo', 'study-plan', 'alo', 'logout', 'security.*')) {
            return $next($request);
        }
        $role = $user->portalRole();
        abort_unless($role, 403, 'Ask the System Administrator to assign a portal role.');
        if ($request->routeIs('dashboard') && ! in_array($role, ['pd', 'dean'], true)) {
            return redirect()->route(match ($role) {
                'admin' => 'portal.admin.students', 'officer' => 'portal.cases',
                'student' => 'student.dashboard',
            });
        }

        $allowed = match ($role) {
            'admin' => $request->routeIs('portal.admin.*', 'curricula.*'),
            'officer' => $request->routeIs('portal.cases*', 'portal.officer.*', 'applications.document', 'applications.preview', 'personal-plans.export'),
            'pd' => $request->routeIs('dashboard', 'pd.dashboard', 'exemptions.*', 'portal.cases.study-plan', 'personal-plans.*', 'portal.plan-requests.*', 'notifications.*', 'portal.templates*', 'portal.reports.*', 'portal.planning', 'portal.academic.rules', 'curricula.*', 'applications.document', 'applications.preview'),
            'dean' => $request->routeIs('dashboard', 'dean.dashboard', 'exemptions.*', 'personal-plans.*', 'portal.plan-requests.*', 'notifications.*', 'portal.templates*', 'portal.reports.*', 'portal.planning*', 'portal.academic.rules', 'curricula.*', 'applications.document', 'applications.preview'),
            'student' => $request->routeIs('student.dashboard', 'student.study-plan', 'student-personal-plan', 'student.plan-requests.*', 'notifications.*'),
        };

        // Direct bookmarks for the former role home screens now open the matching workspace.
        if ($request->isMethod('get') && $request->routeIs($role.'.dashboard') && in_array($role, ['admin', 'officer'], true)) {
            return redirect()->route('dashboard');
        }
        if ($request->isMethod('get') && $role === 'officer' && $request->routeIs('applications.index')) {
            $case = $request->query('case');
            return ctype_digit((string) $case) ? redirect()->route('portal.cases.show', $case) : redirect()->route('portal.cases');
        }
        abort_unless($allowed || ($role !== 'student' && $request->routeIs('portal.blank-templates')), 403);

        return $next($request);
    }
}
