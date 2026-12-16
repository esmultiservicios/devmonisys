<?php
require_once __DIR__ . '/../backend/configGenerales.php';

$monisysRole = $_SESSION['rol'] ?? '';
$monisysSections = match ($monisysRole) {
    'superadmin', 'reseller' => ['inicio', 'clientes', 'hosts', 'servicios', 'grupos', 'historial', 'reportes', 'usuarios', 'correos', 'profile'],
    'admin' => ['inicio', 'hosts', 'servicios', 'grupos', 'historial', 'reportes', 'usuarios', 'correos', 'profile'],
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
    <form method="post" action="../backend/cerrar_sesion.php" class="ms-exit">
        <button type="submit" title="Cerrar sesión" aria-label="Cerrar sesión"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Cerrar sesión</span></button>
    </form>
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
        <button class="ms-tool ms-theme" type="button" data-theme-toggle aria-label="Cambiar tema" title="Cambiar tema">
            <i class="fa-solid fa-circle-half-stroke" aria-hidden="true"></i><span>Tema</span>
        </button>
        <?php if (in_array('profile', $monisysSections, true)): ?>
            <a class="ms-tool ms-profile" href="seguridad.php" title="Mi perfil" aria-label="Mi perfil" <?= $monisysPage === 'seguridad' ? 'aria-current="page"' : '' ?>>
                <i class="fa-solid fa-circle-user" aria-hidden="true"></i><span>Mi perfil</span>
            </a>
        <?php else: ?>
            <a class="ms-tool ms-profile" href="seguridad.php" aria-label="Mi perfil">
                <i class="fa-solid fa-circle-user" aria-hidden="true"></i><span>Mi perfil</span>
            </a>
        <?php endif; ?>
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
