@extends('layouts.app')
@section('title', 'Assigned transfer cases')
@section('content')
@include('roles.start')
<div class="workflow role-workspace">
    <header class="wf-heading"><h1>Assigned transfer cases</h1></header>
    <section class="wf-panel">
        <form method="GET" action="{{ route('exemptions.index') }}" class="queue-filters">
            <div class="wf-grid queue-filter-fields">
                <label>Student name<input name="name" type="search" maxlength="120" value="{{ $filters['name'] ?? '' }}"></label>
                @foreach(['programme' => 'Programme', 'level' => 'Programme level', 'intake' => 'Admission intake', 'track' => 'Intake group'] as $key => $label)
                    <label>{{ $label }}<select name="{{ $key }}"><option value="">All</option>
                        @foreach($choices[$key] as $value)<option value="{{ $value }}" @selected(($filters[$key] ?? null) === $value)>{{ $value }}</option>@endforeach
                    </select></label>
                @endforeach
                <label>Next action<select name="action"><option value="">All actions</option>
                    @foreach(\App\Services\TransferReviewQueue::ACTIONS as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['action'] ?? null) === $value)>{{ $label }}</option>
                    @endforeach
                </select></label>
                <label>Date added from<input name="from" type="date" value="{{ $filters['from'] ?? '' }}"></label>
                <label>Date added to<input name="to" type="date" value="{{ $filters['to'] ?? '' }}"></label>
            </div>
            <div class="wf-actions"><button class="wf-button wf-primary">Filter cases</button><a class="wf-button" href="{{ route('exemptions.index') }}">Clear filters</a></div>
        </form>
        <div class="wf-scroll"><table class="wf-table">
        <thead><tr><th>Student</th><th>Case reference</th><th>Programme</th><th>Intake</th><th>Date added</th><th>Next action</th></tr></thead>
        <tbody>@forelse($applications as $case)
            <tr><td><a href="{{ $case->automatic_plan_state && $case->handoffIsCurrent() && in_array($case->automatic_plan_state['status'], ['ready', 'approved'], true) ? route('personal-plans.index', $case) : route('exemptions.show', $case) }}">{{ $case->name }}</a></td><td>{{ $case->reference }}</td>
                <td>{{ $case->program_code }}</td><td>{{ $case->intake }} · {{ $case->intake_type }}</td>
                <td>{{ $case->created_at?->format('d M Y') ?? '—' }}</td>
                <td><a href="{{ $actions[$case->id]['url'] }}">{{ $actions[$case->id]['label'] }}</a></td></tr>
        @empty<tr><td colspan="6">No assigned cases match these filters.</td></tr>@endforelse</tbody>
    </table></div>{{ $applications->links() }}</section>
</div>
@endsection
