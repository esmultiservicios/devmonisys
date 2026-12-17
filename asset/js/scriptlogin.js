const loginForm = document.querySelector('#loginForm');
const password = document.querySelector('#password');
const loginError = document.querySelector('#loginError');
const loginStatus = document.querySelector('#loginStatus');


loginForm.addEventListener('submit', async event => {
    event.preventDefault();
    const button = loginForm.querySelector('button[type=submit]');
    if (button.disabled) return;
    button.disabled = true;
    button.querySelector('span').textContent = 'Ingresando…';
    loginStatus.textContent = 'Verificando credenciales.';
    loginError.hidden = true;
    const notice = accessNotice('loading', 'Verificando credenciales…');
    try {
        const response = await fetch(loginForm.action, {method: 'POST', body: new FormData(loginForm)});
        if (!response.ok) throw new Error();
        const {message} = await response.json();
        if (message === 'challenge') { notice.update('success', 'Contraseña comprobada.'); window.location.assign('verificar.php'); return; }
        if (message === 'success') {
            notice.update('success', 'Sesión iniciada.'); window.location.assign('frontend/inicio.php');
            return;
        }
        loginError.textContent = /expirado/i.test(message || '')
            ? 'Tu periodo de prueba ha expirado.'
            : 'El correo o la contraseña no son correctos. Revisa tus datos e inténtalo de nuevo.';
    } catch {
        loginError.textContent = 'No pudimos iniciar sesión. Inténtalo de nuevo en unos minutos.';
    }
    notice.update('error', loginError.textContent);
    loginError.hidden = false;
    loginStatus.textContent = '';
    button.querySelector('span').textContent = 'Ingresar';
    button.disabled = false;
    password.focus();
});
