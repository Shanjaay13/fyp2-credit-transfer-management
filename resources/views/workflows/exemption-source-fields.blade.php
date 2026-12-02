<fieldset class="wf-grid composite-source" data-source-component>
    <legend>Additional prior module</legend>
    <label>Module code<input data-source-field="source_code" name="rows[{{ $i }}][additional_sources][{{ $sourceIndex }}][source_code]" value="{{ $source['source_code'] ?? '' }}" maxlength="100" required></label>
    <label>Module title<input data-source-field="source_title" name="rows[{{ $i }}][additional_sources][{{ $sourceIndex }}][source_title]" value="{{ $source['source_title'] ?? '' }}" maxlength="255" required></label>
    <label>Original credits<input data-source-field="source_credits" name="rows[{{ $i }}][additional_sources][{{ $sourceIndex }}][source_credits]" value="{{ $source['source_credits'] ?? '' }}" type="number" min="0.01" max="100" step="0.01"></label>
    <label>Original grade<input data-source-field="source_grade" name="rows[{{ $i }}][additional_sources][{{ $sourceIndex }}][source_grade]" value="{{ $source['source_grade'] ?? '' }}" maxlength="30"></label>
    <label>Original grading scale<input data-source-field="source_scale" name="rows[{{ $i }}][additional_sources][{{ $sourceIndex }}][source_scale]" value="{{ $source['source_scale'] ?? '' }}" maxlength="100"></label>
    <button type="button" class="wf-button" data-remove-source>Remove prior module</button>
</fieldset>
