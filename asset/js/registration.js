const registration = document.querySelector('#registroForm');
const registrationStatus = document.querySelector('#registrationStatus');
registration.addEventListener('submit', async event => {
    event.preventDefault();
    const button = registration.querySelector('button[type=submit]');
    if (button.disabled) return;
    registrationStatus.hidden = false;
    if (registration.elements.pass.value !== document.querySelector('#confirmPassword').value) {
        registrationStatus.textContent = 'Las contraseñas no coinciden.';
        document.querySelector('#confirmPassword').focus();
        return;
    }
    button.disabled = true;
    registrationStatus.textContent = 'Registrando empresa…';
    try {
        const response = await fetch(registration.action, {method: 'POST', body: new FormData(registration)});
        if (!response.ok) throw new Error();
        const message = (await response.text()).trim();
        if (message === 'success') {
            registration.reset();
            registrationStatus.textContent = 'Empresa registrada. Ya puedes iniciar sesión.';
        } else {
            registrationStatus.textContent = message.replace(/^error(?:-existe)?:\s*/, '') || 'No se pudo registrar la empresa.';
        }
    } catch {
        registrationStatus.textContent = 'No pudimos registrar la empresa. Inténtalo más tarde.';
    } finally {
        button.disabled = false;
    }
});
