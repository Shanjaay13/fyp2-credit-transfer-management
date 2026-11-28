@extends('layouts.app')
@section('title', 'Intake study plan templates')
@section('content')
@include('roles.start')
<div class="workflow role-workspace">
<header class="wf-heading"><h1>Intake study plan templates</h1></header>
<details class="wf-panel"><summary>Create template</summary>
<form method="POST" action="{{ route('portal.templates.store') }}">@csrf<div class="wf-grid">
<label>Programme<select name="programme" required><option value="">Select programme</option>@foreach($programmes as $p)<option value="{{ $p->code }}">{{ $p->name }}</option>@endforeach</select></label>
<label>Admission intake<select name="cohort" required><option value="">Select intake</option>@foreach($intakes as $i)<option value="{{ $i->code }}">{{ $i->name }}</option>@endforeach</select></label>
<label>Intake group<input name="group" maxlength="20" placeholder="A, B or another track key" required></label>
</div><button class="wf-button wf-primary">Create draft</button></form></details>
<section class="wf-panel">
<form method="GET" action="{{ route('portal.templates') }}" class="queue-filters">
    <div class="wf-grid plan-generation-fields">
        <label>Programme<select name="programme"><option value="">All programmes</option>
            @foreach($programmes as $programme)<option value="{{ $programme->code }}" @selected(($filters['programme'] ?? null) === $programme->code)>{{ $programme->name }}</option>@endforeach
        </select></label>
        <label>Admission intake<select name="intake"><option value="">All intakes</option>
            @foreach($intakes as $intake)<option value="{{ $intake->code }}" @selected(($filters['intake'] ?? null) === $intake->code)>{{ $intake->name }}</option>@endforeach
        </select></label>
        <label>Intake track<select name="track"><option value="">All tracks</option>
            @foreach($tracks as $track)<option value="{{ $track }}" @selected(($filters['track'] ?? null) === $track)>{{ $track }}</option>@endforeach
        </select></label>
        <label>Status<select name="status"><option value="">All statuses</option>
            @foreach(['draft', 'approved', 'published'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? null) === $status)>{{ ucfirst($status) }}</option>@endforeach
        </select></label>
    </div>
    <div class="wf-actions"><button class="wf-button wf-primary">Filter templates</button><a class="wf-button" href="{{ route('portal.templates') }}">Clear filters</a></div>
</form>
<div class="wf-scroll"><table class="wf-table"><thead><tr><th>Programme</th><th>Intake</th><th>Group</th><th>Subjects</th><th>Status</th></tr></thead>
<tbody>@forelse($templates as $template)<tr><td><a href="{{ route('portal.templates.show', $template) }}">{{ $template->program_code }}</a></td>
<td>{{ $template->admission_intake ?? $template->year }}</td><td>{{ $template->track }}</td><td>{{ $template->modules_count }}</td>
<td>{{ ucfirst($template->publication_status) }}</td></tr>@empty<tr><td colspan="5">No templates match these filters.</td></tr>@endforelse</tbody></table></div>{{ $templates->links() }}</section>
@if(auth()->user()->can_publish_academic_data)
<section class="wf-panel"><h2>Programme planning rules</h2>
@foreach($programmes as $p)
@php($rules = $p->planning_rules ?? [])
<details class="semester-cell"><summary>{{ $p->name }}</summary>
<form method="POST" action="{{ route('portal.academic.rules', $p) }}">@csrf
<div class="wf-grid planning-rule-fields">
<label>Credit limit per teaching term<input type="number" name="max_credits" min="1" max="60" value="{{ $rules['max_credits'] ?? '' }}"><small>Used when the Administrator has set no shared limit for this programme.</small></label>
<label>Eligible external programmes<select multiple name="cross_programmes[]">@foreach($offeringProgrammes->where('code','!=',$p->code) as $offering)<option value="{{ $offering->code }}" @selected(in_array($offering->code,$rules['cross_programmes'] ?? []))>{{ $offering->name }}</option>@endforeach</select></label>
<label>Confirmed offering calendar through<input type="month" name="confirmed_through" value="{{ $rules['confirmed_through'] ?? '' }}"></label>
</div>
<label class="wf-check"><input type="checkbox" name="cross_cohort" value="1" @checked($rules['cross_cohort'] ?? false)> Use offerings in another cohort of the same programme</label>
<label class="wf-check"><input type="checkbox" name="external_prerequisites" value="1" @checked($rules['external_prerequisites'] ?? true)> Accepted equivalent transfers fulfil prerequisites</label>
<label class="wf-check"><input type="checkbox" name="allow_projected" value="1" @checked($rules['allow_projected'] ?? false)> Allow projections from confirmed annual offerings</label>
<label>Minimum credits before taking a module (one CODE=credits rule per line)<textarea name="minimum_prior_credits" maxlength="2000">{{ collect($rules['minimum_prior_credits'] ?? [])->map(fn ($credits,$code) => $code.'='.$credits)->join("\n") }}</textarea></label>
<label>Internship, project and programme review notes<textarea name="special_rules" maxlength="2000">{{ $rules['special_rules'] ?? '' }}</textarea></label>
<button class="wf-button">Save programme rules</button></form></details>
@endforeach</section>
@endif
</div>
@endsection
