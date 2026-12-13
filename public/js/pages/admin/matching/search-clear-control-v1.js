(() => {
    'use strict';

    const initSearchClear = (root = document) => {
        root.querySelectorAll('[data-match-search-field]').forEach((field) => {
            if (field.dataset.clearControlReady === '1') return;

            const input = field.querySelector('input[name="q"]');
            const clearButton = field.querySelector('[data-match-search-clear]');
            if (!input || !clearButton) return;

            field.dataset.clearControlReady = '1';

            const syncVisibility = () => {
                clearButton.hidden = input.value.length === 0;
            };

            input.addEventListener('input', syncVisibility);
            input.addEventListener('search', syncVisibility);
            clearButton.addEventListener('click', () => {
                input.value = '';
                syncVisibility();
                input.focus({ preventScroll: true });
                input.dispatchEvent(new Event('input', { bubbles: true }));
            });

            syncVisibility();
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => initSearchClear(), { once: true });
    } else {
        initSearchClear();
    }
})();
