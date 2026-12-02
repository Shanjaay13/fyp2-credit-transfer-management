<aside class="transcript-review" data-transcript-review data-extract-url="{{ route('exemptions.extract-transcript', $application) }}">
    <h3>Official transcript</h3>
    <label for="assessment-transcript">Transcript file</label>
    <select id="assessment-transcript" data-transcript-document>
        @foreach($transcripts as $document)
            <option value="{{ $document->id }}" data-preview="{{ route('applications.preview', $document) }}"
                data-extractable="{{ $document->verified_at && in_array(strtolower(pathinfo($document->original_name, PATHINFO_EXTENSION)), ['pdf', 'xlsx', 'csv'], true) ? 'yes' : 'no' }}">
                {{ $document->original_name }} · {{ $document->verified_at ? 'Verified' : 'Awaiting verification' }}
            </option>
        @endforeach
    </select>
    <div class="wf-actions">
        <a class="wf-button" data-transcript-open href="{{ route('applications.preview', $transcripts->first()) }}" target="_blank" rel="noopener">Open transcript in new tab</a>
    </div>
    <iframe data-transcript-preview title="Official transcript preview" loading="lazy" src="{{ route('applications.preview', $transcripts->first()) }}"></iframe>
    <h3>Extract source modules</h3>
    <p class="wf-meta">Extract rows from a verified searchable PDF, Excel workbook or CSV. Compare the extracted values with the transcript before adding rows. Scans and images can be entered manually from the preview.</p>
    <button type="button" class="wf-button" data-extract-transcript>Extract transcript rows</button>
    <p class="wf-meta" role="status" data-transcript-status></p>
    <div data-transcript-results hidden>
        <label class="wf-check"><input type="checkbox" data-select-all> Include all available rows</label>
        <ul class="transcript-rows module-pills" role="list" data-transcript-rows></ul>
        <label class="wf-check"><input type="checkbox" data-confirm-transcript> I checked the selected values against the transcript.</label>
        <button type="button" class="wf-button wf-primary" data-add-transcript disabled>Add selected modules to assessment</button>
    </div>
</aside>
