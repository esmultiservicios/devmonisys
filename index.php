<?php
$accessTitle = 'Iniciar sesión';
$accessHeadingId = 'login-title';
$accessScript = 'scriptlogin.js';
require __DIR__ . '/internal/access-start.php';
?>
                <h1 id="login-title">Iniciar sesión</h1>
                <p class="access-intro">Ingresa con tu cuenta para acceder a tu empresa.</p>
                <form id="loginForm" method="post" action="backend/login.php">
                    <label for="email">Correo electrónico</label>
                    <div class="ms-field">
                        <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                        <input id="email" name="email" type="email" autocomplete="username" placeholder="nombre@empresa.com" required autofocus>
                    </div>
                    <label for="password">Contraseña</label>
                    <div class="ms-field">
                        <i class="fa-solid fa-lock" aria-hidden="true"></i>
                        <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Ingresa tu contraseña" required>
                        <button id="togglePassword" class="ms-tool password-toggle" type="button" aria-label="Mostrar contraseña" aria-controls="password" title="Mostrar contraseña"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                    </div>
                    <p id="loginError" class="ms-error" role="alert" hidden></p>
                    <p id="loginStatus" class="ms-sr-only" role="status"></p>
                    <button class="ms-primary" type="submit"><span>Ingresar</span><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
                </form>
                <p class="access-recovery"><a href="recuperar.php">¿Olvidaste tu contraseña?</a></p>
                <p class="access-note"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Solo podrás acceder a las empresas asignadas.</p>
                <p class="access-recovery"><a href="registro.php">Registrar una empresa</a></p>
<?php require __DIR__ . '/internal/access-end.php'; ?>
