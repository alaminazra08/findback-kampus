<style>
.fb-description-counter-wrap {
    position: relative;
    display: block;
    width: 100%;
    min-width: 0;
}
.fb-description-counter-wrap textarea {
    box-sizing: border-box;
    display: block;
    width: 100%;
    max-width: 100%;
    min-width: 0;
    padding-bottom: 30px !important;
}
.fb-description-counter {
    position: absolute;
    right: 11px;
    bottom: 9px;
    z-index: 2;
    margin: 0;
    padding: 0;
    color: #8a7b82;
    background: transparent;
    font-size: 11px;
    line-height: 1.2;
    font-weight: 500;
    pointer-events: none;
    white-space: nowrap;
}
@media (max-width: 600px) {
    .fb-description-counter-wrap textarea { padding-bottom: 30px !important; }
    .fb-description-counter { right: 10px; bottom: 8px; font-size: 10px; }
}
</style>
<script>
(function () {
    function updateDescriptionCounter(field) {
        if (!field || !field.matches('[data-description-counter]')) return;
        var wrap = field.closest('.fb-description-counter-wrap');
        if (!wrap) return;
        var counter = wrap.querySelector('[data-description-count]');
        if (counter) counter.textContent = (field.value || '').length + '/300';
    }

    document.addEventListener('input', function (event) {
        updateDescriptionCounter(event.target);
    });

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-description-counter]').forEach(updateDescriptionCounter);
    });

    if (document.readyState !== 'loading') {
        document.querySelectorAll('[data-description-counter]').forEach(updateDescriptionCounter);
    }
})();
</script>
