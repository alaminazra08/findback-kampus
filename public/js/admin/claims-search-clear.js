/* Accessible clear control for the claims search field. */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-claim-search-input]').forEach((input) => {
        const wrapper = input.closest('.fb-claim-search');
        const clear = wrapper?.querySelector('[data-claim-search-clear]');
        if (!clear) return;

        const sync = () => { clear.hidden = input.value.length === 0; };
        input.addEventListener('input', sync);
        clear.addEventListener('click', () => {
            input.value = '';
            sync();
            input.focus();
        });
        sync();
    });
});
