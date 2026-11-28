@extends('layouts.app')
@section('title', $officerView ? 'Activity log' : 'Audit log')
@section('content')
@include('roles.start')
<div class="workflow role-workspace">
    <header class="wf-heading">
        <h1>{{ $officerView ? 'Activity log' : 'Audit log' }}</h1>
        @if($filtered)
            <a class="wf-button" href="{{ route($officerView ? 'portal.officer.audit' : 'portal.admin.audit') }}">Clear filters</a>
        @endif
    </header>
    <section class="wf-panel">
        @if($officerView)
            <p>This log shows actions recorded for your account and any subaccounts you manage.</p>
        @else
            <p>This log shows activity across the portal, including staff actions and system events. Corrections appear as new entries.</p>
        @endif
        <form method="GET" class="wf-filters audit-filters">
            <label class="audit-staff-filter">
                Staff member
                <select name="staff">
                    <option value="">All staff</option>
                    @foreach($staff as $person)
                        <option value="{{ $person->id }}" @selected((string) $person->id === request('staff'))>
                            {{ $person->name }}{{ $person->trashed() ? ' (archived)' : '' }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label>Action<input name="action" value="{{ request('action') }}"></label>
            <label>Student ID<input name="student_id" value="{{ request('student_id') }}"></label>
            <label>Case reference<input name="case" value="{{ request('case') }}" spellcheck="false"></label>
            <label>From<input type="date" name="from" value="{{ request('from') }}"></label>
            <label>To<input type="date" name="to" value="{{ request('to') }}"></label>
            <button type="submit" class="wf-button">Filter</button>
        </form>

        <div class="wf-scroll">
            <table class="wf-table">
                <thead>
                    <tr><th>Date and time</th><th>Staff</th><th>Action</th><th>Case reference</th><th>Record and changes</th></tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td>{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                            <td>{{ $log->user?->name ?? 'System' }}@if($log->user_id)<br><small>Account #{{ $log->user_id }}</small>@endif</td>
                            <td>{{ $log->action }}</td>
                            <td class="case-reference">{{ $log->application?->reference ?? '—' }}</td>
                            <td>
                                {{ $log->description }}
                                @if($log->change_details)
                                    <details class="audit-change-details">
                                        <summary>Before and after</summary>
                                        <dl>
                                            @foreach($log->change_details as $field => $change)
                                                <dt>{{ \Illuminate\Support\Str::headline($field) }}</dt>
                                                <dd>{{ implode(" → ", array_map(
                                                    fn ($value) => match (true) {
                                                        $value === null, $value === [] => '—',
                                                        is_bool($value) => $value ? 'Yes' : 'No',
                                                        is_array($value) => implode(', ', $value),
                                                        default => $value,
                                                    }, [$change["before"], $change["after"]]
                                                )) }}</dd>
                                            @endforeach
                                        </dl>
                                    </details>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">{{ $filtered ? 'No visible activity matches these filters.' : ($officerView ? 'No activity has been recorded for your account or subaccounts yet.' : 'No audit events have been recorded yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $logs->links() }}
    </section>
</div>
@endsection
