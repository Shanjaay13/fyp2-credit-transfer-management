<!doctype html>
<html lang="en" data-type="software">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
    <meta name="description" content="Open the Raffles University services for credit transfer, study planning and programme learning outcomes.">
    <title>Raffles Academic Hub</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('css/hub-design.css') }}?v=20261129b">
</head>
<body>
@php
    $user = auth()->user();
    $workspaceUrl = $user ? route('dashboard') : route('login', ['system' => 'lobby']);
    $helpUrl = $user ? route('help') : route('login.help');
@endphp
<a class="hub-skip" href="#services">Skip to services</a>
<header class="hub-container hub-masthead">
    <a class="hub-brand" href="{{ route('home') }}" aria-label="Raffles Academic Hub home">
        <img src="{{ asset('images/raffles-university-logo.png') }}" alt="Raffles University" width="140" height="46">
        <span>Academic Hub</span>
    </a>
    <nav aria-label="Lobby navigation">
        <a href="#services">Services</a>
        <a href="{{ $helpUrl }}">Help</a>
    </nav>
</header>

<main class="hub-container">
    <section class="hub-hero" aria-labelledby="hub-title">
        <div class="hub-hero-copy" data-enter>
            <h1 id="hub-title">Academic<br>Hub</h1>
            @if($user)
                <p>Welcome back, {{ $user->name }}.</p>
            @else
                <p>Credit transfer, semester planning and assessment services for Raffles University students and staff.</p>
            @endif
            <a class="hub-action hub-action-accent" href="{{ $workspaceUrl }}">
                {{ $user ? 'Continue to my workspace' : 'Sign in to Credit Transfer' }} <span aria-hidden="true">↗</span>
            </a>
        </div>
        <div class="hub-hero-photo">
            <img src="{{ asset('images/campus/ru_educity_campus.jpg') }}" alt="Exterior of the EduCity Hub building" width="1024" height="768" fetchpriority="high">
        </div>
    </section>

    <section id="services" tabindex="-1" aria-labelledby="services-title" class="hub-directory">
        <h2 id="services-title">University services</h2>
        <div class="hub-services">
            <article class="hub-service hub-service-featured">
                <span class="hub-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="m3 8 9-5 9 5-9 5-9-5Zm4 3v6c3 3 7 3 10 0v-6M21 8v8"/></svg></span>
                <div class="hub-service-copy">
                    <h3>Credit Transfer Management</h3>
                    <p>Track applications, review exemptions and see how transferred credits affect a student’s study plan.</p>
                </div>
                <a class="hub-action" href="{{ $workspaceUrl }}">Open credit transfer <span aria-hidden="true">↗</span></a>
                <details class="hub-detail">
                    <summary>What can I do here?</summary>
                    <ul>
                        <li>Students can view academic progress and request a study plan change.</li>
                        <li>Staff can review evidence, make decisions and prepare personalised plans, depending on their role.</li>
                    </ul>
                </details>
            </article>

            <article class="hub-service hub-service-study">
                <span class="hub-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 5h16v16H4zM8 3v4m8-4v4M4 10h16M8 14h3m2 0h3M8 17h3"/></svg></span>
                <div class="hub-service-copy">
                    <h3>Study Plan Management</h3>
                    <p>Open the standalone service for semester plans and course schedules.</p>
                </div>
                <p class="hub-status" data-ready="{{ $studyPlanStatus === 'reachable' ? 'true' : 'false' }}">
                    {{ match($studyPlanStatus) {
                        'reachable' => 'Sign-in page available',
                        'not_configured' => 'Connection setup pending',
                        default => 'Service currently unavailable',
                    } }}
                </p>
                <a class="hub-action" href="{{ route('study-plan') }}">{{ $studyPlanStatus === 'reachable' ? 'Open study plan' : 'Study plan information' }} <span aria-hidden="true">↗</span></a>
                <details class="hub-detail">
                    <summary>Sign-in and access</summary>
                    <p>Study Plan uses its own sign-in and needs its Supabase connection to load saved plans.</p>
                </details>
            </article>

            <article class="hub-service hub-service-plo">
                <span class="hub-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 3v17h17M8 15v-4m5 4V7m5 8V5"/></svg></span>
                <div class="hub-service-copy">
                    <h3>PLO Assessment System</h3>
                    <p>Manage programme learning outcomes, assessments and student marks.</p>
                </div>
                <p class="hub-status" data-ready="{{ $assessmentStatus === 'reachable' ? 'true' : 'false' }}">
                    {{ $assessmentStatus === 'reachable' ? 'Service reachable' : 'Service currently unavailable' }}
                </p>
                <a class="hub-action" href="{{ route('plo') }}">{{ $assessmentStatus === 'reachable' ? 'Open PLO system' : 'PLO service information' }} <span aria-hidden="true">↗</span></a>
                <details class="hub-detail">
                    <summary>Where do I check results?</summary>
                    <p>Sign in to PLO to manage marks. In Credit Transfer, expand the PLO status in the sidebar to see when academic results were last verified.</p>
                </details>
            </article>

            @if($advisingConfigured)
                <article class="hub-service hub-service-advising">
                    <span class="hub-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 4h16v12H9l-5 4V4Z"/><path d="M8 8h8M8 12h5"/></svg></span>
                    <div class="hub-service-copy">
                        <h3>Academic Advising</h3>
                        <p>Access the university’s separate advising service for academic guidance.</p>
                    </div>
                    <p class="hub-status" data-ready="{{ $advisingStatus === 'reachable' ? 'true' : 'false' }}">
                        {{ $advisingStatus === 'reachable' ? 'Service reachable' : 'Service currently unavailable' }}
                    </p>
                    @if($advisingStatus === 'reachable')
                        <a class="hub-action" href="{{ route('alo') }}">Open advising <span aria-hidden="true">↗</span></a>
                    @else
                        <a class="hub-action" href="{{ $helpUrl }}">Get help with access <span aria-hidden="true">↗</span></a>
                    @endif
                </article>
            @endif
        </div>
    </section>
</main>
<footer class="hub-container hub-footer">
    <span>© {{ date('Y') }} Raffles University</span>
    <a href="{{ $helpUrl }}">{{ $user ? 'Help & user guide' : 'Sign-in and access help' }} <span aria-hidden="true">↗</span></a>
</footer>
</body>
</html>
