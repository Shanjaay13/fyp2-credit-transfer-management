@extends('layouts.app')
@section('title', 'Individual study planning')
@section('content')
@include('roles.start')
@php
    $generationErrors = $errors->getBag('generatePlan');
    $otherGenerationErrors = collect($generationErrors->getMessages())->except(['start_term', 'max_credits'])->flatten()->all();
    $admissionMonth = $earliestTerm ? \Carbon\CarbonImmutable::createFromFormat('!Y-m', $earliestTerm)->format('F Y') : null;
    $openReviewNotes = $notes->whereNull('resolved_at')->isNotEmpty();
@endphp
<div class="workflow role-workspace">
<header class="wf-heading"><div><h1>Individual study plan · {{ $application->name }}</h1><p>{{ $application->reference }} · {{ $application->program_code }} · {{ $application->intake_type }}</p></div>
<a class="wf-button" href="{{ route('portal.planning') }}">All planning cases</a></header>
@include('roles.plan-review-notes')
@if($assessment)
<section class="wf-panel">
    <h2>{{ $assessment->automatically_prepared && $assessment->status === 'draft' ? 'Proposed exemptions' : 'Transfer decisions' }}</h2>
    @include('workflows.transfer-module-pills', ['modules' => $assessment->rows()->with('module')->get()])
</section>
@endif
@if(($assessment?->exemptions_approved_at || $assessment?->automatically_prepared) && $application->handoffIsCurrent())
@if($displayPlan)
<details class="wf-panel" @if($generationErrors->any()) open @endif><summary>Regenerate this plan</summary>
@endif
<form class="wf-panel review-anchor" id="generate-plan" method="POST" action="{{ route('personal-plans.generate', $application) }}">@csrf
@unless($displayPlan)<h2>Generate study plan</h2>@endunless
<p>The planner uses the student’s default intake requirements and schedules remaining modules in confirmed teaching terms across published intake calendars. It checks prerequisites and the term credit limit.</p>
@if($approvedChanges->isNotEmpty())
    <fieldset class="vertical-form-fields">
        <legend>Approved student requests</legend>
        @foreach($approvedChanges as $change)
            <label class="wf-check"><input type="checkbox" name="approved_changes[]" value="{{ $change->id }}" @checked(in_array($change->id, (array) old('approved_changes', [])))>
                Request #{{ $change->id }} · Place {{ $change->module->module_name }} in {{ $change->requested_term }}
            </label>
        @endforeach
    </fieldset>
@endif
@if($otherGenerationErrors)
    <ul class="wf-error" role="alert">
        @foreach($otherGenerationErrors as $message)<li>{{ $message }}</li>@endforeach
    </ul>
@endif
<div class="wf-grid plan-generation-fields">
<label>First teaching term
    <input type="month" name="start_term" value="{{ old('start_term', max($earliestTerm, $currentPlan?->proposal['start'] ?? null)) }}" @if($earliestTerm) min="{{ $earliestTerm }}" @endif
        @if($generationErrors->has('start_term')) aria-invalid="true" aria-describedby="planning-start-error"
        @else aria-describedby="planning-start-help" @endif required>
    @if($generationErrors->has('start_term'))
        <small class="form-error" id="planning-start-error" role="alert">{{ $generationErrors->first('start_term') }}</small>
    @else
        <small id="planning-start-help">The earliest month the planner can schedule remaining modules. @if($admissionMonth) Select {{ $admissionMonth }} or later. @endif</small>
    @endif
</label>
@if($creditLimit['limit'] !== null)<p>{{ $creditLimit['source'] }} <strong>{{ $creditLimit['limit'] }}</strong> per term.</p>
@else
    <label>Credit limit per term
        <input type="number" name="max_credits" min="1" max="60" value="{{ old('max_credits', $currentPlan?->proposal['max_credits'] ?? null) }}"
            @if($generationErrors->has('max_credits')) aria-invalid="true" aria-describedby="planning-cap-error" @endif required>
        @if($generationErrors->has('max_credits'))
            <small class="form-error" id="planning-cap-error" role="alert">{{ $generationErrors->first('max_credits') }}</small>
        @endif
    </label>
@endif
</div>
@if(filled($rules['special_rules'] ?? null))<p>Programme review notes · {{ $rules['special_rules'] }}</p>@endif
@foreach($currentPlan?->proposal['locked'] ?? [] as $code=>$term)
<label class="wf-check"><input type="checkbox" name="locked[{{ $code }}]" value="{{ $term }}" @checked(!$generationErrors->any() || array_key_exists($code, (array) old('locked')))> Keep {{ $code }} in {{ $term }}</label>
@endforeach
<button class="wf-button wf-primary">Generate plan</button></form>
@if($displayPlan)</details>@endif
@else
    @if($generationErrors->any())
        <ul class="wf-error" role="alert">@foreach($generationErrors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
    @endif
    <p class="wf-panel">The assigned PD must complete the current assessment before planning.</p>
@endif
@if($displayPlan)
@php
    $plan = $displayPlan;
    $proposal = $plan->proposal;
    $isCurrent = $currentPlan?->id === $plan->id;
    $canRevise = $isCurrent && isset($plan->inputs['portal_version']);
    $currentInputs = !$canRevise || !$planIssues;
@endphp
<article class="wf-panel review-anchor current-study-plan" id="study-plan-{{ $plan->version }}">
<h2 id="current-study-plan">{{ $isCurrent ? ($plan->published_at ? 'Final study plan' : 'Current study plan') : 'Personalised study plan' }}</h2>
<p class="wf-meta">{{ $plan->published_at ? 'Published' : ($notes->contains('personal_study_plan_id', $plan->id) ? 'Returned for changes' : ($plan->status === 'approved' ? 'Reviewed for registration' : ucfirst($plan->status))) }}</p>
@if(!$isCurrent)
    <a class="wf-button" href="{{ route('personal-plans.index', $application) }}">Back to current study plan</a>
@endif
@if($isCurrent && !$plan->published_at && $published)
    @if(!$planIssues)<p class="wf-meta"><strong>This draft uses the latest planning data.</strong></p>@endif
    <p class="wf-meta">The student continues to see the published plan until this draft is approved and published.</p>
@endif
<p>Expected completion {{ $proposal['finish'] ?? 'Unresolved' }} @if(!empty($proposal['provisional'])) · <span class="conditional-label">Provisional</span>@endif</p>
@include('roles.plan-last-term', ['termProposal' => $proposal])
<p>First teaching term {{ $proposal['start'] }} · {{ $proposal['max_credits'] }} credits per term · {{ count($proposal['allocations']) }} scheduled, {{ count($proposal['unallocated']) }} unallocated</p>
<p class="wf-meta">Default intake {{ $plan->inputs['default_group'] ?? $proposal['track'] }}</p>
@include('roles.plan-review-issues', ['issues' => $planIssues, 'issueHeading' => $plan->published_at ? 'Published plan needs review' : 'Draft needs an update'])
@if($plan->published_at)<p>Published {{ $plan->published_at->format('d M Y H:i') }}</p>@endif
@if($plan->review_note)<p>{{ $plan->review_note }}</p>@endif
@if($canRevise && $currentInputs)
    @include('roles.plan-placements')
@endif
<div class="current-plan-matrix">
    @include('roles.term-matrix', ['matrixProposal' => $proposal, 'matrixName' => $application->name, 'matrixPlanType' => 'personal'])
</div>
@include('roles.plan-blockers', ['version' => $plan])
@foreach($proposal['warnings'] ?? [] as $warning)<p class="conditional-label">{{ $warning }}</p>@endforeach
<div class="wf-actions"><a class="wf-button" href="{{ route('personal-plans.export',[$application,$plan,'format'=>'xlsx']) }}">Download Excel</a>
<a class="wf-button" href="{{ route('personal-plans.export',[$application,$plan,'format'=>'print']) }}">Print / save PDF</a>
@if(!$showComparison)
    <a class="wf-button" href="{{ route('personal-plans.index', [$application, 'compare' => 1]).'#default-plan-comparison' }}">Compare with default intake plan</a>
@endif
@if(auth()->user()->isDean())
    <a class="wf-button" href="{{ route('personal-plans.review', $application) }}">Dean review</a>
@endif
</div>
@if($showComparison)
    <section class="plan-version-changes review-anchor" id="default-plan-comparison">
        <h3>Changes from the default intake plan</h3>
        @include('roles.plan-changes')
    </section>
@endif
@if($isCurrent && $currentInputs && !$openReviewNotes && !$notes->contains('personal_study_plan_id', $plan->id) && empty($proposal['unallocated']) && !$plan->published_at && ($plan->status === 'draft' || ($plan->status === 'approved' && auth()->user()->can_publish_academic_data)) && isset($plan->inputs['portal_version']))
    @if($plan->status === 'draft' && $plan->assessment?->automatically_prepared && !auth()->user()->can_publish_academic_data)
        <p>Academic approval is pending from a Programme Director or Dean with publication permission.</p>
    @else
        <form method="POST" action="{{ route('personal-plans.decide', [$application,$plan]) }}">@csrf
                <input type="hidden" name="review_fingerprint" value="{{ $plan->reviewFingerprint() }}">
            @if($plan->status === 'draft')
                @include('roles.plan-approval-fields')
                @if(auth()->user()->can_publish_academic_data)
                    <button class="wf-button wf-primary" name="decision" value="approve_release">{{ $application->registered_at ? 'Approve and publish' : 'Approve for release after registration' }}</button>
                @else
                    <button class="wf-button wf-primary" name="decision" value="review">Review for registration</button>
                @endif
            @elseif($application->registered_at)
                <button class="wf-button wf-primary" name="decision" value="publish">Publish to student</button>
            @else
                <p>{{ $plan->publish_on_activation ? 'The approved plan will publish automatically when student registration is activated.' : 'The Administration Officer must activate the student before publication.' }}</p>
            @endif
        </form>
    @endif
@endif
</article>
@endif
</div>
<script src="{{ asset('js/plan-placement-preview.js') }}?v=4" defer></script>
@endsection
