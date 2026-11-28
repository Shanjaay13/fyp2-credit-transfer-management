@extends('layouts.app')
@section('title', 'Personalised planning')
@section('content')
@include('roles.start')
<div class="workflow role-workspace">
<header class="wf-heading"><h1>Personalised planning</h1>@if(auth()->user()->isDean())<a class="wf-button" href="{{ route('portal.planning.impact') }}">Estimate offering impact</a>@endif</header>
<section class="wf-panel">
<p>{{ $affected }} published plans need a review in your current scope.</p>
<div class="wf-scroll"><table class="wf-table"><thead><tr><th>Student</th><th>Programme</th><th>Intake</th><th>Plan status</th></tr></thead><tbody>
@forelse($cases as $case)
<tr><td><a href="{{ route(auth()->user()->isDean() ? 'personal-plans.review' : 'personal-plans.index', $case) }}">{{ $case->name }}</a></td><td>{{ $case->program_code }}</td><td>{{ $case->intake }}</td>
<td>{{ ($published = $case->publishedPersonalPlan()) ? ($case->personalPlanMatches($published) ? 'Published' : 'Published · review needed') : 'Unpublished' }}
    @if($case->open_notes_count)<br>{{ $case->open_notes_count }} open {{ Str::plural('note', $case->open_notes_count) }}@endif</td></tr>
@empty<tr><td colspan="4">No assessed cases in your scope.</td></tr>@endforelse
</tbody></table></div>{{ $cases->links() }}</section></div>
@endsection
