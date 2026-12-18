(() => {
    const endpoint = new URL('../../availability.php', document.currentScript.src);
    const $ = selector => document.querySelector(selector);
    const page = $('#maintenance');
    const nativeFetch = window.fetch.bind(window);
    let timer, busy = false, leaving = false;
    function navigate() {
        if (leaving) return;
        leaving = true;
        clearTimeout(timer);
        // The current document is a GET view. No request body or return URL from the server.
        const target = new URL(location.href);
        if (!target.pathname.startsWith(new URL('.',endpoint).pathname)) target.href = new URL('index.php',endpoint);
        location.replace(target.href);
    }

    let english = false, disconnected = false;
    try { english = localStorage.getItem('monisys-language') === 'en'; } catch {}
    const t = (es,en) => english ? en : es;
    let state = page && JSON.parse(page.dataset.state);
    let deadline = Date.now()+1000*(state?.remaining || 0);
    function render() {
        const recovery = state.stage === 'recovery';
        const stages = {
            drain:t('Finalizando operaciones','Finishing current operations'),
            backup:t('Respaldando archivos','Backing up files'),
            copy:t('Publicando la actualización','Publishing the update'),
            verify:t('Verificando servicios','Checking services')
        };
        document.documentElement.lang = english ? 'en' : 'es';
        document.title = 'MoniSys · '+t('Mantenimiento','Maintenance');
        $('#language').ariaLabel = t('English','Español');
        const dark = document.documentElement.dataset.theme === 'dark';
        const toggle = $('[data-theme-toggle]');
        toggle.title = toggle.ariaLabel = dark ? t('Tema claro','Light theme') : t('Tema oscuro','Dark theme');
        $('header i').className = 'fa-solid fa-'+(dark ? 'sun' : 'moon');
        $('#operation').textContent = recovery ? t('Publicación interrumpida','Update interrupted') : t('Mantenimiento programado','Scheduled maintenance');
        $('h1').textContent = t('Estamos mejorando tu experiencia','We’re improving your experience');
        $('#intro').textContent = recovery ? t('La plataforma seguirá en mantenimiento hasta validar la recuperación.','The platform will stay in maintenance until recovery is verified.') :
            t('Estamos actualizando la plataforma de monitoreo de MoniSys.','We’re updating the MoniSys monitoring platform.');
        $('#safe').textContent = t('Tus datos permanecen protegidos.','Your data stays protected.');
        $('#return').textContent = t('Volverás automáticamente cuando el sistema esté disponible.','You’ll return automatically when the system is available.');
        $('#check span').textContent = busy ? t('Comprobando…','Checking…') : t('Comprobar disponibilidad','Check availability');
        $('#current').textContent = t('Etapa actual','Current stage');
        $('#stage').textContent = disconnected ? t('Sin conexión con la plataforma','Unable to reach the platform') :
            stages[state.stage] || (recovery ? t('Recuperación pendiente','Recovery pending') : t('Ventana de base de datos','Database maintenance'));
        const index = Object.keys(stages).indexOf(state.stage);
        const remaining = Math.ceil((deadline-Date.now())/1000);
        const measured = index >= 0 && remaining > 0 && !disconnected;
        $('#estimate').textContent = measured ? t('Tiempo estimado de esta etapa','Estimated stage time') : '';
        $('#eta').textContent = measured ? '≈ '+(remaining < 60 ? remaining+' s' : Math.ceil(remaining/60)+' min') : '';
        $('#count').textContent = measured ? index+t(' de 4 etapas completadas',' of 4 stages completed') : '';
        $('#detail').textContent = measured ? (index === 3 ? t('Copia publicada · Comprobando disponibilidad','Files published · Checking availability') : '') :
            t('Aún no hay una estimación disponible.','An estimated time is not available yet.');
        const track = $('#track');
        track.replaceChildren();
        if (measured) for (let i=0;i<4;i++) {
            const segment = document.createElement('span');
            segment.className = i<index ? 'done' : i===index ? 'active' : '';
            track.append(segment);
        }
    }

    async function probe() {
        if (busy || leaving) return;
        busy = true;
        clearTimeout(timer);
        if (page) render();
        try {
            const response = await nativeFetch(endpoint,{cache:'no-store',signal:AbortSignal.timeout(8000)});
            const result = await response.json();
            if (response.ok && result.stage === 'ready') {
                if (page) navigate();
            } else if (response.status === 503 && response.headers.has('X-Monisys-Maintenance')) {
                if (!page) navigate();
                state = result;
                deadline = Date.now()+1000*(state.remaining || 0);
            } else throw Error();
            disconnected = false;
        } catch { disconnected = true; }
        finally {
            busy = false;
            if (page) render();
            if (!leaving) timer = setTimeout(probe, page ? 10000 : 30000);
        }
    }
    if (page) {
        $('#language').onclick = () => {
            english = !english;
            try { localStorage.setItem('monisys-language',english?'en':'es'); } catch {}
            render();
        };
        document.addEventListener('click', e => { if (e.target.closest('[data-theme-toggle]')) render(); });
        $('#check').onclick = probe;
        render();
    } else {
        window.fetch = async (...args) => {
            const response = await nativeFetch(...args);
            if (response.status === 503 && response.headers.has('X-Monisys-Maintenance')) navigate();
            return response;
        };
        if (window.jQuery) jQuery(document).ajaxError((event,xhr) => {
            if (xhr.status === 503 && xhr.getResponseHeader('X-Monisys-Maintenance')) navigate();
        });
    }
    window.addEventListener('online',probe);
    timer = setTimeout(probe,page ? 10000 : 30000);
})();
