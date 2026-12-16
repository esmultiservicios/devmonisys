(() => {
    const styles = {
        success: ['circle-check', 'Operación completada'],
        error: ['circle-xmark', 'No se pudo completar'],
        warning: ['triangle-exclamation', 'Revisa los datos'],
        danger: ['shield-halved', 'Aviso de seguridad'],
        info: ['circle-info', 'Información'],
        loading: ['spinner fa-spin', 'Procesando'],
    };
    let host;
    window.accessNotice = (kind, message) => {
        if (!host) {
            host = document.createElement('section');
            host.className = 'access-notices';
            host.setAttribute('aria-label', 'Notificaciones');
            document.body.append(host);
        }
        const notice = document.createElement('article');
        notice.className = 'access-notice';
        notice.innerHTML = '<i aria-hidden="true"></i><div><strong></strong><div></div></div><button type="button" aria-label="Cerrar notificación"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button><span aria-hidden="true"></span>';
        const [icon, copy, close, bar] = notice.children;
        const duration = 9000;
        let animation, timer, version = 0;
        const previousFocus = document.activeElement;
        function dismiss() {
            clearTimeout(timer);
            animation?.cancel();
            if (notice.contains(document.activeElement) && previousFocus?.isConnected) previousFocus.focus();
            notice.remove();
        }
        function sync() {
            if (!animation) return;
            if (notice.matches(':hover, :focus-within')) animation.pause();
            else animation.play();
        }
        function update(next, text) {
            if (!notice.isConnected) return;
            clearTimeout(timer);
            animation?.cancel();
            animation = null;
            const paint = ++version;
            const [glyph, title] = styles[next] ?? styles.info;
            notice.dataset.kind = next;
            icon.className = 'fa-solid fa-' + glyph;
            copy.setAttribute('role', ['error', 'danger'].includes(next) ? 'alert' : 'status');
            copy.setAttribute('aria-atomic', 'true');
            copy.firstElementChild.textContent = title;
            copy.lastElementChild.textContent = text;
            if (next !== 'loading') {
                animation = bar.animate([{transform: 'scaleX(1)'}, {transform: 'scaleX(0)'}], {duration, fill: 'forwards'});
                animation.onfinish = () => {
                    if (version === paint) timer = setTimeout(dismiss, 0);
                };
                sync();
            }
        }
        close.addEventListener('click', dismiss);
        notice.addEventListener('keydown', event => { if (event.key === 'Escape') dismiss(); });
        for (const event of ['pointerenter', 'pointerleave', 'focusin', 'focusout']) {
            notice.addEventListener(event, () => queueMicrotask(sync));
        }
        host.append(notice);
        update(kind, message);
        return {update};
    };
})();
