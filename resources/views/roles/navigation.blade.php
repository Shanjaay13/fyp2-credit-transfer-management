@php
    $actor = auth()->user();
    $academic = [
        ['Intake templates', 'portal.templates', 'calendar_month', 'portal.templates*'],
        ['Credit completion', 'portal.reports.credits', 'analytics', 'portal.reports.credits'],
        ['Student study plans', 'portal.reports.plans', 'view_week', 'portal.reports.plans'],
        ['Personalised planning', 'portal.planning', 'event_note', 'portal.planning|personal-plans.*'],
        ['Study plan requests', 'portal.plan-requests.index', 'pending_actions', 'portal.plan-requests.*'],
    ];
    if ($actor->can_import_academic_data) {
        $academic[] = ['Academic Data Import', 'curricula.index', 'upload_file', 'curricula.*'];
    }
    $links = match ($actor->portalRole()) {
        'admin' => [
            ['Student records', 'portal.admin.students', 'school', 'portal.admin.student*'],
            ['Staff & roles', 'portal.admin.staff', 'badge', 'portal.admin.staff*'],
            ['Audit log', 'portal.admin.audit', 'history', 'portal.admin.audit'],
            ['Intake rotation', 'portal.admin.rotation', 'repeat', 'portal.admin.rotation'],
            ['Term credit limits', 'portal.admin.credit-limits', 'tune', 'portal.admin.credit-limits'],
            ['Academic Data Import', 'curricula.index', 'upload_file', 'curricula.*'],
        ],
        'officer' => array_values(array_filter([
            ['Provisional records', 'portal.cases', 'folder_open', 'portal.cases*'],
            $actor->delegated_by ? null : ['Subaccounts', 'portal.officer.accounts', 'group_add', 'portal.officer.accounts*'],
            ['Activity log', 'portal.officer.audit', 'history', 'portal.officer.audit'],
        ])),
        'pd' => [['Dashboard', 'pd.dashboard', 'dashboard', 'pd.dashboard'], ['Assigned transfer cases', 'exemptions.index', 'fact_check', 'exemptions.*'], ...$academic],
        'dean' => [['Dashboard', 'dean.dashboard', 'dashboard', 'dean.dashboard'], ['Assigned transfer cases', 'exemptions.index', 'fact_check', 'exemptions.*'], ...$academic],
        'student' => [
            ['Dashboard', 'student.dashboard', 'dashboard', 'student.dashboard'],
            ['Study plan', 'student-personal-plan', 'calendar_month', 'student.study-plan|student-personal-plan'],
            ['Study plan requests', 'student.plan-requests.index', 'pending_actions', 'student.plan-requests.*'],
        ],
        default => [],
    };
@endphp
<nav class="sidebar-nav role-navigation" aria-label="Role workspace">
    @foreach ($links as [$label, $route, $icon, $pattern])
        <a class="nav-link {{ request()->routeIs(...explode('|', $pattern)) ? 'active' : '' }}" href="{{ route($route) }}">
            <span class="material-symbols-outlined" aria-hidden="true">{{ $icon }}</span><span>{{ $label }}</span>
        </a>
    @endforeach
    @if($actor->isStudent() || $actor->isDeanPD())
        <button class="nav-link" type="button" onclick="toggleNotificationsDrawer()"><span class="material-symbols-outlined" aria-hidden="true">notifications</span><span>Notifications</span></button>
    @endif
    <div class="sidebar-section-label">Account</div>
    <a class="nav-link" href="{{ route('security.index') }}"><span class="material-symbols-outlined" aria-hidden="true">shield</span><span>Account security</span></a>
    <form method="POST" action="{{ route('logout') }}">@csrf
        <button type="submit" class="nav-link" style="width:100%;background:none;border:0;text-align:left"><span class="material-symbols-outlined" aria-hidden="true">logout</span><span>Sign out</span></button>
    </form>
    @include('layouts.source-status')
</nav>
