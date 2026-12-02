@extends('layouts.app')
@section('title', $printTitle ?? $title)
@section('content')
@include('roles.start')
<div class="workflow role-workspace">
<header class="wf-heading"><h1>{{ $title }}</h1>@if($print)<button class="wf-button no-print" onclick="window.print()">Print or save PDF</button>@endif</header>
@if(!$print)
<section class="wf-panel"><form class="wf-filters report-filters" method="GET">
<label>Student name<input name="name" value="{{ request('name') }}"></label><label>Student ID<input name="student_id" value="{{ request('student_id') }}"></label>
<label class="report-programme-filter">Programme<select name="programme"><option value="">All programmes</option>@foreach($programmes as $p)<option value="{{ $p->code }}" @selected(request('programme') === $p->code)>{{ $p->name }}</option>@endforeach</select></label>
@if(!$study)<label>Intake<select name="intake"><option value="">All intakes</option>@foreach($intakes as $intake)<option value="{{ $intake->code }}" @selected(request('intake') === $intake->code)>{{ $intake->name }}</option>@endforeach</select></label>@endif
<button class="wf-button">Filter results</button></form>
<div class="wf-actions"><a class="wf-button" href="{{ request()->fullUrlWithQuery(['format'=>'xlsx','page'=>null]) }}">Download Excel</a>
<a class="wf-button" href="{{ request()->fullUrlWithQuery(['format'=>'print','page'=>null]) }}">Print / save PDF</a></div></section>
@endif
@if($print && $study)
@forelse($records as $student)
@php
    $summary = $progress->for($student);
@endphp
<article class="wf-panel student-print"><h2>{{ $student->name }} · {{ $student->student_id }}</h2><p>{{ $student->program_code }} · {{ $student->intake_semester }} · {{ $summary['status'] }}</p>
@if($summary['personal']) @include('roles.term-matrix', ['matrixProposal' => $summary['personal']->proposal, 'matrixName' => $student->name, 'matrixPlanType' => 'personal'])
@elseif($student->student_type === 'Credit Transfer')<p>Individual study plan unpublished.</p>@endif</article>
@empty<p>No students match these filters.</p>@endforelse
@else
@php
    $categories = \App\Http\Controllers\IntakeCaseController::CATEGORIES;
    $groups = $study ? collect($records->items())->groupBy(fn ($student) => $student->student_type ?: 'Normal') : collect(['' => $records]);
    if ($groups->isEmpty()) {
        $groups = collect(['' => collect()]);
    }
@endphp
@foreach($groups as $category => $studentsInGroup)
<section class="wf-panel @if($category) student-plan-group @endif">
@if($category)<h2>{{ $categories[$category] ?? $category }}</h2>@endif
<div class="wf-scroll"><table class="wf-table"><thead><tr><th>Student</th><th>Student ID</th><th>Programme</th><th>Intake</th>
@if(!$study)<th>University credits</th><th>Transfer credits</th><th>Completed total</th><th>Remaining</th>@endif
<th>Plan status</th></tr></thead><tbody>
@forelse($studentsInGroup as $student)
@php
    $summary = $progress->for($student);
@endphp
<tr><td>@if($print){{ $student->name }}@else<a href="{{ route('portal.reports.student', $student) }}">{{ $student->name }}</a>@endif</td>
<td>{{ $student->student_id }}</td><td>{{ $student->program_code }}</td><td>{{ $student->intake_semester }}</td>
@if(!$study)<td>{{ $summary['earned'] }}</td><td>{{ $summary['transferred'] }}</td><td>{{ $summary['counted'] }}</td><td>{{ $summary['remaining'] }}</td>@endif
<td>{{ $summary['status'] }}</td></tr>
@empty<tr><td colspan="{{ $study ? 5 : 9 }}">No students match these filters.</td></tr>@endforelse
</tbody></table></div></section>
@endforeach
@unless($print){{ $records->links() }}@endunless
@endif
</div>
@endsection
