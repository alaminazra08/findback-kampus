(function () {
  'use strict';

  let lifecycle;

  function showRequestError() {
    if (window.FindBackAdminToast?.show) {
      window.FindBackAdminToast.show({
        title: 'Pencocokan gagal',
        message: 'Proses belum dapat diselesaikan. Periksa koneksi, lalu coba kembali.',
        tone: 'error',
        activity: 'matching',
        sticky: true,
      });
    }
  }

  async function submitMatchingWithoutNavigation(form, button, label, originalLabel, onFailure) {
    try {
      const response = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin',
        cache: 'no-store',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'text/html',
        },
      });

      const html = await response.text();
      if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
      }

      const parsed = new DOMParser().parseFromString(html, 'text/html');
      const nextRegion = parsed.querySelector('.match-wrap');
      const currentRegion = document.querySelector('.match-wrap');

      if (!nextRegion || !currentRegion) {
        throw new Error('Respons pencocokan tidak memuat halaman hasil yang valid.');
      }

      // Replace only the matching page content. The browser does not navigate,
      // so the Chrome tab loading indicator and full-page refresh are avoided.
      currentRegion.replaceWith(nextRegion);

      // The replacement contains a fresh form and modal. Rebind the existing
      // guard and page feedback controller instead of creating another renderer.
      window.FindBackMatchingGuard?.bind?.();
      document.dispatchEvent(new Event('fb:admin-page'));

      const refreshedButton = document.querySelector(
        'form[data-fb-match-generate] button[type="submit"]'
      );
      refreshedButton?.focus({ preventScroll: true });
    } catch (error) {
      console.error('FindBack matching request failed:', error);
      onFailure?.();

      form.dataset.submitting = '0';
      delete form.dataset.fbMatchConfirmed;

      if (button) {
        button.disabled = false;
        button.removeAttribute('aria-busy');
      }
      if (label) label.textContent = originalLabel;

      window.FindBackMatchingGuard?.restore?.(form);
      showRequestError();
    }
  }

  function mountFeedback() {
    lifecycle?.abort();
    lifecycle = new AbortController();
    const { signal } = lifecycle;

    const toast = document.querySelector('[data-fb-matching-toast]');
    if (toast) {
      const dismiss = () => toast.remove();
      const timer = toast.classList.contains('is-error')
        ? null
        : window.setTimeout(dismiss, 8000);

      toast.querySelector('[data-fb-matching-toast-close]')?.addEventListener('click', () => {
        if (timer) window.clearTimeout(timer);
        dismiss();
      }, { signal });
    }

    const form = document.querySelector('form[data-fb-match-generate]');
    const dialog = document.getElementById('fb-match-confirm');
    if (!form || !dialog?.showModal || !form.requestSubmit) return;

    form.dataset.fbConfirmationBound = '1';
    let approved = false;
    let sent = false;
    let submitter;
    const button = form.querySelector('button[type="submit"]');
    const label = button?.querySelector('span');
    const originalLabel = label?.textContent?.trim() || 'Jalankan Pencocokan';

    form.addEventListener('submit', (event) => {
      if (event.defaultPrevented) return;

      if (sent) {
        event.preventDefault();
        return;
      }

      if (approved) {
        // Confirmed submission is handled with fetch, not a full-page POST.
        event.preventDefault();
        if (sent) return;

        sent = true;
        if (button) {
          button.disabled = true;
          button.setAttribute('aria-busy', 'true');
        }
        if (label) label.textContent = 'Memproses…';

        void submitMatchingWithoutNavigation(form, button, label, originalLabel, () => { sent = false; });
        return;
      }

      event.preventDefault();
      if (dialog.open) return;

      submitter = event.submitter;
      dialog.showModal();
    }, { signal });

    dialog.querySelector('[data-fb-match-accept]')?.addEventListener('click', () => {
      if (!dialog.open || sent) return;

      dialog.close();
      approved = true;
      form.dataset.fbMatchConfirmed = '1';

      try {
        form.requestSubmit(submitter || undefined);
      } finally {
        approved = false;
        if (form.dataset.fbMatchConfirmed === '1') {
          delete form.dataset.fbMatchConfirmed;
        }
      }
    }, { signal });

    window.addEventListener('pageshow', (event) => {
      if (!event.persisted) return;

      sent = false;
      form.dataset.submitting = '0';
      if (window.FindBackMatchingGuard?.restore) {
        window.FindBackMatchingGuard.restore(form);
      } else {
        if (button) button.disabled = false;
        if (label) label.textContent = originalLabel;
      }
    }, { signal });
  }

  mountFeedback();
  document.addEventListener('fb:admin-page', mountFeedback);
})();
