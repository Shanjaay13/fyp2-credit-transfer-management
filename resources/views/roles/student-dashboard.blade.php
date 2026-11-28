@extends('layouts.app')
@section('title', 'Student dashboard')
@section('content')
@include('roles.start')
@php
    $latest = collect($semesters)->last(fn ($semester) => $semester['gpa'] !== null);
    $total = $summary['counted'] + $summary['remaining'];
    $number = fn ($value) => $value === null ? '—' : number_format($value, 2);
    $outstanding = collect($summary['modules'])->where('status', 'Failed / outstanding');
@endphp
<div class="workflow role-workspace student-overview">
    <header class="wf-heading">
        <div><h1>Student dashboard</h1><p>{{ $student->name }} · {{ $student->program_code }} · {{ $student->intake_semester }}</p></div>
    </header>
    <div class="student-overview-grid">
        <section class="wf-panel">
            <h2>Academic progress</h2>
            <dl class="student-metrics">
                <div><dt>CGPA</dt><dd>{{ $number($latest['cgpa'] ?? null) }}</dd></div>
                <div><dt>Latest semester GPA</dt><dd>{{ $number($latest['gpa'] ?? null) }}</dd>@if($latest)<small>{{ $latest['label'] }}</small>@endif</div>
                <div><dt>Credits remaining</dt><dd>{{ $summary['remaining'] }}</dd></div>
            </dl>
            @if($total > 0)
                <label for="degree-progress">{{ $summary['counted'] }} of {{ $total }} credits completed</label>
                <progress id="degree-progress" max="{{ $total }}" value="{{ $summary['counted'] }}">{{ $summary['counted'] }} of {{ $total }}</progress>
                <p class="wf-meta">{{ $summary['earned'] }} university credits · {{ $summary['transferred'] }} transfer credits</p>
            @endif
        </section>
        <section class="wf-panel">
            <h2>Next planned modules</h2>
            @if($next['term'])
                <p><strong>{{ $next['term'] }}</strong> · {{ count($next['modules']) }} modules</p>
                <ul class="next-module-list">
                    @foreach($next['modules'] as $module)
                        <li><strong>{{ $module['module']->module_code }}</strong> {{ $module['module']->module_name }}
                            @if($module['unmet'])<small>Prerequisites outstanding · {{ implode(', ', $module['unmet']) }}</small>@endif
                            @if($module['status'] === 'Failed / outstanding')<small>Previous attempt outstanding</small>@endif
                        </li>
                    @endforeach
                </ul>
            @else
                <p>Upcoming modules will appear here when your plan has dated teaching terms.</p>
            @endif
            @if(str_contains($summary['status'], 'review needed'))
                <p class="prerequisite-warning">Your published plan needs academic review. Check with your Programme Director before selecting modules.</p>
            @endif
            <div class="wf-actions"><a class="wf-button wf-primary" href="{{ route('student-personal-plan') }}">View study plan</a>
                <a class="wf-button" href="{{ route('student.plan-requests.index') }}">Request a plan change</a></div>
        </section>
    </div>
    @if($outstanding->isNotEmpty())
        <section class="wf-panel">
            <h2>Outstanding results</h2>
            <ul>@foreach($outstanding as $module)<li>{{ $module['module']->module_code }} · {{ $module['module']->module_name }} · Failed / outstanding</li>@endforeach</ul>
        </section>
    @endif
    <section class="wf-panel">
        <h2>Semester performance</h2>
        @if($source['last_verified'])
            <p class="wf-meta">PLO results last checked {{ \Illuminate\Support\Carbon::parse($source['last_verified'])->format('d M Y, H:i') }}{{ $source['fresh'] ? '' : ' · Update pending' }}</p>
        @elseif(!$semesters)
            <p>Academic results will appear after they are verified.</p>
        @endif
        @forelse($semesters as $semester)
            <details class="student-semester">
                <summary><strong>{{ $semester['label'] }}</strong><span>{{ $semester['earned'] }} credits earned · {{ $semester['attempted'] }} graded credits</span></summary>
                <div class="wf-scroll"><table class="wf-table">
                    <thead><tr><th>Module</th><th>Credits</th><th>Grade</th><th>Grade points</th></tr></thead>
                    <tbody>@foreach($semester['results'] as $attempt)
                        <tr><th scope="row">{{ $attempt->module->module_code }} · {{ $attempt->module->module_name }}</th><td>{{ $attempt->module->credit_hours }}</td>
                            <td>{{ $attempt->grade }}</td><td>{{ preg_match('/^(?:[A-E][+-]?|F)$/i', $attempt->grade) ? $number($attempt->grade_points) : '—' }}</td></tr>
                    @endforeach</tbody>
                </table></div>
            </details>
            <div class="student-chart">
                @if($semester['recorded'] > 0)
                    <div><span>Credits earned</span>
                        <progress max="{{ $semester['recorded'] }}" value="{{ $semester['earned'] }}" aria-label="{{ $semester['label'] }} credits earned">{{ $semester['earned'] }} of {{ $semester['recorded'] }}</progress>
                        <strong>{{ $semester['earned'] }}/{{ $semester['recorded'] }}</strong>
                    </div>
                @endif
                @foreach(['gpa' => 'Semester GPA', 'cgpa' => 'Cumulative GPA'] as $key => $label)
                    <div><span>{{ $label }}</span>
                        @if($semester[$key] !== null)
                            <meter max="4" value="{{ $semester[$key] }}" aria-label="{{ $semester['label'] }} {{ $label }}">{{ $semester[$key] }} of 4</meter>
                        @endif
                        <strong>{{ $number($semester[$key]) }}</strong>
                    </div>
                @endforeach
            </div>
        @empty
            @if($source['last_verified']) <p>No verified semester results are available yet.</p> @endif
        @endforelse
    </section>
</div>
@endsection
