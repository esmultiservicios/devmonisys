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
        if (message === 'challenge') { window.location.assign('verificar.php'); return; }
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
