(function () {
    'use strict';
    const root = document.querySelector('.nasr-docs-viewer');
    if (!root) return;
    const box = root.querySelector('.nasr-docs-pages');
    const status = root.querySelector('.nasr-docs-status');
    const isMobile = matchMedia('(max-width:760px), (pointer:coarse)').matches;
    const local = value => new URL(value, location.href).href;
    let failed = false, step = 'viewer', pdf, zoom = 1, width = 0, pages = [], observer, currentPage = 1, rotation = 0;
    let fileUrl = '';
    let searchResults = [], searchIndex = -1, searchTimer;
    const pageInput = root.querySelector('[data-page-input]'), pageTotal = root.querySelector('[data-page-total]');
    const zoomLabel = root.querySelector('[data-zoom-label]'), progress = root.querySelector('.nasr-docs-progress span');
    const thumbs = root.querySelector('[data-thumbnails]');

    function updatePage(page) {
        currentPage = Math.max(1, Math.min(pages.length, page));
        if (pageInput) pageInput.value = currentPage;
        if (progress) progress.style.width = (pages.length ? currentPage / pages.length * 100 : 0) + '%';
    }
    function goTo(index) {
        const top = pages[index].el.getBoundingClientRect().top - box.getBoundingClientRect().top + box.scrollTop - 16;
        box.scrollTo({ top, behavior: 'smooth' });
    }
    const inner = document.createElement('div');
    inner.className = 'nasr-docs-canvas-list';
    box.appendChild(inner);
    // Remember which spot of which page is at a screen position, so zooming keeps it there.
    function anchorAt(x, y) {
        const item = pages.find(p => p.el.getBoundingClientRect().bottom >= y) || pages[pages.length - 1];
        const r = item.el.getBoundingClientRect();
        return { item, u: (x - r.left) / r.width, v: (y - r.top) / r.height };
    }
    async function setZoom(value, anchor, x, y) {
        zoom = Math.max(.5, Math.min(5, value));
        zoomLabel.textContent = Math.round(zoom * 100) + '٪';
        await layout();
        inner.style.transform = '';
        const r = anchor.item.el.getBoundingClientRect();
        box.scrollLeft += r.left + anchor.u * r.width - x;
        box.scrollTop += r.top + anchor.v * r.height - y;
    }
    function enablePinch() {
        let pinch = null;
        const measure = t => ({
            x: (t[0].clientX + t[1].clientX) / 2,
            y: (t[0].clientY + t[1].clientY) / 2,
            d: Math.hypot(t[0].clientX - t[1].clientX, t[0].clientY - t[1].clientY)
        });
        box.addEventListener('touchstart', e => {
            if (e.touches.length !== 2) return;
            e.preventDefault();
            const start = measure(e.touches), r = inner.getBoundingClientRect();
            inner.style.transformOrigin = (start.x - r.left) + 'px ' + (start.y - r.top) + 'px';
            pinch = { start, last: start, scale: 1, anchor: anchorAt(start.x, start.y) };
        }, { passive: false });
        box.addEventListener('touchmove', e => {
            if (!pinch || e.touches.length < 2) return;
            e.preventDefault();
            const now = measure(e.touches);
            // A cheap preview while the fingers move; pages are redrawn sharply afterwards.
            pinch.scale = Math.max(.5, Math.min(5, zoom * now.d / Math.max(1, pinch.start.d))) / zoom;
            pinch.last = now;
            inner.style.transform = 'translate(' + (now.x - pinch.start.x) + 'px,' + (now.y - pinch.start.y) + 'px) scale(' + pinch.scale + ')';
        }, { passive: false });
        const finish = e => {
            if (!pinch || e.touches.length >= 2) return;
            const done = pinch;
            pinch = null;
            setZoom(zoom * done.scale, done.anchor, done.last.x, done.last.y).catch(fail);
        };
        box.addEventListener('touchend', finish);
        box.addEventListener('touchcancel', finish);
        // iOS would otherwise zoom the whole page.
        box.addEventListener('gesturestart', e => e.preventDefault());
    }
    function fail(error) {
        console.error(error);
        if (failed) return;
        failed = true;
        if (observer) observer.disconnect();
        status.textContent = 'نمایش سند ممکن نشد. ';
        const link = document.createElement('a'); link.href = local(root.dataset.src); link.textContent = 'فایل PDF را باز کنید'; status.append(link);
        if (!isMobile && navigator.pdfViewerEnabled) { const frame = document.createElement('iframe'); frame.src = link.href; frame.title = 'PDF'; frame.style.cssText = 'display:block;width:100%;height:80vh;border:0'; box.replaceChildren(frame); }
        else box.replaceChildren();
    }
    function release(item) {
        item.version++; if (item.task) item.task.cancel(); item.task = null; item.drawn = false; item.el.textContent = '';
    }
    async function draw(item) {
        if (item.drawn) return;
        item.drawn = true; const version = ++item.version;
        try {
            const page = await pdf.getPage(item.number); if (version !== item.version) return;
            const base = page.getViewport({ scale: 1, rotation: (page.rotate + rotation) % 360 });
            const scale = width * zoom / base.width, viewport = page.getViewport({ scale, rotation: (page.rotate + rotation) % 360 });
            const ratio = Math.min(devicePixelRatio || 1, isMobile ? 1.5 : 2, Math.sqrt((isMobile ? 6000000 : 8000000) / (viewport.width * viewport.height)));
            const canvas = document.createElement('canvas'); canvas.width = Math.floor(viewport.width * ratio); canvas.height = Math.floor(viewport.height * ratio);
            item.el.style.height = viewport.height + 'px';
            item.task = page.render({ canvasContext: canvas.getContext('2d'), viewport, transform: [ratio, 0, 0, ratio, 0, 0] });
            await item.task.promise; if (version === item.version) item.el.replaceChildren(canvas);
        } catch (error) { if (error.name !== 'RenderingCancelledException') fail(error); }
    }
    async function layout() {
        if (!pdf) return;
        const first = await pdf.getPage(1), base = first.getViewport({ scale: 1, rotation: (first.rotate + rotation) % 360 });
        width = Math.max(180, Math.min(box.clientWidth - 28, 1000));
        if (observer) observer.disconnect();
        observer = new IntersectionObserver(entries => entries.forEach(entry => {
            const item = pages[entry.target.dataset.index];
            if (entry.isIntersecting) draw(item); else release(item);
        }), { root: box, rootMargin: isMobile ? '250px 0px' : '600px 0px' });
        pages.forEach(item => { item.version++; if (item.task) item.task.cancel(); item.task = null; item.drawn = false; item.el.style.width = width * zoom + 'px'; item.el.style.height = width * zoom * base.height / base.width + 'px'; observer.observe(item.el); });
        if (!thumbs.hidden) renderThumbs();
    }
    async function loadPdfJs() { return import(local(root.dataset.lib)); }
    async function renderThumbs() {
        if (!thumbs || thumbs.hidden || !pdf) return;
        thumbs.replaceChildren();
        for (let i = 1; i <= pdf.numPages; i++) {
            const button = document.createElement('button'); button.type = 'button'; button.className = 'nasr-docs-thumb'; button.setAttribute('aria-label', 'رفتن به صفحه ' + i);
            const canvas = document.createElement('canvas'), label = document.createElement('span'); label.textContent = i.toLocaleString('fa-IR'); button.append(canvas, label);
            button.addEventListener('click', () => { updatePage(i); goTo(i - 1); if (isMobile) thumbs.hidden = true; });
            thumbs.appendChild(button);
            try { const p = await pdf.getPage(i), v = p.getViewport({ scale: 0.16, rotation: (p.rotate + rotation) % 360 }); canvas.width = Math.ceil(v.width); canvas.height = Math.ceil(v.height); await p.render({ canvasContext: canvas.getContext('2d'), viewport: v }).promise; } catch (e) { console.warn('Thumbnail failed', i, e); }
        }
    }
    async function search() {
        const input = root.querySelector('[data-search-input]'), count = root.querySelector('[data-search-count]');
        const query = input.value.trim().toLocaleLowerCase(); searchResults = []; searchIndex = -1;
        if (!query) { count.textContent = ''; return; }
        count.textContent = 'در حال جستجو…';
        for (let i = 1; i <= pdf.numPages; i++) {
            const content = await (await pdf.getPage(i)).getTextContent();
            const text = content.items.map(x => x.str || '').join(' ');
            if (text.toLocaleLowerCase().includes(query)) searchResults.push({ page: i, text: text.slice(Math.max(0, text.toLocaleLowerCase().indexOf(query) - 45), text.toLocaleLowerCase().indexOf(query) + query.length + 85) });
        }
        count.textContent = searchResults.length ? searchResults.length.toLocaleString('fa-IR') + ' صفحه یافت شد' : 'موردی پیدا نشد';
        if (searchResults.length) goSearch(0);
    }
    function goSearch(step) {
        if (!searchResults.length) return;
        searchIndex = (searchIndex + step + searchResults.length) % searchResults.length;
        const hit = searchResults[searchIndex]; updatePage(hit.page); goTo(hit.page - 1);
        root.querySelector('[data-search-count]').textContent = (searchIndex + 1).toLocaleString('fa-IR') + ' از ' + searchResults.length.toLocaleString('fa-IR') + ' صفحه';
    }
    async function start() {
        const lib = await loadPdfJs(); lib.GlobalWorkerOptions.workerSrc = local(root.dataset.worker); step = 'file';
        status.textContent = 'در حال دریافت فایل…';
        const response = await fetch(local(root.dataset.src) + '?nasr_data=1', { credentials: 'same-origin' });
        if (!response.ok) throw Object.assign(new Error('Could not load PDF'), { status: response.status });
        const b64 = (await response.text()).trim(), pad = b64.endsWith('==') ? 2 : (b64.endsWith('=') ? 1 : 0);
        const bytes = new Uint8Array(Math.floor(b64.length * 3 / 4) - pad); let offset = 0;
        for (let i = 0; i < b64.length; i += 32768) { const binary = atob(b64.slice(i, i + 32768)); bytes.set(Uint8Array.from(binary, c => c.charCodeAt(0)), offset); offset += binary.length; }
        status.textContent = 'در حال آماده‌سازی…';
        // Copy for printing: PDF.js takes ownership of the original bytes.
        fileUrl = URL.createObjectURL(new Blob([bytes], { type: 'application/pdf' }));
        pdf = await lib.getDocument({ data: bytes, standardFontDataUrl: local(root.dataset.fonts), isEvalSupported: false }).promise; step = 'pages';
        for (let i = 0; i < pdf.numPages; i++) { const el = document.createElement('div'); el.className = 'nasr-docs-sheet'; el.dataset.index = i; inner.appendChild(el); pages.push({ el, number: i + 1, version: 0, drawn: false, task: null }); }
        status.textContent = ''; pageTotal.textContent = pdf.numPages.toLocaleString('fa-IR'); pageInput.max = pdf.numPages;
        await layout();
        box.addEventListener('scroll', () => {
            const line = box.getBoundingClientRect().top + box.clientHeight / 3;
            const found = pages.filter(item => item.el.getBoundingClientRect().top <= line).pop();
            if (found && found.number !== currentPage) updatePage(found.number);
        }, { passive: true });
        let resizeTimer; let lastWidth = box.clientWidth;
        // Phone address bars resize the window while scrolling; only a width change matters.
        addEventListener('resize', () => { clearTimeout(resizeTimer); resizeTimer = setTimeout(() => { if (box.clientWidth !== lastWidth) { lastWidth = box.clientWidth; layout().catch(fail); } }, 180); });
        enablePinch();
        root.querySelectorAll('[data-zoom]').forEach(b => b.addEventListener('click', () => { const r = box.getBoundingClientRect(), x = r.left + r.width / 2, y = r.top + r.height / 2; setZoom(zoom + .25 * Number(b.dataset.zoom), anchorAt(x, y), x, y).catch(fail); }));
        root.querySelectorAll('[data-page]').forEach(b => b.addEventListener('click', () => { const n = Math.max(1, Math.min(pages.length, currentPage + Number(b.dataset.page))); updatePage(n); goTo(n - 1); }));
        pageInput.addEventListener('change', () => { const n = Math.max(1, Math.min(pages.length, Number(pageInput.value) || 1)); updatePage(n); goTo(n - 1); });
        root.querySelector('[data-fit]').addEventListener('click', () => { zoom = 1; zoomLabel.textContent = 'عرض صفحه'; layout().catch(fail); });
        root.querySelector('[data-fullscreen]').addEventListener('click', () => document.fullscreenElement ? document.exitFullscreen() : root.requestFullscreen && root.requestFullscreen());
        root.querySelector('[data-rotate]').addEventListener('click', () => { rotation = (rotation + 90) % 360; layout().catch(fail); });
        root.querySelector('[data-dark]').addEventListener('click', e => { root.classList.toggle('nasr-dark'); e.currentTarget.setAttribute('aria-pressed', root.classList.contains('nasr-dark')); });
        root.querySelector('[data-print]').addEventListener('click', () => { const w = window.open(fileUrl, '_blank'); if (!w) { status.textContent = 'برای چاپ، پنجره بازشو را در مرورگر مجاز کنید.'; return; } w.addEventListener('load', () => { try { w.print(); } catch (_) {} }); });
        root.querySelector('[data-thumbs]').addEventListener('click', () => { thumbs.hidden = !thumbs.hidden; if (!thumbs.hidden) renderThumbs(); });
        const searchBox = root.querySelector('.nasr-docs-search');
        root.querySelector('[data-search-toggle]').addEventListener('click', () => { searchBox.hidden = !searchBox.hidden; if (!searchBox.hidden) root.querySelector('[data-search-input]').focus(); });
        root.querySelector('[data-search-input]').addEventListener('input', () => { clearTimeout(searchTimer); searchTimer = setTimeout(() => search().catch(fail), 400); });
        root.querySelector('[data-search-prev]').addEventListener('click', () => goSearch(-1)); root.querySelector('[data-search-next]').addEventListener('click', () => goSearch(1));
    }
    start().catch(fail);
})();
