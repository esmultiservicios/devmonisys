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
