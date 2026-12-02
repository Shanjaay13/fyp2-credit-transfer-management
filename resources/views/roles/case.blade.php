@extends('layouts.app')
@section('title', 'Provisional student case')
@section('content')
@include('roles.start')
@php
    $actor = auth()->user();
    $permitted = fn ($task) => !$actor->delegated_by || in_array($task, $actor->delegated_tasks ?? []);
    $detailsSaved = session('case_details_saved') === $application->id;
    $canAmend = (!$application->registered_at && $application->status !== 'enrolled') || $application->amendmentAllowed();
    $isCreditTransfer = $application->student_type === 'Credit Transfer';
    $missingTranscript = $isCreditTransfer && !$application->documents->contains('kind', 'transcript') && !$application->documents->contains('kind', 'credit_transfer');
@endphp
<div class="workflow role-workspace">
    <header class="wf-heading"><div><h1>{{ $application->name }}</h1><p><span class="case-reference">Case reference {{ $application->reference }}</span> · {{ $application->program_code }} · {{ $application->intake }} · {{ $application->intake_type }}</p></div>
        <a class="wf-button" href="{{ route('portal.cases') }}">All cases</a>
    </header>
    <section class="wf-panel">
        <h2>Case and registration</h2>
        <dl class="wf-grid">
            <div><dt>Category</dt><dd>{{ $application->student_type }}</dd></div><div><dt>Official ID</dt><dd>{{ $application->student_id ?? 'Awaiting issue' }}</dd></div>
            <div><dt>Case status</dt><dd>{{ $application->intakeCaseStatusLabel() }}</dd></div>
            <div><dt>Registration</dt><dd>{{ $application->registered_at ? 'Active' : 'Provisional' }}</dd></div>
            <div><dt>Payment</dt><dd>{{ $application->payment_verified_at ? 'Confirmed' : 'Pending' }}</dd></div>
            @if($isCreditTransfer)
                <div><dt>Personalised plan</dt><dd>{{ $application->publishedPersonalPlan() ? 'Published' : ($registrationPlan && !$registrationBlocker ? 'Reviewed for activation' : ($hasDraft ? 'Draft' : ($plans->isNotEmpty() ? 'Reviewed plan on file' : 'Awaiting draft'))) }}</dd></div>
            @else
                <div><dt>Study plan</dt><dd><a href="{{ route('portal.cases.study-plan', $application) }}">View standard intake plan</a></dd></div>
            @endif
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
        @if($isCreditTransfer && $application->automatic_plan_state)
            <p role="status"><strong>Academic preparation</strong> · {{ $application->automatic_plan_state['message'] }}</p>
        @endif
        @if($missingTranscript)<p class="prerequisite-warning">The official transcript is needed for academic assessment.</p>@endif
        <ul>
        @forelse ($application->documents as $document)
            <li>{{ $document->kind === 'credit_transfer' ? 'Archived exemption form' : \App\Models\Application::documentLabel($document->kind) }} · {{ $document->original_name }} · {{ $document->verified_at ? 'Verified' : 'Awaiting verification' }}
                @if($permitted('documents') && $document->previewFormat())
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
                <label>Document type<select name="kind"><option value="application_checklist">1.0 Application checklist</option><option value="registration">1.1 Application for admission</option><option value="transcript">Transcript</option><option value="syllabus">Syllabus</option><option value="supporting">Other supporting document</option></select></label>
                <label>File<input type="file" name="document" required></label><button class="wf-button">Add or replace file</button>
            </form>
        @elseif($permitted('documents'))
            <p class="wf-meta">An approved amendment is required to replace evidence after registration.</p>
        @endif
    </section>
    <section class="wf-panel" id="case-assignment">
        <h2>{{ $isCreditTransfer ? 'Academic reviewer assignment' : 'Programme Director assignment' }}</h2>
        @error('pic_id', 'assignment')
            <p class="form-error" role="alert">{{ $message }}</p>
        @enderror
        @if($application->picAssignmentLabel() === 'Assigned')
            <p>{{ $application->pic->name }} · {{ $application->assigned_at->format('d M Y H:i') }}</p>
        @elseif($application->pic)
            <p>Previous reviewer {{ $application->pic->name }}. This case needs a new assignment.</p>
        @else
            <p>{{ $application->assigned_pic_id ? 'The previous reviewer is inactive. Reassign this case.' : 'No PD assigned.' }}</p>
        @endif
        @if($permitted('assign'))
            @if(!$isCreditTransfer || $canAmend)
                @if($missingTranscript)
                    <p class="prerequisite-warning">
                        Upload the official transcript in the <a href="#case-documents">Document checklist</a> before assigning the case.
                    </p>
                @else
                    <form class="wf-filters" method="POST" action="{{ route('portal.cases.assign', $application) }}">@csrf
                        <label>{{ $isCreditTransfer ? 'PD or Dean for this programme' : 'PD in this programme' }}<select name="pic_id" required><option value="">Select a PD</option>@foreach($pics as $pic)<option value="{{ $pic->id }}" @selected((string) old('pic_id') === (string) $pic->id)>{{ $pic->name }}</option>@endforeach</select></label>
                        <button class="wf-button wf-primary">Assign and email PIC</button>
                    </form>
                @endif
            @endif
            @if(!$missingTranscript && $application->assignmentIsCurrent() && in_array($history->first()?->email_status, ['failed','pending']))
                <form method="POST" action="{{ route('portal.cases.retry', $application) }}">@csrf<button class="wf-button">Retry assignment email</button></form>
            @endif
        @endif
        <ul>@foreach($history as $entry)<li>{{ $entry->created_at }} · {{ $entry->officer }} assigned {{ $entry->pic }} · {{ $entry->email_status === 'not_required' ? 'Portal notification' : 'Email '.$entry->email_status }}</li>@endforeach</ul>
    </section>
    <section class="wf-panel" id="registration">
        @if($application->registered_at)
            <h2>Registration and study plans</h2>
            <p>Registration confirmed on {{ $application->registered_at->format('d M Y') }}.</p>
            @if($isCreditTransfer)
                @php($currentPlan = $application->publishedPersonalPlan() ?? $plans->firstWhere('id', $application->registration_plan_id))
                @if($currentPlan || $application->registration_document_id)
                    <h3>{{ $currentPlan?->published_at ? 'Published personalised plan' : 'Reviewed personalised plan' }}</h3>
                    <p>
                        @if($currentPlan && $permitted('activate'))
                            <a href="{{ route('personal-plans.export', [$application, $currentPlan, 'format' => 'xlsx', 'layout' => 'schedule']) }}">Download current plan (3×3 Excel)</a>
                            @if($currentPlan->published_at || $currentPlan->status === 'approved')
                                · <a href="{{ route('personal-plans.export', [$application, $currentPlan, 'format' => 'print']) }}">PDF / print</a>
                            @endif
                        @endif
                        @if($application->registration_document_id)
                            @if($currentPlan && $permitted('activate')) · @endif
                            <a href="{{ route('applications.document', $application->registration_document_id) }}">Download original registration attachment</a>
                        @endif
                    </p>
                @endif
            @endif
        @else
            <h2>Confirm registration and activate access</h2>
            <p class="wf-meta">Record registration and payment once the university confirms them.
                @if($isCreditTransfer)
                    @if($registrationPlan?->publish_on_activation)
                        The approved plan will publish and notify the student when you confirm registration.
                    @else
                        Attach the reviewed personalised plan when activating the student's portal access.
                    @endif
                @else
                    The student follows the published plan for their programme and intake.
                @endif
            </p>
            @if($registrationPlan && !$registrationBlocker && $permitted('activate'))
                <p>Plan reviewed for registration
                    <a href="{{ route('personal-plans.export', [$application, $registrationPlan, 'format' => 'xlsx', 'layout' => 'schedule']) }}">3×3 Excel</a> ·
                    <a href="{{ route('personal-plans.export', [$application, $registrationPlan, 'format' => 'print']) }}">PDF / print</a></p>
            @endif
        @endif
        @if(!$application->registered_at && $application->status !== 'enrolled' && $permitted('activate'))
            @if($registrationBlocker)
                <p><strong>Reviewed study plan unavailable</strong></p>
                <p>{{ $registrationBlocker }}</p>
            @else
                <form method="POST" enctype="multipart/form-data" action="{{ route('portal.cases.activate', $application) }}">@csrf
                    <div class="wf-grid">
                        <label>Issued student ID<input name="student_id" value="{{ old('student_id', $application->student_id) }}" required></label>
                        <label>Finance payment reference<input name="payment_reference" value="{{ old('payment_reference', $application->payment_reference) }}" required></label>
                        @if($isCreditTransfer)
                            <input type="hidden" name="plan_id" value="{{ $registrationPlan->id }}">
                            @if(!$registrationPlan->publish_on_activation)
                                <label>Attach the exported Excel or PDF plan<input type="file" name="registration_plan" accept=".pdf,.xlsx" required></label>
                            @endif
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
