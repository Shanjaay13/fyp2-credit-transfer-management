@extends('layouts.app')
@section('title', 'Intake template')
@section('content')
@include('roles.start')
@php
    $editable = !$template->curriculum_import_id && !in_array($template->publication_status, ['approved','published']);
    $group = $template->intakeKey() ?? 'A';
@endphp
<div class="workflow role-workspace">
<header class="wf-heading"><div><h1>{{ $template->program_code }} · {{ $template->track }}</h1>
<p>{{ $template->admission_intake ?? $template->year }} · {{ ucfirst($template->publication_status) }} · Last updated by {{ $editor?->name ?? 'Unavailable' }} {{ $template->updated_at?->format('d M Y H:i') }}</p></div>
<a class="wf-button" href="{{ route('portal.templates') }}">All templates</a></header>
@include('roles.template-grid')
@if($editable)
    <aside class="template-placement-toast" data-placement-toast
        data-undo-url="{{ route('portal.templates.placement.undo', $template) }}" aria-label="Placement update" hidden>
        <p data-placement-message role="status"></p>
        <div class="wf-actions">
            <button type="button" class="wf-button" data-placement-undo hidden>Undo</button>
            <button type="button" class="wf-button" data-placement-dismiss>Dismiss</button>
        </div>
    </aside>
    <script src="{{ asset('js/template-placement.js') }}?v=3" defer></script>
@endif
@if($editable)
<details class="wf-panel"><summary>Edit admission intake and group</summary><form method="POST" action="{{ route('portal.templates.update', $template) }}">@csrf
<div class="wf-grid"><label>Admission intake<select name="cohort" required>@foreach($intakes as $i)<option value="{{ $i->code }}" @selected($template->admission_intake === $i->code)>{{ $i->name }}</option>@endforeach</select></label><label>Group<input name="group" maxlength="20" value="{{ old('group', $group) }}" required></label></div><button class="wf-button">Save template details</button></form></details>
<details class="wf-panel"><summary>Add subject</summary><form method="POST" action="{{ route('portal.templates.module', $template) }}">@csrf
<div class="wf-grid"><label>Subject code<input name="code" required></label><label>Subject name<input name="name" required></label>
<label>Credits<input type="number" name="credits" min="1" max="60" required></label><label>Semester<input type="number" name="semester" min="1" max="9" required></label>
<label>Classification<select name="classification_id"><option value="">Use catalogue default</option>@foreach($classifications as $classification)<option value="{{ $classification->id }}">{{ $classification->name }}</option>@endforeach</select></label>
<label>Prerequisite codes, comma separated<input name="prerequisites"></label><label>Confirmed terms, comma separated<input name="offerings" placeholder="2027-01, 2027-05"></label></div>
<button class="wf-button">Save subject and placement</button></form></details>
@endif
<details class="wf-panel"><summary>Duplicate template or semester</summary>
<form method="POST" action="{{ route('portal.templates.duplicate', $template) }}">@csrf<div class="wf-grid">
<label>New admission intake<select name="cohort" required>@foreach($intakes as $i)<option value="{{ $i->code }}">{{ $i->name }}</option>@endforeach</select></label>
<label>Group<input name="group" maxlength="20" value="{{ old('group', $group) }}" required></label>
<label>Copy only this semester<input type="number" name="copy_semester" min="1" max="9"></label>
<label>Destination semester, if changing<input type="number" name="target_semester" min="1" max="9"></label></div><button class="wf-button">Create independent draft</button></form></details>
<section class="wf-panel wf-actions">
@if($template->publication_status !== 'published' && auth()->user()->can_publish_academic_data)<form method="POST" action="{{ route('portal.templates.publish', $template) }}">@csrf<button class="wf-button wf-primary">Publish intake template</button></form>@endif
<form method="POST" action="{{ route('portal.templates.archive', $template) }}">@csrf<button class="wf-button" onclick="return confirm('Archive this template?')">Archive template</button></form>
</section>
</div>
@endsection
