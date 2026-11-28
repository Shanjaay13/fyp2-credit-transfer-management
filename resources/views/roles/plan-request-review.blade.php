@extends('layouts.app')
@section('title', 'Review study plan request')
@section('content')
@include('roles.start')
<div class="workflow role-workspace">
    <header class="wf-heading"><div><h1>Study plan request #{{ $change->id }}</h1>
        <p>{{ $change->student->name }} · {{ $change->program_code }} · {{ ucfirst($change->status) }}</p></div>
        <a class="wf-button" href="{{ route('portal.plan-requests.index') }}">Back to requests</a></header>
    <section class="wf-panel">
        <h2>{{ $change->module->module_code }} · {{ $change->module->module_name }}</h2>
        <dl><dt>Current teaching term</dt><dd>{{ $change->original_term ?? 'No dated placement' }}</dd>
            <dt>Requested teaching term</dt><dd>{{ $change->requested_term }}</dd>
            <dt>Student's reason</dt><dd>{{ $change->reason }}</dd></dl>
        <div class="wf-actions"><a class="wf-button" href="{{ route('portal.reports.student', $change->student) }}">Open student's study plan</a></div>
    </section>
    <section class="wf-panel">
        <h2>Academic decision</h2>
        @if($change->status === 'pending')
            <p>Check offerings, prerequisites and term credits before approving. The decision is recorded here and communicated to the student. Any timetable revision is published through the planning workflow.</p>
            <form method="POST" action="{{ route('portal.plan-requests.decide', $change) }}" class="vertical-form-fields">
                @csrf
                <label>Decision<select name="status" required>
                    <option value="">Choose a decision</option>
                    <option value="approved" @selected(old('status') === 'approved')>Approve request</option>
                    <option value="declined" @selected(old('status') === 'declined')>Decline request</option>
                </select></label>
                <label>Note to the student<textarea name="decision_note" rows="4" maxlength="1600" required>{{ old('decision_note') }}</textarea></label>
                <div class="wf-actions"><button class="wf-button wf-primary">Save decision</button></div>
            </form>
        @else
            <p>{{ ucfirst($change->status) }} · {{ $change->decision_note }}</p>
            @if($change->status === 'approved' && $plannerUrl)
                <div class="wf-actions"><a class="wf-button wf-primary" href="{{ $plannerUrl }}">Open planner to apply approved request</a></div>
            @endif
        @endif
    </section>
</div>
@endsection
