@extends('layouts.app')
@section('title', 'Staff and roles')
@section('content')
@include('roles.start')
@php($archived = request()->boolean('archived'))
<div class="workflow role-workspace">
    <header class="wf-heading">
        <h1>Staff and roles</h1>
        <a class="wf-button" href="{{ route('portal.admin.staff', $archived ? [] : ['archived' => 1]) }}">{{ $archived ? 'Active staff' : 'Archived staff' }}</a>
    </header>

    @unless($archived)
        <details class="wf-panel">
            <summary>Add staff account</summary>
            <form class="staff-account-form" method="POST" action="{{ route('portal.admin.staff.save') }}">
                @csrf
                @include('roles.staff-form', ['member' => null])
            </form>
        </details>
    @endunless

    <section class="wf-panel">
        <h2>{{ $archived ? 'Archived staff' : 'Active staff' }}</h2>
        <form class="staff-search" method="GET" action="{{ route('portal.admin.staff') }}">
            @if($archived)<input type="hidden" name="archived" value="1">@endif
            <label>Search by name or email<input type="search" name="q" value="{{ $search }}" maxlength="120"></label>
            <fieldset class="staff-role-filter">
                <legend>Filter by role</legend>
                <p>Leave all roles unchecked to show everyone.</p>
                <div class="staff-role-options">
                    @foreach($roleLabels as $key => $label)
                        <label class="wf-check">
                            <input type="checkbox" name="roles[]" value="{{ $key }}" @checked(in_array($key, $selectedRoles, true))>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div class="wf-actions">
                <button class="wf-button">Apply filters</button>
                @if($search !== '' || $selectedRoles)
                    <a class="wf-button" href="{{ route('portal.admin.staff', $archived ? ['archived' => 1] : []) }}">Clear filters</a>
                @endif
            </div>
        </form>

        @if($staff->isEmpty())
            @if($selectedRoles)
                <p>No staff match your filters.</p>
            @elseif($search !== '')
                <p>No staff match your search.</p>
            @else
                <p>No staff accounts in this list.</p>
            @endif
        @else
            @foreach($staffGroups as $key => $members)
                <section class="staff-group" aria-labelledby="staff-role-{{ $key }}">
                    <h3 id="staff-role-{{ $key }}">{{ $roleLabels[$key] }}</h3>
                    <ul class="staff-list">
                        @foreach($members as $member)
                            <li>
                                <details class="staff-row">
                                    <summary>
                                        <span>{{ $member->name }}</span>
                                    </summary>
                                    <div class="staff-row-actions">
                                        @if($member->trashed())
                                            <form method="POST" action="{{ route('portal.admin.restore', $member->id) }}">
                                                @csrf
                                                <button class="wf-button">Restore staff account</button>
                                            </form>
                                        @else
                                            <form class="staff-account-form" method="POST" action="{{ route('portal.admin.staff.save', $member) }}">
                                                @csrf
                                                @include('roles.staff-form', compact('member'))
                                            </form>
                                            @if($member->id !== auth()->id())
                                                <form method="POST" action="{{ route('portal.admin.archive', $member->id) }}">
                                                    @csrf
                                                    <button class="wf-button" onclick="return confirm('Deactivate this account?')">Deactivate staff account</button>
                                                </form>
                                            @endif
                                        @endif
                                    </div>
                                </details>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
            {{ $staff->links() }}
        @endif
    </section>

    <section class="wf-panel">
        <h2>Cases needing reassignment</h2>
        <p>The Administration Officer can assign these cases to an active PD.</p>
        <ul>
            @forelse($pending as $case)
                <li>{{ $case->reference }} · {{ $case->program_code }} · {{ $case->pic?->name ?? 'Former staff member' }}</li>
            @empty
                <li>No cases need reassignment.</li>
            @endforelse
        </ul>
    </section>
</div>
@endsection
