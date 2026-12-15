<?php
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
$accessTitle = 'Recuperar acceso';
$accessHeadingId = 'recovery-title';
$accessScript = 'recovery.js';
require __DIR__ . '/internal/access-start.php';
?>
                <h1 id="recovery-title">Recuperar acceso</h1>
                <p class="access-intro" id="recovery-intro">Ingresa el correo asociado a tu cuenta.</p>
                <form id="recovery-request" action="backend/recuperar.php" method="post">
                    <input type="hidden" name="action" value="request">
                    <label for="recovery-email">Correo electrónico</label>
                    <div class="ms-field"><i class="fa-solid fa-envelope" aria-hidden="true"></i>
                        <input id="recovery-email" type="email" name="email" maxlength="254" autocomplete="username" required>
                    </div>
                    <button class="ms-primary" type="submit">Enviar enlace</button>
                </form>
                <form id="recovery-reset" action="backend/recuperar.php" method="post" hidden>
                    <input type="hidden" name="action" value="reset">
                    <label for="recovery-password">Nueva contraseña</label>
                    <div class="ms-field"><i class="fa-solid fa-lock" aria-hidden="true"></i>
                        <input id="recovery-password" type="password" name="password" autocomplete="new-password" required minlength="12">
                    </div>
                    <label for="recovery-confirm">Confirma la contraseña</label>
                    <div class="ms-field"><i class="fa-solid fa-lock" aria-hidden="true"></i>
                        <input id="recovery-confirm" type="password" name="confirm" autocomplete="new-password" required minlength="12">
                    </div>
                    <button class="ms-primary" type="submit">Guardar contraseña</button>
                    <p class="access-recovery"><a href="recuperar.php">Solicitar otro enlace</a></p>
                </form>
                <p id="recovery-status" class="ms-recovery-status" role="status" tabindex="-1" hidden></p>
                <p class="access-recovery"><a href="index.php">Volver a iniciar sesión</a></p>
<?php require __DIR__ . '/internal/access-end.php'; ?>
