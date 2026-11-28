for (const form of document.querySelectorAll('[data-plan-preview]')) {
    const feedback = form.querySelector('[data-plan-feedback]');
    const terms = new Map([...form.querySelectorAll('[data-placement-term]')].map(column => [column.dataset.placementTerm, column]));
    let pending;
    let dragged;

    function updateTerm(column) {
        const modules = [...column.querySelectorAll('[data-placement-module]')];
        column.querySelector('[data-term-credits]').textContent = modules.reduce((sum, module) => sum + Number(module.dataset.credits), 0);
        column.querySelector('[data-placement-empty]').hidden = modules.length > 0;
    }

    function moveModule(select) {
        const module = select.closest('[data-placement-module]');
        const status = module.querySelector('[data-offering-status]');
        if (status) status.textContent = 'Offering status: ' + select.selectedOptions[0].dataset.status;
        const from = module.closest('[data-placement-term]');
        const to = terms.get(select.value);
        if (!to || from === to) return;
        const hadFocus = document.activeElement === select;
        to.querySelector('[data-placement-modules]').append(module);
        updateTerm(from);
        updateTerm(to);
        if (hadFocus) select.focus({ preventScroll: true });
    }

    async function checkPlacements() {
        pending?.abort();
        const check = new AbortController();
        pending = check;
        feedback.classList.remove('prerequisite-warning');
        feedback.textContent = 'Checking placements…';
        try {
            const response = await fetch(form.dataset.planPreview, {
                method: 'POST', body: new FormData(form),
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: check.signal
            });
            const data = await response.json();
            if (pending !== check) return;
            if (!response.ok) {
                feedback.classList.add('prerequisite-warning');
                feedback.textContent = data.message || 'These placements conflict with the programme rules.';
                return;
            }
            const summary = document.createElement('p');
            summary.textContent = data.finish
                ? 'Expected completion ' + data.finish + (data.provisional ? ' (provisional)' : '')
                : 'Expected completion is unresolved.';
            feedback.replaceChildren(summary);
            if (data.conditional.length) {
                const conditions = document.createElement('ul');
                for (const condition of data.conditional) {
                    const item = document.createElement('li');
                    item.textContent = 'Conditional · ' + condition;
                    conditions.append(item);
                }
                feedback.append(conditions);
            }
        } catch (error) {
            if (error.name === 'AbortError' || pending !== check) return;
            feedback.textContent = 'The placement check is unavailable. Saving will validate the complete draft.';
        }
    }

    function clearDrag() {
        dragged?.removeAttribute('data-dragging');
        dragged = null;
        for (const term of terms.values()) {
            term.removeAttribute('data-drop-allowed');
            term.removeAttribute('data-drop-target');
        }
    }

    form.dataset.dragReady = '';
    form.addEventListener('dragstart', event => {
        const handle = event.target.closest('[data-placement-handle]');
        if (!handle || !event.dataTransfer) return;
        dragged = handle.closest('[data-placement-module]');
        const select = dragged.querySelector('[data-module-term]');
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', select.name);
        dragged.setAttribute('data-dragging', '');
        for (const option of select.options) {
            if (option.value !== select.value) terms.get(option.value)?.setAttribute('data-drop-allowed', '');
        }
    });
    form.addEventListener('dragend', clearDrag);

    for (const term of terms.values()) {
        term.addEventListener('dragover', event => {
            if (!dragged || !term.hasAttribute('data-drop-allowed')) return;
            event.preventDefault();
            if (event.dataTransfer) event.dataTransfer.dropEffect = 'move';
            term.setAttribute('data-drop-target', '');
        });
        term.addEventListener('dragleave', event => {
            if (!term.contains(event.relatedTarget)) term.removeAttribute('data-drop-target');
        });
        term.addEventListener('drop', event => {
            if (!dragged || !term.hasAttribute('data-drop-allowed')) return;
            event.preventDefault();
            const select = dragged.querySelector('[data-module-term]');
            select.value = term.dataset.placementTerm;
            clearDrag();
            select.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }

    form.addEventListener('change', event => {
        if (event.target.matches('[data-module-term]')) moveModule(event.target);
        checkPlacements();
    });
}
