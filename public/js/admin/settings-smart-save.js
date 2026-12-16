(() => {
  'use strict';

  function init() {
    const root = document.querySelector('.fb-settings');
    if (!root || root.dataset.smartSaveReady === '1') return;

    const form = root.querySelector('form.fb-settings-form');
    const button = form?.querySelector('button[type="submit"]');
    if (!form || !button) return;

    root.dataset.smartSaveReady = '1';
    const state = form.querySelector('[data-settings-state]');
    const thresholdInput = form.querySelector('[data-fb-auto-sync-threshold]');
    let savedThreshold = thresholdInput?.value ?? null;
    const originalButton = button.innerHTML;

    const snapshot = (data = new FormData(form)) => JSON.stringify(
      [...data]
        .filter(([key]) => !['_token', '_method'].includes(key))
        .map(([key, value]) => [
          key,
          value instanceof File ? (value.name ? [value.name, value.size, value.lastModified] : '') : value
        ])
    );

    let savedSnapshot = snapshot();
    let buttonTimeout = null;
    let saving = false;

    const updateState = () => {
      if (state) state.textContent = snapshot() === savedSnapshot ? '' : 'Perubahan belum disimpan';
    };

    form.addEventListener('input', updateState);
    form.addEventListener('change', updateState);

    function show(kind, heading, detail) {
      // Use the shared admin toast renderer so one action creates one visible toast.
      window.FindBackAdminToast?.show({
        title: heading,
        message: detail,
        tone: kind === 'error' ? 'error' : 'success',
        activity: /ambang|kandidat|pencocokan/i.test(`${heading} ${detail}`) ? 'matching' : 'activity',
        duration: kind === 'error' ? 8000 : 4500,
      });
    }

    function setSaving(active, thresholdChanged = false) {
      saving = active;
      button.disabled = active;
      button.setAttribute('aria-busy', active ? 'true' : 'false');
      if (active) {
        button.innerHTML = thresholdChanged
          ? '<span>Menyimpan &amp; menyinkronkan...</span>'
          : '<span>Menyimpan...</span>';
      } else {
        button.innerHTML = originalButton;
      }
    }

    form.addEventListener('invalid', (event) => {
      const section = event.target.closest('details.fb-settings-section');
      if (section) section.open = true;
    }, true);

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (saving || !form.reportValidity()) return;

      const payload = new FormData(form);
      const thresholdChanged = thresholdInput && thresholdInput.value !== savedThreshold;
      setSaving(true, Boolean(thresholdChanged));
      clearTimeout(buttonTimeout);

      try {
        const response = await fetch(form.action, {
          method: 'POST',
          body: payload,
          credentials: 'same-origin',
          headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          }
        });

        const contentType = response.headers.get('content-type') || '';
        const data = contentType.includes('application/json')
          ? await response.json()
          : {};

        if (!response.ok) {
          const fieldName = Object.keys(data.errors || {})[0];
          const field = fieldName ? form.elements.namedItem(fieldName) : null;
          const section = field instanceof HTMLElement
            ? field.closest('details.fb-settings-section')
            : null;
          if (section) section.open = true;
          if (field instanceof HTMLElement) field.focus();
          const firstError = data.errors && Object.values(data.errors).flat()[0];
          throw new Error(firstError || data.message || (
            response.status === 419
              ? 'Sesi berakhir. Muat ulang halaman lalu coba lagi.'
              : 'Pengaturan belum berhasil disimpan. Silakan coba lagi.'
          ));
        }

        if (!contentType.includes('application/json') || typeof data.message !== 'string') {
          throw new Error('Respons server tidak sesuai. Periksa koneksi dan sesi login.');
        }

        // Tetap di halaman yang sama: scroll, accordion, dan nilai input tidak di-reset.
        // Banner upload/reset is a one-shot action; preserve any newer selection.
        const bannerInput = form.elements.namedItem('social_banner_upload');
        const bannerReset = form.elements.namedItem('social_banner_reset');
        const submittedBanner = payload.get('social_banner_upload');
        if (bannerInput instanceof HTMLInputElement && submittedBanner instanceof File) {
          const current = bannerInput.files?.[0];
          if (!current || (current.name === submittedBanner.name && current.size === submittedBanner.size
              && current.lastModified === submittedBanner.lastModified)) {
            bannerInput.value = '';
          }
          payload.set('social_banner_upload', '');
        }
        if (bannerReset instanceof HTMLInputElement && payload.has('social_banner_reset')) {
          if (bannerReset.checked) bannerReset.checked = false;
          payload.delete('social_banner_reset');
        }
        savedSnapshot = snapshot(payload);
        if (thresholdInput) savedThreshold = thresholdInput.value;
        updateState();
        show('success', 'Pengaturan berhasil disimpan', data.message);
        button.innerHTML = '<span>✓ Tersimpan</span>';
        buttonTimeout = setTimeout(() => {
          if (!saving) button.innerHTML = originalButton;
        }, 1400);
      } catch (error) {
        show('error', 'Gagal menyimpan pengaturan', error.message || 'Periksa koneksi dan coba lagi.');
      } finally {
        setSaving(false);
        if (buttonTimeout) {
          clearTimeout(buttonTimeout);
          button.innerHTML = originalButton;
          buttonTimeout = setTimeout(() => {
            if (!saving) button.innerHTML = originalButton;
          }, 1400);
        }
      }
    });
  }

  init();
  document.addEventListener('fb:admin-page', init);
})();
