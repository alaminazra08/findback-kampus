// Legacy page helper kept safe for older cached templates.
// Never target the first button in the form: that is the Cancel button.
window.addEventListener("pageshow", function () {
    var button = document.querySelector("#report-revision-form [data-revision-submit]");
    if (!button) return;
    button.classList.remove("is-loading");
    var label = button.querySelector("[data-submit-label]");
    if (label) label.textContent = "Kirim Perbaikan";
});
