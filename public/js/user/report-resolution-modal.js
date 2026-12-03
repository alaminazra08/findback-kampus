(() => {
    const init = () => {
        const modal = document.querySelector('#fb-resolution-dialog');
        const openButton = document.querySelector('[data-resolution-open]');
        if (!modal || !openButton) return;

        const dialog = modal.querySelector('[role="dialog"]');
        const closeButtons = modal.querySelectorAll('[data-resolution-close]');
        const fileInput = modal.querySelector('[data-resolution-file]');
        const dropzone = modal.querySelector('[data-resolution-dropzone]');
        const preview = modal.querySelector('[data-resolution-preview]');
        const fileName = modal.querySelector('[data-resolution-file-name]');
        const removeButton = modal.querySelector('[data-resolution-remove]');
        const fileError = modal.querySelector('[data-resolution-file-error]');
        const description = modal.querySelector('[data-resolution-description]');
        const counter = modal.querySelector('[data-resolution-counter]');
        const form = modal.querySelector('.fb-resolution-form');
        const submitButton = modal.querySelector('[data-resolution-submit]');
        let previousFocus = null;
        let invalidFileSelected = false;
        let validationSequence = 0;
        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        const allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        const MAX_FILE_SIZE = 5 * 1024 * 1024;

        const updateSubmitState = () => {
            if (!form || !submitButton) return;
            submitButton.disabled = invalidFileSelected || !form.checkValidity();
            submitButton.setAttribute('aria-disabled', String(submitButton.disabled));
        };

        const showFileError = message => {
            if (!fileError) return;
            fileError.textContent = message;
            fileError.hidden = false;
        };

        const clearFileError = () => {
            if (!fileError) return;
            fileError.textContent = '';
            fileError.hidden = true;
        };

        const open = () => {
            previousFocus = document.activeElement;
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('fb-resolution-modal-open');
            openButton.setAttribute('aria-expanded', 'true');
            window.setTimeout(() => dialog?.focus(), 20);
        };

        const close = () => {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('fb-resolution-modal-open');
            openButton.setAttribute('aria-expanded', 'false');
            if (previousFocus && typeof previousFocus.focus === 'function') previousFocus.focus();
        };

        const clearPreview = () => {
            if (preview) preview.hidden = true;
            if (fileName) fileName.textContent = 'Nama file';
        };

        const showFile = async file => {
            clearFileError();
            if (!file) {
                invalidFileSelected = false;
                clearPreview();
                updateSubmitState();
                return;
            }

            const sequence = ++validationSequence;
            invalidFileSelected = true;
            updateSubmitState();

            const extension = (file.name.split('.').pop() || '').toLowerCase();
            let error = '';
            if ((file.type && !allowedTypes.includes(file.type)) || !allowedExtensions.includes(extension)) {
                error = 'Format foto tidak didukung. Gunakan JPG, JPEG, PNG, atau WEBP.';
            } else if (file.size > MAX_FILE_SIZE) {
                error = 'Ukuran foto melebihi 5 MB. Pilih foto yang lebih kecil.';
            } else if (file.size === 0) {
                error = 'File foto kosong atau rusak. Pilih foto lain.';
            } else {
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
                    error = 'File bukan gambar yang valid atau foto rusak. Pilih foto lain.';
                }
            }

            if (sequence !== validationSequence) return;
            if (error) {
                showFileError(error);
                if (fileInput) fileInput.value = '';
                clearPreview();
                invalidFileSelected = true;
                updateSubmitState();
                return;
            }

            invalidFileSelected = false;
            clearFileError();
            if (fileName) fileName.textContent = file.name;
            if (preview) preview.hidden = false;
            updateSubmitState();
        };

        openButton.addEventListener('click', open);
        closeButtons.forEach(button => button.addEventListener('click', close));
        document.addEventListener('keydown', event => {
            if (!modal.classList.contains('is-open')) return;
            if (event.key === 'Escape') {
                event.preventDefault();
                close();
            }
            if (event.key === 'Tab' && dialog) {
                const focusable = [...dialog.querySelectorAll('button:not([disabled]),input:not([disabled]),textarea:not([disabled]),[href],[tabindex]:not([tabindex="-1"])')]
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

        if (fileInput) {
            fileInput.addEventListener('change', () => showFile(fileInput.files?.[0]));
            removeButton?.addEventListener('click', () => {
                fileInput.value = '';
                clearPreview();
                invalidFileSelected = false;
                clearFileError();
                updateSubmitState();
            });
        }

        if (dropzone && fileInput) {
            ['dragenter', 'dragover'].forEach(type => dropzone.addEventListener(type, event => {
                event.preventDefault();
                dropzone.classList.add('is-dragover');
            }));
            ['dragleave', 'drop'].forEach(type => dropzone.addEventListener(type, event => {
                event.preventDefault();
                dropzone.classList.remove('is-dragover');
            }));
            dropzone.addEventListener('drop', event => {
                const file = event.dataTransfer?.files?.[0];
                if (!file) return;
                const transfer = new DataTransfer();
                transfer.items.add(file);
                fileInput.files = transfer.files;
                showFile(file);
            });
        }

        if (form && submitButton) {
            form.querySelectorAll('input, textarea').forEach(field => {
                field.addEventListener('input', updateSubmitState);
                field.addEventListener('change', updateSubmitState);
            });
            form.addEventListener('submit', event => {
                updateSubmitState();
                if (submitButton.disabled || !form.reportValidity()) {
                    event.preventDefault();
                    return;
                }
                submitButton.disabled = true;
                submitButton.classList.add('is-loading');
                const label = submitButton.querySelector('span');
                if (label) label.textContent = 'Mengirim...';
            });
            updateSubmitState();
        }

        if (description && counter) {
            const maxLength = Number(description.maxLength) > 0 ? Number(description.maxLength) : 300;
            const updateCounter = () => {
                const used = Math.min(maxLength, description.value.length);
                counter.textContent = `${used}/${maxLength}`;
                counter.setAttribute('aria-label', `${used} dari ${maxLength} karakter`);
                counter.classList.toggle('is-near-limit', used >= Math.floor(maxLength * 0.85) && used < maxLength);
                counter.classList.toggle('is-at-limit', used >= maxLength);
                updateSubmitState();
            };
            description.addEventListener('input', updateCounter);
            updateCounter();
        }

        if (modal.querySelector('.fb-resolution-error')) open();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
})();
