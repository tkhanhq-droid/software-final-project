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
document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', event => {
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
}));
document.querySelectorAll('form[data-confirm-inactive]').forEach(form => form.addEventListener('submit', event => {
    if (form.elements.status.value === 'INACTIVE' && !window.confirm('Ngừng hoạt động tài khoản này? Nhân viên sẽ không thể đăng nhập. Lịch sử công và lương vẫn được giữ.')) event.preventDefault();
}));
const reviewForm = document.querySelector('form[data-review-confirm]');
if (reviewForm) {
    const decision = reviewForm.elements.decision;
    const note = reviewForm.elements.review_note;
    const updateRequired = () => { note.required = decision.value === 'REJECTED'; };
    decision.addEventListener('change', updateRequired);
    updateRequired();
    reviewForm.addEventListener('submit', event => {
        const text = decision.value === 'APPROVED' ? 'Duyệt đơn này và cập nhật số dư phép của nhân viên?' : 'Từ chối đơn này và gửi lý do cho nhân viên?';
        if (!window.confirm(text)) event.preventDefault();
    });
}
