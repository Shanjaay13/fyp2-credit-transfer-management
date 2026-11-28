(() => {
    const viewport = document.querySelector('.worksheet-scroll');
    const page = viewport.querySelector('.worksheet-page');
    const paper = page.querySelector('.worksheet-paper');
    const controls = document.querySelector('.worksheet-zoom');
    const percentage = controls.querySelector('output');
    let scale = 1;
    let fitToWindow = false;
    let pinchStart = 1;

    function render(nextScale, x = viewport.clientWidth / 2, y = viewport.clientHeight / 2) {
        const width = Math.max(paper.offsetWidth, paper.scrollWidth);
        const height = Math.max(paper.offsetHeight, paper.scrollHeight);
        const bounds = viewport.getBoundingClientRect();
        const previous = page.getBoundingClientRect();
        const anchorX = (bounds.left + x - previous.left) / scale;
        const anchorY = (bounds.top + y - previous.top) / scale;

        scale = fitToWindow ? Math.min(1, viewport.clientWidth / width, viewport.clientHeight / height)
            : Math.min(3, Math.max(0.1, nextScale));
        page.style.width = Math.floor(width * scale) + 'px';
        page.style.height = Math.floor(height * scale) + 'px';
        page.style.setProperty('--worksheet-scale', scale);
        percentage.value = Math.round(scale * 100) + '%';

        if (fitToWindow) {
            viewport.scrollTo(0, 0);
        } else {
            const current = page.getBoundingClientRect();
            viewport.scrollBy(current.left - bounds.left + anchorX * scale - x,
                current.top - bounds.top + anchorY * scale - y);
        }
    }

    viewport.classList.add('is-scaled');
    controls.hidden = false;
    render(1, 0, 0);
    const observer = new ResizeObserver(() => render(scale, 0, 0));
    observer.observe(viewport);
    observer.observe(paper);

    controls.addEventListener('click', event => {
        const action = event.target.closest('[data-zoom]')?.dataset.zoom;
        if (!action) return;
        fitToWindow = action === 'fit';
        const next = action === 'in' ? scale * 1.25 : action === 'out' ? scale / 1.25 : 1;
        render(next);
    });

    function pinch(event, nextScale) {
        event.preventDefault();
        fitToWindow = false;
        const bounds = viewport.getBoundingClientRect();
        render(nextScale, event.clientX - bounds.left, event.clientY - bounds.top);
    }

    // Chromium and Firefox expose trackpad pinch as a control-modified wheel event.
    viewport.addEventListener('wheel', event => {
        if (event.ctrlKey) pinch(event, scale * Math.exp(-event.deltaY * 0.01));
    }, { passive: false });
    // Safari exposes the native gesture scale.
    viewport.addEventListener('gesturestart', event => {
        event.preventDefault();
        pinchStart = scale;
    }, { passive: false });
    viewport.addEventListener('gesturechange', event => pinch(event, pinchStart * event.scale), { passive: false });
})();
