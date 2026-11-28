document.addEventListener('DOMContentLoaded', () => {
    const dialog = document.getElementById('fb-claim-preview');
    if (!dialog || typeof dialog.showModal !== 'function') return;
    const img = dialog.querySelector('img');
    const error = dialog.querySelector('.fb-claim-preview-body p');
    const download = dialog.querySelector('[data-preview-download]');
    let trigger, previousOverflow;
    // Fit the dialog to the natural image ratio, bounded by the viewport.
    function fitPreview() {
        if (!dialog.open) return;
        const mobile = window.innerWidth <= 600;
        const viewportWidth = document.documentElement.clientWidth;
        const viewportHeight = window.visualViewport?.height || window.innerHeight;
        const head = dialog.querySelector('.fb-claim-preview-head');
        const maxWidth = Math.max(1, viewportWidth - (mobile ? 20 : 24));
        const maxHeight = Math.max(1, Math.floor(viewportHeight * (mobile ? .88 : .90)));
        const ratio = img.naturalWidth && img.naturalHeight ? img.naturalWidth / img.naturalHeight : 0;
        // Reserve space for the title and accessible action buttons.
        dialog.style.setProperty('--fb-preview-width', `${Math.min(maxWidth, Math.max(300, ratio ? Math.min(img.naturalWidth, maxWidth - 16, Math.max(1, maxHeight - 100) * ratio) + 16 : 340))}px`);
        const bodyHeight = Math.max(1, maxHeight - head.offsetHeight);
        dialog.style.setProperty('--fb-preview-body', `${bodyHeight}px`);
        dialog.style.setProperty('--fb-preview-image', `${Math.max(1, bodyHeight - 16)}px`);
    }
    img.addEventListener('load', fitPreview);
    window.addEventListener('resize', fitPreview);
    window.visualViewport?.addEventListener('resize', fitPreview);
    document.querySelectorAll('[data-claim-preview]').forEach(link => {
        link.addEventListener('click', event => {
            event.preventDefault();
            trigger = link;
            dialog.querySelector('h2').textContent = link.dataset.claimPreview;
            error.hidden = true;
            img.hidden = false;
            dialog.style.removeProperty('--fb-preview-width');
            img.src = link.href;
            download.href = link.href;
            dialog.showModal();
            fitPreview();
            previousOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
        });
    });
    img.addEventListener('error', () => { img.hidden = true; error.hidden = false; });
    dialog.querySelector('[data-preview-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
    dialog.addEventListener('close', () => {
        document.body.style.overflow = previousOverflow || '';
        img.removeAttribute('src');
        trigger?.focus({preventScroll:true});
    });
});
