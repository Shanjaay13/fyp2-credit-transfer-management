@extends('layouts.app')
@section('title', 'Student dashboard')
@section('content')
@include('roles.start')
<link rel="stylesheet" href="{{ asset('css/student-overview.css') }}">
@php
    $latest = collect($semesters)->last(fn ($semester) => $semester['gpa'] !== null);
    $total = $summary['counted'] + $summary['remaining'];
    $percentage = $total > 0 ? min(100, round(100 * $summary['counted'] / $total)) : null;
    $number = fn ($value) => $value === null ? '—' : number_format($value, 2);
    $outstanding = collect($summary['modules'])->where('status', 'Failed / outstanding');
    $sourceLabel = match (true) {
        ! $source['configured'] => 'PLO setup needed',
        ! $source['fresh'] => 'PLO check needed',
        $source['status'] === 'partial' => 'PLO mapping needed',
        default => 'PLO check current',
    };
    $reviewNeeded = str_contains($summary['status'], 'review needed');
@endphp
<div class="workflow role-workspace student-home">
    <header class="student-hero">
        <div class="student-hero-intro">
            <p>Student dashboard</p>
            <h1>{{ $student->name }}</h1>
            <p>{{ collect([$student->program_code, $student->intake_semester])->filter()->implode(' · ') }}</p>
            <div class="wf-actions">
                <a class="wf-button wf-primary" href="{{ route($summary['personal'] ? 'student-personal-plan' : 'student.study-plan') }}">View study plan</a>
                <a class="wf-button" href="{{ route('student.plan-requests.index') }}">Request a plan change</a>
            </div>
        </div>
        <div class="student-degree">
            @if($percentage !== null)
                <div class="student-credit-ring" style="--completion: {{ $percentage }}%" aria-hidden="true"><strong>{{ $percentage }}%</strong></div>
                <div><h2>Academic progress</h2><p><strong>{{ $summary['counted'] }} of {{ $total }}</strong> credits completed</p></div>
            @else
                <div><h2>Academic progress</h2><p>Credit requirements will appear once your curriculum is available.</p></div>
            @endif
        </div>
    </header>

    <dl class="student-stat-strip">
        <div><dt>CGPA</dt><dd>{{ $number($latest['cgpa'] ?? null) }}</dd><small>Across graded semesters</small></div>
        <div><dt>Latest semester GPA</dt><dd>{{ $number($latest['gpa'] ?? null) }}</dd><small>{{ $latest['label'] ?? 'No graded semesters yet' }}</small></div>
        <div><dt>Credits remaining</dt><dd>{{ $total > 0 ? $summary['remaining'] : '—' }}</dd><small>{{ $summary['earned'] }} university · {{ $summary['transferred'] }} transferred</small></div>
    </dl>

    <div class="student-content-grid">
        <section class="wf-panel student-performance" aria-labelledby="student-performance-heading">
            <div class="student-panel-header">
                <h2 id="student-performance-heading">Semester performance</h2>
                <p class="student-source" data-fresh="{{ $sourceLabel === 'PLO check current' ? 'true' : 'false' }}">
                    {{ $sourceLabel }}
                </p>
            </div>
            @if($source['last_verified'])
                <p class="wf-meta">Last successful PLO check {{ \Illuminate\Support\Carbon::parse($source['last_verified'])->format('d M Y, H:i T') }}</p>
            @endif
            @if($semesters)
                <div class="student-chart-legend"><span>Semester GPA</span><span>Cumulative GPA</span></div>
                <div class="student-chart-scroll">
                    <ol class="student-trend" aria-label="GPA by semester on a four-point scale">
                        @foreach($semesters as $semester)
                            <li>
                                <a class="student-trend-point" href="#semester-result-{{ $loop->index }}"
                                   aria-label="{{ $semester['label'] }}, semester GPA {{ $number($semester['gpa']) }}, cumulative GPA {{ $number($semester['cgpa']) }}. View module results">
                                    <span class="student-trend-bars" aria-hidden="true">
                                        @foreach(['gpa', 'cgpa'] as $metric)
                                            <span class="student-trend-series">
                                                <span>{{ $number($semester[$metric]) }}</span>
                                                @if($semester[$metric] !== null)
                                                    <i style="--bar-height: {{ max(0, min(100, 25 * $semester[$metric])) }}%"></i>
                                                @endif
                                            </span>
                                        @endforeach
                                    </span>
                                    <span class="student-trend-label">{{ $semester['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </div>
                <h3>Module results</h3>
                @foreach($semesters as $semester)
                    <details class="student-result" id="semester-result-{{ $loop->index }}" @if($loop->last) open @endif>
                        <summary><strong>{{ $semester['label'] }}</strong><small>{{ $semester['earned'] }} of {{ $semester['recorded'] }} recorded credits earned</small></summary>
                        <div class="wf-scroll"><table class="wf-table">
                            <thead><tr><th scope="col">Module</th><th scope="col">Credits</th><th scope="col">Grade</th><th scope="col">Points</th></tr></thead>
                            <tbody>
                            @foreach($semester['results'] as $attempt)
                                <tr><th scope="row"><small>{{ $attempt->module->module_code }}</small>{{ $attempt->module->module_name }}</th>
                                    <td>{{ $attempt->module->credit_hours }}</td><td><strong>{{ $attempt->grade }}</strong></td>
                                    <td>{{ preg_match('/^(?:[A-E][+-]?|F)$/i', $attempt->grade) ? $number($attempt->grade_points) : '—' }}</td></tr>
                            @endforeach
                            </tbody>
                        </table></div>
                    </details>
                @endforeach
            @else
                <p class="student-empty">Verified module grades and GPA history will appear here once results are available.</p>
            @endif
        </section>

        <div class="student-planning-stack">
            <section class="wf-panel student-next">
                <h2>Next planned modules</h2>
                @if($next['term'])
                    <p class="student-term"><strong>{{ $next['term'] }}</strong> <span>{{ count($next['modules']) }} {{ Str::plural('module', count($next['modules'])) }}</span></p>
                    <ul class="student-next-list">
                        @foreach($next['modules'] as $module)
                            <li><div><small>{{ $module['module']->module_code }}</small><strong>{{ $module['module']->module_name }}</strong>
                                @if($module['unmet'])<small class="student-advisory">Prerequisites outstanding · {{ implode(', ', $module['unmet']) }}</small>@endif
                                @if($module['status'] === 'Failed / outstanding')<small class="student-advisory">Previous attempt outstanding</small>@endif
                            </div><span>{{ $module['module']->credit_hours }} cr</span></li>
                        @endforeach
                    </ul>
                @else
                    <p class="student-empty">Upcoming modules will appear when your study plan has future teaching dates.</p>
                @endif
                @if($reviewNeeded)
                    <p class="student-advisory">Your published plan needs review. Check with your Programme Director before selecting modules.</p>
                @endif
            </section>
            @if($outstanding->isNotEmpty())
                <section class="wf-panel student-next">
                    <h2>Outstanding results</h2>
                    <p class="wf-meta">Discuss these modules with your Programme Director.</p>
                    <ul class="student-next-list">
                        @foreach($outstanding as $module)
                            <li><div><small>{{ $module['module']->module_code }}</small><strong>{{ $module['module']->module_name }}</strong><small class="student-advisory">Failed / outstanding</small></div></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
</div>
<script src="{{ asset('js/student-overview.js') }}" defer></script>
@endsection
