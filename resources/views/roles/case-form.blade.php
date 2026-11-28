@extends('layouts.app')
@section('title', 'New provisional record')
@section('content')
@include('roles.start')
<div class="workflow role-workspace">
    <header class="wf-heading"><h1>New provisional record</h1></header>
    <section class="wf-panel">
        <h2>Blank application forms</h2>
        <div class="wf-actions">
            <a class="wf-button" href="{{ route('portal.blank-templates', 'application-checklist') }}">Application checklist (PDF)</a>
            <a class="wf-button" href="{{ route('portal.blank-templates', 'admission-form') }}">Application for admission (PDF)</a>
            <a class="wf-button" href="{{ route('portal.blank-templates', 'rpl-exemption') }}">BAI RPL exemption assessment (Excel)</a>
        </div>
    </section>
    <form class="wf-panel" method="POST" enctype="multipart/form-data" action="{{ route('portal.cases.store') }}">@csrf
        <div class="wf-grid">
            <label>Full name<input name="name" value="{{ old('name') }}" required></label>
            <label>University email<input type="email" name="email" value="{{ old('email') }}" required></label>
            <label>Official student ID, if issued<input name="student_id" value="{{ old('student_id') }}"></label>
            <label>Programme<select name="program_code" required><option value="">Select programme</option>@foreach ($programmes as $programme)<option value="{{ $programme->code }}" @selected(old('program_code') === $programme->code)>{{ $programme->name }}</option>@endforeach</select></label>
            <label>Admission intake<select required name="intake"><option value="">Select intake</option>@foreach ($intakes as $intake)<option value="{{ $intake->code }}" @selected(old('intake') === $intake->code)>{{ $intake->name }}</option>@endforeach</select></label>
            <label>Intake group
                <select name="intake_group" data-intake-groups="{{ route('portal.cases.intake-groups') }}" aria-describedby="intake-group-help">
                    <option value="">Assign automatically</option>
                    @foreach(array_unique(array_filter(['A', 'B', old('intake_group')], 'is_string')) as $group)
                        <option value="{{ $group }}" @selected(old('intake_group') === $group)>{{ $group }}</option>
                    @endforeach
                </select>
                <small id="intake-group-help" aria-live="polite">Choose the programme and admission intake.</small>
            </label>
            <label>Student category<select name="student_type" required>@foreach (\App\Http\Controllers\IntakeCaseController::CATEGORIES as $value => $label)<option value="{{ $value }}" @selected(old('student_type') === $value)>{{ $label }}</option>@endforeach</select></label>
            <label>Previous institution<input name="source_institution" value="{{ old('source_institution') }}"></label>
            <label>Previous qualification<input name="source_qualification" value="{{ old('source_qualification') }}"></label>
            <label>Application checklist (PDF)<input type="file" name="application_checklist" accept=".pdf"></label>
            <label>Application for admission (PDF)<input type="file" name="registration" accept=".pdf"></label>
            <label>Credit transfer / exemption form (required before assignment)<input type="file" name="credit_transfer" accept=".pdf,.jpg,.jpeg,.png,.xlsx,.docx,.csv"></label>
            <label>Official transcript<input type="file" name="transcript" accept=".pdf,.jpg,.jpeg,.png" aria-describedby="transcript-help"><small id="transcript-help">Attach the previous institution’s record of modules, grades and credits for transfer review.</small></label>
            <label>Module outlines / syllabus<input type="file" name="syllabus" accept=".pdf,.docx" aria-describedby="syllabus-help"><small id="syllabus-help">Attach when the reviewer needs to compare module content or learning outcomes.</small></label>
        </div>
        <button class="wf-button wf-primary">Save provisional record</button>
    </form>
</div>
<script src="{{ asset('js/intake-groups.js') }}" defer></script>
@endsection
