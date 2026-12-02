@extends('layouts.app')
@section('title', 'Study plan')
@section('content')
@include('roles.start')
@php
    $studentView = auth()->user()->isStudent();
    $links = $studentView
        ? ['default' => route('student.study-plan'), 'personal' => route('student-personal-plan'), 'changes' => route('student-personal-plan', ['plan' => 'changes'])]
        : collect(['default', 'personal', 'changes'])->mapWithKeys(fn ($view) => [$view => route('portal.reports.student', [$student, 'plan' => $view])])->all();
@endphp
<div class="workflow role-workspace">
<header class="wf-heading"><div>
@if($mode === 'changes')
    @include('roles.plan-type-badge', ['planType' => 'changes'])
@endif
<h1>{{ match ($mode) { 'personal' => $studentView ? 'My Personalised Study Plan' : 'Individual study plan', 'changes' => 'Study plan changes', default => 'Default Intake Study Plan' } }}</h1>
<p>{{ $student->name }} · {{ $student->program_code }} · {{ $student->intake_semester }} · {{ $student->intake_type }}</p></div></header>
@if($canCompare)
<nav aria-label="Study plan views" class="study-plan-views">
    @foreach(['default' => 'Default intake plan', 'personal' => 'Personalised plan', 'changes' => 'Compare plans'] as $key => $label)
        <a href="{{ $links[$key] }}" @if($mode === $key) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
@endif
@if($mode === 'personal')
<section class="wf-panel"><h2>Credit completion</h2><div class="plan-summary">
<span>University credits <strong>{{ $summary['earned'] }}</strong></span><span>Recognised transfer <strong>{{ $summary['transferred'] }}</strong></span>
<span>Total counted <strong>{{ $summary['counted'] }}</strong></span><span>Credits remaining <strong>{{ $summary['remaining'] }}</strong></span></div></section>
<section class="wf-panel"><h2>Published teaching terms</h2>
@if($summary['personal'])
@php
    $version = $summary['personal'];
@endphp
<p>Published {{ $version->published_at->format('d M Y') }}</p>
<p>Expected completion {{ $version->proposal['finish'] ?? 'Unresolved' }} @if(!empty($version->proposal['provisional'])) · <span class="conditional-label">Provisional</span>@endif</p>
@include('roles.plan-last-term', ['termProposal' => $version->proposal])
@include('roles.plan-review-issues', ['issues' => $reviewIssues, 'issueHeading' => 'This published plan needs a review'])
@include('roles.term-matrix', ['matrixProposal' => $version->proposal, 'matrixName' => $student->name, 'matrixPlanType' => 'personal'])
@else<p>Your individual study plan has not been published yet.</p>@endif
</section>
@elseif($mode === 'changes')
<section class="wf-panel">
    <h2>Changes from the default intake plan</h2>
    @if($summary['personal'])
        <p class="wf-meta">Published personalised plan</p>
        @include('roles.plan-review-issues', ['issues' => $reviewIssues, 'issueHeading' => 'This published plan needs a review'])
        @include('roles.plan-changes')
    @else
        <p>Changes will appear when your personalised plan is published.</p>
    @endif
</section>
@else
<section class="wf-panel">
    <h2>Default intake schedule</h2>
    @if($summary['default'])
        @php
            $defaultRows = collect($summary['modules'])->map(fn ($row) => [
                'code' => $row['module']->module_code, 'name' => $row['module']->module_name,
                'credits' => $row['module']->credit_hours, 'semester' => $row['module']->pivot->semester_no,
                'cohort_terms' => $row['cohort_terms'], 'prerequisites' => $row['prerequisites'],
            ]);
        @endphp
        @include('roles.term-matrix', [
            'matrixYears' => \App\Support\StudyPlanMatrix::standardYears($defaultRows),
            'matrixName' => $student->name,
            'matrixPlanType' => 'default',
        ])
    @else
        <p>A default template has not been assigned for this programme and intake.</p>
    @endif
</section>
@endif
@if(($mode === 'personal' && $summary['personal']) || (!$studentView && $mode !== 'changes'))
<section class="wf-panel"><h2>Subject progress</h2><div class="wf-scroll"><table class="wf-table"><thead><tr><th>Subject</th><th>Status</th><th>Result</th><th>Recognised credits</th><th>Prerequisites</th></tr></thead><tbody>
@foreach($summary['modules'] as $row)
<tr><td>{{ $row['module']->module_code }} · {{ $row['module']->module_name }}</td><td>{{ $row['status'] }}</td><td>{{ $row['grade'] ?? '—' }}</td>
<td>{{ $row['transfer'] }}</td><td>@if($row['unmet'] && in_array($row['status'], ['Planned','Failed / outstanding','Partial transfer','Pending further information']))
<span class="prerequisite-warning">Not yet passed or transferred · {{ implode(', ', $row['unmet']) }}</span>@else{{ implode(', ', $row['prerequisites']) ?: 'None' }}@endif</td></tr>
@endforeach</tbody></table></div></section>
@endif
@if(!auth()->user()->isStudent() && $summary['case']?->student_type === 'Credit Transfer' && (auth()->user()->isDean() || $summary['case']->assigned_pic_id === auth()->id()))
<section class="wf-panel"><h2>Academic planning</h2><a href="{{ route('personal-plans.index', $summary['case']) }}" class="wf-button">Open planning workspace</a>
</section>
@endif
</div>
@endsection
