(() => {
    'use strict';

    const initializedInputs = new WeakSet();
    const activeCleanups = new Set();

    function initializeClaimHandoverCamera() {
        const fileInput = document.getElementById('handover_evidence');
        const cameraButton = document.getElementById('fh-open-camera');
        const fileLabel = document.getElementById('fh-open-file');
        const preview = document.getElementById('fh-evidence-preview');
        const previewImage = document.getElementById('fh-evidence-preview-image');
        const fileName = document.getElementById('fh-evidence-file-name');
        const clearButton = document.getElementById('fh-evidence-clear');
        const cameraModal = document.getElementById('fh-camera-modal');
        const video = document.getElementById('fh-camera-video');
        const cameraMessage = document.getElementById('fh-camera-message');
        const captureButton = document.getElementById('fh-camera-capture');

        if (!fileInput || !cameraButton || !fileLabel || !preview || initializedInputs.has(fileInput)) return;
        initializedInputs.add(fileInput);

        let previewUrl = null;
        let cameraStream = null;
        const normalAccept = 'image/jpeg,image/png,application/pdf';

        const stopCamera = () => {
            if (cameraStream) {
                cameraStream.getTracks().forEach(track => track.stop());
                cameraStream = null;
            }
            if (video) video.srcObject = null;
        };

        const cleanup = () => {
            stopCamera();
            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
                previewUrl = null;
            }
            activeCleanups.delete(cleanup);
        };
        activeCleanups.add(cleanup);

        const closeCamera = () => {
            stopCamera();
            if (cameraModal) cameraModal.hidden = true;
            document.body.classList.remove('fh-camera-open');
            cameraButton.focus();
        };

        const showCameraError = message => {
            if (!cameraMessage || !video || !captureButton) return;
            cameraMessage.textContent = message;
            cameraMessage.hidden = false;
            video.hidden = true;
            captureButton.disabled = true;
        };

        const openCamera = async () => {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                alert('Kamera tidak didukung oleh browser ini. Buka aplikasi melalui localhost/HTTPS dan izinkan akses kamera.');
                return;
            }

            if (!cameraModal || !cameraMessage || !video || !captureButton) return;
            cameraModal.hidden = false;
            document.body.classList.add('fh-camera-open');
            cameraMessage.hidden = true;
            video.hidden = false;
            captureButton.disabled = true;

            try {
                try {
                    cameraStream = await navigator.mediaDevices.getUserMedia({
                        audio: false,
                        video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 960 } }
                    });
                } catch (firstError) {
                    cameraStream = await navigator.mediaDevices.getUserMedia({ audio: false, video: true });
                }

                video.style.transform = 'none';
                video.style.webkitTransform = 'none';
                video.srcObject = cameraStream;
                await video.play();
                captureButton.disabled = false;
            } catch (error) {
                let message = 'Kamera tidak dapat dibuka. Pastikan kamera tersedia dan izin kamera diberikan kepada browser.';
                if (error && (error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError')) {
                    message = 'Izin kamera ditolak. Izinkan akses kamera melalui pengaturan situs di sebelah alamat browser, lalu coba lagi.';
                } else if (error && error.name === 'NotFoundError') {
                    message = 'Kamera tidak ditemukan pada perangkat ini. Gunakan tombol Pilih File.';
                } else if (error && error.name === 'NotReadableError') {
                    message = 'Kamera sedang digunakan aplikasi lain. Tutup aplikasi tersebut lalu coba lagi.';
                }
                showCameraError(message);
                stopCamera();
            }
        };

        const showFile = file => {
            if (!file) return false;
            if (!['image/jpeg', 'image/png', 'application/pdf'].includes(file.type)) {
                alert('Pilih foto JPG/PNG atau dokumen PDF.');
                fileInput.value = '';
                return false;
            }
            if (file.size > 5 * 1024 * 1024) {
                alert('Ukuran bukti maksimal 5 MB.');
                fileInput.value = '';
                return false;
            }
            fileName.textContent = file.name || 'Foto bukti serah terima';
            const isImage = file.type.startsWith('image/');
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = isImage ? URL.createObjectURL(file) : null;
            previewImage.hidden = !isImage;
            previewImage.src = previewUrl || '';
            preview.hidden = false;
            return true;
        };

        cameraButton.addEventListener('click', openCamera);
        fileLabel.addEventListener('click', () => {
            fileInput.setAttribute('accept', normalAccept);
            fileInput.removeAttribute('capture');
        });

        captureButton?.addEventListener('click', () => {
            if (!video?.videoWidth || !video?.videoHeight) {
                alert('Kamera belum siap. Tunggu beberapa saat lalu coba kembali.');
                return;
            }

            const canvas = document.createElement('canvas');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            const context = canvas.getContext('2d');
            context.setTransform(1, 0, 0, 1, 0, 0);
            context.drawImage(video, 0, 0, canvas.width, canvas.height);

            canvas.toBlob(blob => {
                if (!blob) {
                    alert('Foto gagal diambil. Silakan coba kembali.');
                    return;
                }

                const capturedFile = new File(
                    [blob],
                    'bukti-serah-terima-' + new Date().toISOString().replace(/[:.]/g, '-') + '.jpg',
                    { type: 'image/jpeg', lastModified: Date.now() }
                );

                if (capturedFile.size > 5 * 1024 * 1024) {
                    alert('Ukuran foto lebih dari 5 MB. Ambil ulang foto dengan resolusi lebih rendah atau dekatkan objek.');
                    return;
                }

                try {
                    const transfer = new DataTransfer();
                    transfer.items.add(capturedFile);
                    fileInput.files = transfer.files;
                    fileInput.setAttribute('accept', normalAccept);
                    showFile(capturedFile);
                    closeCamera();
                } catch (error) {
                    alert('Browser tidak mendukung penyimpanan hasil kamera. Silakan gunakan Pilih File.');
                }
            }, 'image/jpeg', 0.88);
        });

        cameraModal?.querySelectorAll('[data-camera-close]').forEach(button => {
            button.addEventListener('click', closeCamera);
        });

        fileInput.addEventListener('change', () => {
            showFile(fileInput.files && fileInput.files[0]);
            fileInput.setAttribute('accept', normalAccept);
        });

        clearButton?.addEventListener('click', () => {
            fileInput.value = '';
            preview.hidden = true;
            previewImage.src = '';
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        });

        fileInput.closest('form')?.addEventListener('submit', event => {
            if (!fileInput.files?.length) {
                event.preventDefault();
                alert('Ambil foto atau pilih file bukti serah terima terlebih dahulu.');
                cameraButton.focus();
            }
        });

        cameraModal?.addEventListener('keydown', event => {
            if (event.key === 'Escape' && cameraModal && !cameraModal.hidden) closeCamera();
        });
    }

    function cleanupClaimCamera() {
        for (const cleanup of [...activeCleanups]) cleanup();
        document.body.classList.remove('fh-camera-open');
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeClaimHandoverCamera, { once: true });
    } else {
        initializeClaimHandoverCamera();
    }

    document.addEventListener('fb:admin-page', initializeClaimHandoverCamera);
    document.addEventListener('fb:admin-before-swap', cleanupClaimCamera);
    window.addEventListener('pagehide', cleanupClaimCamera);
})();