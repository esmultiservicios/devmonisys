window.addEventListener('pageshow', () => {
    const field = document.querySelector('.access-content form:not([hidden]) input:not([type="hidden"])');
    if (matchMedia('(min-width: 861px)').matches) field?.focus({preventScroll: true});
    window.scrollTo({top: 0, behavior: 'instant'});
});

document.addEventListener('click', event => {
    const button = event.target.closest('[data-access-password]');
    if (!button) return;
    const input = document.getElementById(button.getAttribute('aria-controls'));
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    const label = show ? 'Ocultar contraseña' : 'Mostrar contraseña';
    button.setAttribute('aria-label', label);
    button.title = label;
    button.firstElementChild.className = show ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye';
});

for (const form of document.querySelectorAll('.access-content form')) {
    const eyes = [...form.querySelectorAll('[data-access-password]')];
    const action = form.querySelector('button[type="submit"]');
    if (!eyes.length || !action) continue;

    form.classList.add('access-password-order');
    const fields = eyes.map(eye => eye.closest('.ms-field'));
    fields.forEach(field => { field.dataset.passwordField = ''; });
    action.after(...eyes);

    function positionEyes() {
        const formRect = form.getBoundingClientRect();
        fields.forEach((field, index) => {
            if (!field.getClientRects().length) return;
            const rect = field.getBoundingClientRect();
            eyes[index].style.setProperty('--eye-x', (rect.right - formRect.left - 7) + 'px');
            eyes[index].style.setProperty('--eye-y', (rect.top + rect.height / 2 - formRect.top) + 'px');
        });
    }

    const observer = new ResizeObserver(positionEyes);
    observer.observe(form);
    fields.forEach(field => observer.observe(field));
    window.addEventListener('pageshow', positionEyes);
    positionEyes();
}
