@extends('layouts.app')
@section('title', 'Provisional student records')
@section('content')
@include('roles.start')
<div class="workflow role-workspace">
    <header class="wf-heading"><h1>Provisional student records</h1>
        @if (!auth()->user()->delegated_by || in_array('entry', auth()->user()->delegated_tasks ?? []))
            <a class="wf-button wf-primary" href="{{ route('portal.cases.new') }}">New provisional record</a>
        @endif
    </header>
    <section class="wf-panel">
        <form class="wf-filters" method="GET"><label>Student name, ID or case reference<input name="q" value="{{ request('q') }}"></label><button class="wf-button">Search</button></form>
        <div class="wf-scroll"><table class="wf-table">
            <thead><tr><th>Student</th><th>Case reference</th><th>Programme and intake</th><th>Category</th><th>Case status</th><th>Registration</th><th>PIC</th></tr></thead>
            <tbody>
            @forelse ($cases as $case)
                <tr><td><a href="{{ route('portal.cases.show', $case) }}">{{ $case->name }}</a>@if($case->student_id)<br><small>{{ $case->student_id }}</small>@endif</td>
                    <td class="case-reference">{{ $case->reference }}</td>
                    <td>{{ $case->program_code }} · {{ $case->intake }} · {{ $case->intake_type }}</td><td>{{ $case->student_type }}</td>
                    <td>{{ $case->assessmentIsReviewed() ? 'Assessed' : ($case->handoffIsCurrent() ? 'Assigned' : 'Awaiting review') }}</td>
                    <td>{{ $case->registered_at ? 'Active' : 'Provisional' }}</td>
                    <td>{{ $case->pic?->name ?? ($case->assigned_pic_id ? 'Reassignment required' : 'Unassigned') }}</td></tr>
            @empty <tr><td colspan="7">No matching records.</td></tr> @endforelse
            </tbody>
        </table></div>
        {{ $cases->links() }}
    </section>
</div>
@endsection
