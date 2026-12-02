document.querySelectorAll('[data-plan-insight]').forEach(panel => {
    const form = panel.querySelector('form');
    const button = form.querySelector('button');
    const status = panel.querySelector('[data-insight-status]');
    const result = panel.querySelector('[data-insight-result]');

    const element = (tag, text) => {
        const node = document.createElement(tag);
        node.textContent = text;
        return node;
    };

    const addList = (heading, entries) => {
        const list = document.createElement('ul');
        list.className = 'wf-checklist';
        list.append(...entries.map(entry => element('li', entry)));
        result.append(element('h3', heading), list);
    };

    form.addEventListener('submit', async event => {
        event.preventDefault();
        button.disabled = true;
        result.hidden = true;
        status.textContent = 'Preparing the review summary…';
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {Accept: 'application/json'},
                body: new FormData(form)
            });
            if (!response.ok) throw new Error('The summary is unavailable. Refresh the page and try again.');
            const data = await response.json();
            result.replaceChildren(element('h3', data.heading), element('p', data.summary));
            if (data.changes.length) {
                addList('Module changes', data.changes.map(row => `${row.label} · ${row.from} → ${row.to}. ${row.reason}`));
            } else if (data.baseline_version) {
                result.append(element('p', 'No module placement changes in this comparison.'));
            }
            if (data.settings.length) {
                addList('Other changes', data.settings.map(row => `${row.label} · ${row.from} → ${row.to}`));
            }
            if (data.routes.length) {
                addList('Route comparison', data.routes.map(route => `${route.label} · Finish ${route.finish} · Peak load ${route.peak} credits · ${route.terms} teaching terms`));
            }
            if (data.review.length) addList('Needs attention', data.review);
            const note = element('textarea', data.draft_note);
            note.value = data.draft_note;
            note.rows = 4;
            const label = element('label', 'Draft review note');
            label.append(note);
            result.append(label);
            result.hidden = false;
            status.textContent = data.model_used ? 'Verified facts, prioritised by the local model.' : 'Summary from verified portal data.';
        } catch (error) {
            status.textContent = error.message;
        } finally {
            button.disabled = false;
        }
    });
});
