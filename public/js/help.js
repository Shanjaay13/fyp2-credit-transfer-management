(() => {
    const root = document.getElementById('user-guide');
    if (!root) return;
    const articles = [...root.querySelectorAll('[data-guide-article]')];
    const sections = [...root.querySelectorAll('[data-guide-section]')];
    const search = document.getElementById('guide-search');
    const status = document.getElementById('guide-search-status');
    const initialStatus = status.textContent;
    let beforeSearch = null;
    search.addEventListener('input', () => {
        const words = search.value.toLocaleLowerCase().trim().split(/\s+/).filter(Boolean);
        if (words.length && beforeSearch === null) beforeSearch = articles.map(article => article.open);
        let count = 0;
        articles.forEach((article, index) => {
            const matches = words.every(word => article.textContent.toLocaleLowerCase().includes(word));
            article.hidden = !matches;
            if (words.length && matches) article.open = true;
            if (!words.length && beforeSearch !== null) article.open = beforeSearch[index];
            if (matches) count++;
        });
        if (!words.length) beforeSearch = null;
        sections.forEach(section => {
            section.hidden = ![...section.querySelectorAll('[data-guide-article]')].some(article => !article.hidden);
            root.querySelector(`[data-guide-toc="${section.id}"]`).hidden = section.hidden;
        });
        document.getElementById('guide-no-results').hidden = count !== 0;
        status.textContent = words.length ? `${count} matching instruction${count === 1 ? '' : 's'}. Clear search to restore all topics.` : initialStatus;
    });
    document.getElementById('guide-expand').addEventListener('click', () => articles.filter(a => !a.hidden).forEach(a => a.open = true));
    document.getElementById('guide-collapse').addEventListener('click', () => articles.forEach(a => a.open = false));
    root.querySelectorAll('[data-guide-toc]').forEach(link => link.addEventListener('click', () => {
        const section = document.getElementById(link.dataset.guideToc);
        const first = section.querySelector('[data-guide-article]:not([hidden])');
        if (first) first.open = true;
    }));
    let printState = null;
    const preparePrint = () => {
        if (printState) return;
        printState = { articles: articles.map(a => ({ open: a.open, hidden: a.hidden })), sections: sections.map(s => s.hidden) };
        articles.forEach(a => { a.open = true; a.hidden = false; });
        sections.forEach(s => s.hidden = false);
    };
    const restorePrint = () => {
        if (!printState) return;
        articles.forEach((a, i) => Object.assign(a, printState.articles[i]));
        sections.forEach((s, i) => s.hidden = printState.sections[i]);
        printState = null;
    };
    window.addEventListener('beforeprint', preparePrint);
    window.addEventListener('afterprint', restorePrint);
    document.getElementById('guide-print').addEventListener('click', () => { preparePrint(); window.print(); });
})();
