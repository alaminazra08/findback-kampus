// All controls share one GET form; no modal or hidden filter state.
(() => {
    const form = document.getElementById('catalog-form');
    if (!form) return;
    form.querySelectorAll('input[name="type"]').forEach(field => {
        field.addEventListener('change', () => form.requestSubmit());
    });
})();

// Match server pagination to the same breakpoints as the card grid.
(() => {
    const field = document.querySelector('#catalog-form input[name="per_page"]');
    if (!field) return;
    const mobile = matchMedia('(max-width: 767px)');
    const tablet = matchMedia('(max-width: 1023px)');
    function sync() {
        const desired = mobile.matches ? 8 : tablet.matches ? 9 : 12;
        const previous = Number(field.value);
        if (desired === previous) return;
        const url = new URL(location.href);
        const page = Math.max(1, Number(url.searchParams.get('page')) || 1);
        url.searchParams.set('per_page', desired);
        url.searchParams.set('page', Math.floor((page - 1) * previous / desired) + 1);
        location.replace(url.href);
    }
    sync();
    mobile.addEventListener('change', sync);
    tablet.addEventListener('change', sync);
})();
