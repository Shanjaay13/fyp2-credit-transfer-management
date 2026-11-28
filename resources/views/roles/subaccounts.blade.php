@extends('layouts.app')
@section('title', 'Administrative subaccounts')
@section('content')
@include('roles.start')
<div class="workflow role-workspace">
<header class="wf-heading"><h1>Administrative subaccounts</h1></header>
<section class="wf-panel">
@foreach(collect([null])->concat($staff) as $member)
<details class="semester-cell"><summary>{{ $member ? $member->name.' · '.($member->trashed() ? 'Deactivated' : 'Active') : 'Create a subaccount' }}</summary>
@if($member?->trashed())<p>{{ $member->email }}</p>
@else
<form method="POST" action="{{ route('portal.officer.accounts.save', $member ? [$member] : []) }}">@csrf
    <div class="wf-grid"><label>Name<input name="name" value="{{ $member?->name }}" required></label>
    <label>University email<input type="email" name="email" value="{{ $member?->email }}" required></label>
    @if(!$member)<label>Initial password<input type="password" name="password" minlength="12" required autocomplete="new-password"></label>@endif</div>
    <fieldset><legend>Permitted tasks</legend>@foreach(array_intersect_key(\App\Http\Controllers\RoleAdministrationController::TASKS, array_flip(['entry','documents','assign'])) as $key=>$label)
    <label class="wf-check"><input type="checkbox" name="tasks[]" value="{{ $key }}" @checked(in_array($key,$member?->delegated_tasks ?? []))> {{ $label }}</label>@endforeach</fieldset>
    <button class="wf-button wf-primary">Save subaccount</button>
</form>
@if($member)<form method="POST" action="{{ route('portal.officer.accounts.deactivate', $member) }}">@csrf<button class="wf-button" onclick="return confirm('Deactivate this subaccount?')">Deactivate</button></form>@endif
@endif</details>
@endforeach</section></div>
@endsection
