(() => {
    const request = document.querySelector('#recovery-request');
    const reset = document.querySelector('#recovery-reset');
    const status = document.querySelector('#recovery-status');
    let token = '';

    function announce(message, error) {
        status.textContent = message;
        status.classList.toggle('ms-error', error);
        status.hidden = false;
        status.focus();
    }

    function readLink() {
        const fragment = location.hash;
        if (!fragment) {
            return;
        }
        history.replaceState(null, '', location.pathname);
        token = fragment.slice(1);
        const valid = /^[a-f0-9]{64}$/.test(token);
        status.hidden = true;
        reset.reset();
        request.hidden = valid;
        reset.hidden = !valid;
        document.querySelector('#recovery-title').textContent = valid ? 'Nueva contraseña' : 'Recuperar acceso';
        document.querySelector('#recovery-intro').textContent = valid
            ? 'Elige una contraseña de al menos 12 caracteres.'
            : 'Ingresa el correo asociado a tu cuenta.';
        if (valid && matchMedia('(min-width: 861px)').matches) reset.elements.password.focus({preventScroll: true});
        else if (valid) window.scrollTo({top: 0, behavior: 'instant'});
        else announce('El enlace no es válido. Solicita uno nuevo.', true);
    }
    window.addEventListener('hashchange', readLink);
    readLink();

    for (const form of [request, reset]) {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const button = form.querySelector('button[type=submit]');
            if (button.disabled) return;
            button.disabled = true;
            const label = button.textContent;
            button.textContent = form === reset ? 'Guardando…' : 'Enviando…';
            const body = new FormData(form);
            if (form === reset) body.set('token', token);
            const notice = accessNotice('loading', button.textContent);
            try {
                const response = await fetch(form.getAttribute('action'), {method: 'POST', body});
                const result = await response.json();
                if (response.ok) {
                    form.reset();
                    if (form === reset) form.hidden = true;
                }
                notice.update(response.ok ? 'success' : 'error', result.message);
                announce(result.message, !response.ok);
            } catch {
                notice.update('error', 'No pudimos completar la solicitud.');
                announce('No pudimos completar la solicitud. Inténtalo de nuevo.', true);
            } finally {
                button.textContent = label;
                button.disabled = false;
            }
        });
    }
})();
