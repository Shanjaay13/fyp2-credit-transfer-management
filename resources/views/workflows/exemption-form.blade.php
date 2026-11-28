@extends('layouts.app')
@section('title','Credit Transfer Exemption Assessment')
@section('content')
<link rel="stylesheet" href="{{ asset('css/workflows.css') }}">
<div class="workflow"><header class="wf-heading"><div class="wf-eyebrow">CREDIT TRANSFER · ACADEMIC REVIEW</div><h1>Exemption assessment form</h1><p class="wf-meta">{{ $application->name }} · {{ $application->program_code }} · {{ $application->intake }}<br>{{ $application->source_institution }} · {{ $application->source_qualification }}</p><a href="{{ route('exemptions.index') }}">Back to assigned assessments</a></header>
<section class="wf-panel">
    <h2>Assessment worksheet</h2>
    <p class="wf-meta">RU-ADM-FR-095-v1.0</p>
    <p>Excel and CSV downloads are available in the worksheet preview.</p>
    <div class="wf-actions assessment-worksheet-actions">
        <a class="wf-button wf-primary" data-worksheet-window href="{{ route('exemptions.show', [$application, 'embedded' => 1, 'version' => $selected?->id]) }}" target="_blank" rel="noopener">Open full-screen worksheet</a>
        <a class="wf-button" href="{{ route('portal.blank-templates', 'rpl-exemption') }}">Download blank BAI RPL assessment (Excel)</a>
    </div>
</section>
<section class="wf-panel">
    <h2>Academic evidence</h2>
    <p>Use the official transcript to confirm prior modules, grades and credits. Use module outlines when you need to check curriculum equivalence. The credit transfer form records the requested exemptions.</p>
    <ul class="academic-evidence-list">
        @forelse ($application->documents->whereIn('kind', ['transcript', 'credit_transfer', 'syllabus']) as $document)
            @php
                $label = \App\Models\Application::documentLabel($document->kind);
            @endphp
            <li class="academic-evidence-row">
                <div>
                    <strong>{{ $label }}</strong>
                    <span class="wf-meta">{{ $document->verified_at ? 'Verified' : 'Awaiting verification' }}</span>
                    <small>{{ $document->original_name }}</small>
                </div>
                <div class="academic-evidence-actions">
                    @if (in_array(strtolower(pathinfo($document->original_name, PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png'], true))
                        <a class="wf-button" href="{{ route('applications.preview', $document) }}" target="_blank" rel="noopener" aria-label="Preview {{ $label }} in a new tab">
                            <span class="material-symbols-outlined" aria-hidden="true">visibility</span> Preview
                        </a>
                    @endif
                    <a class="wf-button" href="{{ route('applications.document', $document) }}" aria-label="Download {{ $label }}">
                        <span class="material-symbols-outlined" aria-hidden="true">download</span> Download
                    </a>
                </div>
            </li>
        @empty
            <li>No academic evidence attached.</li>
        @endforelse
    </ul>
</section>
@if(auth()->user()->isPD())
@php
    $importErrors = $errors->getBag('exemptionImport');
    $importDocuments = $application->documents->where('kind', 'credit_transfer')->whereNotNull('verified_at')
        ->filter(fn ($doc) => in_array(strtolower(pathinfo($doc->original_name, PATHINFO_EXTENSION)), \App\Services\ExemptionTemplateReader::FORM_EXTENSIONS, true));
@endphp
<details class="wf-panel" @if($importErrors->any()) open @endif>
    <summary>Import a verified exemption form</summary>
    @if($importErrors->any())
        <div class="wf-error" role="alert">
            @foreach($importErrors->all() as $message)<p>{{ $message }}</p>@endforeach
        </div>
    @endif
    <p>Use a completed Raffles exemption form in Excel, CSV or searchable PDF format. For other evidence, use <strong>Edit assessment inputs and module mappings</strong> below.</p>
    @if($importDocuments->isEmpty())
        <p class="wf-meta">No verified exemption form is available to import.</p>
    @elseif($plans->isEmpty())
        <p class="wf-meta">Publish the programme’s intake plan before importing the assessment.</p>
    @else
        <form action="{{ route('exemptions.import-form', $application) }}" method="POST">
            @csrf
            <div class="wf-grid">
                <label>Verified exemption form
                    <select name="document_id" required>
                        <option value="">Choose a verified form</option>
                        @foreach($importDocuments as $doc)
                            <option value="{{ $doc->id }}" @selected((int) old('document_id') === $doc->id)>{{ $doc->original_name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Receiving course plan
                    <select name="study_plan_id" required>
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}" @selected((int) old('study_plan_id') === $plan->id)>{{ $plan->program_code }} · {{ $plan->track }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Intake key<input name="intake_track" value="{{ $group ?? old('intake_track') }}" required maxlength="20" placeholder="A, B or the confirmed track key" @readonly($group)></label>
            </div>
            <label class="wf-check"><input type="checkbox" name="confirmed" value="1" @checked(old('confirmed')) required>I checked that this is the correct applicant and receiving-course exemption form.</label>
            <button class="wf-button">Extract rows for review</button>
        </form>
    @endif
</details>
@php
    $transcripts = $application->documents->where('kind', 'transcript')
        ->filter(fn ($document) => in_array(strtolower(pathinfo($document->original_name, PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png'], true))
        ->sortByDesc(fn ($document) => (bool) $document->verified_at);
@endphp
<details class="wf-panel" id="assessment-mappings"
    @if(old('rows') || $transcripts->isNotEmpty() || request()->boolean('mapping')) open @endif>
<summary>Edit assessment inputs and module mappings</summary>
<div @class(['assessment-review-grid' => $transcripts->isNotEmpty()])>
    @if($transcripts->isNotEmpty())
        @include('workflows.transcript-review')
    @endif
<form class="wf-panel assessment-mapping-form" method="POST" action="{{ route('exemptions.store',$application) }}" id="exemption-form" data-suggest-url="{{ route('exemptions.suggest',$application) }}">@csrf<h2>Assessment for Credit Transfer / Module Exemption</h2><div class="wf-grid"><label>Assessment reference number<input name="form_reference" required maxlength="100" value="{{ old('form_reference',$selected?->form_reference) }}" placeholder="RU/CT/YYYY/MM/sequence/programme"></label><label>Previous programme / qualification<input value="{{ $application->source_qualification }}" readonly></label><label>Study from<input type="month" name="study_from" required value="{{ old('study_from',$selected?->study_from) }}"></label><label>Study to<input type="month" name="study_to" required value="{{ old('study_to',$selected?->study_to) }}"></label><label>Previous study status<select name="prior_study_status" required><option value="">Select status</option>@foreach(['completed'=>'Completed','partially_completed'=>'Partially completed','withdrawn'=>'Withdrawn'] as $value=>$label)<option value="{{ $value }}" @selected(old('prior_study_status',$selected?->prior_study_status)===$value)>{{ $label }}</option>@endforeach</select></label><label>CGPA obtained and scale<input name="source_cgpa" maxlength="30" value="{{ old('source_cgpa',$selected?->source_cgpa) }}" placeholder="Enter original CGPA and scale if available"></label><label>Intake track<select name="intake_track" id="assessment-track" required><option value="">Select an intake track</option>@foreach($plans->map(fn($p)=>$p->curriculum_track_key ?: (preg_match('/intake\s+([A-Z0-9_-]+)/i',$p->track,$m)?strtoupper($m[1]):null))->filter()->unique() as $trackKey)<option @selected(old('intake_track',$selected?->intake_track)===$trackKey)>{{ $trackKey }}</option>@endforeach</select></label><label>Programme intake plan<select name="study_plan_id" id="assessment-plan" required><option value="">Select a curriculum plan</option>@foreach($plans as $plan)<option value="{{ $plan->id }}" data-track="{{ $plan->intakeKey() }}" @selected((int)old('study_plan_id',$selected?->study_plan_id)===$plan->id)>{{ $plan->program_code }} · {{ $plan->track }} · {{ $plan->year }}</option>@endforeach</select></label></div>
<p class="wf-meta">Mapping suggestions compare title words within the chosen curriculum. They are not AI predictions or approval decisions. They never infer a grade or award credits. If the curriculum has not been configured, contact administration or the Dean.</p>
<div id="mapping-rows" class="wf-stack" style="margin-top:24px">@foreach(old('rows',$selected?->rows->toArray()?:[[]]) as $i=>$row)<fieldset class="wf-panel mapping-row" style="margin:0"><legend>Transferred module</legend><div class="wf-grid"><label>Previous module code<input data-field="source_code" name="rows[{{ $i }}][source_code]" value="{{ $row['source_code']??'' }}" required maxlength="100"></label><label>Previous module title<input data-field="source_title" name="rows[{{ $i }}][source_title]" value="{{ $row['source_title']??'' }}" required maxlength="255"></label><label>Previous credit value<input data-field="source_credits" name="rows[{{ $i }}][source_credits]" value="{{ $row['source_credits']??'' }}" type="number" min="0.01" max="100" step="0.01"></label><label>Original grade<input data-field="source_grade" name="rows[{{ $i }}][source_grade]" value="{{ $row['source_grade']??'' }}" maxlength="30"></label><label>Original grading scale<input data-field="source_scale" name="rows[{{ $i }}][source_scale]" value="{{ $row['source_scale']??'' }}" placeholder="For example GPA /4.0 or percentage" maxlength="100"></label><label>Target university module<select data-field="module_id" name="rows[{{ $i }}][module_id]" required><option value="">Select a module from the chosen plan</option>@foreach($plans as $plan)@foreach($plan->modules as $module)<option data-plan="{{ $plan->id }}" value="{{ $module->id }}" @selected((int)($row['module_id']??0)===$module->id && (int)old('study_plan_id',$selected?->study_plan_id)===$plan->id)>{{ $module->module_code }} — {{ $module->module_name }} ({{ $module->credit_hours }} credits){{ $module->prerequisite ? " · prerequisite: ".$module->prerequisite->module_code : "" }}</option>@endforeach @endforeach</select></label><label>Mapped grade or exemption notation<input data-field="mapped_grade" name="rows[{{ $i }}][mapped_grade]" value="{{ $row['mapped_grade']??'' }}" maxlength="30"></label><label>Recommended exemption credits<input type="number" name="rows[{{ $i }}][exempted_credits]" data-field="exempted_credits" min="0" max="100" step="0.01" value="{{ $row['exempted_credits']??0 }}" required></label><label>Recognition type<select data-field="credit_kind" name="rows[{{ $i }}][credit_kind]">@foreach(['credit'=>'Credit-bearing transfer','noncredit_waiver'=>'Non-credit waiver · replacement required','unresolved'=>'Not yet established'] as $kind=>$label)<option value="{{$kind}}" @selected(($row['credit_kind']??'credit')===$kind)>{{$label}}</option>@endforeach</select></label><label>Decision<select data-field="decision" name="rows[{{ $i }}][decision]">@foreach(['clarify'=>'Request clarification','recommend'=>'Accepted exemption','decline'=>'Do not recommend'] as $value=>$label)<option value="{{ $value }}" @selected(($row['decision']??'clarify')===$value)>{{ $label }}</option>@endforeach</select></label></div><label>Evidence and grade conversion rationale<textarea data-field="rationale" name="rows[{{ $i }}][rationale]" required maxlength="2000" rows="3">{{ $row['rationale']??'' }}</textarea></label><div class="wf-actions"><button type="button" class="wf-button" data-suggest>Suggest matching modules</button><button type="button" class="wf-button" data-remove>Remove row</button></div><div data-suggestion-result role="status" aria-live="polite"></div></fieldset>@endforeach</div>
<div class="wf-actions"><button type="button" class="wf-button" id="add-mapping-row">Add transferred module</button></div><label style="margin-top:24px">Remark<textarea name="remarks" maxlength="4000" rows="3">{{ old('remarks',$selected?->remarks) }}</textarea></label>@if($policy)<label>Transfer type under the approved credit policy<select name="transfer_type">
<option value="">Select type for a completed assessment</option>@foreach($policy->rules['transfer_types'] ?? [] as $type)<option value="{{ $type }}" @selected(old('transfer_type', $selected?->eligibility_checks['transfer_type'] ?? '') === $type)>{{ ucfirst($type) }}</option>@endforeach
</select></label>@endif<label>Assessment status<select name="status"><option value="draft">Draft</option><option value="reviewed" @selected(old('status')==='reviewed')>Assessment completed</option></select></label><label class="wf-check"><input type="checkbox" name="confirmed" value="1" @checked(old('confirmed'))>For a completed review, I checked the evidence, programme recognition, prior study eligibility, module equivalence and grade conversion for accepted mappings.</label><div class="wf-actions"><button class="wf-button wf-primary">Save assessment version</button></div></form>
</div>
</details><script src="{{ asset('js/exemption-assessment.js') }}?v=2" defer></script>@endif
<section class="wf-panel"><h2>Personalised semester planning</h2><p>After reviewing and approving exemptions, propose a course-specific schedule using confirmed module offerings.</p><a class="wf-button wf-primary" href="{{ route('personal-plans.index',$application) }}">Review exemptions and plan semesters</a></section>
<section class="wf-panel"><h2>Assessment history</h2><p class="wf-meta">Each save retains a new version. These are review recommendations; academic credit awards remain a separate authorized action.</p>@foreach($assessments as $assessment)
<article class="assessment-history-version">
    <header class="assessment-history-heading">
        <h3>Version {{ $assessment->version }} · {{ ucfirst($assessment->status) }} · Intake {{ $assessment->intake_track }}</h3>
        <a class="wf-button" data-worksheet-window target="_blank" rel="noopener" href="{{ route('exemptions.show', [$application, 'version' => $assessment->id, 'embedded' => 1]) }}">Open this version full screen</a>
    </header>
<p>{{ $assessment->template_version }} · Reference {{ $assessment->form_reference }}<br>Prior study: {{ $assessment->study_from }} to {{ $assessment->study_to }} · {{ str_replace('_',' ',$assessment->prior_study_status??'') }} · CGPA {{ $assessment->source_cgpa ?: 'Not recorded' }}</p><p>{{ $assessment->reviewer?->name }} · {{ $assessment->created_at->format('d M Y H:i') }}</p><div style="overflow-x:auto"><table class="wf-table"><thead><tr><th>Previous module</th><th>Original grade / scale</th><th>Target module</th><th>Mapped grade / recognition type</th><th>Recommended RU credits</th><th>Decision</th><th>Rationale</th></tr></thead><tbody>@foreach($assessment->rows as $row)<tr><td>{{ $row->source_code }} · {{ $row->source_title }} ({{ $row->source_credits }} credits)</td><td>{{ $row->source_grade }} / {{ $row->source_scale }}</td><td>{{ $row->module?->module_code }}</td><td>{{ $row->mapped_grade }}<br>{{ str_replace('_',' ',$row->credit_kind) }}</td><td>{{ $row->exempted_credits ?? 'Not recorded' }}</td><td>{{ $row->decision }}</td><td>{{ $row->rationale }}</td></tr>@endforeach</tbody></table></div><p><strong>Total modules recommended for exemption: {{ $assessment->rows->where('decision','recommend')->where('exempted_credits','>',0)->count() }} · Recommended credits: {{ $assessment->rows->where('decision','recommend')->sum('exempted_credits') }}</strong></p><p class="wf-meta">Assessed by: {{ $assessment->reviewer?->name }}. Admission Committee verification and Registrar approval remain separate sign-offs; this assessment does not record them as complete.</p><p>Remark: {{ $assessment->remarks ?: '—' }}</p></article>@endforeach</section>
</div>@endsection
