(() => {
    const form = document.getElementById('exemption-form');
    if (!form) return;
    const container = document.getElementById('mapping-rows');
    const plan = document.getElementById('assessment-plan');
    const rowTemplate = container.firstElementChild.cloneNode(true);
    const sourceTemplate = document.getElementById('exemption-source-template');
    const sourceFields = [
        ['source_code', 'Module code', 100],
        ['source_title', 'Module title', 255],
        ['source_grade', 'Original grade', 30],
        ['source_credits', 'Original credits', null]
    ];
    const field = (row, name) => row.querySelector(`[data-field="${name}"]`);
    const moduleLabel = (code, title, fallback) => [code.trim(), title.trim()].filter(Boolean).join(' · ') || fallback;
    const updateMappingLabel = row => {
        row.querySelector('[data-mapping-label]').textContent = moduleLabel(
            field(row, 'source_code').value, field(row, 'source_title').value, 'New transferred module');
    };
    const readFields = (parent, attribute) => Object.fromEntries([...parent.querySelectorAll(`[data-${attribute}]`)]
        .map(input => [input.getAttribute(`data-${attribute}`), input.value.trim() || null]));
    const priorModule = row => Object.fromEntries([...sourceFields, ['source_scale']].map(([name]) => [name, field(row, name).value.trim()]));
    const mappingRows = () => [...container.children];
    const canCombine = row => field(row, 'source_code').value.trim() && field(row, 'source_title').value.trim()
        && !field(row, 'module_id').value && field(row, 'decision').value === 'clarify'
        && !row.querySelector('[data-source-component]');
    function updateComposite(row) {
        const components = [...row.querySelectorAll('[data-source-component]')];
        const total = Number(field(row, 'source_credits').value) + components
            .reduce((sum, component) => sum + Number(component.querySelector('[data-source-field="source_credits"]').value), 0);
        row.querySelector('[data-composite-status]').textContent = components.length
            ? `${components.length + 1} source modules · ${Number(total.toFixed(2))} original credits before policy conversion` : '';
    }
    function updateCombineOptions() {
        for (const row of mappingRows()) {
            const select = row.querySelector('[data-combine-source]');
            const chosen = select.value;
            select.replaceChildren(new Option('Choose an unmapped module', ''));
            mappingRows().forEach((candidate, index) => {
                if (row !== candidate && canCombine(candidate)) {
                    select.add(new Option(moduleLabel(field(candidate, 'source_code').value, field(candidate, 'source_title').value, 'Prior module'), String(index)));
                }
            });
            if ([...select.options].some(option => option.value === chosen)) select.value = chosen;
        }
    }
    const sync = () => {
        for (const [index, row] of mappingRows().entries()) {
            for (const input of row.querySelectorAll('[data-field]')) {
                input.name = `rows[${index}][${input.dataset.field}]`;
            }
            for (const [sourceIndex, component] of [...row.querySelectorAll('[data-source-component]')].entries()) {
                for (const input of component.querySelectorAll('[data-source-field]')) {
                    input.name = `rows[${index}][additional_sources][${sourceIndex}][${input.dataset.sourceField}]`;
                }
            }
            for (const option of row.querySelectorAll('[data-plan]')) {
                option.hidden = option.disabled = option.dataset.plan !== plan.value;
                if (option.disabled) option.selected = false;
            }
            updateComposite(row);
        }
        updateCombineOptions();
    };

    function appendSource(row, values = {}) {
        const target = row.querySelector('[data-additional-sources]');
        if (target.children.length >= 9) return null;
        const component = sourceTemplate.content.firstElementChild.cloneNode(true);
        for (const input of component.querySelectorAll('[data-source-field]')) {
            input.value = values[input.dataset.sourceField] ?? '';
        }
        target.appendChild(component);
        return component;
    }

    function appendMapping(values = {}) {
        const row = rowTemplate.cloneNode(true);
        for (const input of row.querySelectorAll('[data-field]')) {
            const name = input.dataset.field;
            const defaults = { decision: 'clarify', credit_kind: 'unresolved', exempted_credits: '0' };
            input.value = values[name] ?? defaults[name] ?? '';
            input.removeAttribute('aria-invalid');
            const references = (input.getAttribute('aria-describedby') || '').split(/\s+/).filter(id => id && !id.startsWith('field-feedback-'));
            if (references.length) input.setAttribute('aria-describedby', references.join(' '));
            else input.removeAttribute('aria-describedby');
        }
        row.querySelector('[data-additional-sources]').replaceChildren();
        row.querySelectorAll('[data-match-context]').forEach(input => { input.value = ''; });
        row.open = false;
        updateMappingLabel(row);
        row.querySelector('[data-suggestion-result]').replaceChildren();
        row.querySelector('[data-syllabus-status]')?.replaceChildren();
        container.append(row);
        return row;
    }

    async function post(url, payload, signal) {
        const response = await fetch(url, {
            method: 'POST', signal,
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value },
            body: JSON.stringify(payload)
        });
        if ([401, 403, 404].includes(response.status)) throw new Error('This item is no longer available for this case. Refresh the assessment and try again.');
        if (response.status === 419) throw new Error('Your session expired. Refresh the assessment and try again.');
        if (response.status === 429) throw new Error('Too many requests. Wait a moment and try again.');
        if (response.status >= 500) throw new Error('The portal could not complete this request. Try again in a moment.');
        const data = await response.json();
        if (!response.ok) throw new Error(Object.values(data.errors || {}).flat().join(' ') || 'The request could not be completed. Try again.');
        return data;
    }

    plan.addEventListener('change', sync);
    container.addEventListener('input', event => {
        const row = event.target.closest('.mapping-row');
        if (row) {
            updateMappingLabel(row);
            updateComposite(row);
            if (event.target.matches('[data-field="source_code"], [data-field="source_title"], [data-field="decision"], [data-field="module_id"]')) {
                updateCombineOptions();
            }
        }
    });
    form.addEventListener('submit', () => {
        form.elements.mapping_payload.value = JSON.stringify(mappingRows().map(row => ({
            ...readFields(row, 'field'),
            additional_sources: [...row.querySelectorAll('[data-source-component]')].map(component => readFields(component, 'source-field'))
        })));
        // The single payload avoids PHP truncating large transcript and combined-mapping forms.
        container.querySelectorAll('[data-field], [data-source-field]').forEach(input => input.removeAttribute('name'));
    });
    form.addEventListener('invalid', event => {
        const row = event.target.closest('.mapping-row');
        if (row) row.open = true;
    }, true);
    document.getElementById('add-mapping-row').addEventListener('click', () => {
        if (container.children.length >= 100) return;
        const row = appendMapping({ credit_kind: 'credit' });
        sync();
        row.open = true;
        field(row, 'source_code').focus();
    });
    container.addEventListener('click', async event => {
        const row = event.target.closest('.mapping-row');
        if (!row) return;
        if (event.target.closest('[data-remove-source]')) {
            event.target.closest('[data-source-component]').remove();
            sync();
            return;
        }
        if (event.target.closest('[data-add-source]')) {
            const component = appendSource(row);
            sync();
            if (component) component.querySelector('input').focus();
            return;
        }
        if (event.target.closest('[data-combine]')) {
            const index = row.querySelector('[data-combine-source]').value;
            const candidate = index !== '' ? mappingRows()[Number(index)] : null;
            if (candidate && candidate !== row && canCombine(candidate) && appendSource(row, priorModule(candidate))) {
                candidate.remove();
                sync();
            }
            return;
        }
        if (event.target.closest('[data-remove]')) {
            if (container.children.length > 1) {
                row.remove();
                sync();
            }
            return;
        }
        const syllabusButton = event.target.closest('[data-read-syllabus]');
        if (syllabusButton) {
            const status = row.querySelector('[data-syllabus-status]');
            const document = row.querySelector('[data-syllabus-document]');
            const documentId = document.value;
            syllabusButton.disabled = true;
            status.textContent = 'Reading syllabus…';
            try {
                const data = await post(form.dataset.syllabusUrl, {document_id: documentId});
                if (!row.isConnected || document.value !== documentId) return;
                const codes = [field(row, 'source_code').value, ...[...row.querySelectorAll('[data-source-field="source_code"]')].map(input => input.value)]
                    .map(code => code.trim().toUpperCase()).filter(Boolean);
                if (data.module_code && codes.length && !codes.includes(data.module_code)) {
                    status.textContent = 'The syllabus code is ' + data.module_code + '. Check that it belongs to one of the source modules in this row.';
                    return;
                }
                for (const key of ['source_outline', 'source_outcomes']) {
                    const input = row.querySelector(`[data-match-context="${key}"]`);
                    if (!input.value.trim() && data[key]) input.value = data[key];
                }
                status.textContent = data.truncated
                    ? 'Long sections were shortened. Check the excerpts against the original syllabus.'
                    : 'Review the excerpts against the syllabus. Text already entered in either field has been kept.';
            } catch (error) {
                status.textContent = error.message || 'The syllabus could not be read. Enter the excerpts from the original file.';
            } finally {
                syllabusButton.disabled = false;
            }
            return;
        }
        const button = event.target.closest('[data-suggest]');
        if (!button) return;
        const result = row.querySelector('[data-suggestion-result]');
        const matchInput = () => ({
            study_plan_id: plan.value,
            source_code: field(row, 'source_code').value,
            source_title: field(row, 'source_title').value,
            source_credits: field(row, 'source_credits').value,
            components: [...row.querySelectorAll('[data-source-component]')].map(component => {
                const {source_title, source_credits} = readFields(component, 'source-field');
                return {source_title, source_credits};
            }),
            ...Object.fromEntries([...row.querySelectorAll('[data-match-context]')].map(input => [input.dataset.matchContext, input.value.trim()]))
        });
        const payload = matchInput();
        const matchesCurrentRow = () => JSON.stringify(matchInput()) === JSON.stringify(payload);
        result.textContent = 'Finding module matches…';
        button.disabled = true;
        try {
            const data = await post(form.dataset.suggestUrl, payload);
            if (!matchesCurrentRow()) {
                result.textContent = 'The source row or receiving plan changed. Run matching again.';
                return;
            }
            const heading = document.createElement('p');
            heading.textContent = 'Check the syllabus and grading scale before recording a decision.';
            result.replaceChildren(heading);
            const list = document.createElement('ul');
            if (data.missing_source?.length) {
                const missing = document.createElement('p');
                missing.textContent = 'Missing source evidence: ' + data.missing_source.join(', ') + '.';
                result.append(missing);
            }
            for (const match of data.suggestions || []) {
                const evidence = [`${match.code} · ${match.title}`, `Receiving credits: ${match.credits} (${match.credit_match ? 'match' : 'differ'})`];
                if (match.source_count > 1) evidence.push(`Combined original credits: ${match.source_credit_total} before policy conversion`);
                if (match.precedent) evidence.push('An approved precedent matches this source module.');
                if (match.title_similarity) evidence.push(`Shared title words: ${match.title_similarity}%`);
                for (const [key, label] of [['outline_match', 'Outline'], ['outcome_match', 'Learning outcomes']]) {
                    if (match[key]?.percent !== null && match[key]?.percent !== undefined) {
                        const terms = match[key].terms.join(', ');
                        evidence.push(`${label}: ${match[key].percent}% shared terms${terms ? ' (' + terms + ')' : ''}`);
                    }
                }
                if (match.source_reference) evidence.push('Receiving syllabus: ' + match.source_reference);
                if (match.missing?.length) evidence.push('Check missing evidence: ' + match.missing.join(', '));
                addSuggestion(match.module_id, evidence.join(' · '));
            }
            if (list.children.length) result.append(list);
            else heading.textContent = 'No matches were found. Review the curriculum manually.';

            function addSuggestion(moduleId, description) {
                const item = document.createElement('li');
                const text = document.createElement('p');
                text.textContent = description;
                const choose = document.createElement('button');
                choose.type = 'button';
                choose.className = 'wf-button';
                choose.textContent = 'Use as target module';
                choose.addEventListener('click', () => {
                    const target = field(row, 'module_id');
                    if (!matchesCurrentRow() || ![...target.options].some(option => option.value === String(moduleId) && !option.disabled)) {
                        result.textContent = 'Run matching again for the current source row and receiving plan.';
                        return;
                    }
                    target.value = String(moduleId);
                    target.dispatchEvent(new Event('input', { bubbles: true }));
                    target.focus();
                });
                item.append(text, choose);
                const candidate = data.suggestions?.find(match => match.module_id === moduleId);
                if (candidate?.source_reference && data.template_url) {
                    const evidenceLink = document.createElement('a');
                    evidenceLink.className = 'wf-button';
                    evidenceLink.textContent = 'Open receiving module evidence';
                    evidenceLink.href = data.template_url + '?evidence=' + encodeURIComponent(moduleId) + '#module-evidence-' + encodeURIComponent(moduleId);
                    evidenceLink.target = '_blank';
                    evidenceLink.rel = 'noopener';
                    item.append(' ', evidenceLink);
                }
                list.append(item);
            }
        } catch (error) {
            result.textContent = error.message;
        } finally {
            button.disabled = false;
        }
    });
    sync();

    const review = document.querySelector('[data-transcript-review]');
    if (!review) return;
    const documentSelect = review.querySelector('[data-transcript-document]');
    const extract = review.querySelector('[data-extract-transcript]');
    const iframe = review.querySelector('[data-transcript-preview]');
    const openLink = review.querySelector('[data-transcript-open]');
    const status = review.querySelector('[data-transcript-status]');
    const results = review.querySelector('[data-transcript-results]');
    const rows = review.querySelector('[data-transcript-rows]');
    const selectAll = review.querySelector('[data-select-all]');
    const confirm = review.querySelector('[data-confirm-transcript]');
    const add = review.querySelector('[data-add-transcript]');
    let request;

    function selectedRows() {
        return [...rows.children].filter(row => row.querySelector('[data-select-row]').checked);
    }
    function batchCheckboxes() {
        return [...rows.querySelectorAll('[data-select-row][data-batch-ready]')];
    }
    function updateAdd() {
        const eligible = batchCheckboxes();
        const checked = eligible.filter(box => box.checked).length;
        selectAll.checked = eligible.length > 0 && checked === eligible.length;
        selectAll.indeterminate = checked > 0 && checked < eligible.length;
        selectAll.disabled = !eligible.length;
        add.disabled = !confirm.checked || !selectedRows().length;
    }
    function resetRows() {
        results.hidden = true;
        rows.replaceChildren();
        confirm.checked = false;
        updateAdd();
    }
    function updateDocument() {
        request?.abort();
        resetRows();
        const selected = documentSelect.selectedOptions[0];
        if (iframe.getAttribute('src') !== selected.dataset.preview) iframe.src = selected.dataset.preview;
        openLink.href = selected.dataset.preview;
        extract.disabled = selected.dataset.extractable !== 'yes';
        status.textContent = extract.disabled ? 'Extraction requires a verified searchable PDF, Excel workbook or CSV. Use the preview to enter these modules manually.' : '';
    }

    function candidate(values, index) {
        const item = document.createElement('li');
        const details = document.createElement('details');
        details.className = 'module-pill';
        const summary = document.createElement('summary');
        const updateLabel = (code, title) => {
            summary.textContent = moduleLabel(code, title, `Transcript row ${index + 1}`);
        };
        updateLabel(values.source_code ?? '', values.source_title ?? '');
        const content = document.createElement('div');
        content.className = 'module-pill-content';
        details.append(summary, content);
        item.append(details);
        const label = document.createElement('label');
        label.className = 'wf-check';
        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.dataset.selectRow = '';
        const exists = mappingRows().some(row => [field(row, 'source_code'), ...row.querySelectorAll('[data-source-field="source_code"]')]
            .some(input => input.value.trim().toUpperCase() === values.source_code.toUpperCase()));
        checkbox.disabled = exists;
        if (!exists && !values.repeated && !values.missing.length) checkbox.dataset.batchReady = '';
        label.append(checkbox, ` Include row ${index + 1} · ${values.source_code}`);
        content.append(label);
        const issues = [...values.missing];
        if (exists) issues.push('Already in the assessment');
        if (values.repeated) issues.push('Repeated module code · confirm the correct attempt');
        if (issues.length) {
            const warning = document.createElement('p');
            warning.className = 'wf-meta form-error';
            warning.textContent = 'Check: ' + issues.join(' · ');
            content.append(warning);
        }
        const fields = document.createElement('div');
        fields.className = 'transcript-fields';
        for (const [name, caption, maxlength] of sourceFields) {
            const fieldLabel = document.createElement('label');
            const input = document.createElement('input');
            input.dataset.transcriptValue = name;
            input.value = values[name] ?? '';
            if (maxlength) input.maxLength = maxlength;
            else Object.assign(input, { type: 'number', min: '0.01', max: '100', step: '0.01' });
            fieldLabel.append(caption, input);
            fields.append(fieldLabel);
        }
        const scale = document.createElement('input');
        scale.type = 'hidden';
        scale.dataset.transcriptValue = 'source_scale';
        scale.value = values.source_scale ?? '';
        content.append(fields, scale);
        details.addEventListener('input', () => {
            updateLabel(fields.querySelector('[data-transcript-value="source_code"]').value,
                fields.querySelector('[data-transcript-value="source_title"]').value);
        });
        return item;
    }

    documentSelect.addEventListener('change', updateDocument);
    extract.addEventListener('click', async () => {
        request?.abort();
        const extraction = new AbortController();
        request = extraction;
        resetRows();
        extract.disabled = true;
        status.textContent = 'Reading the transcript…';
        try {
            const data = await post(review.dataset.extractUrl, { document_id: documentSelect.value }, extraction.signal);
            if (extraction.signal.aborted) return;
            rows.append(...data.rows.map((row, index) => candidate({ ...row, source_scale: data.scale }, index)));
            for (const key of ['study_from', 'study_to', 'prior_study_status', 'source_cgpa']) {
                if (data[key] && !form.elements[key].value) form.elements[key].value = data[key];
            }
            results.hidden = false;
            updateAdd();
            status.textContent = `${data.rows.length} transcript rows found. Bulk selection includes readable rows that are not already in the assessment. Review flagged rows individually.`
                + (data.skipped ? ` ${data.skipped} possible rows were skipped because their columns could not be read safely.` : '');
        } catch (error) {
            if (!extraction.signal.aborted) status.textContent = error.message;
        } finally {
            if (!extraction.signal.aborted) extract.disabled = false;
        }
    });
    rows.addEventListener('input', () => {
        confirm.checked = false;
        updateAdd();
    });
    selectAll.addEventListener('change', () => {
        for (const box of batchCheckboxes()) box.checked = selectAll.checked;
        confirm.checked = false;
        updateAdd();
    });
    confirm.addEventListener('change', updateAdd);
    add.addEventListener('click', () => {
        if (!confirm.checked) return;
        const values = selectedRows().map(row => Object.fromEntries([...row.querySelectorAll('[data-transcript-value]')]
            .map(input => [input.dataset.transcriptValue, input.value.trim()])));
        const codes = values.map(row => row.source_code.toUpperCase());
        const existing = new Set(mappingRows().flatMap(row =>
            [field(row, 'source_code'), ...row.querySelectorAll('[data-source-field="source_code"]')].map(input => input.value.trim().toUpperCase())));
        const emptyRow = container.children.length === 1 && [...container.firstElementChild.querySelectorAll('[data-field]')]
            .every(input => ['decision', 'credit_kind'].includes(input.dataset.field)
                || (input.dataset.field === 'exempted_credits' ? Number(input.value) === 0 : !input.value.trim()));
        if (!values.length) return;
        if (values.some(row => !row.source_code || !row.source_title || !row.source_grade || !(+row.source_credits > 0 && +row.source_credits <= 100))) {
            status.textContent = 'Fill in the code, title, original grade and credits for each selected row before adding it.';
            return;
        }
        if (new Set(codes).size !== codes.length || codes.some(code => existing.has(code))) {
            status.textContent = 'A selected module code appears more than once or is already in the assessment. Check the attempt and select it once.';
            return;
        }
        if (container.children.length + values.length - Number(emptyRow) > 100) {
            status.textContent = 'The assessment can contain up to 100 rows. Select fewer modules.';
            return;
        }
        if (emptyRow) container.firstElementChild.remove();
        const inserted = values.map(value => appendMapping(value));
        sync();
        for (const row of selectedRows()) row.remove();
        confirm.checked = false;
        results.hidden = !rows.children.length;
        updateAdd();
        status.textContent = `${inserted.length} modules added for review. Save the extracted rows as a draft or continue mapping them to RU modules.`;
        inserted[0].querySelector('summary').focus();
    });
    updateDocument();
})();
