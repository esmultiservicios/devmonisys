<?php require_once __DIR__.'/runtime.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($accessTitle, ENT_QUOTES, 'UTF-8') ?> · MoniSys</title>
    <link rel="icon" href="img/icono.png">
    <script src="asset/js/premium-theme.js"></script>
    <script src="asset/js/availability.js" defer></script>
    <script src="asset/js/access-focus.js" defer></script>
    <link rel="stylesheet" href="fontawesome/css/all.min.css">
    <link rel="stylesheet" href="asset/css/sweetalert2.css">
    <link rel="stylesheet" href="asset/css/premium.css">
</head>
<body class="access-page<?= isset($accessVariant) ? ' access-compact' : '' ?>">
    <main class="access-layout">
        <section class="access-panel" aria-labelledby="<?= $accessHeadingId ?>">
            <div class="access-content">
                <div class="access-masthead">
                    <img class="access-logo" src="img/logo.png" alt="MoniSys · Tu Control en Tiempo Real">
                    <button class="ms-tool ms-theme access-theme" type="button" data-theme-toggle aria-label="Cambiar tema" title="Cambiar tema">
                        <i class="fa-solid fa-circle-half-stroke" aria-hidden="true"></i><span>Tema</span>
                    </button>
                </div>
