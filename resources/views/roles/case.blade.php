@extends('layouts.app')
@section('title', 'Provisional student case')
@section('content')
@include('roles.start')
@php
    $actor = auth()->user();
    $permitted = fn ($task) => !$actor->delegated_by || in_array($task, $actor->delegated_tasks ?? []);
    $detailsSaved = session('case_details_saved') === $application->id;
    $canAmend = (!$application->registered_at && $application->status !== 'enrolled') || $application->amendmentAllowed();
@endphp
<div class="workflow role-workspace">
    <header class="wf-heading"><div><h1>{{ $application->name }}</h1><p><span class="case-reference">Case reference {{ $application->reference }}</span> · {{ $application->program_code }} · {{ $application->intake }} · {{ $application->intake_type }}</p></div>
        <a class="wf-button" href="{{ route('portal.cases') }}">All cases</a>
    </header>
    <section class="wf-panel">
        <h2>Case and registration</h2>
        <dl class="wf-grid">
            <div><dt>Category</dt><dd>{{ $application->student_type }}</dd></div><div><dt>Official ID</dt><dd>{{ $application->student_id ?? 'Awaiting issue' }}</dd></div>
            <div><dt>Case status</dt><dd>{{ $application->assessmentIsReviewed() ? 'Assessed' : ($application->handoffIsCurrent() ? 'Assigned' : 'Awaiting review') }}</dd></div>
            <div><dt>Registration</dt><dd>{{ $application->registered_at ? 'Active' : 'Provisional' }}</dd></div>
            <div><dt>Payment</dt><dd>{{ $application->payment_verified_at ? 'Confirmed' : 'Pending' }}</dd></div>
            <div><dt>Personalised plan</dt><dd>{{ $application->publishedPersonalPlan() ? 'Published' : ($registrationPlan && !$registrationBlocker ? 'Reviewed for activation' : ($hasDraft ? 'Draft' : ($plans->isNotEmpty() ? 'Reviewed plan on file' : 'Awaiting draft'))) }}</dd></div>
        </dl>
    </section>
    @if(!$application->registered_at && $permitted('entry'))
    <details class="wf-panel" @if($detailsSaved) open @endif>
        <summary id="edit-provisional-details">Edit provisional details</summary>
        @if($detailsSaved)
            <p role="status">Provisional record updated.</p>
        @endif
        <form id="provisional-details-form" method="POST" action="{{ route('portal.cases.update', $application) }}">@csrf
            <div class="wf-grid">
                <label>Name<input name="name" value="{{ $application->name }}" required></label>
                <label>University email<input name="email" type="email" value="{{ $application->email }}" required></label>
                <label>Student ID<input name="student_id" value="{{ $application->student_id }}"></label>
                <label>Programme<select name="program_code" required>@foreach($programmes as $programme)<option value="{{ $programme->code }}" @selected($programme->code === $application->program_code)>{{ $programme->name }}</option>@endforeach</select></label>
                <label>Intake<select name="intake" required>@foreach($intakes as $intake)<option value="{{ $intake->code }}" @selected($intake->code === $application->intake)>{{ $intake->name }}</option>@endforeach</select></label>
                <label>Intake group<input name="intake_group" value="{{ old('intake_group') }}" maxlength="20" pattern="[A-Z0-9_\-]{1,20}" placeholder="Keep assigned group or use calendar"></label>
                <label>Category<select name="student_type" required>@foreach(\App\Http\Controllers\IntakeCaseController::CATEGORIES as $value=>$label)<option value="{{ $value }}" @selected($application->student_type === $value)>{{ $label }}</option>@endforeach</select></label>
            </div>
            <button class="wf-button">Save provisional details</button>
        </form>
    </details>
    @endif
    <section class="wf-panel" id="case-documents">
        <h2>Document checklist</h2>
        @if($application->student_type === 'Credit Transfer' && !$application->documents->contains('kind', 'credit_transfer'))<p class="prerequisite-warning">Required credit transfer form is missing.</p>@endif
        <ul>
        @forelse ($application->documents as $document)
            <li>{{ $document->kind === 'credit_transfer' ? 'Credit transfer form' : \App\Models\Application::documentLabel($document->kind) }} · {{ $document->original_name }} · {{ $document->verified_at ? 'Verified' : 'Awaiting verification' }}
                @if($permitted('documents') && in_array(strtolower(pathinfo($document->original_name, PATHINFO_EXTENSION)), ['pdf','jpg','jpeg','png']))
                    <a target="_blank" rel="noopener" href="{{ route('applications.preview', $document) }}">Preview</a>
                @endif
                @if($permitted('documents'))<a href="{{ route('applications.document', $document) }}">Download</a>@endif
                @if($permitted('documents') && !$document->verified_at && in_array($document->kind, \App\Http\Controllers\IntakeCaseController::EVIDENCE_KINDS, true))
                    <form method="POST" action="{{ route('portal.cases.documents.verify', [$application, $document]) }}">
                        @csrf
                        <button class="wf-button">Mark document verified</button>
                    </form>
                @endif
            </li>
        @empty <li>No documents uploaded.</li> @endforelse
        </ul>
        <details><summary>Upload history</summary><ul>
            @foreach ($application->documents()->onlyTrashed()->latest()->get() as $item)
                <li>{{ $item->original_name }} · replaced {{ $item->deleted_at->format('d M Y H:i') }} @if($permitted('documents'))<a href="{{ route('applications.document', $item) }}">Download archived file</a>@endif</li>
            @endforeach
        </ul></details>
        @if($permitted('documents') && $canAmend)
            <form class="wf-filters" method="POST" enctype="multipart/form-data" action="{{ route('portal.cases.upload', $application) }}">@csrf
                <label>Document type<select name="kind"><option value="credit_transfer">Credit transfer form</option><option value="application_checklist">1.0 Application checklist</option><option value="registration">1.1 Application for admission</option><option value="transcript">Transcript</option><option value="syllabus">Syllabus</option><option value="supporting">Other supporting document</option></select></label>
                <label>File<input type="file" name="document" required></label><button class="wf-button">Add or replace file</button>
            </form>
        @elseif($permitted('documents'))
            <p class="wf-meta">An approved amendment is required to replace evidence after registration.</p>
        @endif
    </section>
    @if($application->student_type === 'Credit Transfer')
    <section class="wf-panel">
        <h2>Programme Director assignment</h2>
        @if($application->pic && $application->assigned_at)
            <p>{{ $application->pic->name }} · {{ $application->assigned_at->format('d M Y H:i') }}</p>
        @elseif($application->pic)
            <p>Previous reviewer {{ $application->pic->name }}. This case needs a new assignment.</p>
        @else
            <p>{{ $application->assigned_pic_id ? 'The previous reviewer is inactive. Reassign this case.' : 'No PD assigned.' }}</p>
        @endif
        @if($permitted('assign'))
            @if($canAmend)
                <form class="wf-filters" method="POST" action="{{ route('portal.cases.assign', $application) }}">@csrf
                    <label>PD in this programme<select name="pic_id" required><option value="">Select a PD</option>@foreach($pics as $pic)<option value="{{ $pic->id }}">{{ $pic->name }}</option>@endforeach</select></label>
                    <button class="wf-button wf-primary">Assign and email PIC</button>
                </form>
            @endif
            @if(in_array($history->first()?->email_status, ['failed','pending']))
                <form method="POST" action="{{ route('portal.cases.retry', $application) }}">@csrf<button class="wf-button">Retry assignment email</button></form>
            @endif
        @endif
        <ul>@foreach($history as $entry)<li>{{ $entry->created_at }} · {{ $entry->officer }} assigned {{ $entry->pic }} · Email {{ $entry->email_status }}</li>@endforeach</ul>
    </section>
    @endif
    <section class="wf-panel">
        <h2>Confirm registration and activate access</h2>
        <p class="wf-meta">Record registration and payment once the university confirms them. For a credit-transfer case, attach the reviewed plan when activating the student's portal access.</p>
        @if($application->registration_document_id)
            <p>Registered with plan version {{ $plans->firstWhere('id', $application->registration_plan_id)?->version ?? 'on file' }}.
                <a href="{{ route('applications.document', $application->registration_document_id) }}">Download attached plan</a></p>
        @endif
        @foreach($plans as $plan)
            @if($permitted('activate') && ($application->registered_at || (!$registrationBlocker && $registrationPlan?->id === $plan->id)))
                <p>Version {{ $plan->version }} · {{ $plan->published_at ? 'Published' : 'Reviewed for registration' }}
                    <a href="{{ route('personal-plans.export', [$application, $plan, 'format' => 'xlsx']) }}">Excel</a> ·
                    <a href="{{ route('personal-plans.export', [$application, $plan, 'format' => 'print']) }}">PDF / print</a></p>
            @endif
        @endforeach
        @if(!$application->registered_at && $application->status !== 'enrolled' && $permitted('activate'))
            @if($registrationBlocker)
                <p><strong>Reviewed study plan version unavailable</strong></p>
                <p>{{ $registrationBlocker }}</p>
            @else
                <form method="POST" enctype="multipart/form-data" action="{{ route('portal.cases.activate', $application) }}">@csrf
                    <div class="wf-grid">
                        <label>Issued student ID<input name="student_id" value="{{ old('student_id', $application->student_id) }}" required></label>
                        <label>Finance payment reference<input name="payment_reference" value="{{ old('payment_reference', $application->payment_reference) }}" required></label>
                        @if($application->student_type === 'Credit Transfer')
                            <label>Reviewed study plan version<select name="plan_id" required><option value="{{ $registrationPlan->id }}">Version {{ $registrationPlan->version }}</option></select></label>
                            <label>Attach the exported Excel or PDF plan<input type="file" name="registration_plan" accept=".pdf,.xlsx" required></label>
                        @endif
                    </div>
                    <label class="wf-check"><input type="checkbox" name="registered" value="1" required> Official registration confirmed</label>
                    <label class="wf-check"><input type="checkbox" name="paid" value="1" required> Payment confirmed by university finance</label>
                    <button class="wf-button wf-primary">Activate student</button>
                </form>
            @endif
        @endif
    </section>
</div>
@endsection
