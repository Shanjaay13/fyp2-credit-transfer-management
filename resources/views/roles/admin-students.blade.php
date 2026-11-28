@extends('layouts.app')
@section('title', 'Student records')
@section('content')
@include('roles.start')
<div class="workflow role-workspace">
<header class="wf-heading"><h1>{{ request()->boolean('archived') ? 'Archived student records' : 'Student records' }}</h1>
<a class="wf-button" href="{{ route('portal.admin.students', request()->boolean('archived') ? [] : ['archived' => 1]) }}">{{ request()->boolean('archived') ? 'Active records' : 'Archived records' }}</a></header>
<section class="wf-panel">
<form class="wf-filters" method="GET">
    @if(request()->boolean('archived'))<input type="hidden" name="archived" value="1">@endif
    <label>Student name or ID<input name="q" value="{{ request('q') }}"></label>
    <label>Programme<select name="programme"><option value="">All programmes</option>@foreach($programmes as $p)<option value="{{ $p->code }}" @selected(request('programme') === $p->code)>{{ $p->name }}</option>@endforeach</select></label>
    <label>Intake<select name="intake"><option value="">All intakes</option>@foreach($intakes as $i)<option value="{{ $i->code }}" @selected(request('intake') === $i->code)>{{ $i->name }}</option>@endforeach</select></label>
    <button class="wf-button">Filter</button>
</form>
<div class="wf-scroll"><table class="wf-table"><thead><tr><th>Student</th><th>ID</th><th>Programme</th><th>Intake</th><th>Category</th><th>Action</th></tr></thead><tbody>
@forelse($students as $student)
<tr><td>{{ $student->name }}</td><td>{{ $student->student_id }}</td><td>{{ $student->program_code }}</td><td>{{ $student->intake_semester }} · {{ $student->intake_type }}</td><td>{{ $student->student_type }}</td>
<td>@if($student->trashed())<form method="POST" action="{{ route('portal.admin.restore', $student->id) }}">@csrf<button class="wf-button">Restore</button></form>@else<a class="wf-button" href="{{ route('portal.admin.student', $student) }}">View details</a>@endif</td></tr>
@empty<tr><td colspan="6">No matching student records.</td></tr>@endforelse
</tbody></table></div>{{ $students->links() }}</section></div>
@endsection
