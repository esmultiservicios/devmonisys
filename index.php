<?php
$accessVariant = 'login';
$accessTitle = 'Iniciar sesión';
$accessHeadingId = 'login-title';
require __DIR__ . '/internal/access-field.php';
$accessScript = 'scriptlogin.js';
require __DIR__ . '/internal/access-start.php';
?>
                <p class="access-kicker">Acceso a MoniSys</p>
                <h1 id="login-title">Iniciar sesión</h1>
                <p class="access-intro">Ingresa con tu cuenta para acceder a tu empresa.</p>
                <form id="loginForm" method="post" action="backend/login.php">
                    <?php monisys_access_field('email', 'Correo electrónico', 'envelope', 'nombre@empresa.com', ['name'=>'email','type'=>'email','autocomplete'=>'username']); ?>
                    <?php monisys_access_field('password', 'Contraseña', 'lock', 'Ingresa tu contraseña', ['name' => 'password', 'type' => 'password', 'autocomplete' => 'current-password']); ?>
                    <p id="loginError" class="ms-error" role="alert" hidden></p>
                    <p id="loginStatus" class="ms-sr-only" role="status"></p>
                    <button class="ms-primary" type="submit"><span>Ingresar</span><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
                </form>
                <p class="access-recovery"><a href="recuperar.php">¿Olvidaste tu contraseña?</a></p>
                <p class="access-note"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Solo podrás acceder a las empresas asignadas.</p>
                <p class="access-recovery"><a href="registro.php">Registrar una empresa</a></p>
<?php require __DIR__ . '/internal/access-end.php'; ?>
