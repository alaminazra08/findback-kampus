/* FindBack Admin Search System V5
 * Shared search controls, delegated clear behavior and AJAX filtering.
 * Preserves existing routes, field names, filter values and pagination.
 */
(() => {
    'use strict';

    const body = document.body;
    if (!body || !body.classList.contains('fb-admin-body')) return;

    const configs = [
        { form: '.fb-v-filters', target: '.fb-v-panel' },
        { form: '.fb-users-filters', target: '.fb-users-results' },
        { form: '.fb-claim-filters', target: '.fb-claim-panel' },
        { form: '.match-filters', target: '.match-panel' },
        { form: '.fb-items-filter', target: '.fb-items-panel' },
        { form: '.fb-lost-filters', target: '.fb-recent-reports' },
        // Notification center: update only the result/pagination fragment so
        // the summary cards, category tabs and search controls remain mounted.
        { form: '.fb-notif-search-form', target: '#fb-notif-live-list' },
    ];

    const configForForm = (form) => configs.find((item) => form.matches(item.form));
    const shellSelector = [
        '.fb-v30-search', '.fb-users-search', '.fb-items-search',
        '.fb-notif-search', '.match-search-field', '.fb-admin-search-control',
    ].join(', ');

    const searchIcon = `<svg class="fb-admin-search-icon" viewBox="0 0 24 24" fill="none"
        stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
        stroke-linejoin="round" aria-hidden="true" focusable="false">
        <circle cx="11" cy="11" r="7"></circle><path d="m16 16 5 5"></path></svg>`;
    const clearIcon = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
        stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false">
        <path d="m6 6 12 12M18 6 6 18"></path></svg>`;

    function getSearchInputs(root = document) {
        const inputs = [];
        if (root instanceof Element && root.matches('input[type="search"]')) inputs.push(root);
        if (root.querySelectorAll) inputs.push(...root.querySelectorAll('input[type="search"]'));
        return inputs;
    }

    function shellFor(input) {
        let shell = input.closest(shellSelector);
        if (!shell) {
            shell = document.createElement('label');
            shell.className = 'fb-admin-search-control';
            input.parentNode.insertBefore(shell, input);
            shell.appendChild(input);
        }
        shell.classList.add('fb-admin-search-control');
        return shell;
    }

    function syncClear(input) {
        if (!input) return;
        const shell = input.closest(shellSelector);
        const clear = shell?.querySelector(
            ':scope > .fb-admin-search-clear, :scope > .fb-items-search-clear, :scope > .match-search-clear'
        ) || shell?.querySelector('.fb-admin-search-clear, .fb-items-search-clear, .match-search-clear');
        if (clear) clear.hidden = input.value.length === 0;
    }

    function enhanceInput(input) {
        input.setAttribute('autocomplete', 'off');
        input.setAttribute('autocorrect', 'off');
        input.setAttribute('autocapitalize', 'off');
        input.setAttribute('spellcheck', 'false');
        input.setAttribute('data-lpignore', 'true');
        input.closest('form')?.setAttribute('autocomplete', 'off');

        const shell = shellFor(input);
        const hasLeadingIcon = shell.querySelector(
            ':scope > svg, :scope > .fb-admin-search-icon, :scope > .fb-items-search-icon'
        );
        if (!hasLeadingIcon) shell.insertAdjacentHTML('afterbegin', searchIcon);

        let clear = shell.querySelector(
            ':scope > .fb-admin-search-clear, :scope > .fb-items-search-clear, :scope > .match-search-clear'
        );
        if (!clear) {
            clear = document.createElement('button');
            clear.type = 'button';
            clear.className = 'fb-admin-search-clear';
            clear.innerHTML = clearIcon;
            shell.appendChild(clear);
        }
        clear.type = 'button';
        clear.setAttribute('aria-label', 'Hapus kata pencarian');
        clear.setAttribute('title', 'Hapus kata pencarian');
        clear.hidden = input.value.length === 0;
    }

    function enhanceSearchControls(root = document) {
        getSearchInputs(root).forEach(enhanceInput);
    }

    enhanceSearchControls();

    // AJAX can replace whole panels. Re-enhance inserted inputs, including a
    // replacement node itself, so the clear button never depends on refresh.
    const observer = new MutationObserver((records) => {
        for (const record of records) {
            record.addedNodes.forEach((node) => {
                if (node.nodeType === Node.ELEMENT_NODE) enhanceSearchControls(node);
            });
        }
    });
    observer.observe(body, { childList: true, subtree: true });

    let timer, active;
    function cancelSearch() {
        clearTimeout(timer);
        timer = undefined;
        if (active) {
            active.controller.abort();
            active.target.removeAttribute('aria-busy');
            active = undefined;
        }
    }
    document.addEventListener('fb:admin-navigation-start', cancelSearch);
    document.addEventListener('fb:admin-before-swap', cancelSearch);
    window.addEventListener('pagehide', cancelSearch);

    function rememberFocus(form) {
        const active = document.activeElement;
        if (!active || !form.contains(active)) return null;
        return {
            name: active.getAttribute('name'),
            id: active.id,
            start: typeof active.selectionStart === 'number' ? active.selectionStart : null,
            end: typeof active.selectionEnd === 'number' ? active.selectionEnd : null,
        };
    }

    function restoreFocus(target, state) {
        if (!state) return;
        let field = state.id ? target.querySelector(`#${CSS.escape(state.id)}`) : null;
        if (!field && state.name) {
            field = [...target.querySelectorAll('[name]')].find((node) => node.getAttribute('name') === state.name);
        }
        if (!field) return;
        field.focus({ preventScroll: true });
        if (state.start !== null && typeof field.setSelectionRange === 'function') {
            try { field.setSelectionRange(state.start, state.end); } catch (_) { /* unsupported input type */ }
        }
    }

    async function updateResults(form, options = {}) {
        const config = configForForm(form);
        if (!form.isConnected || !config || form.method.toUpperCase() !== 'GET') return false;

        const target = document.querySelector(config.target);
        if (!target) return false;

        const url = new URL(form.action || window.location.href, window.location.href);
        const data = new FormData(form);
        url.searchParams.delete('page');
        for (const [key, value] of data.entries()) {
            if (typeof value === 'string' && value.trim() !== '') url.searchParams.set(key, value);
            else url.searchParams.delete(key);
        }
        const focusState = rememberFocus(form);
        cancelSearch();
        const controller = new AbortController();
        const request = { controller, target };
        active = request;
        const startingUrl = location.href;
        target.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(url.toString(), {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                signal: controller.signal,
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const parsed = new DOMParser().parseFromString(await response.text(), 'text/html');
            const replacement = parsed.querySelector(config.target);
            if (active !== request || controller.signal.aborted || !form.isConnected || location.href !== startingUrl) return false;
            const current = document.querySelector(config.target);
            if (!replacement || !current) throw new Error('Search result container not found');

            current.replaceWith(replacement);

            // The users panel header, result badge and filter row stay mounted.
            // Only the result list is swapped, preventing the card from jumping.
            if (form.matches('.fb-users-filters')) {
                const nextCount = parsed.querySelector('.fb-users-count');
                const currentCount = document.querySelector('.fb-users-count');
                if (nextCount && currentCount) currentCount.textContent = nextCount.textContent;
            }

            enhanceSearchControls(replacement);
            replacement.classList.remove('fb-search-loading');
            replacement.removeAttribute('aria-busy');

            const historyUrl = url.pathname + url.search;
            if (options.pushHistory) window.history.pushState({ ...window.history.state, fbAdminSearch: true }, '', historyUrl);
            else window.history.replaceState({ ...window.history.state, fbAdminSearch: true }, '', historyUrl);

            document.dispatchEvent(new Event('fb:admin-search-committed'));
            restoreFocus(document.querySelector(config.form) || replacement, focusState);
            return true;
        } catch (error) {
            if (error.name === 'AbortError' || active !== request || !form.isConnected || location.href !== startingUrl) return false;
            if (!options.silentFallback) location.assign(url.href);
            return false;
        } finally {
            if (active === request) {
                target.removeAttribute('aria-busy');
                active = undefined;
            }
        }
    }

    function schedule(form, delay) {
        cancelSearch();
        // A slightly shorter debounce makes notification search feel live
        // without firing a request for every keystroke.
        const wait = Number.isFinite(delay) ? delay : (form.matches('.fb-notif-search-form') ? 320 : 420);
        timer = setTimeout(() => {
            timer = undefined;
            if (form.isConnected) updateResults(form);
        }, wait);
    }

    document.addEventListener('input', (event) => {
        const input = event.target.closest?.('input[type="search"]');
        if (!input) return;
        // Rebuild if a page-specific script or AJAX fragment removed the control.
        enhanceInput(input);
        syncClear(input);
        const form = input.closest('form');
        if (form && configForForm(form)) schedule(form);
    });

    // Covers the native clear action in browsers that emit `search` separately.
    document.addEventListener('search', (event) => {
        const input = event.target.closest?.('input[type="search"]');
        if (input) syncClear(input);
    });

    document.addEventListener('change', (event) => {
        const control = event.target.closest?.('select');
        if (!control) return;
        const form = control.closest('form');
        if (!form || !configForForm(form)) return;
        if (form.matches('.fb-items-filter') && document.querySelector('.fb-items-filter-portal-root')) return;
        schedule(form, 80);
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (event.defaultPrevented || !(form instanceof HTMLFormElement) || !configForForm(form) || form.method.toLowerCase() !== 'get') return;
        event.preventDefault();
        cancelSearch();
        updateResults(form, { pushHistory: true });
    });

    document.addEventListener('click', (event) => {
        const clear = event.target.closest?.('.fb-admin-search-clear, .fb-items-search-clear, .match-search-clear');
        if (clear) {
            if (event.defaultPrevented) return;
            event.preventDefault();
            const shell = clear.closest(shellSelector);
            const input = shell?.querySelector('input[type="search"]');
            if (!input) return;
            input.value = '';
            syncClear(input);
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.focus({ preventScroll: true });
            return;
        }

        // Links belong to admin-fast-navigation (or native browser navigation).
        // Never rebuild a filter form from a detail, reset, tab or pagination link.
    });
})();
