const registration = document.querySelector('#registroForm');
const confirmation = document.querySelector('#confirmPassword');
const password = registration.elements.pass;
const status = document.querySelector('#registrationStatus');
for (const field of [confirmation, password]) {
    field.addEventListener('input', () => {
        status.hidden = true;
        confirmation.removeAttribute('aria-invalid');
    });
}
registration.addEventListener('submit', async event => {
    event.preventDefault();
    if (password.value !== confirmation.value) {
        status.textContent = 'Las contraseñas no coinciden.';
        status.hidden = false;
        confirmation.setAttribute('aria-invalid', 'true');
        confirmation.focus();
        accessNotice('warning', status.textContent);
        return;
    }
    const button = registration.querySelector('button[type=submit]');
    button.disabled = true;
    const notice = accessNotice('loading', 'Registrando empresa…');
    try {
        const response = await fetch(registration.action, {method: 'POST', body: new FormData(registration)});
        const {message} = await response.json();
        notice.update(response.ok ? 'success' : 'error', message);
        if (response.ok) registration.reset();
    } catch {
        notice.update('error', 'No pudimos registrar la empresa. Inténtalo más tarde.');
    } finally {
        button.disabled = false;
    }
});
