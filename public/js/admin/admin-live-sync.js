(() => {
    'use strict';

    const config = document.currentScript;
    const endpoint = config?.dataset.endpoint;
    if (!endpoint) return;

    let timer = null;
    let inFlight = false;
    let previousSignature = null;
    let failureCount = 0;

    const normalInterval = 5000;
    const hiddenInterval = 30000;

    function schedule(delay) {
        window.clearTimeout(timer);
        timer = window.setTimeout(check, delay);
    }


    async function check() {
        if (inFlight) return;
        if (document.hidden) {
            schedule(hiddenInterval);
            return;
        }

        inFlight = true;
        try {
            const response = await fetch(endpoint, {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (response.status === 401 || response.status === 403) {
                window.clearTimeout(timer);
                return;
            }
            if (!response.ok || response.redirected) throw new Error('Live sync request failed');

            const payload = await response.json();
            if (!payload?.ok || !payload.signature) throw new Error('Invalid live sync response');

            failureCount = 0;
            if (previousSignature === null) {
                previousSignature = payload.signature;
                document.dispatchEvent(new CustomEvent('fb:admin-live-ready', {
                    detail: payload.state || {},
                }));
            } else if (payload.signature !== previousSignature) {
                previousSignature = payload.signature;

                const detail = payload.state || {};
                document.dispatchEvent(new CustomEvent('fb:admin-data-changed', {
                    detail,
                }));

                // The shared notification bell listens to this event and fetches
                // its latest feed immediately, instead of waiting for its timer.
                document.dispatchEvent(new Event('fb:admin-notification-refresh'));

            }

            schedule(document.hidden ? hiddenInterval : normalInterval);
        } catch (_) {
            failureCount = Math.min(failureCount + 1, 5);
            // Back off on shared hosting during a transient DB/network issue.
            schedule(Math.min(60000, normalInterval * (2 ** failureCount)));
        } finally {
            inFlight = false;
        }
    }

    document.addEventListener('visibilitychange', () => {
        window.clearTimeout(timer);
        if (!document.hidden) {
            check();
        } else {
            schedule(hiddenInterval);
        }
    });

    window.addEventListener('online', () => check());
    window.addEventListener('pagehide', () => window.clearTimeout(timer));

    // First state is only a baseline; opening a page must not show a false toast.
    check();
})();
