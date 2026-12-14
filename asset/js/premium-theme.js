(() => {
    const root = document.documentElement;
    let theme;
    try { theme = localStorage.getItem('monisys-theme'); } catch {}
    root.dataset.theme = ['light', 'dark'].includes(theme)
        ? theme : (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');

    function updateButtons() {
        const dark = root.dataset.theme === 'dark';
        document.querySelectorAll('[data-theme-toggle]').forEach(button => {
            button.setAttribute('aria-pressed', String(dark));
            button.title = dark ? 'Cambiar a tema claro' : 'Cambiar a tema oscuro';
        });
    }

    document.addEventListener('DOMContentLoaded', updateButtons);
    document.addEventListener('click', event => {
        if (!event.target.closest('[data-theme-toggle]')) return;
        root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
        try { localStorage.setItem('monisys-theme', root.dataset.theme); } catch {}
        updateButtons();
    });
})();
