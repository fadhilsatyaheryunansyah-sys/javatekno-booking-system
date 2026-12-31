

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.classList.contains('is-loading')) {
        return;
    }

    const submit = form.querySelector('[type="submit"]');
    if (!submit) {
        return;
    }

    form.classList.add('is-loading');
    submit.disabled = true;
    submit.dataset.originalText ??= submit.textContent.trim();
    submit.textContent = 'Memproses...';
});

if (document.querySelector('[data-scanner]')) {
    import('./scanner');
}
