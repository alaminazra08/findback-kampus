(() => {
    'use strict';

    const state = {
        active: null,
        timer: null,
        queue: [],
        recent: new Map(),
        observer: null,
    };

    function cleanRecent() {
        const now = Date.now();
        for (const [key, ts] of state.recent.entries()) {
            if (now - ts > 20000) state.recent.delete(key);
        }
    }

    function toneFromNode(node) {
        const content = (node.textContent || '').toLowerCase();
        if (node.classList.contains('is-error') || node.classList.contains('fb-users-alert-error') || node.classList.contains('fb-admin-add-error') || /gagal|tidak berhasil|kesalahan|error/.test(content)) return 'error';
        if (node.classList.contains('is-warning') || /peringatan|batas tercapai|perlu perhatian/.test(content)) return 'warning';
        if (node.classList.contains('is-info') || node.classList.contains('fb-users-alert-info')) return 'info';
        return 'success';
    }

    function activityFromText(title = '', message = '', hint = '') {
        const text = `${title} ${message} ${hint}`.toLowerCase();
        if (text.includes('pencocokan') || text.includes('kandidat')) return 'matching';
        if (text.includes('revisi') || text.includes('perbaikan')) return 'revision';
        if (text.includes('klaim') || text.includes('pengembalian') || text.includes('serah terima') || text.includes('handover')) return 'claim';
        if (text.includes('verifikasi') || text.includes('disetujui') || text.includes('ditolak')) return 'verification';
        if (text.includes('laporan') || text.includes('barang baru')) return 'report';
        if (text.includes('akun') || text.includes('pengguna') || text.includes('admin') || text.includes('manajemen akun')) return 'user';
        return 'activity';
    }

    function durationFor(tone, custom) {
        if (Number.isFinite(custom) && custom > 0) return custom;
        if (tone === 'error') return 6000; // Error tetap sticky dan ditutup manual.
        if (tone === 'warning') return 8000;
        return 8000; // Standar global success dan info untuk Admin.
    }

    function dismiss(showNext = true) {
        if (state.timer) {
            window.clearTimeout(state.timer);
            state.timer = null;
        }
        state.active?.remove();
        state.active = null;
        if (showNext && state.queue.length) {
            render(state.queue.shift());
        }
    }

    function dedupeKey(detail) {
        return [detail.title, detail.message, detail.activity, detail.tone].join('|');
    }

    function buildToast(detail) {
        const toast = document.createElement('section');
        toast.className = `fb-activity-toast is-${detail.tone} is-${detail.activity}`;
        toast.setAttribute('role', detail.tone === 'error' || detail.tone === 'warning' ? 'alert' : 'status');
        toast.setAttribute('aria-live', detail.tone === 'error' || detail.tone === 'warning' ? 'assertive' : 'polite');
        toast.setAttribute('aria-atomic', 'true');

        const copy = document.createElement('div');
        copy.className = 'fb-activity-toast-copy';

        const header = document.createElement('div');
        header.className = 'fb-activity-toast-header';

        const eyebrow = document.createElement('span');
        eyebrow.className = 'fb-activity-toast-eyebrow';
        eyebrow.textContent = detail.eyebrow || 'Aktivitas admin';

        const title = document.createElement('strong');
        title.className = 'fb-activity-toast-title';
        title.textContent = detail.title || 'Pembaruan FindBack';

        const message = document.createElement('p');
        message.className = 'fb-activity-toast-message';
        message.textContent = detail.message || 'Ada aktivitas baru yang perlu diperiksa.';

        header.append(eyebrow, title);
        const body = document.createElement('div');
        body.className = 'fb-activity-toast-body';
        body.append(message);

        if (detail.actionLabel) {
            const action = document.createElement(detail.actionHref ? 'a' : 'button');
            action.className = 'fb-activity-toast-link';
            action.textContent = detail.actionLabel;
            if (detail.actionHref) action.href = detail.actionHref;
            if (!detail.actionHref) {
                action.type = 'button';
                action.addEventListener('click', (event) => {
                    event.stopPropagation();
                    detail.onAction?.();
                    dismiss(false);
                });
            } else {
                action.addEventListener('click', () => dismiss(false));
            }
            body.append(action);
        }
        copy.append(header, body);

        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'fb-activity-toast-close';
        close.setAttribute('aria-label', 'Tutup notifikasi');
        close.textContent = '×';
        close.addEventListener('click', () => dismiss(true), { once: true });

        toast.append(copy, close);
        return toast;
    }

    function positionToast(toast) {
        const header = document.querySelector('.fb-topbar');
        const top = Math.max(16, (header?.getBoundingClientRect().bottom ?? 72) + 12);
        toast.style.setProperty('--fb-activity-toast-top', `${top}px`);
    }

    function render(detail) {
        dismiss(false);
        const toast = buildToast(detail);
        positionToast(toast);
        document.body.appendChild(toast);
        state.active = toast;

        const duration = durationFor(detail.tone, detail.duration);
        if (!detail.sticky) {
            state.timer = window.setTimeout(() => dismiss(true), duration);
        }
    }

    function show(detail) {
        cleanRecent();
        const normalized = {
            tone: detail.tone || 'info',
            activity: detail.activity || activityFromText(detail.title, detail.message, detail.sourceHint),
            title: detail.title || 'Pembaruan FindBack',
            message: detail.message || 'Ada aktivitas baru yang perlu diperiksa.',
            eyebrow: detail.eyebrow,
            actionLabel: detail.actionLabel || '',
            actionHref: detail.actionHref || '',
            onAction: detail.onAction || null,
            sticky: detail.sticky === true || (detail.tone || 'info') === 'error',
            duration: Number(detail.duration || 0) || undefined,
        };
        if (!normalized.eyebrow) {
            normalized.eyebrow = {
                report: 'Laporan',
                matching: 'Pencocokan',
                verification: 'Verifikasi',
                revision: 'Perbaikan',
                claim: 'Klaim & Pengembalian',
                user: 'Manajemen akun',
                activity: 'Aktivitas admin',
            }[normalized.activity] || 'Aktivitas admin';
        }

        const key = dedupeKey(normalized);
        if (state.recent.has(key)) return;
        state.recent.set(key, Date.now());

        if (state.active) {
            state.queue.push(normalized);
            return;
        }

        render(normalized);
    }

    function extractText(node, selectors) {
        for (const selector of selectors) {
            const value = node.querySelector(selector)?.textContent?.trim();
            if (value) return value;
        }
        return '';
    }

    function normalizeLegacyToast(node) {
        if (!node || node.dataset.fbUnifiedToast === '1') return;
        node.dataset.fbUnifiedToast = '1';
        const title = extractText(node, ['.fb-verification-toast-copy strong', '.fb-settings-toast-copy strong', '.fb-claim-toast-copy strong']);
        const message = extractText(node, ['.fb-verification-toast-copy small', '.fb-settings-toast-copy small', '.fb-claim-toast-copy small']) || (node.textContent || '').trim();
        const action = node.querySelector('.fb-matching-toast-action, .fb-activity-toast-link, .fb-settings-toast-copy a, .fb-verification-toast-copy a, .fb-claim-toast-copy a');
        if (!title && !message) return;
        show({
            title: title || (toneFromNode(node) === 'error' ? 'Terjadi kesalahan' : (toneFromNode(node) === 'warning' ? 'Perlu perhatian' : 'Pembaruan berhasil')) ,
            message,
            tone: toneFromNode(node),
            activity: activityFromText(title, message, location.pathname),
            actionLabel: action?.textContent?.trim().replace(/\s*→\s*$/, '') || '',
            actionHref: action?.getAttribute('href') || '',
            sticky: node.classList.contains('is-error') || node.classList.contains('fb-users-alert-error') || node.classList.contains('fb-admin-add-error') || toneFromNode(node) === 'error',
            duration: Number(node.dataset.duration || 0) || undefined,
        });
        node.remove();
    }

    function normalizeExisting() {
        document.querySelectorAll('.fb-verification-toast, .fb-settings-toast, .fb-claim-toast, .fb-users-alert, .fb-admin-add-alert:not([hidden]):not([data-fb-publish-feedback]), .match-flash').forEach(normalizeLegacyToast);
    }

    window.FindBackAdminToast = {
        show,
        dismissAll() {
            state.queue = [];
            dismiss(false);
        },
        normalizeExisting,
    };

    const mount = () => {
        normalizeExisting();
        if (!document.body || state.observer) return;
        state.observer = new MutationObserver((records) => {
            for (const record of records) {
                for (const node of record.addedNodes) {
                    if (!(node instanceof Element)) continue;
                    if (node.matches('.fb-verification-toast, .fb-settings-toast, .fb-claim-toast, .fb-users-alert, .fb-admin-add-alert:not([hidden]):not([data-fb-publish-feedback]), .match-flash')) {
                        normalizeLegacyToast(node);
                    }
                    node.querySelectorAll?.('.fb-verification-toast, .fb-settings-toast, .fb-claim-toast, .fb-users-alert, .fb-admin-add-alert:not([hidden]):not([data-fb-publish-feedback]), .match-flash')
                        .forEach(normalizeLegacyToast);
                }
            }
        });
        state.observer.observe(document.body, { childList: true, subtree: true });
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mount, { once: true });
    } else {
        mount();
    }
    document.addEventListener('fb:admin-page', mount);
    window.addEventListener('resize', () => {
        if (state.active) positionToast(state.active);
    });
})();
