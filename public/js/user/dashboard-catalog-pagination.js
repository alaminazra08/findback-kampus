(() => {
    const section = () => document.getElementById('barang-terbaru');
    let pending;
    // Replace only the catalog; leave the banner, navbar and activity untouched.
    async function load(url, push = true, scroll = true) {
        pending?.abort();
        const controller = new AbortController(); pending = controller;
        section()?.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, {signal: controller.signal, credentials: 'same-origin'});
            if (!response.ok || response.redirected) throw new Error('Navigation required');
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = doc.getElementById('barang-terbaru');
            if (!next) throw new Error('Catalog unavailable');
            if (controller.signal.aborted) return;
            section().replaceWith(next);
            if (push) history.pushState(null, '', url);
            const field = document.getElementById('hero-search');
            if (field) field.value = new URL(url, location.href).searchParams.get('search') || '';
            if (scroll) next.scrollIntoView({block:'start'});
        } catch (error) {
            if (error.name !== 'AbortError') location.assign(url);
        } finally { if (pending === controller) section()?.removeAttribute('aria-busy'); }
    }
    document.addEventListener('click', event => {
        const link = event.target.closest('#barang-terbaru .cu-section-title a, #barang-terbaru .fb-catalog-pagination a');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
        event.preventDefault(); load(link.href);
    });
    document.addEventListener('submit', event => {
        const form = event.target;
        if (!form.matches('.fb-catalog-filter, .cu-hero-search') || event.defaultPrevented) return;
        if (form.matches('.cu-hero-search') && !form.elements.search.value.trim()) return;
        event.preventDefault();
        const url = new URL(form.action); url.search = new URLSearchParams(new FormData(form)).toString();
        load(url.href, true, form.matches('.cu-hero-search'));
    });
    window.addEventListener('popstate', () => { if (section()) load(location.href, false); });
})();
