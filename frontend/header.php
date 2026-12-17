<?php
require_once __DIR__ . '/../backend/configGenerales.php';

$monisysRole = $_SESSION['rol'] ?? '';
$monisysAccount = htmlspecialchars(trim($_SESSION['account_name'] ?? '') ?: 'Mi cuenta', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$monisysRoleLabel = match ($monisysRole) {
    'superadmin' => 'Superadministrador',
    'reseller' => 'Distribuidor',
    'admin' => 'Administrador',
    'user' => 'Usuario',
    default => 'Cuenta MoniSys',
};
$monisysSections = match ($monisysRole) {
    'superadmin', 'reseller' => ['inicio', 'clientes', 'hosts', 'servicios', 'alertas', 'grupos', 'historial', 'reportes', 'usuarios', 'correos', 'profile'],
    'admin' => ['inicio', 'hosts', 'servicios', 'alertas', 'grupos', 'historial', 'reportes', 'usuarios', 'correos', 'profile'],
    'user' => ['inicio'],
    default => [],
};
$monisysSections[] = 'seguridad';
$monisysMenu = [
    'seguridad' => ['Mi perfil y seguridad', 'shield-halved'],
    'inicio' => ['Centro de operaciones', 'table-cells-large'],
    'clientes' => ['Empresas', 'building'],
    'hosts' => ['Dispositivos', 'server'],
    'servicios' => ['Servicios', 'wave-square'],
    'alertas' => ['Alertas e incidentes', 'bell'],
    'grupos' => ['Grupos', 'layer-group'],
    'reportes' => ['Reportes de monitoreo', 'chart-line'],
    'historial' => ['Eventos', 'clock-rotate-left'],
    'usuarios' => ['Usuarios', 'users'],
    'correos' => ['Destinatarios', 'envelope'],
    'profile' => ['Mi perfil', 'circle-user'],
];
$monisysPage = pathinfo($_SERVER['SCRIPT_NAME'], PATHINFO_FILENAME);
$monisysTitle = $monisysMenu[$monisysPage][0] ?? 'MoniSys';
?>
<a class="ms-skip" href="#page-title">Ir al contenido</a>
<aside class="ms-sidebar" id="monisys-navigation" aria-label="Navegación lateral" data-page-allowed="<?= in_array($monisysPage, $monisysSections, true) ? 'yes' : 'no' ?>">
    <a class="ms-brand" href="inicio.php" aria-label="MoniSys · Inicio">
        <img class="ms-brand-full" src="../img/logo_header.png" alt="MoniSys">
        <img class="ms-brand-mark" src="../img/icono.png" alt="">
    </a>
    <button class="ms-tool ms-drawer-close" type="button" aria-label="Cerrar menú" title="Cerrar menú">
        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
    </button>
    <nav class="ms-nav" aria-label="Navegación principal">
        <?php foreach ($monisysSections as $section): ?>
            <?php if ($section === 'profile') { continue; } ?>
            <?php if ($section === 'inicio' || $section === 'usuarios'): ?>
                <span class="nav-group"><?= $section === 'inicio' ? 'Operaciones' : 'Administración' ?></span>
            <?php endif; ?>
            <a href="<?= $section ?>.php" aria-label="<?= $monisysMenu[$section][0] ?>" title="<?= $monisysMenu[$section][0] ?>" <?= $monisysPage === $section ? 'aria-current="page"' : '' ?>>
                <i class="fa-solid fa-<?= $monisysMenu[$section][1] ?>" aria-hidden="true"></i>
                <span><?= $monisysMenu[$section][0] ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="ms-sidebar-account">
        <div class="ms-account-identity" title="<?= $monisysAccount ?> · <?= $monisysRoleLabel ?>">
            <i class="fa-solid fa-circle-user" aria-hidden="true"></i>
            <div><strong><?= $monisysAccount ?></strong><small><?= $monisysRoleLabel ?></small></div>
        </div>
        <form method="post" action="../backend/cerrar_sesion.php" class="ms-exit" id="monisys-logout">
            <button type="submit" title="Cerrar sesión" aria-label="Cerrar sesión"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Cerrar sesión</span></button>
        </form>
    </div>
</aside>
<button class="ms-overlay" type="button" aria-label="Cerrar menú" tabindex="-1" hidden></button>
<header class="ms-topbar">
    <button class="ms-tool" type="button" id="monisys-menu" aria-controls="monisys-navigation" aria-expanded="false" title="Alternar menú" aria-label="Alternar menú">
        <i class="fa-solid fa-bars" aria-hidden="true"></i>
    </button>
    <div class="ms-company" title="Empresa activa">
        <i class="fa-solid fa-building" aria-hidden="true"></i>
        <span id="monisys-company"><?= isset($_SESSION['clientes_id']) ? 'Empresa #' . (int) $_SESSION['clientes_id'] : 'Empresa activa' ?></span>
    </div>
    <div class="ms-top-actions">
        <details class="ms-account-menu" id="monisys-account-menu">
            <summary class="ms-tool ms-profile" aria-label="Menú de mi perfil">
                <i class="fa-solid fa-circle-user" aria-hidden="true"></i><span>Mi perfil</span>
                <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
            </summary>
            <div class="ms-account-options">
                <a href="seguridad.php#mi-perfil"><i class="fa-solid fa-user" aria-hidden="true"></i>Mi perfil</a>
                <a href="seguridad.php#seguridad-cuenta"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i>Seguridad</a>
                <button type="button" data-theme-toggle><i class="fa-solid fa-circle-half-stroke" aria-hidden="true"></i>Tema</button>
                <button type="submit" form="monisys-logout" class="ms-account-logout"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>Cerrar sesión</button>
            </div>
        </details>
    </div>
</header>
<div class="ms-page-heading">
    <h1 id="page-title" tabindex="-1"><?= $monisysTitle ?></h1>
    <?php if (SISTEMA_PRUEBA === 'SI'): ?><span class="ms-test">Sistema de prueba</span><?php endif; ?>
</div>
<nav class="mobile-tabs" aria-label="Accesos rápidos">
    <?php foreach (array_intersect(['inicio','hosts','historial'], $monisysSections) as $item): ?>
        <a href="<?= $item ?>.php" <?= $item === $monisysPage ? 'aria-current="page"' : '' ?>>
            <i class="fa-solid fa-<?= $monisysMenu[$item][1] ?>"></i><?= $item === 'inicio' ? 'Inicio' : $monisysMenu[$item][0] ?>
        </a>
    <?php endforeach; ?>
    <button type="button" id="more-nav"><i class="fa-solid fa-bars"></i>Más</button>
</nav>
