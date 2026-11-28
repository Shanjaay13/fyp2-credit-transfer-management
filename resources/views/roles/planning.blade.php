@extends('layouts.app')
@section('title', 'Individual study planning')
@section('content')
@include('roles.start')
@php
    $generationErrors = $errors->getBag('generatePlan');
    $otherGenerationErrors = collect($generationErrors->getMessages())->except(['start_term', 'max_credits'])->flatten()->all();
    $admissionMonth = $earliestTerm ? \Carbon\CarbonImmutable::createFromFormat('!Y-m', $earliestTerm)->format('F Y') : null;
    $openReviewNotes = $notes->whereNull('resolved_at')->isNotEmpty();
    $latestPublication = $plans->first(fn ($item) => $item->published_at !== null);
@endphp
<div class="workflow role-workspace">
<header class="wf-heading"><div><h1>Individual study plan · {{ $application->name }}</h1><p>{{ $application->reference }} · {{ $application->program_code }} · {{ $application->intake_type }}</p></div>
<a class="wf-button" href="{{ route('portal.planning') }}">All planning cases</a></header>
@include('roles.plan-review-notes')
@if($assessment)
<section class="wf-panel"><h2>Transfer decisions</h2><div class="wf-scroll"><table class="wf-table"><thead><tr><th>Previous subject</th><th>Equivalent subject</th><th>Decision</th><th>Credits</th><th>Reason</th></tr></thead><tbody>
@foreach($assessment->rows()->with('module')->get() as $row)
<tr><td>{{ $row->source_code }} · {{ $row->source_title }}</td><td>{{ $row->module?->module_code }}</td>
<td>{{ ['recommend' => 'Accepted', 'decline' => 'Rejected', 'clarify' => 'Pending further information'][$row->decision] ?? $row->decision }}</td><td>{{ $row->exempted_credits }}</td><td>{{ $row->rationale }}</td></tr>
@endforeach
</tbody></table></div></section>
@endif
@if(($published = $application->publishedPersonalPlan()) && !$application->personalPlanMatches($published))
<p class="prerequisite-warning">The published plan needs review. Regenerate the remaining modules using the current assessment, results and offering calendar.</p>
@endif
@if($assessment?->exemptions_approved_at && $application->handoffIsCurrent())
<form class="wf-panel review-anchor" id="generate-plan" method="POST" action="{{ route('personal-plans.generate', $application) }}">@csrf
<h2>Generate Study Plan</h2>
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
    <input type="month" name="start_term" value="{{ old('start_term', $earliestTerm) }}" @if($earliestTerm) min="{{ $earliestTerm }}" @endif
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
        <input type="number" name="max_credits" min="1" max="60" value="{{ old('max_credits') }}"
            @if($generationErrors->has('max_credits')) aria-invalid="true" aria-describedby="planning-cap-error" @endif required>
        @if($generationErrors->has('max_credits'))
            <small class="form-error" id="planning-cap-error" role="alert">{{ $generationErrors->first('max_credits') }}</small>
        @endif
    </label>
@endif
</div>
@if(filled($rules['special_rules'] ?? null))<p>Programme review notes · {{ $rules['special_rules'] }}</p>@endif
@foreach($plans->first()?->proposal['locked'] ?? [] as $code=>$term)
<label class="wf-check"><input type="checkbox" name="locked[{{ $code }}]" value="{{ $term }}" @checked(!$generationErrors->any() || array_key_exists($code, (array) old('locked')))> Keep {{ $code }} in {{ $term }}</label>
@endforeach
<button class="wf-button wf-primary">Generate draft route</button></form>
@else
    @if($generationErrors->any())
        <ul class="wf-error" role="alert">@foreach($generationErrors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
    @endif
    <p class="wf-panel">The assigned PD must complete the current assessment before planning.</p>
@endif
@foreach($plans as $plan)
@php
    $proposal = $plan->proposal;
    $canRevise = in_array($plan->status, ['draft', 'approved'], true) && isset($plan->inputs['portal_version']);
    $currentInputs = !$canRevise || $application->personalPlanMatches($plan);
@endphp
<article class="wf-panel review-anchor" id="study-plan-{{ $plan->version }}">
<h2>Version {{ $plan->version }} · {{ $plan->published_at ? ($latestPublication?->id === $plan->id ? 'Published' : 'Previously published') : ($notes->contains('personal_study_plan_id', $plan->id) ? 'Returned for changes' : ($plan->status === 'approved' ? 'Reviewed draft' : ucfirst($plan->status))) }}</h2>
<p>Expected completion {{ $proposal['finish'] ?? 'Unresolved' }} @if(!empty($proposal['provisional'])) · <span class="conditional-label">Provisional</span>@endif</p>
@if(!empty($proposal['final_term_modules']))<p>Final term modules · {{ implode(', ', $proposal['final_term_modules']) }}</p>@endif
<p>First teaching term {{ $proposal['start'] }} · {{ $proposal['max_credits'] }} credits per term · {{ count($proposal['allocations']) }} scheduled, {{ count($proposal['unallocated']) }} unallocated</p>
<p class="wf-meta">Default intake {{ $plan->inputs['default_group'] ?? $proposal['track'] }}</p>
@if($canRevise && !$currentInputs && !$plan->published_at)
    <p class="prerequisite-warning">Planning inputs changed since this version was saved. Generate a new draft to use the current assessment and offering calendar.</p>
@endif
@if($plan->published_at)<p>Published {{ $plan->published_at->format('d M Y H:i') }}</p>@endif
@if($plan->review_note)<p>{{ $plan->review_note }}</p>@endif
@include('roles.term-matrix', ['matrixProposal' => $proposal, 'matrixName' => $application->name])
@include('roles.plan-blockers', ['version' => $plan])
@foreach($proposal['warnings'] ?? [] as $warning)<p class="conditional-label">{{ $warning }}</p>@endforeach
<div class="wf-actions"><a class="wf-button" href="{{ route('personal-plans.export',[$application,$plan,'format'=>'xlsx']) }}">Download Excel</a>
<a class="wf-button" href="{{ route('personal-plans.export',[$application,$plan,'format'=>'print']) }}">Print / save PDF</a>
@if($selectedComparison?->id !== $plan->id)
    <a class="wf-button" href="{{ route('personal-plans.index', [$application, 'compare' => $plan->id]).'#study-plan-'.$plan->version }}">Compare with default intake plan</a>
@endif
@if($plans->contains(fn ($candidate) => $candidate->version < $plan->version) && $revision?->id !== $plan->id)
    <a class="wf-button" href="{{ route('personal-plans.index', [$application, 'revision' => $plan->version]).'#study-plan-'.$plan->version }}">Compare with earlier version</a>
@endif
@if(auth()->user()->isDean())
    <a class="wf-button" href="{{ route('personal-plans.review', [$application, 'version' => $plan->version]) }}">Dean review summary</a>
@endif
</div>
@if($revision?->id === $plan->id)
    @include('roles.plan-revision-changes', ['baselineVersion' => $older])
@endif
@if($selectedComparison?->id === $plan->id)
    <section class="plan-version-changes">
        <h3>Changes from the default intake plan</h3>
        @include('roles.plan-changes')
    </section>
@endif
@if($canRevise && $currentInputs && !$plan->published_at)
    @if(count($proposal['routes'] ?? []) > 1)
    <details><summary>Compare available routes</summary><div class="record-grid">
    @foreach($proposal['routes'] as $label=>$rows)
    <section class="semester-cell"><h3>{{ $label }}</h3>@php($loads=collect($rows)->groupBy('term'))
        <p>Completion {{ $proposal['unallocated'] ? 'Unresolved' : (collect($rows)->max('term') ?? $proposal['start']) }} · {{ $loads->count() }} teaching terms</p>
        @foreach($loads as $term=>$modules)<p>{{ $term }} · {{ $modules->sum('credits') }} credits
        @if($modules->contains(fn ($row)=>in_array($term,$plan->inputs['projected'][$row['code']] ?? []))) · Projected offerings @endif</p>@endforeach
        <form method="POST" action="{{ route('personal-plans.edit', [$application,$plan]) }}">@csrf<input type="hidden" name="route" value="{{ $label }}"><button class="wf-button">Use route in a new draft</button></form>
    </section>@endforeach
    </div></details>
    @endif
    @include('roles.plan-placements')
@endif
@if($currentInputs && !$openReviewNotes && !$notes->contains('personal_study_plan_id', $plan->id) && empty($proposal['unallocated']) && !$plan->published_at && ($plan->status === 'draft' || ($plan->status === 'approved' && auth()->user()->can_publish_academic_data)) && isset($plan->inputs['portal_version']))
<form method="POST" action="{{ route('personal-plans.decide', [$application,$plan]) }}">@csrf
    @if($plan->status === 'draft')<label>Review note<textarea name="review_note" maxlength="2000"></textarea></label><button class="wf-button wf-primary" name="decision" value="review">Review for registration</button>
    @elseif($application->registered_at)<button class="wf-button wf-primary" name="decision" value="publish">Publish to student</button>
    @else<p>The Administration Officer must activate the student before publication.</p>@endif
</form>
@endif
</article>
@endforeach
</div>
<script src="{{ asset('js/plan-placement-preview.js') }}?v=3" defer></script>
@endsection
