(() => {
    const init = () => {
        const modal = document.querySelector('#fb-revision-dialog');
        const openButton = document.querySelector('[data-revision-open]');
        if (!modal || !openButton) return;

        const dialog = modal.querySelector('[role="dialog"]');
        const closeButtons = modal.querySelectorAll('[data-revision-close]');
        const fileInput = modal.querySelector('#fb-revision-photo');
        const fileLabel = modal.querySelector('[data-revision-file-label]');
        const form = modal.querySelector('#report-revision-form');
        const submitButton = modal.querySelector('[data-revision-submit]');
        const responseNote = modal.querySelector('[data-revision-response-note]');
        const responseCounter = modal.querySelector('[data-revision-response-counter]');
        const MAX_FILE_SIZE = 5 * 1024 * 1024;
        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        const allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        let invalidFileSelected = false;
        let validationSequence = 0;
        let previousFocus = null;

        const clearFileError = () => {
            invalidFileSelected = false;
            fileInput?.setCustomValidity('');
            updateSubmitState();
        };

        const rejectFile = message => {
            invalidFileSelected = true;
            if (fileInput) {
                fileInput.value = '';
                fileInput.setCustomValidity(message);
                // Gunakan validasi native browser seperti pada formulir upload barang.
                // Pesan tampil sebagai tooltip, tanpa menambah tinggi/ruang pada modal.
                fileInput.reportValidity();
            }
            if (fileLabel) fileLabel.textContent = 'Pilih foto baru';
            updateSubmitState();
        };

        const updateResponseCounter = () => {
            if (!responseNote || !responseCounter) return;
            const value = responseNote.value;
            const count = value.trim().length;
            const limit = Number(responseNote.maxLength) || 300;
            const minimum = Number(responseNote.minLength) || 10;

            if (count < minimum) {
                responseCounter.textContent = `${count}/${minimum} karakter minimum · kurang ${minimum - count}`;
                responseCounter.classList.add('is-minimum');
            } else {
                responseCounter.textContent = `${value.length}/${limit}`;
                responseCounter.classList.remove('is-minimum');
            }

            responseCounter.classList.toggle('is-limit', value.length >= limit);
            responseNote.setCustomValidity(
                count < minimum
                    ? `Catatan perbaikan minimal ${minimum} karakter (di luar spasi).`
                    : ''
            );
        };

        const updateSubmitState = () => {
            if (!submitButton || !form) return;
            updateResponseCounter();
            submitButton.disabled = invalidFileSelected || !form.checkValidity();
            submitButton.setAttribute('aria-disabled', String(submitButton.disabled));
        };

        const validateImage = async file => {
            if (!file) return 'Pilih foto yang valid.';
            const extension = (file.name.split('.').pop() || '').toLowerCase();

            if (!allowedExtensions.includes(extension) ||
                (file.type && !allowedTypes.includes(file.type))) {
                return 'Format foto tidak didukung. Gunakan JPG, JPEG, PNG, atau WEBP.';
            }
            if (file.size > MAX_FILE_SIZE) {
                return 'Ukuran foto melebihi 5 MB. Pilih foto yang lebih kecil.';
            }
            if (file.size === 0) {
                return 'File foto kosong atau rusak. Pilih foto lain.';
            }

            try {
                if ('createImageBitmap' in window) {
                    const bitmap = await createImageBitmap(file);
                    bitmap.close();
                } else {
                    await new Promise((resolve, reject) => {
                        const image = new Image();
                        const url = URL.createObjectURL(file);
                        image.onload = () => { URL.revokeObjectURL(url); resolve(); };
                        image.onerror = () => { URL.revokeObjectURL(url); reject(new Error('invalid image')); };
                        image.src = url;
                    });
                }
            } catch (_) {
                return 'File bukan gambar yang valid atau foto rusak. Pilih foto lain.';
            }
            return '';
        };

        const open = () => {
            previousFocus = document.activeElement;
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('fb-revision-modal-open');
            openButton.setAttribute('aria-expanded', 'true');
            updateSubmitState();
            window.requestAnimationFrame(() => dialog?.focus());
        };

        const close = () => {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('fb-revision-modal-open');
            openButton.setAttribute('aria-expanded', 'false');
            previousFocus?.focus?.();
        };

        const bindCounter = (inputSelector, counterSelector) => {
            const input = modal.querySelector(inputSelector);
            const counter = modal.querySelector(counterSelector);
            if (!input || !counter) return;

            const update = () => {
                const count = input.value.length;
                const limit = Number(input.maxLength) || 300;
                counter.textContent = `${count}/${limit}`;
                counter.classList.toggle('is-limit', count >= limit);
                updateSubmitState();
            };
            input.addEventListener('input', update);
            update();
        };

        bindCounter('[data-revision-description]', '[data-revision-description-counter]');
        responseNote?.addEventListener('input', updateSubmitState);
        responseNote?.addEventListener('change', updateSubmitState);

        openButton.addEventListener('click', open);
        closeButtons.forEach(button => button.addEventListener('click', close));

        dialog?.querySelectorAll('input, textarea').forEach(field => {
            field.addEventListener('input', updateSubmitState);
            field.addEventListener('change', updateSubmitState);
        });

        document.addEventListener('keydown', event => {
            if (!modal.classList.contains('is-open')) return;
            if (event.key === 'Escape') {
                event.preventDefault();
                close();
                return;
            }
            if (event.key === 'Tab') {
                const focusable = [...dialog.querySelectorAll('button:not(:disabled),input:not(:disabled),textarea:not(:disabled),[href],[tabindex]:not([tabindex="-1"])')]
                    .filter(element => element.offsetParent !== null);
                if (!focusable.length) return;
                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        });

        fileInput?.addEventListener('change', async () => {
            const file = fileInput.files?.[0];
            const sequence = ++validationSequence;

            fileInput.setCustomValidity('');
            if (!file) {
                if (fileLabel) fileLabel.textContent = 'Pilih foto baru';
                clearFileError();
                return;
            }

            // Tahan tombol selama pemeriksaan file berlangsung.
            invalidFileSelected = true;
            updateSubmitState();

            const error = await validateImage(file);
            if (sequence !== validationSequence) return;

            if (error) {
                rejectFile(error);
                return;
            }

            invalidFileSelected = false;
            fileInput.setCustomValidity('');
            if (fileLabel) fileLabel.textContent = file.name;
            updateSubmitState();
        });

        form?.addEventListener('submit', event => {
            updateSubmitState();
            if (submitButton?.disabled || !form.checkValidity()) {
                event.preventDefault();
                if (fileInput?.validationMessage) {
                    fileInput.reportValidity();
                } else {
                    form.reportValidity();
                }
                return;
            }
            submitButton.disabled = true;
            submitButton.classList.add('is-loading');
            const text = submitButton.querySelector('[data-submit-label]');
            if (text) text.textContent = 'Mengirim perbaikan…';
        });

        window.addEventListener('pageshow', updateSubmitState);
        updateSubmitState();
        if (modal.dataset.autoOpen === 'true') open();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
})();
