(() => {
    'use strict';

    const formatRemaining = (seconds) => {
        const days = Math.floor(seconds / 86400);
        const hours = Math.floor((seconds % 86400) / 3600);
        const minutes = Math.floor((seconds % 3600) / 60);

        if (days > 0) return `${days} hari${hours ? ` ${hours} jam` : ''} lagi`;
        if (hours > 0) return `${hours} jam${minutes ? ` ${minutes} menit` : ''} lagi`;
        if (minutes > 0) return `${minutes} menit lagi`;
        return 'Kurang dari 1 menit';
    };

    const updateCountdowns = (root = document) => {
        const now = Math.floor(Date.now() / 1000);
        root.querySelectorAll('[data-fb-revision-countdown][data-deadline]').forEach((node) => {
            const deadline = Number(node.dataset.deadline);
            if (!Number.isFinite(deadline) || deadline <= 0) return;
            const remaining = deadline - now;

            node.textContent = remaining > 0 ? formatRemaining(remaining) : 'Kedaluwarsa';
            node.classList.toggle('is-urgent', remaining <= 86400);
            node.classList.toggle('is-expired', remaining <= 0);
        });
    };

    const syncUserDeadlines = async () => {
        const cards = [...document.querySelectorAll('[data-fb-revision-deadline][data-deadline-url]')];
        for (const card of cards) {
            if (card.dataset.syncing === '1') continue;
            card.dataset.syncing = '1';
            try {
                const response = await fetch(card.dataset.deadlineUrl, {
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!response.ok) continue;
                const data = await response.json();
                if (data.status !== 'rejected') continue;

                const countdown = card.querySelector('[data-fb-revision-countdown]');
                const date = card.querySelector('[data-fb-revision-deadline-date]');
                const days = card.querySelector('[data-fb-revision-days]');

                if (countdown && data.deadline_timestamp) {
                    countdown.dataset.deadline = String(data.deadline_timestamp);
                }
                if (date && data.deadline_label) date.textContent = data.deadline_label;
                if (days && Number.isInteger(data.days)) days.textContent = String(data.days);
            } catch {
                // Keep the last server-rendered deadline when the network is unavailable.
            } finally {
                delete card.dataset.syncing;
            }
        }
        updateCountdowns();
    };

    let countdownTimer = null;
    let syncTimer = null;

    const start = () => {
        updateCountdowns();
        syncUserDeadlines();

        if (countdownTimer) window.clearInterval(countdownTimer);
        if (syncTimer) window.clearInterval(syncTimer);

        countdownTimer = window.setInterval(() => {
            if (!document.hidden) updateCountdowns();
        }, 15000);

        // Poll the authoritative database value so a user page already open
        // also receives an admin's newly saved deadline without manual reload.
        syncTimer = window.setInterval(() => {
            if (!document.hidden) syncUserDeadlines();
        }, 30000);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start, { once: true });
    } else {
        start();
    }

    document.addEventListener('fb:admin-page', () => updateCountdowns());
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            updateCountdowns();
            syncUserDeadlines();
        }
    });
})();
