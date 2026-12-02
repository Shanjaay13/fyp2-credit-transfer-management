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
        <form class="case-list-filters" method="GET" action="{{ route('portal.cases') }}">
            <label>Student name, ID or case reference<input name="q" value="{{ $filters['q'] ?? '' }}"></label>
            @foreach($options as $field => $choices)
                <label>{{ $labels[$field] }}
                    <select name="{{ $field }}">
                        <option value="">Any</option>
                        @foreach($choices as $value => $label)
                            <option value="{{ $value }}" @selected(($filters[$field] ?? null) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            <label>Group by
                <select name="group_by">
                    <option value="">No grouping</option>
                    @foreach($labels as $value => $label)
                        <option value="{{ $value }}" @selected($groupBy === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <div class="wf-actions">
                <button class="wf-button wf-primary">Apply filters</button>
                <a class="wf-button" href="{{ route('portal.cases') }}">Clear filters</a>
            </div>
        </form>
    </section>
    @forelse($groups as $heading => $records)
        <section class="wf-panel case-list-group">
            @if($groupBy)<h2>{{ $heading }}</h2>@endif
            <div class="wf-scroll">
                <table class="wf-table">
                    <thead><tr><th>Student</th><th>Case reference</th><th>Programme and intake</th><th>Category</th><th>Case status</th><th>Registration</th><th>PIC</th></tr></thead>
                    <tbody>
                        @foreach($records as $case)
                            <tr>
                                <td><a href="{{ route('portal.cases.show', $case) }}">{{ $case->name }}</a>@if($case->student_id)<br><small>{{ $case->student_id }}</small>@endif</td>
                                <td class="case-reference">{{ $case->reference }}</td>
                                <td>{{ $case->program_code }} · {{ $case->intake }} · {{ $case->intake_type }}</td>
                                <td>{{ $options['category'][$case->student_type] ?? $case->student_type }}</td>
                                <td>{{ $case->intakeCaseStatusLabel() }}</td>
                                <td>{{ $case->registered_at ? 'Active' : 'Provisional' }}</td>
                                <td>{{ $case->picAssignmentLabel() === 'Assigned' ? $case->pic->name : $case->picAssignmentLabel() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @empty
        <section class="wf-panel"><p>No matching records.</p></section>
    @endforelse
    {{ $cases->links() }}
</div>
@endsection
