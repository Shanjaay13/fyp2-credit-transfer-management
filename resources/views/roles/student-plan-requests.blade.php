@extends('layouts.app')
@section('title', 'Study plan requests')
@section('content')
@include('roles.start')
<div class="workflow role-workspace">
    <header class="wf-heading"><h1>Study plan requests</h1><a class="wf-button" href="{{ route('student-personal-plan') }}">View study plan</a></header>
    <section class="wf-panel">
        <h2>Request a module change</h2>
        <p>Choose the module, the term you would like to take it, and who should review the request. Continue to use the published plan for module selection until academic staff issue a revision.</p>
        @if($modules->isNotEmpty() && $reviewers->isNotEmpty())
            <form method="POST" action="{{ route('student.plan-requests.store') }}" class="vertical-form-fields">
                @csrf
                <label>Module<select name="module_id" required>
                    <option value="">Choose a module</option>
                    @foreach($modules as $id => $row)
                        <option value="{{ $id }}" @selected((int) old('module_id') === $id)>{{ $row['module']->module_code }} · {{ $row['module']->module_name }}{{ $row['term'] ? ' · '.$row['term'] : '' }}</option>
                    @endforeach
                </select></label>
                <label>Requested teaching term<input type="month" name="requested_term" min="{{ now()->format('Y-m') }}" value="{{ old('requested_term') }}" required></label>
                <label>Reviewer<select name="reviewer_id" required>
                    @foreach($reviewers as $reviewer)
                        <option value="{{ $reviewer->id }}" @selected((int) old('reviewer_id') === $reviewer->id)>{{ $reviewer->name }} · {{ $reviewer->isDean() ? 'Dean' : 'Programme Director' }}</option>
                    @endforeach
                </select></label>
                <label>Reason for the change<textarea name="reason" rows="4" maxlength="1600" required>{{ old('reason') }}</textarea></label>
                <div class="wf-actions"><button class="wf-button wf-primary">Send request</button></div>
            </form>
        @else
            <p>Requests become available when your plan has an outstanding module and your programme has an assigned reviewer.</p>
        @endif
    </section>
    <section class="wf-panel">
        <h2>Your requests</h2>
        @forelse($changes as $change)
            <article class="student-semester">
                <h3>#{{ $change->id }} · {{ $change->module->module_name }}</h3>
                <p>{{ ucfirst($change->status) }} · Requested term {{ $change->requested_term }} · {{ $change->reviewer->name }}</p>
                <p>{{ $change->reason }}</p>
                @if($change->decision_note)<p><strong>Reviewer decision</strong> · {{ $change->decision_note }}</p>@endif
                @if($change->status === 'pending' && $change->email_status !== 'sent')
                    <form class="wf-actions" method="POST" action="{{ route('student.plan-requests.retry', $change) }}">@csrf
                        <button class="wf-button">Retry reviewer email</button>
                    </form>
                @endif
            </article>
        @empty
            <p>You have no study plan requests.</p>
        @endforelse
        {{ $changes->links() }}
    </section>
</div>
@endsection
