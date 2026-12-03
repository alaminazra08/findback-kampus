(() => {
    window.fbItemSearchController?.abort();
    const controller = new AbortController();
    window.fbItemSearchController = controller;
    const { signal } = controller;

    const form = document.querySelector('#dashboard-search, #catalog-form');
    if (!form) return;
    const dashboard = form.id === 'dashboard-search';
    let pending;
    const error = document.createElement('p');
    error.setAttribute('role', 'status');
    error.className = 'fb-search-error';
    form.after(error);
    async function load(url, scroll = false, historyMode = 'push') {
        pending?.abort();
        const controller = new AbortController();
        pending = controller;
        const region = document.querySelector('[data-search-results]');
        region.setAttribute('aria-busy', 'true');
        error.textContent = '';
        try {
            const response = await fetch(url, {signal: controller.signal, headers: {'Accept': 'text/html'}});
            if (!response.ok || new URL(response.url).pathname !== location.pathname) throw new Error('Invalid response');
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = doc.querySelector('[data-search-results]');
            const nextForm = doc.getElementById(form.id);
            if (!next || !nextForm) throw new Error('Missing results');
            if (controller.signal.aborted) return;
            region.replaceWith(next);
            for (const field of form.elements) {
                if (!field.name) continue;
                const source = Array.from(nextForm.elements).find(x => x.name === field.name && (field.type !== 'radio' || x.value === field.value));
                if (!source) continue;
                if (field.type === 'radio') field.checked = source.checked;
                else field.value = source.value;
            }
            const count = form.querySelector('.fb-toolbar-count');
            if (count) count.textContent = nextForm.querySelector('.fb-toolbar-count').textContent;
            if (historyMode === 'push') history.pushState(null, '', url);
            if (historyMode === 'replace') history.replaceState(null, '', url);
            if (scroll) next.scrollIntoView({behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start'});
        } catch (e) {
            if (e.name !== 'AbortError') error.textContent = 'Pencarian gagal dimuat. Silakan coba lagi.';
        } finally {
            if (pending === controller) document.querySelector('[data-search-results]')?.removeAttribute('aria-busy');
        }
    }
    function pageSize() { return innerWidth <= 767 ? 8 : innerWidth <= 1023 ? 9 : 12; }
    form.addEventListener('submit', e => {
        e.preventDefault();
        const url = new URL(form.action);
        for (const [key, value] of new FormData(form)) if (String(value).trim()) url.searchParams.set(key, String(value).trim());
        if (!dashboard) url.searchParams.set('per_page', pageSize());
        load(url, dashboard);
    }, { signal });
    form.querySelectorAll('input[name="type"]').forEach(field => field.addEventListener('change', () => form.requestSubmit(), { signal }));
    document.addEventListener('click', e => {
        const link = e.target.closest('a[data-search-reset], [data-search-results] .fb-catalog-pagination a');
        if (!link || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button !== 0) return;
        const url = new URL(link.href);
        if (url.origin !== location.origin || url.pathname !== location.pathname) return;
        e.preventDefault();
        if (!dashboard) url.searchParams.set('per_page', pageSize());
        load(url, dashboard && !link.hasAttribute('data-search-reset'));
    }, { signal });
    window.addEventListener('popstate', () => load(new URL(location.href), false, 'none'), { signal });
    if (!dashboard) {
        const sync = () => {
            const previous = Number(form.elements.per_page.value);
            const desired = pageSize();
            if (previous === desired) return;
            const url = new URL(location.href);
            const page = Math.max(1, Number(url.searchParams.get('page')) || 1);
            url.searchParams.set('per_page', desired);
            url.searchParams.set('page', Math.floor((page - 1) * previous / desired) + 1);
            load(url, false, 'replace');
        };
        sync();
        matchMedia('(max-width: 767px)').addEventListener('change', sync, { signal });
        matchMedia('(max-width: 1023px)').addEventListener('change', sync, { signal });
    }
})();
