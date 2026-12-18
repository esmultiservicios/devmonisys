<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>MoniSys · Mantenimiento</title>
<base href="<?= str_contains($_SERVER['SCRIPT_NAME'],'/frontend/') ? '../' : './' ?>">
<script src="asset/js/premium-theme.js"></script>
<link rel="stylesheet" href="fontawesome/css/all.min.css">
<link rel="stylesheet" href="asset/css/maintenance.css">
<script src="asset/js/availability.js" defer></script>
</head>
<body>
<main id="maintenance" data-state="<?= htmlspecialchars(json_encode($status), ENT_QUOTES) ?>">
<header>
<img class="light" src="img/logo.png" alt="MoniSys">
<img class="dark" src="img/logo_header.png" alt="MoniSys">
<button id="language" aria-label="English">ES / EN</button>
<button data-theme-toggle aria-label="Cambiar tema"><i aria-hidden="true" class="fa-solid fa-moon"></i></button>
</header>
<div class="symbol"><i aria-hidden="true" class="fa-solid fa-screwdriver-wrench"></i></div>
<strong id="operation">Mantenimiento programado</strong>
<h1>Estamos mejorando tu experiencia</h1>
<p id="intro">Estamos actualizando la plataforma de monitoreo de MoniSys.</p>
<section aria-live="polite">
<div class="row"><b id="current">Etapa actual</b><span id="estimate"></span></div>
<div class="row"><h2><i aria-hidden="true" class="fa-solid fa-server"></i> <span id="stage"></span></h2><strong id="eta"></strong></div>
<div id="track" aria-hidden="true"></div>
<div class="row"><b id="count"></b><span id="detail"></span></div>
</section>
<b class="safe"><i aria-hidden="true" class="fa-solid fa-shield-halved"></i> <span id="safe">Tus datos permanecen protegidos.</span></b>
<button id="check"><i aria-hidden="true" class="fa-solid fa-rotate"></i> <span>Comprobar disponibilidad</span></button>
<p id="return">Volverás automáticamente cuando el sistema esté disponible.</p>
<footer>© <?= date('Y') ?> ES MULTISERVICIOS · MoniSys</footer>
</main>
</body></html>
