// Restore the catalog position when returning from a detail page.
(() => {
    const catalog = document.querySelector('[data-catalog]');
    if (!catalog) return;
    const key = 'fb-catalog-scroll:' + location.pathname + location.search;
    try {
        const saved = sessionStorage.getItem(key);
        if (saved !== null) {
            sessionStorage.removeItem(key);
            if (!location.hash) requestAnimationFrame(() => window.scrollTo(0, Number(saved) || 0));
        }
        catalog.addEventListener('click', event => {
            if (event.target.closest('.fbc-card, .fbc-dashboard-grid .cu-item a')) sessionStorage.setItem(key, String(window.scrollY));
        });
    } catch (_) { /* Storage may be disabled; normal navigation remains available. */ }
})();
