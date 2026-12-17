<?php
require_once __DIR__ . '/inventory_access.php';
$module = basename($_SERVER['SCRIPT_NAME'], '.php');
monisys_inventory_company($module, true);
header('Cache-Control: no-store');
$_SESSION['panel_token'] ??= bin2hex(random_bytes(32));
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="panel-token" content="<?= $_SESSION['panel_token'] ?>">
    <title>MoniSys</title>
    <?php include __DIR__ . '/../frontend/css.php'; ?>
    <link rel="stylesheet" href="../asset/css/sweetalert2.css">
</head>
<body>
<?php include __DIR__ . '/../frontend/header.php'; ?>
<main class="operations" data-module="<?= $module ?>">
    <div class="op-intro"><p></p><button class="ms-primary" id="create" hidden></button></div>
    <div id="workspace" aria-live="polite">Cargando…</div>
</main>
<footer class="op-footer"><span>MoniSys　/　ES MULTISERVICIOS</span><span>Honduras · UTC−6</span></footer>
<dialog id="editor" aria-labelledby="editor-title">
    <form>
        <header><h2 id="editor-title"></h2><button type="button" class="ms-tool" data-close aria-label="Cerrar"><i class="fa-solid fa-xmark"></i></button></header>
        <div class="op-fields"></div>
        <footer><small>* Campos obligatorios</small><button type="button" class="ms-tool" data-close><i class="fa-solid fa-arrow-left"></i>Cancelar</button><button class="ms-primary" type="submit"><i class="fa-solid fa-check"></i>Guardar</button></footer>
    </form>
</dialog>
<script src="../asset/js/jquery.min.js"></script>
<script src="../asset/js/bootstrap.min.js"></script>
<script src="../asset/js/bootstrap-select.min.js"></script>
<script src="../asset/js/script.js"></script>
<script src="../asset/js/sweetalert2.min.js"></script>
<script src="../asset/js/access-notices.js"></script>
<?php if ($module === 'servicios'): ?>
<script src="../asset/js/services.js"></script>
<?php endif; ?>
<?php if ($module === 'reportes'): ?>
<script src="../asset/js/jszip.min.js"></script>
<script src="../asset/js/pdfmake.min.js"></script>
<script src="../asset/js/vfs_fonts.js"></script>
<script src="../asset/js/report.js"></script>
<?php endif; ?>
<?php if ($module === 'alertas'): ?>
<script src="../asset/js/alerts.js"></script>
<?php endif; ?>
<script src="../asset/js/operations.js"></script>
</body></html>
