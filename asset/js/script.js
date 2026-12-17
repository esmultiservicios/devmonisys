$(function () {
    $('[data-toggle="tooltip"]').tooltip({trigger: 'hover'});
    $('.selectpicker').selectpicker();
});

(() => {
    const sidebar = document.querySelector('#monisys-navigation');
    if (!sidebar) return;
    if (sidebar.dataset.pageAllowed === 'no') {
        window.location.replace('pagina_sin_permisos.php');
        return;
    }

    const menu = document.querySelector('#monisys-menu');
    const overlay = document.querySelector('.ms-overlay');
    const drawerClose = document.querySelector('.ms-drawer-close');
    const accountMenu = document.querySelector('#monisys-account-menu');
    const accountToggle = accountMenu?.querySelector('summary');
    const mobile = matchMedia('(max-width: 860px)');
    let collapsed = false;
    let mobileOpen = false;
    try { collapsed = localStorage.getItem('monisys-nav') === 'collapsed'; } catch {}

    function render() {
        document.body.classList.toggle('ms-collapsed', collapsed && !mobile.matches);
        document.body.classList.toggle('ms-menu-open', mobile.matches && mobileOpen);
        overlay.hidden = !mobile.matches || !mobileOpen;
        sidebar.inert = mobile.matches && !mobileOpen;
        menu.setAttribute('aria-expanded', String(mobile.matches ? mobileOpen : !collapsed));
    }

    function closeMenu() {
        if (!mobileOpen) return;
        mobileOpen = false;
        render();
        menu.focus();
    }

    menu.addEventListener('click', () => {
        if (accountMenu) accountMenu.open = false;
        if (mobile.matches) {
            if (mobileOpen) {
                closeMenu();
                return;
            }
            mobileOpen = true;
            render();
            sidebar.querySelector('.ms-nav a')?.focus();
        } else {
            collapsed = !collapsed;
            try { localStorage.setItem('monisys-nav', collapsed ? 'collapsed' : 'expanded'); } catch {}
            render();
        }
    });
    mobile.addEventListener('change', () => {
        if (mobile.matches && sidebar.contains(document.activeElement)) menu.focus();
        mobileOpen = false;
        render();
    });
    overlay.addEventListener('click', closeMenu);
    drawerClose.addEventListener('click', closeMenu);
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') closeMenu();
        if (event.key !== 'Tab' || !mobileOpen) return;
        const focusable = sidebar.querySelectorAll('a, button');
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey ? document.activeElement === first : document.activeElement === last) {
            event.preventDefault();
            (event.shiftKey ? last : first).focus();
        }
    });
    render();

    if (accountMenu) {
        document.addEventListener('click', event => {
            if (!accountMenu.contains(event.target) || event.target.closest('.ms-account-options a')) {
                accountMenu.open = false;
            }
        });
        accountMenu.addEventListener('focusout', event => {
            if (event.relatedTarget && !accountMenu.contains(event.relatedTarget)) accountMenu.open = false;
        });
        accountMenu.addEventListener('keydown', event => {
            if (event.key !== 'Escape' || !accountMenu.open) return;
            event.preventDefault();
            accountMenu.open = false;
            accountToggle.focus();
        });
    }

    fetch('../backend/llenar_profile.php', {cache: 'no-store'})
        .then(response => response.ok ? response.json() : null)
        .then(result => {
            const name = result?.data?.[0]?.empresa;
            if (name) document.querySelector('#monisys-company').textContent = name;
        })
        .catch(() => {});
})();
document.querySelector('#more-nav')?.addEventListener('click', () => document.querySelector('#monisys-menu').click());
