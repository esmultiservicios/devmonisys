(() => {
    const form = document.querySelector('#factor');
    const action = form.elements.namedItem('action');
    const input = form.elements.namedItem('code');
    const button = form.querySelector('[type=submit]');
    const error = form.querySelector('.ms-error');
    const toggle = document.querySelector('#switch-code');
    const setup = document.querySelector('#setup');
    const saved = document.querySelector('#saved');

    document.querySelectorAll('[data-manage]').forEach(control => {
        control.addEventListener('click', () => {
            form.hidden = false;
            action.value = control.dataset.manage;
            action.dispatchEvent(new Event('change'));
            form.elements.password.focus();
        });
    });

    const cancel = document.querySelector('#cancel-factor');
    cancel?.addEventListener('submit', async event => {
        event.preventDefault();
        const result = await Swal.fire({
            title: '¿Volver al inicio de sesión?',
            text: 'Se cerrará la verificación actual.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Volver',
            cancelButtonText: 'Seguir verificando',
            confirmButtonColor: '#a83f0d',
            background: 'var(--ms-surface)',
            color: 'var(--ms-text)',
        });
        if (result.isConfirmed) HTMLFormElement.prototype.submit.call(cancel);
    });

    toggle?.addEventListener('click', () => {
        const backup = input.inputMode === 'numeric';
        input.value = '';
        input.inputMode = backup ? 'text' : 'numeric';
        input.placeholder = backup ? 'XXXXX-XXXXX-XXXXX-XXXXX' : 'Código de verificación';
        input.labels[0].textContent = backup ? 'Código de respaldo' : 'Código de 6 dígitos';
        document.querySelector('#hint').textContent = backup
            ? 'Usa uno de los códigos que guardaste al activar la verificación.'
            : 'Usa el código de tu aplicación autenticadora.';
        toggle.textContent = backup ? 'Usar la aplicación autenticadora' : 'Usar un código de respaldo';
        error.hidden = true;
        input.focus();
    });

    action.addEventListener('change', () => {
        const disable = action.value === 'disable';
        document.querySelector('#warning').textContent = disable
            ? 'Solo necesitarás tu contraseña para entrar. Se eliminarán los códigos de respaldo.'
            : 'Se invalidarán todos los códigos de respaldo anteriores.';
        button.textContent = disable ? 'Desactivar verificación' : 'Regenerar códigos';
    });

    function showSetup({label, key}) {
        const qr = new window.MonisysQR(0, 0);
        qr.addData('otpauth://totp/' + label + '?secret=' + key + '&issuer=MoniSys');
        qr.make();
        const canvas = setup.querySelector('canvas');
        const n = qr.getModuleCount();
        canvas.width = canvas.height = (n + 8) * 6;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = '#102b39';
        for (let y = 0; y < n; y++) {
            for (let x = 0; x < n; x++) {
                if (qr.isDark(y, x)) ctx.fillRect((x + 4) * 6, (y + 4) * 6, 6, 6);
            }
        }
        setup.querySelector('code').textContent = key;
        setup.hidden = false;
        action.value = 'enable';
        button.textContent = 'Activar verificación';
        input.disabled = false;
        input.focus();
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (button.disabled) return;
        button.disabled = true;
        error.hidden = true;
        const notice = window.accessNotice?.('loading', 'Verificando…');
        try {
            const response = await fetch(form.getAttribute('action'), {method: 'POST', body: new FormData(form)});
            const result = await response.json();
            input.value = '';
            if (!response.ok) {
                notice?.update('error', result.message);
                error.textContent = result.message;
                error.hidden = false;
                input.focus();
            } else if (result.key) {
                notice?.update('success', 'Escanea el QR y confirma el código.');
                showSetup(result);
            } else if (result.codes) {
                notice?.update('success', 'Guarda tus códigos de respaldo.');
                document.querySelectorAll('[data-manage], #backup-card').forEach(item => item.hidden = true);
                form.remove();
                document.querySelector('.security-head span').textContent = 'Activa';
                document.querySelector('.security-card > p').hidden = true;
                for (const value of result.codes) {
                    const code = document.createElement('code');
                    code.textContent = value;
                    saved.querySelector('.backups').append(code);
                }
                saved.hidden = false;
                saved.querySelector('h3').focus();
            } else if (result.ok) {
                notice?.update('success', 'Identidad verificada.');
                location.replace(toggle ? 'frontend/inicio.php' : 'seguridad.php');
            }
        } catch {
            notice?.update('error', 'No se pudo completar la verificación.');
            error.textContent = 'No se pudo completar la verificación. Actualiza la página.';
            error.hidden = false;
        } finally {
            button.disabled = false;
        }
    });
    window.addEventListener('pagehide', () => {
        if (saved) saved.replaceChildren();
        if (setup) setup.replaceChildren();
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted) location.reload();
    });
})();
