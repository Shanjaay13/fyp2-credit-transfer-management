@extends('layouts.app')
@section('title', 'Dean plan review')
@section('content')
@include('roles.start')
@php
    $openNotes = $notes->whereNull('resolved_at');
    $returned = $plan && $notes->contains('personal_study_plan_id', $plan->id);
    $canAct = $current && isset($plan->inputs['portal_version']) && !$plan->published_at;
    $canReview = $canAct && $plan->status === 'draft' && !$returned && $openNotes->isEmpty() && empty($plan->proposal['unallocated']);
    $canPublish = $canAct && $plan->status === 'approved' && !$returned && $openNotes->isEmpty() && empty($plan->proposal['unallocated'])
        && $application->registered_at && auth()->user()->can_publish_academic_data;
@endphp
<div class="workflow role-workspace">
    <header class="wf-heading">
        <div>
            <h1>Dean review · {{ $application->name }}</h1>
            <p>{{ $application->reference }} · {{ $application->program_code }} · {{ $application->intake }} · {{ $application->intake_type }}</p>
        </div>
        <a class="wf-button" href="{{ route('portal.planning') }}">Planning queue</a>
    </header>
    <section class="wf-panel">
        <h2>Plan overview</h2>
        @if($plan)
            <form method="GET" class="wf-filters">
                <label>Version
                    <select name="version">
                        @foreach($plans as $option)
                            <option value="{{ $option->version }}" @selected($option->id === $plan->id)>Version {{ $option->version }} · {{ $option->published_at ? 'Published' : ($option->status === 'approved' ? 'Reviewed' : ucfirst($option->status)) }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="wf-button">View version</button>
            </form>
            <dl class="review-summary">
                <div><dt>Exempted modules</dt><dd>{{ count($plan->proposal['exempted'] ?? []) }}</dd></div>
                <div><dt>Recommended exemption credits</dt><dd>{{ $mappings->where('decision', 'recommend')->sum('exempted_credits') }}</dd></div>
                <div><dt>Expected completion</dt><dd>{{ $plan->proposal['finish'] ?? 'Unresolved' }}{{ !empty($plan->proposal['provisional']) ? ' · Provisional' : '' }}</dd></div>
                <div><dt>Unallocated modules</dt><dd>{{ count($plan->proposal['unallocated'] ?? []) }}</dd></div>
            </dl>
            @if(!$current)<p class="prerequisite-warning">The assessment, results or offering calendar changed. Generate a current draft before review.</p>@endif
            @if($openNotes->isNotEmpty())<p class="prerequisite-warning">{{ $openNotes->count() }} open {{ Str::plural('note', $openNotes->count()) }} must be addressed before review or publication.</p>@endif
            @if($returned)<p class="wf-meta">This version was returned. Review the revised version after the PD responds.</p>@endif
            @if($plan->status === 'approved' && !$plan->published_at && !$application->registered_at)
                <p class="wf-meta">Student activation is required before publication.</p>
            @endif
            @include('roles.plan-blockers', ['version' => $plan])
            <p><a href="{{ route('personal-plans.index', $application).'#study-plan-'.$plan->version }}">Open the complete plan and version history</a></p>
        @else
            <p>A personalised draft has yet to be generated.</p>
        @endif
    </section>
    <section class="wf-panel">
        <h2>Assessment and evidence</h2>
        @if($assessment)<p class="wf-meta">Assessment version {{ $assessment->version }} · {{ ucfirst($assessment->status) }}</p>@endif
        @if($mappings->isNotEmpty())
        <div class="wf-scroll" tabindex="0" aria-label="Module decisions">
            <table class="wf-table">
                <thead><tr><th>Prior module</th><th>Raffles module</th><th>Decision</th><th>Recommended credits</th><th>Rationale</th></tr></thead>
                <tbody>
                    @foreach($mappings as $mapping)
                    <tr><td>{{ $mapping->source_code }} · {{ $mapping->source_title }}</td><td>{{ $mapping->module?->module_code }} · {{ $mapping->module?->module_name }}</td>
                        <td>{{ ['recommend' => 'Recommended', 'decline' => 'Declined', 'clarify' => 'Clarification needed'][$mapping->decision] ?? $mapping->decision }}</td>
                        <td>{{ $mapping->exempted_credits }}</td><td>{{ $mapping->rationale }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else<p>No mapping decisions are recorded for this assessment.</p>@endif
        <h3>Supporting documents for the current case</h3>
        <ul>
            @forelse($documents as $document)
                <li>{{ \App\Models\Application::documentLabel($document->kind) }} · {{ $document->verified_at ? 'Verified' : 'Awaiting verification' }}
                    @if(in_array(strtolower(pathinfo($document->original_name, PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png'], true))
                        · <a href="{{ route('applications.preview', $document) }}" target="_blank" rel="noopener">Preview {{ $document->original_name }}</a>
                    @else
                        · <a href="{{ route('applications.document', $document) }}">Download {{ $document->original_name }}</a>
                    @endif
                </li>
            @empty<li>No academic evidence is available to view for the current assignment.</li>@endforelse
        </ul>
    </section>
    @if($plan)
        <section class="wf-panel">
            <h2>Changes from the default intake plan</h2>
            @include('roles.plan-changes')
        </section>
    @endif
    @include('roles.plan-review-notes')
    @if($canAct && in_array($plan->status, ['draft', 'approved'], true) && $modules)
        <section class="wf-panel">
            <h2>Return for changes</h2>
            <form method="POST" action="{{ route('personal-plans.return', [$application, $plan]) }}">
                @csrf
                <div class="vertical-form-fields">
                    <label>Module
                        <select name="module_code" required>
                            <option value="">Select a module</option>
                            @foreach($modules as $code => $name)
                                <option value="{{ $code }}" @selected(old('module_code') === $code)>{{ $code }} · {{ $name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Note to the Programme Director<textarea name="note" maxlength="2000" rows="4" required>{{ old('note') }}</textarea></label>
                </div>
                <button class="wf-button">Return with module note</button>
            </form>
        </section>
    @endif
    @if($canReview || $canPublish)
        <section class="wf-panel">
            <h2>{{ $canReview ? 'Review decision' : 'Publish plan' }}</h2>
            <form method="POST" action="{{ route('personal-plans.decide', [$application, $plan]) }}">
                @csrf
                @if($canReview)<label>Review note<textarea name="review_note" maxlength="2000" rows="3"></textarea></label>@endif
                <button class="wf-button wf-primary" name="decision" value="{{ $canReview ? 'review' : 'publish' }}">{{ $canReview ? 'Review for registration' : 'Publish to student' }}</button>
            </form>
        </section>
    @endif
</div>
@endsection
