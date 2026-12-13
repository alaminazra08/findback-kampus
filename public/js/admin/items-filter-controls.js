(() => {
    'use strict';

    const FORM = '[data-fb-filter-form]';
    const TOGGLE = '[data-fb-filter-toggle]';
    const PANEL = '[data-fb-filter-panel]';
    const INPUT = '[data-fb-search-input]';
    const CLEAR = '[data-fb-search-clear]';
    const CLOSE = '[data-fb-filter-close]';
    const RESET = '[data-fb-filter-reset]';
    const MOBILE = window.matchMedia('(max-width: 700px)');
    const BACKDROP_ID = 'fb-items-filter-backdrop';
    const MOTION_MS = 350;

    let activeForm = null;
    let placeholder = null;
    let portal = null;
    let closeTimer = null;
    let reopenAfterReset = false;
    let resetSubmitting = false;

    const formFor = () => (activeForm?.isConnected ? activeForm : null) || document.querySelector(FORM);
    const panelFor = () => formFor()?.querySelector(PANEL) || portal?.querySelector(PANEL) || document.querySelector(PANEL);

    function syncClear(form) {
        const input = form?.querySelector(INPUT);
        const clear = form?.querySelector(CLEAR);
        if (input && clear) clear.hidden = input.value.trim() === '';
    }

    function backdrop() {
        let node = document.getElementById(BACKDROP_ID);
        if (!node) {
            node = document.createElement('button');
            node.type = 'button';
            node.id = BACKDROP_ID;
            node.className = 'fb-items-filter-backdrop';
            node.setAttribute('aria-label', 'Tutup filter laporan');
            node.hidden = true;
            document.body.appendChild(node);
        }
        return node;
    }

    function associatePanelControls(form, panel) {
        if (!form || !panel) return;
        if (!form.id) form.id = 'fb-admin-items-filter-form';
        panel.querySelectorAll('select, button, input').forEach((control) => {
            control.setAttribute('form', form.id);
        });
    }

    function movePanelToPortal(form) {
        const panel = form?.querySelector(PANEL);
        if (!panel) return null;
        if (portal) {
            associatePanelControls(activeForm || form, panel);
            return panel;
        }

        activeForm = form;
        placeholder = document.createComment('FindBack filter panel location');
        panel.parentNode.insertBefore(placeholder, panel);

        portal = document.createElement('div');
        portal.className = 'fb-items-filter-portal-root';
        document.body.appendChild(portal);
        portal.appendChild(panel);
        associatePanelControls(form, panel);
        return panel;
    }

    function restorePanel() {
        const movedPanel = portal?.querySelector(PANEL) || null;
        const originalForm = activeForm;
        if (movedPanel && originalForm?.isConnected && placeholder?.parentNode === originalForm) {
            movedPanel.querySelectorAll('select, button, input').forEach((control) => {
                if (control.getAttribute('form') === originalForm.id) control.removeAttribute('form');
            });
            placeholder.parentNode.insertBefore(movedPanel, placeholder);
            placeholder.remove();
        }
        portal?.remove();
        portal = null;
        placeholder = null;
        activeForm = null;
    }

    function closeSheet(immediate = false) {
        const form = formFor();
        const panel = panelFor();
        const toggle = form?.querySelector(TOGGLE);
        const shade = document.getElementById(BACKDROP_ID);
        if (closeTimer) {
            clearTimeout(closeTimer);
            closeTimer = null;
        }
        toggle?.setAttribute('aria-expanded', 'false');

        if (!immediate && MOBILE.matches && panel?.classList.contains('is-open')) {
            panel.classList.remove('is-instant');
            panel.classList.remove('is-open');
            panel.classList.add('is-closing');
            if (shade) shade.classList.add('is-closing');
            closeTimer = setTimeout(() => {
                panel.classList.remove('is-closing');
                if (shade) {
                    shade.classList.remove('is-closing');
                    shade.hidden = true;
                }
                restorePanel();
                closeTimer = null;
            }, MOTION_MS);
            return;
        }
        panel?.classList.remove('is-open', 'is-closing', 'is-instant');
        if (shade) {
            shade.classList.remove('is-closing');
            shade.hidden = true;
        }
        restorePanel();
    }

    function openSheet(form, instant = false) {
        if (!MOBILE.matches) return;
        const panel = movePanelToPortal(form);
        const toggle = form?.querySelector(TOGGLE);
        if (!panel || !toggle) return;
        if (closeTimer) {
            clearTimeout(closeTimer);
            closeTimer = null;
        }
        const shade = backdrop();
        shade.hidden = false;
        shade.classList.remove('is-closing');
        panel.classList.remove('is-closing');
        // Reset returns to the same open sheet without replaying the rise animation.
        panel.classList.toggle('is-instant', Boolean(instant));
        panel.classList.add('is-open');
        toggle.setAttribute('aria-expanded', 'true');
    }

    function resetValues(form, panel) {
        if (!form) return false;

        // On mobile the filter panel is moved under document.body.
        // Its controls are associated with the form through the `form` attribute,
        // so form.querySelector() cannot find them while the sheet is portaled.
        const getControl = (name) =>
            panel?.querySelector(`[name="${name}"]`) ||
            form.elements.namedItem(name) ||
            form.querySelector(`[name="${name}"]`);

        const search = getControl('search');
        const type = getControl('type');
        const group = getControl('group');
        const status = getControl('status');

        if (search) {
            search.value = '';
            search.dispatchEvent(new Event('input', { bubbles: true }));
            search.dispatchEvent(new Event('change', { bubbles: true }));
        }

        if (type) type.value = '';
        if (group) group.value = 'semua';
        if (status) status.value = '';

        [type, group, status].forEach((select) => {
            if (select) select.dispatchEvent(new Event('change', { bubbles: true }));
        });

        syncClear(form);
        return true;
    }

    document.addEventListener('click', (event) => {
        const clear = event.target.closest?.(CLEAR);
        if (clear) {
            const form = clear.closest(FORM) || formFor();
            const input = form?.querySelector(INPUT);
            if (input) {
                event.preventDefault();
                event.stopPropagation();
                input.value = '';
                syncClear(form);
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.focus();
            }
            return;
        }

        if (event.target.closest?.(`#${BACKDROP_ID}`)) {
            event.preventDefault();
            closeSheet();
            return;
        }

        const resetButton = event.target.closest?.(RESET);
        if (resetButton) {
            event.preventDefault();
            event.stopPropagation();
            if (resetSubmitting) return;

            // Prefer the native form owner: on mobile the panel is portaled
            // outside the form and is associated through its `form` attribute.
            let form = resetButton.form || resetButton.closest(FORM) || activeForm;
            if (!form?.isConnected) form = document.querySelector(FORM);
            const panel = resetButton.closest(PANEL) || portal?.querySelector(PANEL) || form?.querySelector(PANEL);
            if (!form || !panel) return;

            // The mobile sheet is portaled outside the form. Associate its controls
            // first, then reset by querying the panel itself (not form.querySelector).
            associatePanelControls(form, panel);
            if (!resetValues(form, panel)) return;
            reopenAfterReset = MOBILE.matches && panel.classList.contains('is-open');
            resetSubmitting = true;

            // No submitter is needed. This avoids failures when the reset
            // button itself is portaled and prevents its click from acting as
            // a second submit action.
            try {
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    HTMLFormElement.prototype.submit.call(form);
                }
            } catch (error) {
                resetSubmitting = false;
                reopenAfterReset = false;
                throw error;
            }
            window.setTimeout(() => { resetSubmitting = false; }, 1200);
            return;
        }

        if (event.target.closest?.(CLOSE)) {
            event.preventDefault();
            closeSheet();
            return;
        }

        const toggle = event.target.closest?.(TOGGLE);
        if (toggle) {
            event.preventDefault();
            const form = toggle.closest(FORM) || document.querySelector(FORM);
            if (toggle.getAttribute('aria-expanded') === 'true') closeSheet();
            else openSheet(form);
        }
    }, true);

    document.addEventListener('input', (event) => {
        if (event.target.matches?.(INPUT)) syncClear(event.target.closest(FORM) || formFor());
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && panelFor()?.classList.contains('is-open')) closeSheet();
    });

    const viewportChanged = () => {
        if (!MOBILE.matches && portal) closeSheet(true);
    };
    if (MOBILE.addEventListener) MOBILE.addEventListener('change', viewportChanged);
    else MOBILE.addListener(viewportChanged);

    function reset() {
        closeSheet(true);
        document.querySelectorAll(FORM).forEach(syncClear);
        if (reopenAfterReset && MOBILE.matches) {
            reopenAfterReset = false;
            const freshForm = document.querySelector(FORM);
            if (freshForm) openSheet(freshForm, true);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', reset, { once: true });
    } else {
        reset();
    }
    document.addEventListener('fb:admin-page', reset);
    document.addEventListener('fb:admin-before-swap', () => {
        // The old form is about to be replaced. Detach the temporary portal
        // cleanly so the fresh page can own its own filter panel.
        closeSheet(true);
    });
    window.addEventListener('pageshow', reset);
})();
