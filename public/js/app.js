document.querySelector('.menu-toggle')?.addEventListener('click', function () {
    const open = this.getAttribute('aria-expanded') !== 'true';
    this.setAttribute('aria-expanded', String(open));
    document.body.classList.toggle('menu-open', open);
});
document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && document.body.classList.contains('menu-open')) {
        document.body.classList.remove('menu-open');
        const toggle = document.querySelector('.menu-toggle');
        toggle?.setAttribute('aria-expanded', 'false');
        toggle?.focus();
    }
});
document.querySelectorAll('[data-print]').forEach(button => button.addEventListener('click', () => window.print()));
const reviewForm = document.querySelector('form[action*="/leave/"] select[name="decision"]')?.form;
if (reviewForm) {
    const decision = reviewForm.elements.decision;
    const note = reviewForm.elements.review_note;
    const updateRequired = () => { note.required = decision.value === 'REJECTED'; };
    decision.addEventListener('change', updateRequired);
    updateRequired();
}
