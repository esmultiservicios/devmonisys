const loginForm = document.querySelector('#loginForm');
const password = document.querySelector('#password');
const toggle = document.querySelector('#togglePassword');
const loginError = document.querySelector('#loginError');
const loginStatus = document.querySelector('#loginStatus');

toggle.addEventListener('click', () => {
    const visible = password.type === 'password';
    password.type = visible ? 'text' : 'password';
    toggle.title = visible ? 'Ocultar contraseña' : 'Mostrar contraseña';
    toggle.setAttribute('aria-label', toggle.title);
    toggle.firstElementChild.className = visible ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye';
});

loginForm.addEventListener('submit', async event => {
    event.preventDefault();
    const button = loginForm.querySelector('button[type=submit]');
    if (button.disabled) return;
    button.disabled = true;
    button.querySelector('span').textContent = 'Ingresando…';
    loginStatus.textContent = 'Verificando credenciales.';
    loginError.hidden = true;
    try {
        const response = await fetch(loginForm.action, {method: 'POST', body: new FormData(loginForm)});
        if (!response.ok) throw new Error();
        const {message} = await response.json();
        if (message === 'success') {
            window.location.assign('frontend/inicio.php');
            return;
        }
        loginError.textContent = /expirado/i.test(message || '')
            ? 'Tu periodo de prueba ha expirado.'
            : 'El correo o la contraseña no son correctos. Revisa tus datos e inténtalo de nuevo.';
    } catch {
        loginError.textContent = 'No pudimos iniciar sesión. Inténtalo de nuevo en unos minutos.';
    }
    loginError.hidden = false;
    loginStatus.textContent = '';
    button.querySelector('span').textContent = 'Ingresar';
    button.disabled = false;
    password.focus();
});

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
