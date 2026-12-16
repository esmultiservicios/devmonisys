<?php
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
$accessTitle = 'Recuperar acceso';
$accessHeadingId = 'recovery-title';
$accessScript = 'recovery.js';
$accessVariant = 'recovery';
require __DIR__ . '/internal/access-field.php';
require __DIR__ . '/internal/access-start.php';
?>
<p class="access-back"><a href="index.php"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver a iniciar sesión</a></p>
<h1 id="recovery-title">Recuperar acceso</h1>
<p class="access-intro" id="recovery-intro">Ingresa el correo asociado a tu cuenta.</p>
<form id="recovery-request" action="backend/recuperar.php" method="post">
    <input type="hidden" name="action" value="request">
    <?php monisys_access_field('recovery-email', 'Correo electrónico', 'envelope', 'nombre@empresa.com', ['name' => 'email', 'type' => 'email', 'maxlength' => '254', 'autocomplete' => 'username']); ?>
    <button class="ms-primary access-submit" type="submit">Enviar enlace</button>
</form>
<form id="recovery-reset" action="backend/recuperar.php" method="post" hidden>
    <input type="hidden" name="action" value="reset">
    <div class="access-fields">
        <?php monisys_access_field('recovery-password', 'Nueva contraseña', 'lock', 'Crea una contraseña', ['name' => 'password', 'type' => 'password', 'minlength' => '12', 'autocomplete' => 'new-password']); ?>
        <?php monisys_access_field('recovery-confirm', 'Confirma la contraseña', 'lock', 'Repite la contraseña', ['name' => 'confirm', 'type' => 'password', 'minlength' => '12', 'autocomplete' => 'new-password']); ?>
    </div>
    <button class="ms-primary access-submit" type="submit">Guardar contraseña</button>
    <p class="access-recovery"><a href="recuperar.php">Solicitar otro enlace</a></p>
</form>
<p id="recovery-status" class="ms-recovery-status" role="status" tabindex="-1" hidden></p>
<?php require __DIR__ . '/internal/access-end.php'; ?>
