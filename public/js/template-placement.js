(() => {
    const grid = document.getElementById('template-grid');
    const toast = document.querySelector('[data-placement-toast]');
    if (!grid || !toast) return;
    const message = toast.querySelector('[data-placement-message]');
    const undo = toast.querySelector('[data-placement-undo]');
    const dismiss = toast.querySelector('[data-placement-dismiss]');
    let moduleId;
    let target;
    let undoToken;
    let busy = false;
    let dismissTimer;

    function hideToast() {
        clearTimeout(dismissTimer);
        toast.hidden = true;
    }

    function scheduleDismiss() {
        clearTimeout(dismissTimer);
        if (toast.hidden || busy || (undoToken && toast.matches(':hover, :focus-within'))) return;
        dismissTimer = setTimeout(hideToast, 7000);
    }

    function resetDrag() {
        target?.removeAttribute('data-template-drop');
        target = null;
        moduleId = null;
    }

    async function changePlacement(url, data) {
        if (busy) return;
        busy = true;
        clearTimeout(dismissTimer);
        undo.disabled = true;
        grid.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, {
                method: 'POST', body: data, headers: { Accept: 'application/json' }
            });
            const result = await response.json();
            if (!response.ok) {
                throw new Error(response.status < 500 ? result.message : 'The portal could not save this change.');
            }
            if (result.grid) {
                const position = { top: window.scrollY, left: window.scrollX, behavior: 'instant' };
                const scrollLeft = grid.querySelector('.wf-scroll')?.scrollLeft ?? 0;
                const returnToForm = grid.querySelector('[data-template-placement]')?.contains(document.activeElement);
                const replacement = new DOMParser().parseFromString(result.grid, 'text/html').getElementById(grid.id);
                grid.replaceChildren(...replacement.childNodes);
                grid.querySelector('.wf-scroll').scrollLeft = scrollLeft;
                if (returnToForm) grid.querySelector('[data-template-placement] select')?.focus({ preventScroll: true });
                window.scrollTo(position);
            }
            undoToken = result.undo;
            if (!undoToken && document.activeElement === undo) dismiss.focus({ preventScroll: true });
            undo.hidden = !undoToken;
            toast.hidden = false;
            message.textContent = result.message;
        } catch (error) {
            toast.hidden = false;
            message.textContent = error instanceof SyntaxError
                ? 'The portal did not return a placement confirmation. Refresh to check the current template.'
                : error.message;
        } finally {
            grid.removeAttribute('aria-busy');
            undo.disabled = false;
            busy = false;
            scheduleDismiss();
        }
    }

    grid.addEventListener('submit', event => {
        if (!event.target.matches('[data-template-placement]')) return;
        event.preventDefault();
        changePlacement(event.target.action, new FormData(event.target));
    });

    undo.addEventListener('click', () => {
        if (!undoToken) return;
        const data = new FormData();
        data.set('_token', grid.querySelector('[name="_token"]').value);
        data.set('undo', undoToken);
        changePlacement(toast.dataset.undoUrl, data);
    });
    dismiss.addEventListener('click', hideToast);
    toast.addEventListener('pointerenter', scheduleDismiss);
    toast.addEventListener('pointerleave', scheduleDismiss);
    toast.addEventListener('focusin', scheduleDismiss);
    toast.addEventListener('focusout', () => queueMicrotask(scheduleDismiss));

    grid.addEventListener('dragstart', event => {
        const item = event.target.closest('[data-template-module]');
        if (!item || !event.dataTransfer || busy) return;
        moduleId = item.dataset.templateModule;
        event.dataTransfer.setData('text/plain', moduleId);
        event.dataTransfer.effectAllowed = 'move';
    });
    grid.addEventListener('dragover', event => {
        const cell = event.target.closest('[data-template-semester]');
        if (!moduleId || !cell) return;
        event.preventDefault();
        if (event.dataTransfer) event.dataTransfer.dropEffect = 'move';
        if (target !== cell) {
            target?.removeAttribute('data-template-drop');
            target = cell;
        }
        target.setAttribute('data-template-drop', '');
    });
    grid.addEventListener('dragleave', event => {
        if (target && !target.contains(event.relatedTarget)) target.removeAttribute('data-template-drop');
    });
    grid.addEventListener('drop', event => {
        const cell = event.target.closest('[data-template-semester]');
        if (!moduleId || !cell) return;
        event.preventDefault();
        const form = grid.querySelector('[data-template-placement]');
        const data = new FormData(form);
        data.set('module_id', moduleId);
        data.set('semester', cell.dataset.templateSemester);
        resetDrag();
        changePlacement(form.action, data);
    });
    grid.addEventListener('dragend', resetDrag);
})();
