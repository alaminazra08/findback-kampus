(() => {
    'use strict';

    const forms = () => document.querySelectorAll('form[data-fb-match-cooldown]');

    const setLabel = (button, label) => {
        const target = button.querySelector('span');
        if (target) target.textContent = label;
        else button.textContent = label;
    };

    const restore = (form) => {
        form.dataset.submitting = '0';
        const button = form.querySelector('button[type="submit"]');
        if (!button) return;

        button.removeAttribute('aria-busy');
        const original = form.dataset.originalLabel || 'Jalankan Pencocokan';
        const until = Number(form.dataset.fbCooldownUntil || 0);
        const remaining = Math.ceil(until - Date.now() / 1000);

        if (remaining > 0) {
            button.disabled = true;
            button.dataset.cooldown = '1';
            setLabel(button, `Tunggu ${remaining} detik`);
            button.setAttribute('aria-label', `Pencocokan dapat dijalankan kembali dalam ${remaining} detik`);
            return;
        }

        button.disabled = false;
        delete button.dataset.cooldown;
        button.removeAttribute('aria-label');
        setLabel(button, original);
    };

    const bind = () => {
        forms().forEach((form) => {
            if (form.dataset.cooldownBound !== '1') {
                form.dataset.cooldownBound = '1';

                form.addEventListener('submit', (event) => {
                    const button = form.querySelector('button[type="submit"]');

                    // filter-navigation.js owns the confirmation dialog. Do not
                    // disable the button until its confirmed submit is dispatched.
                    if (form.dataset.fbConfirmationBound === '1' &&
                        form.dataset.fbMatchConfirmed !== '1') {
                        return;
                    }

                    if (form.dataset.fbMatchConfirmed === '1') {
                        delete form.dataset.fbMatchConfirmed;
                    }

                    if (form.dataset.submitting === '1' || button?.dataset.cooldown === '1') {
                        event.preventDefault();
                        return;
                    }

                    form.dataset.submitting = '1';
                    if (button) {
                        button.disabled = true;
                        button.setAttribute('aria-busy', 'true');
                        setLabel(button, form.dataset.processingLabel || 'Menjalankan pencocokan…');
                    }
                });
            }

            restore(form);
        });
    };

    window.FindBackMatchingGuard = {
        bind,
        restore(form) {
            if (form?.matches?.('form[data-fb-match-cooldown]')) restore(form);
        },
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bind, { once: true });
    } else {
        bind();
    }

    const timer = window.setInterval(() => {
        forms().forEach((form) => {
            if (form.dataset.submitting !== '1') restore(form);
        });
    }, 1000);

    window.addEventListener('pageshow', bind);
    window.addEventListener('pagehide', () => window.clearInterval(timer), { once: true });
})();
