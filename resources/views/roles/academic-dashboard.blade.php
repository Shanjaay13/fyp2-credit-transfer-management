@extends('layouts.app')
@section('title', $dashboardTitle)
@section('content')
@include('roles.start')
<div class="workflow role-workspace academic-dashboard">
    <header class="wf-heading">
        <div>
            <h1>{{ $dashboardTitle }}</h1>
            <p>{{ $user->name }} @if($isDean && $user->staff_faculty) · {{ $user->staff_faculty }} @endif</p>
        </div>
    </header>
    <section class="wf-panel dashboard-review">
        <h2>Needs your review</h2>
        <div class="wf-grid">
            <div>
                <h3><a href="{{ route('portal.planning', ['review' => 1]) }}">Personalised planning ({{ $reviewCount }})</a></h3>
                @if($reviewItems->isEmpty())
                    <p>No planning cases need your review.</p>
                @else
                    <ul class="dashboard-review-list">
                        @foreach($reviewItems as $item)
                            <li><a href="{{ $item['url'] }}">{{ $item['case']->name }}</a><small>{{ $item['case']->program_code }} · {{ $item['label'] }}</small></li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <div>
                <h3><a href="{{ route('portal.plan-requests.index') }}">Student study plan requests ({{ $requestCount }})</a></h3>
                @if($reviewRequests->isEmpty())
                    <p>No student requests await your decision.</p>
                @else
                    <ul class="dashboard-review-list">
                        @foreach($reviewRequests as $change)
                            <li><a href="{{ route('portal.plan-requests.show', $change) }}">{{ $change->student->name }}</a>
                                <small>{{ $change->module?->module_code }} · Requested term {{ $change->requested_term }}</small></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </section>
    <div class="wf-grid academic-dashboard-grid">
        @if(!$isDean)
            <section class="wf-panel">
                <h2>Assigned transfer cases</h2>
                <p>Review evidence, assess exemptions, and follow up on your assigned cases.</p>
                <a class="wf-button wf-primary" href="{{ route('exemptions.index') }}">Open assigned cases</a>
            </section>
        @endif
        <section class="wf-panel">
            <h2>Personalised planning</h2>
            <p>{{ $isDean ? 'Review individual study plans and return drafts with feedback.' : 'Generate and revise study plans after reviewing exemptions.' }}</p>
            <a class="wf-button {{ $isDean ? 'wf-primary' : '' }}" href="{{ route('portal.planning') }}">Open planning workspace</a>
        </section>
        <section class="wf-panel">
            <h2>Study plan requests</h2>
            <p>Review requests to change a student’s study schedule.</p>
            <a class="wf-button" href="{{ route('portal.plan-requests.index') }}">View requests</a>
        </section>
    </div>
    <section class="wf-panel">
        <h2>{{ $isDean ? 'Programmes in your faculty' : 'Your programmes' }}</h2>
        @if($programmes->isEmpty())
            <p>No programmes are assigned to this account.</p>
        @else
            <ul class="wf-checklist">
                @foreach($programmes as $programme)
                    <li>{{ $programme->code }} · {{ $programme->name }}</li>
                @endforeach
            </ul>
        @endif
        <div class="wf-actions">
            <a class="wf-button" href="{{ route('portal.templates') }}">Intake templates</a>
            <a class="wf-button" href="{{ route('portal.reports.plans') }}">Student study plans</a>
            <a class="wf-button" href="{{ route('portal.reports.credits') }}">Credit completion</a>
        </div>
    </section>
</div>
@endsection
