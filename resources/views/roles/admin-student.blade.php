@extends('layouts.app')
@section('title', 'Student record')
@section('content')
@include('roles.start')
<div class="workflow role-workspace">
<header class="wf-heading"><div><h1>{{ $student->name }}</h1><p>{{ $student->student_id }} · {{ $student->email }}</p></div><a class="wf-button" href="{{ route('portal.admin.students') }}">Back to student records</a></header>
<section class="wf-panel">
<h2>Credit transfer and study plan</h2>
<p>Case {{ $case?->reference ?? 'None' }} · {{ $case?->assessmentIsReviewed() ? 'Assessed' : ($student->credit_transfer_status ?? 'Awaiting assessment') }}</p>
<p>Default plan {{ $student->studyPlan?->track ?? 'Unassigned' }} · Individual plan {{ $case?->publishedPersonalPlan()?->published_at?->format('d M Y') ?? 'Unpublished' }}</p>
</section>
<form class="wf-panel student-record-form" method="POST" action="{{ route('portal.admin.student.update', $student) }}">@csrf
<h2>Edit student details</h2>
<div class="vertical-form-fields">
<label>Name<input name="name" value="{{ old('name', $student->name) }}" required></label>
<label>Programme<select name="program_code" required><option value="">Select a programme</option>@foreach($programmes as $p)<option value="{{ $p->code }}" @selected(old('program_code',$student->program_code) === $p->code)>{{ $p->name }}</option>@endforeach</select></label>
<label>Intake<select name="intake_semester" required><option value="">Select an intake</option>@foreach($intakes as $i)<option value="{{ $i->code }}" @selected(old('intake_semester',$student->intake_semester) === $i->code)>{{ $i->name }}</option>@endforeach</select></label>
<label>Intake group<input name="intake_type" value="{{ old('intake_type', $student->intake_type) }}" maxlength="27" placeholder="Intake A" required></label>
<label>Category<select name="student_type" required>@foreach(\App\Http\Controllers\IntakeCaseController::CATEGORIES as $value => $label)<option value="{{ $value }}" @selected(old('student_type',$student->student_type) === $value)>{{ $label }}</option>@endforeach</select></label>
</div>
<button class="wf-button wf-primary">Save student record</button>
</form>
<form class="wf-panel" method="POST" action="{{ route('portal.admin.archive', $student->id) }}">@csrf
<h2>Archive student record</h2><button class="wf-button" onclick="return confirm('Archive this student record?')">Archive student</button></form>
</div>
@endsection
