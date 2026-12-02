@php
    $automatic = $plan->assessment?->automatically_prepared && $plan->assessment->status === 'draft';
    $transferTypes = $automatic ? (app(\App\Services\Academic\Eligibility::class)->policyFor($application)?->rules['transfer_types'] ?? []) : [];
@endphp
@if($automatic)
    <p>The portal matched the requested exemptions against the transcript. Check the official evidence and the proposed route before approval.</p>
    <ul class="wf-checklist">
        @foreach($application->documents()->whereIn('kind', ['credit_transfer', 'transcript', 'syllabus'])->get() as $document)
            <li>{{ \App\Models\Application::documentLabel($document->kind) }}
                @if($document->previewFormat())
                    · <a href="{{ route('applications.preview', $document) }}" target="_blank" rel="noopener">Preview</a>
                @endif
                · <a href="{{ route('applications.document', $document) }}">Download</a>
            </li>
        @endforeach
    </ul>
    @if(count($transferTypes) > 1)
        <label>Transfer category
            <select name="transfer_type" required>
                <option value="">Select transfer category</option>
                @foreach($transferTypes as $type)<option value="{{ $type }}" @selected(old('transfer_type') === $type)>{{ ucfirst($type) }}</option>@endforeach
            </select>
        </label>
    @endif
    <label class="wf-check"><input type="checkbox" name="confirm_evidence" value="1" required @checked(old('confirm_evidence'))>
        I checked the official evidence, recognition, module equivalence, eligibility and original grading scale.</label>
@endif
<label>Review note<textarea name="review_note" maxlength="2000" rows="3">{{ old('review_note') }}</textarea></label>
