@extends('layouts.app')
@section('title', 'Standard intake plan')
@section('content')
@include('roles.start')
<div class="workflow role-workspace">
    <header class="wf-heading">
        <div>
            <h1>Standard intake plan</h1>
            <p>{{ $application->name }} · {{ $application->reference }} · {{ $application->program_code }} · {{ $application->intake }} · {{ $application->intake_type }}</p>
        </div>
        @if(auth()->user()->isOfficer())
            <a class="wf-button" href="{{ route('portal.cases.show', $application) }}">Back to case</a>
        @endif
    </header>
    <section class="wf-panel">
        @if($plan)
            @include('roles.term-matrix', ['matrixName' => $application->name, 'matrixPlanType' => 'default'])
        @else
            <p>A published standard plan is unavailable for this programme and intake group.</p>
        @endif
    </section>
</div>
@endsection
