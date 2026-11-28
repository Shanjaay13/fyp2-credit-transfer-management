@extends('layouts.app')
@section('title', 'Study plan review requests')
@section('content')
@include('roles.start')
<div class="workflow role-workspace">
    <header class="wf-heading"><h1>Study plan review requests</h1></header>
    <section class="wf-panel">
        <div class="wf-scroll"><table class="wf-table">
            <thead><tr><th>Student</th><th>Module</th><th>Requested term</th><th>Received</th><th>Status</th><th>Review</th></tr></thead>
            <tbody>@forelse($changes as $change)
                <tr><td>{{ $change->student->name }}</td><td>{{ $change->module->module_code }} · {{ $change->module->module_name }}</td>
                    <td>{{ $change->requested_term }}</td><td>{{ $change->created_at->format('d M Y') }}</td>
                    <td>{{ ucfirst($change->status) }}</td><td><a href="{{ route('portal.plan-requests.show', $change) }}">Open request #{{ $change->id }}</a></td></tr>
            @empty<tr><td colspan="6">There are no requests assigned to you.</td></tr>@endforelse</tbody>
        </table></div>
        {{ $changes->links() }}
    </section>
</div>
@endsection
