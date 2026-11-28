const groupSelect = document.querySelector('[data-intake-groups]');
if (groupSelect) {
    const programme = groupSelect.form.elements.program_code;
    const intake = groupSelect.form.elements.intake;
    const help = document.getElementById('intake-group-help');
    let request;
    const refresh = async () => {
        request?.abort();
        if (!programme.value || !intake.value) {
            help.textContent = 'Choose the programme and admission intake.';
            return;
        }
        request = new AbortController();
        const url = new URL(groupSelect.dataset.intakeGroups);
        url.search = new URLSearchParams({ programme: programme.value, cohort: intake.value });
        try {
            const response = await fetch(url, { signal: request.signal, headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Unable to load intake groups');
            const { automatic, choices } = await response.json();
            const previous = groupSelect.value;
            groupSelect.replaceChildren(new Option('Assign automatically', ''));
            for (const group of choices) groupSelect.add(new Option(group, group));
            groupSelect.value = automatic || (choices.includes(previous) ? previous : '');
            help.textContent = automatic ? `Intake ${automatic} will be assigned on save.` : 'Choose an intake group.';
        } catch (error) {
            if (error.name !== 'AbortError') help.textContent = 'Intake assignment will be checked on save.';
        }
    };
    programme.addEventListener('change', refresh);
    intake.addEventListener('change', refresh);
    refresh();
}
