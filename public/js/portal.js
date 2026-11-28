/* Local SVG renderer: cuboids are projected from x/y/z coordinates. No CDN required. */
window.readPortalResponse = async response => {
    const data = await response.json();
    if (!response.ok || data.success === false) {
        throw new Error(data.message || Object.values(data.errors || {}).flat().join(' ') || 'The request could not be completed. Please try again.');
    }
    return data;
};
(() => {
    const ns = 'http://www.w3.org/2000/svg';
    const svgNode = (tag, attrs = {}, text) => {
        const node = document.createElementNS(ns, tag);
        Object.entries(attrs).forEach(([key, value]) => node.setAttribute(key, value));
        if (text !== undefined) node.textContent = text;
        return node;
    };
    document.querySelectorAll('[data-academic-chart]').forEach(panel => {
        const payload = document.getElementById(panel.dataset.academicChart);
        if (!payload) return;
        const data = JSON.parse(payload.textContent);
        const stage = panel.querySelector('.chart-stage');
        const readout = panel.querySelector('.chart-readout');
        const angle = panel.querySelector('[data-chart-angle]');
        const series = panel.querySelector('[data-chart-series]');
        const mode = panel.querySelector('[data-chart-mode]');
        const render = () => {
            const key = series?.value || data.series[0].key;
            const selected = data.series.find(item => item.key === key) || data.series[0];
            const rows = data.rows;
            const svg = svgNode('svg', { viewBox: '0 0 640 300', role: 'group', 'aria-label': data.title });
            svg.append(svgNode('title', {}, data.title));
            if (!rows.length) {
                svg.append(svgNode('text', { x: 320, y: 145, 'text-anchor': 'middle', fill: '#66758a', 'font-size': 14 }, 'No academic records yet'));
            } else {
                const theta = Number(angle?.value || 30) * Math.PI / 180;
                const depth = mode?.value === '3d' ? 24 : 0;
                const dx = depth * Math.cos(theta), dy = depth * Math.sin(theta);
                const top = 35, base = 238, left = 48, width = 540;
                const maximum = data.max || Math.max(1, ...rows.map(row => Number(row[key]) || 0));
                for (let i = 0; i <= 4; i++) {
                    const y = base - (base - top) * i / 4;
                    svg.append(svgNode('line', { x1: left, y1: y, x2: 605, y2: y, stroke: '#e7ecf2', 'stroke-dasharray': '4 4' }));
                    svg.append(svgNode('text', { x: 35, y: y + 4, 'text-anchor': 'end', 'font-size': 11, fill: '#66758a' }, (maximum * i / 4).toFixed(data.max ? 1 : 0)));
                }
                const step = width / rows.length;
                rows.forEach((row, index) => {
                    const value = Number(row[key]) || 0;
                    const x = left + index * step + 8;
                    const w = Math.max(4, Math.min(52, step - 24));
                    const y = base - Math.min(value / maximum, 1) * (base - top);
                    const color = row.color || selected.color || '#3e6fb2';
                    const label = `${row.label}: ${selected.label} ${value.toFixed(data.max ? 2 : 0)}${data.unit || ''}`;
                    const group = svgNode('g', { tabindex: 0, class: 'chart-bar', role: 'button', 'aria-label': label });
                    group.append(svgNode('title', {}, label));
                    const face = points => svgNode('polygon', { points, fill: color });
                    group.append(face(`${x},${base} ${x+w},${base} ${x+w},${y} ${x},${y}`));
                    const side = face(`${x+w},${base} ${x+w+dx},${base-dy} ${x+w+dx},${y-dy} ${x+w},${y}`);
                    side.setAttribute('filter', 'brightness(.8)');
                    side.setAttribute('style', 'filter:brightness(.8)');
                    group.append(side);
                    const lid = face(`${x},${y} ${x+dx},${y-dy} ${x+w+dx},${y-dy} ${x+w},${y}`);
                    lid.setAttribute('style', 'filter:brightness(1.18)');
                    group.append(lid);
                    const select = () => { readout.textContent = label; };
                    group.addEventListener('pointerenter', select);
                    group.addEventListener('focus', select);
                    group.addEventListener('click', select);
                    group.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); select(); } });
                    svg.append(group);
                    svg.append(svgNode('text', { x: x+w/2, y: Math.max(15,y-dy-8), 'text-anchor': 'middle', 'font-size': 11, fill: '#26364a', 'font-weight': 700 }, value.toFixed(data.max ? 2 : 0)));
                    // Numbered labels keep long university semester names from colliding.
                    svg.append(svgNode('text', { x: x+w/2, y: 263, 'text-anchor': 'middle', 'font-size': 11, fill: '#66758a' }, data.max ? String(index+1) : row.shortLabel || String(index+1)));
                });
                svg.append(svgNode('text', { x: 320, y: 291, 'text-anchor': 'middle', 'font-size': 11, fill: '#66758a' }, data.max ? 'Semester order · focus or select a bar for the full label' : 'Select a bar for the credit total'));
            }
            stage.replaceChildren(svg);
        };
        mode?.addEventListener('change', () => { if (angle) { angle.disabled=mode.value!=='3d'; angle.closest('label').hidden=mode.value!=='3d'; } render(); });
        if (angle && mode) { angle.disabled=mode.value!=='3d'; angle.closest('label').hidden=mode.value!=='3d'; }
        angle?.addEventListener('input', render);
        series?.addEventListener('change', render);
        render();
    });
    document.querySelectorAll('[data-registration-type]').forEach(select => {
        const form = select.closest('form');
        const update = () => {
            const file = form.querySelector('[name=credit_transfer_file]');
            if (file) file.required = select.value.toLowerCase().includes('credit transfer');
        };
        select.addEventListener('change', update);
        update();
    });
    // Keep legacy tables scrollable inside their card instead of widening the page.
    document.querySelectorAll('.main-canvas table').forEach(table => {
        if (table.closest('.ds-table-wrap,.table-responsive,.table-container,.table-wrapper,.table-scroll,.admin-table-wrap,.pd-table-wrap')) return;
        const wrap = document.createElement('div');
        wrap.className = 'table-responsive';
        wrap.tabIndex = 0;
        wrap.setAttribute('role', 'region');
        wrap.setAttribute('aria-label', 'Scrollable data table');
        table.before(wrap);
        wrap.append(table);
    });
})();
