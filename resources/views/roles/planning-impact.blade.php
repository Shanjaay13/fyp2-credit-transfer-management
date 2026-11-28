@extends('layouts.app')
@section('title', 'Offering impact')
@section('content')
@include('roles.start')
<div class="workflow role-workspace">
<header class="wf-heading"><h1>Offering impact</h1><a class="wf-button" href="{{ route('portal.planning') }}">Back to planning</a></header>
<section class="wf-panel">
<p>Estimate how an additional teaching term for a module would affect published plans in your faculty. The calculation uses the current schedule and academic rules.</p>
<form class="wf-filters" method="GET">
<label>Programme<select name="programme" required><option value="">Select programme</option>@foreach($programmes as $p)<option value="{{ $p->code }}" @selected(request('programme') === $p->code)>{{ $p->name }}</option>@endforeach</select></label>
<label>Module code<input name="module" value="{{ request('module') }}" required></label>
<label>Potential teaching term<input type="month" name="term" value="{{ request('term') }}" required></label><button class="wf-button">Compare completion terms</button></form></section>
@if($rows !== null)
<section class="wf-panel"><h2>Estimated impact</h2><p>{{ $rows->where('earlier',true)->count() }} of {{ $rows->count() }} students on this page could finish sooner or resolve an unscheduled route.</p>
<div class="wf-scroll"><table class="wf-table"><thead><tr><th>Student</th><th>With current calendar</th><th>With additional offering</th></tr></thead><tbody>
@forelse($rows as $row)<tr><td>{{ $row['case']->name }}</td><td>{{ $row['before'] ?? 'Unresolved' }}</td><td>{{ $row['after'] ?? 'Unresolved' }}</td></tr>
@empty<tr><td colspan="3">No published plans match this programme.</td></tr>@endforelse
</tbody></table></div>{{ $cases->links() }}</section>
@endif
</div>
@endsection
