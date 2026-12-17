<?php
require_once __DIR__ . '/../internal/totp.php';
monisys_require_session('../index.php');
header('Cache-Control: no-store');
try {
    $factor = monisys_database('panel')->execute_query(
        'SELECT JSON_LENGTH(backup_hashes) FROM account_totp WHERE usuarios_id = ? AND secret_box IS NOT NULL',
        [$_SESSION['user_id']]
    )->fetch_row();
} catch (Throwable) {
    monisys_unavailable('seguridad');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Seguridad · MoniSys</title>
    <?php include 'css.php'; ?>
</head>
<body>
<?php include 'header.php'; ?>
<main class="security">
    <section class="security-card ms-account-section" id="mi-perfil">
        <h2>Mi perfil</h2>
        <p><?= $monisysAccount ?> · <?= $monisysRoleLabel ?></p>
    </section>
    <?php if (in_array('profile', $monisysSections, true)): ?>
        <p><a class="ms-tool" href="profile.php"><i class="fa-solid fa-building"></i> Perfil de empresa</a></p>
    <?php endif; ?>
    <section class="security-card ms-account-section" id="seguridad-cuenta">
        <div class="security-head">
            <div class="factor-icon"><i class="fa-solid fa-shield-halved"></i></div>
            <span><?= $factor ? 'Activa' : 'Sin activar' ?></span>
        </div>
        <h2>Verificación en dos pasos</h2>
        <p><?= $factor ? 'Tu cuenta está protegida. Códigos de respaldo disponibles · ' . (int)$factor[0]
            : 'Añade un código temporal a tu inicio de sesión con una aplicación autenticadora.' ?></p>
        <?php if ($factor): ?>
            <button type="button" class="ms-tool" data-manage="disable"><i class="fa-solid fa-shield-halved"></i> Administrar verificación</button>
        <?php endif; ?>
        <form id="factor" <?= $factor ? 'hidden' : '' ?> method="post" action="../backend/factor.php">
            <input type="hidden" name="csrf" value="<?= factor_csrf() ?>">
            <?php if (!$factor): ?>
                <input type="hidden" name="action" value="start">
                <div id="setup" hidden>
                    <canvas aria-label="QR de activación"></canvas>
                    <div>
                        <h3>1. Escanea el QR</h3>
                        <p>En tu aplicación, añade una cuenta. Si usas este mismo teléfono, introduce la clave manualmente.</p>
                        <details><summary>Ver clave manual</summary><code></code></details>
                        <h3>2. Confirma el código</h3>
                        <label for="code">Código de 6 dígitos</label>
                        <div class="ms-field"><i class="fa-solid fa-mobile-screen"></i>
                            <input id="code" name="code" autocomplete="one-time-code" inputmode="numeric" placeholder="000 000" disabled required>
                        </div>
                    </div>
                </div>
                <button class="ms-primary" type="submit">Configurar aplicación <i class="fa-solid fa-qrcode"></i></button>
            <?php else: ?>
                <label for="action">Administrar protección</label>
                <select class="ms-tool" id="action" name="action">
                    <option value="renew">Regenerar códigos de respaldo</option>
                    <option value="disable">Desactivar verificación en dos pasos</option>
                </select>
                <p id="warning">Se invalidarán todos los códigos de respaldo anteriores.</p>
                <label for="password">Contraseña actual</label>
                <div class="ms-field"><i class="fa-solid fa-lock"></i>
                    <input id="password" type="password" name="password" autocomplete="current-password" required>
                </div>
                <label for="code">Código nuevo de la aplicación o de respaldo</label>
                <div class="ms-field"><i class="fa-solid fa-key"></i>
                    <input id="code" name="code" autocomplete="one-time-code" required>
                </div>
                <button class="ms-primary" type="submit">Regenerar códigos</button>
            <?php endif; ?>
            <p class="ms-error" role="alert" hidden></p>
        </form>
        <div id="saved" hidden>
            <h3 tabindex="-1">Guarda tus códigos de respaldo</h3>
            <p>Solo se muestran ahora. Guarda cada código en un lugar seguro y úsalo una sola vez.</p>
            <div class="backups"></div>
            <a class="ms-tool" href="seguridad.php">Ya los guardé</a>
        </div>
    </section>
    <section class="security-card" id="backup-card">
        <div class="factor-icon"><i class="fa-solid fa-key"></i></div>
        <h2>Códigos de respaldo</h2>
        <p><?= $factor ? 'Acceso de emergencia para tu cuenta.' : 'Recibirás ocho códigos al activar la verificación.' ?></p>
        <?php if ($factor): ?>
        <button type="button" class="ms-tool" data-manage="renew">Administrar códigos</button>
        <?php endif; ?>
    </section>
</main>
<?php include 'script.php'; ?>
<script src="../asset/js/qr-local.js"></script>
<script src="../asset/js/access-notices.js"></script>
<script src="../asset/js/factor.js"></script>
</body>
</html>
