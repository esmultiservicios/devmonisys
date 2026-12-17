<?php
require_once __DIR__ . '/internal/totp.php';
monisys_start_session();
header('Cache-Control: no-store');
if (!challenge_valid()) {
    header('Location: index.php');
    exit;
}
$accessTitle = 'Verifica tu identidad';
$accessHeadingId = 'verify-title';
$accessScript = 'factor.js';
$accessVariant = 'verify';
require __DIR__ . '/internal/access-start.php';
?>
<div class="factor-icon"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></div>
<h1 id="verify-title">Verifica tu identidad</h1>
<p class="access-intro" id="hint">Usa el código de tu aplicación autenticadora.</p>
<form id="factor" method="post" action="backend/factor.php">
    <input type="hidden" name="csrf" value="<?= factor_csrf() ?>">
    <input type="hidden" name="action" value="verify">
    <label for="code">Código de 6 dígitos</label>
    <div class="ms-field">
        <i class="fa-solid fa-mobile-screen" aria-hidden="true"></i>
        <input id="code" name="code" autocomplete="one-time-code" inputmode="numeric" placeholder="Código de verificación" required autofocus>
    </div>
    <p class="ms-error" role="alert" hidden></p>
    <button class="ms-primary" type="submit">Verificar y continuar <i class="fa-solid fa-arrow-right"></i></button>
</form>
<p class="access-recovery"><button class="ms-tool" id="switch-code" type="button">Usar un código de respaldo</button></p>
<form id="cancel-factor" method="post" action="backend/cerrar_sesion.php">
    <button class="factor-back" type="submit">← Volver a iniciar sesión</button>
</form>
<?php require __DIR__ . '/internal/access-end.php'; ?>
