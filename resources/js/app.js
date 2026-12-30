const header = document.querySelector('[data-site-header]');
const toggle = document.querySelector('[data-nav-toggle]');

if (header && toggle) {
    toggle.addEventListener('click', () => {
        const open = header.classList.toggle('open');
        toggle.setAttribute('aria-expanded', String(open));
        toggle.textContent = open ? '×' : '☰';
    });
}
