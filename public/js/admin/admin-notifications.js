(() => {
    let scope;
    let known = new Map();
    let lastRefreshAt = 0;

    function dismiss() {
        window.FindBackAdminToast?.dismissAll();
    }

    function announce(rows, wrapper) {
        if (!rows.length) return;

        const first = rows[0];
        const single = rows.length === 1;
        const summarize = (row) => {
            const copy = row.querySelector('.fb-notice-preview-copy, .fb-notif-content');
            return {
                title: copy?.querySelector('strong')?.textContent?.trim() || 'Pembaruan FindBack',
                message: copy?.querySelector('.fb-notice-preview-message, p, span')?.textContent?.trim()
                    || 'Ada aktivitas baru yang perlu diperiksa.',
                category: row.dataset.category || 'activity',
                id: row.dataset.notificationId,
            };
        };

        const firstSummary = summarize(first);
        const activity = ({
            reports: 'report',
            matching: 'matching',
            claims: 'claim',
            users: 'user',
            registrations: 'user',
        })[firstSummary.category] || 'activity';

        const title = single
            ? firstSummary.title
            : `${rows.length} aktivitas baru`;

        const message = single
            ? firstSummary.message
            : rows.slice(0, 2).map(row => summarize(row).title).filter(Boolean).join(' · ')
                + (rows.length > 2 ? `, dan ${rows.length - 2} lainnya.` : '.');

        const onAction = () => {
            const row = [...wrapper.querySelectorAll('[data-notification-id]')]
                .find(item => item.dataset.notificationId === first.dataset.notificationId);
            const form = row?.querySelector('form');
            if (single && form?.isConnected) form.requestSubmit();
            else wrapper.querySelector('#fb-notif-trigger')?.click();
        };

        if (window.FindBackAdminToast?.show) {
            window.FindBackAdminToast.show({
                title,
                message,
                activity,
                tone: 'info',
                actionLabel: single ? 'Lihat detail' : 'Lihat notifikasi',
                onAction,
            });
            return;
        }

        // All admin activity toasts use the shared component. The standard
        // component is loaded before this file by the admin layout.
        return;
    }

    function bind() {
        scope?.abort();
        lastRefreshAt = 0;
        dismiss();
        scope = new AbortController();
        const { signal } = scope;
        const wrapper = document.getElementById('fb-notif');
        const button = wrapper?.querySelector('#fb-notif-trigger');
        const panel = wrapper?.querySelector('#fb-notif-panel');
        if (!button || !panel) return;
        function updateClaimBadges(source) {
            const counts = JSON.parse(source.dataset.fbClaimUnread || '{}');
            const sidebar = document.querySelector('[data-fb-claim-sidebar-count]');
            const total = Object.keys(counts).length;
            if (sidebar) {
                if (sidebar.textContent !== String(total)) sidebar.textContent = total;
                sidebar.hidden = !total;
                if (total) sidebar.setAttribute('aria-label', total + ' percakapan belum dibaca');
            }
            for (const badge of document.querySelectorAll('[data-fb-claim-chat-count]')) {
                const count = Number(counts[badge.dataset.fbClaimChatCount]) || 0;
                const label = count + ' pesan baru';
                if (badge.textContent !== label) badge.textContent = label;
                badge.hidden = !count;
            }
        }
        updateClaimBadges(wrapper);
        const rows = root => [...root.querySelectorAll('[data-notification-id]')];
        function notificationSignature(row) {
            const copy = row.querySelector('.fb-notice-preview-copy, .fb-notif-content');
            const title = copy?.querySelector('strong')?.textContent?.trim() ?? '';
            const message = copy?.querySelector('.fb-notice-preview-message, p, span')?.textContent?.trim() ?? '';
            return [row.classList.contains('is-unread') ? 'unread' : 'read', title, message].join('|');
        }
        if (!known.size) {
            known = new Map(rows(wrapper).map(row => [row.dataset.notificationId, notificationSignature(row)]));
        }
        const setOpen = open => {
            if (open) {
                const header = wrapper.closest('.fb-topbar');
                panel.style.setProperty('--fb-notif-panel-top', Math.max(8, header?.getBoundingClientRect().bottom ?? 0) + 8 + 'px');
            }
            panel.hidden = !open;
            button.setAttribute('aria-expanded', String(open));
            if (open) dismiss();
        };
        button.addEventListener('click', () => setOpen(panel.hidden), { signal });
        document.addEventListener('click', event => {
            if (!wrapper.contains(event.target) && !event.target.closest?.('.fb-activity-toast')) setOpen(false);
        }, { signal });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !panel.hidden) {
                setOpen(false);
                button.focus();
            }
        }, { signal });

        let opening = false;
        let readVersion = 0;
        panel.addEventListener('click', event => {
            const link = event.target.closest('a.fb-notif-action');
            if (!link || event.defaultPrevented || event.button !== 0 ||
                event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            setOpen(false);
        }, { signal });

        panel.addEventListener('submit', async event => {
            const form = event.target;
            if (event.defaultPrevented || !form.closest('[data-notification-id]')) return;
            event.preventDefault();
            if (opening) return;
            opening = true;
            readVersion++;
            const button = form.querySelector('button');
            const label = button.textContent;
            button.disabled = true;
            button.textContent = 'Membuka…';
            panel.querySelector('[data-fb-notif-error]')?.remove();
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { Accept: 'application/json' },
                    signal,
                });
                if (!response.ok || response.redirected) throw new Error('Notification request failed');
                const { destination } = await response.json();
                const url = new URL(destination);
                if (url.origin !== location.origin) throw new Error('Unexpected destination');
                setOpen(false);
                const follow = document.dispatchEvent(new CustomEvent('fb:notification-open', {
                    detail: url.href,
                    cancelable: true,
                }));
                if (follow) location.assign(url.href);
            } catch {
                if (signal.aborted) return;
                setOpen(true);
                const message = document.createElement('p');
                message.dataset.fbNotifError = '';
                message.className = 'fb-notif-open-error';
                message.setAttribute('role', 'alert');
                message.textContent = 'Notifikasi gagal dibuka. Muat ulang halaman jika sesi telah berakhir.';
                panel.querySelector('.fb-notif-head').after(message);
            } finally {
                opening = false;
                button.disabled = false;
                button.textContent = label;
                if (!signal.aborted && panel.hidden) refresh();
            }
        }, { signal });

        document.addEventListener('submit', async event => {
            const form = event.target;
            if (event.defaultPrevented || !form.matches?.('[data-fb-notif-read-all]')) return;
            event.preventDefault();
            if (opening) return;

            opening = true;
            readVersion++;
            const action = form.querySelector('button[type="submit"]');
            action.disabled = true;
            form.querySelector('[data-fb-read-all-error]')?.remove();

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { Accept: 'application/json' },
                    signal,
                });
                if (response.status !== 204 || response.redirected) throw new Error('Read all failed');

                const focused = document.activeElement === action;
                if (panel.contains(form)) {
                    form.remove();
                    if (focused) panel.querySelector('.fb-notif-view-all')?.focus({ preventScroll: true });
                }
                document.dispatchEvent(new Event('fb:notifications-read-all'));
                opening = false;
                await refresh();
            } catch {
                if (signal.aborted) return;
                action.disabled = false;
                const message = document.createElement('p');
                message.dataset.fbReadAllError = '';
                message.className = 'fb-notif-open-error';
                message.setAttribute('role', 'alert');
                message.textContent = 'Gagal menandai notifikasi. Coba lagi.';
                form.append(message);
            } finally {
                opening = false;
            }
        }, { signal });

        let busy = false;
        async function refresh() {
            if (busy || opening || document.hidden || !wrapper.dataset.feed) return;
            busy = true;
            const version = readVersion;
            try {
                const response = await fetch(wrapper.dataset.feed, { cache: 'no-store', signal });
                if (!response.ok || response.redirected || signal.aborted) return;
                const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
                if (signal.aborted || !wrapper.isConnected || opening || version !== readVersion) return;
                const next = doc.getElementById('fb-notif');
                if (!next) return;
                lastRefreshAt = Date.now();
                updateClaimBadges(next);
                const nextRows = rows(next);
                const unreadArrivals = nextRows.filter(row => {
                    if (!row.classList.contains('is-unread')) return false;
                    const id = row.dataset.notificationId;
                    return !known.has(id) || known.get(id) !== notificationSignature(row);
                });
                const arrivals = unreadArrivals.filter(row =>
                    ['reports', 'claims', 'users', 'matching'].includes(row.dataset.category)
                );
                if (unreadArrivals.length) {
                    button.dispatchEvent(new CustomEvent('fb:notification-arrived', {
                        bubbles: true,
                        detail: { count: unreadArrivals.length },
                    }));
                }
                // Track the latest content as well as IDs. Report notifications may
                // update an existing row when a report changes status.
                known = new Map(nextRows.map(row => [row.dataset.notificationId, notificationSignature(row)]));
                const nextButton = next.querySelector('#fb-notif-trigger');
                if (button.getAttribute('aria-label') !== nextButton.getAttribute('aria-label')) {
                    button.setAttribute('aria-label', nextButton.getAttribute('aria-label'));
                    button.querySelector('.fb-notif-count')?.remove();
                    const count = nextButton.querySelector('.fb-notif-count');
                    if (count) button.append(document.importNode(count, true));
                }
                const nextPanel = next.querySelector('#fb-notif-panel');
                const signature = root => rows(root).map(row => {
                    const message = row.querySelector('.fb-notice-preview-message, .fb-notif-content p')?.textContent?.trim() ?? '';
                    const title = row.querySelector('.fb-notif-content strong')?.textContent?.trim() ?? '';
                    return row.dataset.notificationId + ':' + row.classList.contains('is-unread') + ':' + title + ':' + message;
                }).join(',');
                if (signature(panel) !== signature(nextPanel) ||
                    panel.querySelector('.fb-notif-head strong').textContent !== nextPanel.querySelector('.fb-notif-head strong').textContent) {
                    const scroll = panel.scrollTop;
                    panel.replaceChildren(...[...nextPanel.childNodes].map(node => document.importNode(node, true)));
                    panel.scrollTop = scroll;
                }
                if (arrivals.length && panel.hidden && !document.hidden) {
                    const ids = new Set(arrivals.map(row => row.dataset.notificationId));
                    announce(rows(panel).filter(row => ids.has(row.dataset.notificationId)), wrapper);
                }
            } catch (error) {
                // Keep the existing list if the connection is interrupted.
            } finally {
                busy = false;
                if (!signal.aborted && version !== readVersion && !opening) refresh();
            }
        }
        document.addEventListener('fb:claim-chat-read', refresh, { signal });
        document.addEventListener('fb:admin-notification-refresh', refresh, { signal });
        // A short interval keeps the shared bell responsive on every admin page.
        // The central heartbeat also triggers an immediate refresh when data changes.
        const timer = setInterval(() => {
            if (!document.hidden && Date.now() - lastRefreshAt >= 5000) refresh();
        }, 5000);
        signal.addEventListener('abort', () => clearInterval(timer), { once: true });
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && Date.now() - lastRefreshAt >= 5000) refresh();
        }, { signal });
        refresh();
    }

    // Abort polling and in-flight requests as soon as SPA navigation starts.
    document.addEventListener('fb:admin-navigation-start', () => {
        scope?.abort();
        scope = undefined;
        dismiss();
    });
    document.addEventListener('DOMContentLoaded', bind, { once: true });
    document.addEventListener('fb:admin-page', bind);
})();
