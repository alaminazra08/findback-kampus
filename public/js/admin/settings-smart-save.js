(() => {
  'use strict';

  function init() {
    const root = document.querySelector('.fb-settings');
    if (!root || root.dataset.smartSaveReady === '1') return;

    const form = root.querySelector('form.fb-settings-form');
    const toast = root.querySelector('#fb-settings-toast');
    const button = form?.querySelector('button[type="submit"]');
    if (!form || !toast || !button) return;

    root.dataset.smartSaveReady = '1';
    const title = toast.querySelector('#fb-settings-toast-title');
    const message = toast.querySelector('#fb-settings-toast-message');
    const close = toast.querySelector('#fb-settings-toast-close');
    const state = form.querySelector('[data-settings-state]');
    const originalButton = button.innerHTML;

    const snapshot = (data = new FormData(form)) => JSON.stringify(
      [...data]
        .filter(([key]) => !['_token', '_method'].includes(key))
        .map(([key, value]) => [
          key,
          value instanceof File ? [value.name, value.size, value.lastModified] : value
        ])
    );

    let savedSnapshot = snapshot();
    let toastTimeout = null;
    let buttonTimeout = null;
    let saving = false;

    const updateState = () => {
      if (state) state.textContent = snapshot() === savedSnapshot ? '' : 'Perubahan belum disimpan';
    };

    form.addEventListener('input', updateState);
    form.addEventListener('change', updateState);

    function dismiss() {
      toast.classList.remove('is-visible');
      clearTimeout(toastTimeout);
      toastTimeout = setTimeout(() => {
        if (!toast.classList.contains('is-visible')) toast.hidden = true;
      }, 230);
    }

    function show(kind, heading, detail) {
      clearTimeout(toastTimeout);
      toast.hidden = false;
      toast.classList.toggle('is-error', kind === 'error');
      toast.setAttribute('role', kind === 'error' ? 'alert' : 'status');
      title.textContent = heading;
      message.textContent = detail;
      requestAnimationFrame(() => toast.classList.add('is-visible'));
      if (kind !== 'error') toastTimeout = setTimeout(dismiss, 4500);
    }

    function setSaving(active) {
      saving = active;
      button.disabled = active;
      button.setAttribute('aria-busy', active ? 'true' : 'false');
      if (active) {
        button.innerHTML = '<span>Menyimpan...</span>';
      } else {
        button.innerHTML = originalButton;
      }
    }

    close?.addEventListener('click', dismiss);

    if (toast.dataset.flashSuccess === '1') {
      show('success', 'Pengaturan berhasil disimpan', 'Perubahan telah diterapkan ke sistem.');
      toast.dataset.flashSuccess = '0';
    }

    form.addEventListener('invalid', (event) => {
      const section = event.target.closest('details.fb-settings-section');
      if (section) section.open = true;
    }, true);

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (saving || !form.reportValidity()) return;

      const payload = new FormData(form);
      setSaving(true);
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
        savedSnapshot = snapshot(payload);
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
