<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión · MoniSys</title>
    <link rel="icon" href="img/icono.png">
    <script src="asset/js/premium-theme.js"></script>
    <link rel="stylesheet" href="fontawesome/css/all.min.css">
    <link rel="stylesheet" href="asset/css/premium.css">
</head>
<body class="access-page">
    <button class="ms-tool ms-theme access-theme" type="button" data-theme-toggle aria-label="Cambiar tema" title="Cambiar tema">
        <i class="fa-solid fa-circle-half-stroke" aria-hidden="true"></i><span>Tema</span>
    </button>
    <main class="access-layout">
        <section class="access-panel" aria-labelledby="login-title">
            <div class="access-content">
                <img class="access-logo" src="img/logo.png" alt="MoniSys · Tu Control en Tiempo Real">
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
                <p class="access-note"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Solo podrás acceder a las empresas asignadas.</p>
                <details class="access-register">
                    <summary>Registrar una empresa</summary>
                    <form id="registroForm" method="post" action="backend/registro_cliente.php">
                        <label for="company">Empresa</label><input id="company" name="empresa" required>
                        <label for="rtn">RTN</label><input id="rtn" name="rtn" type="number" required>
                        <label for="person">Nombre</label><input id="person" name="usuario" autocomplete="name" required>
                        <label for="phone">Teléfono</label><input id="phone" name="telefono" type="tel" autocomplete="tel" required>
                        <label for="registrationEmail">Correo electrónico</label><input id="registrationEmail" name="email" type="email" autocomplete="email" required>
                        <label for="registrationPassword">Contraseña</label><input id="registrationPassword" name="pass" type="password" minlength="8" autocomplete="new-password" required>
                        <label for="confirmPassword">Confirmar contraseña</label><input id="confirmPassword" type="password" minlength="8" autocomplete="new-password" required>
                        <p id="registrationStatus" role="status" hidden></p>
                        <button class="ms-primary" type="submit">Registrar empresa</button>
                    </form>
                </details>
                <footer class="access-footer">ES MULTISERVICIOS <span>Acceso institucional</span></footer>
            </div>
        </section>
        <aside class="access-brand" aria-hidden="true">
            <div class="brand-content">
                <div class="brand-signal"><i class="fa-solid fa-tower-broadcast"></i></div>
                <p>MoniSys</p>
                <div>Tu control<br>en tiempo real.</div>
                <span>Supervisión de infraestructura desde el portal de tu empresa.</span>
            </div>
        </aside>
    </main>
    <script src="asset/js/scriptlogin.js"></script>
</body>
</html>
