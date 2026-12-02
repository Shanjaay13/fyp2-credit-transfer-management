@extends('layouts.app')
@section('title', 'Dean plan review')
@section('content')
@include('roles.start')
@php
    $openNotes = $notes->whereNull('resolved_at');
    $returned = $plan && $notes->contains('personal_study_plan_id', $plan->id);
    $canAct = $current && isset($plan->inputs['portal_version']) && !$plan->published_at;
    $canReview = $canAct && $plan->status === 'draft' && !$returned && $openNotes->isEmpty() && empty($plan->proposal['unallocated']) && (!$assessment?->automatically_prepared || auth()->user()->can_publish_academic_data);
    $canPublish = $canAct && $plan->status === 'approved' && !$returned && $openNotes->isEmpty() && empty($plan->proposal['unallocated'])
        && $application->registered_at && auth()->user()->can_publish_academic_data;
@endphp
<div class="workflow role-workspace">
    <header class="wf-heading">
        <div>
            @include('roles.plan-type-badge', ['planType' => 'personal'])
            <h1>Dean review · {{ $application->name }}</h1>
            <p>{{ $application->reference }} · {{ $application->program_code }} · {{ $application->intake }} · {{ $application->intake_type }}</p>
        </div>
        <a class="wf-button" href="{{ route('portal.planning') }}">Planning queue</a>
    </header>
    <section class="wf-panel">
        <h2>Plan overview</h2>
        @if($plan)
            <dl class="review-summary">
                <div><dt>Exempted modules</dt><dd>{{ count($plan->proposal['exempted'] ?? []) }}</dd></div>
                <div><dt>Recommended exemption credits</dt><dd>{{ $mappings->where('decision', 'recommend')->sum('exempted_credits') }}</dd></div>
                <div><dt>Expected completion</dt><dd>{{ $plan->proposal['finish'] ?? 'Unresolved' }}{{ !empty($plan->proposal['provisional']) ? ' · Provisional' : '' }}</dd></div>
                <div><dt>Unallocated modules</dt><dd>{{ count($plan->proposal['unallocated'] ?? []) }}</dd></div>
            </dl>
            @include('roles.plan-review-issues', ['issues' => $reviewIssues, 'issueHeading' => $plan->published_at ? 'Published plan needs review' : 'Draft needs an update'])
            @if($openNotes->isNotEmpty())<p class="prerequisite-warning">{{ $openNotes->count() }} open {{ Str::plural('note', $openNotes->count()) }} must be addressed before review or publication.</p>@endif
            @if($returned)<p class="wf-meta">This version was returned. Review the revised version after the PD responds.</p>@endif
            @if($plan->status === 'approved' && !$plan->published_at && !$application->registered_at)
                <p class="wf-meta">Student activation is required before publication.</p>
            @endif
            @include('roles.plan-blockers', ['version' => $plan])
            <p><a href="{{ route('personal-plans.index', $application).'#study-plan-'.$plan->version }}">Open the personalised study plan</a></p>
        @else
            <p>A personalised draft has yet to be generated.</p>
        @endif
    </section>
    <section class="wf-panel">
        <h2>Assessment and evidence</h2>
        @if($assessment)<p class="wf-meta">Assessment version {{ $assessment->version }} · {{ ucfirst($assessment->status) }}</p>@endif
        @if($mappings->isNotEmpty())
        @include('workflows.transfer-module-pills', ['modules' => $mappings])
        @else<p>No mapping decisions are recorded for this assessment.</p>@endif
        <h3>Supporting documents for the current case</h3>
        <ul>
            @forelse($documents as $document)
                <li>{{ \App\Models\Application::documentLabel($document->kind) }} · {{ $document->verified_at ? 'Verified' : 'Awaiting verification' }}
                    @if($document->previewFormat())
                        · <a href="{{ route('applications.preview', $document) }}" target="_blank" rel="noopener">Preview {{ $document->original_name }}</a>
                    @endif
                    · <a href="{{ route('applications.document', $document) }}">Download {{ $document->original_name }}</a>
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
                <input type="hidden" name="review_fingerprint" value="{{ $plan->reviewFingerprint() }}">
                @if($canReview)
                    @include('roles.plan-approval-fields')
                    @if(auth()->user()->can_publish_academic_data)
                        <button class="wf-button wf-primary" name="decision" value="approve_release">{{ $application->registered_at ? 'Approve and publish' : 'Approve for release after registration' }}</button>
                    @else
                        <button class="wf-button wf-primary" name="decision" value="review">Review for registration</button>
                    @endif
                @else
                    <button class="wf-button wf-primary" name="decision" value="publish">Publish to student</button>
                @endif
            </form>
        </section>
    @endif
</div>
@endsection
