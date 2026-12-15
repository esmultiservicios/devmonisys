<?php
$accessTitle = 'Registrar empresa';
$accessHeadingId = 'registration-title';
$accessScript = 'registration.js';
require __DIR__ . '/internal/access-start.php';
?>
<h1 id="registration-title">Registrar empresa</h1>
<p class="access-intro">Crea la cuenta inicial de tu empresa.</p>
                    <form id="registroForm" class="access-registration" method="post" action="backend/registro_cliente.php">
                        <label for="company">Empresa</label><input id="company" name="empresa" required autofocus>
                        <label for="rtn">RTN</label><input id="rtn" name="rtn" type="number" required>
                        <label for="person">Nombre</label><input id="person" name="usuario" autocomplete="name" required>
                        <label for="phone">Teléfono</label><input id="phone" name="telefono" type="tel" autocomplete="tel" required>
                        <label for="registrationEmail">Correo electrónico</label><input id="registrationEmail" name="email" type="email" autocomplete="email" required>
                        <label for="registrationPassword">Contraseña</label><input id="registrationPassword" name="pass" type="password" minlength="8" autocomplete="new-password" required>
                        <label for="confirmPassword">Confirmar contraseña</label><input id="confirmPassword" type="password" minlength="8" autocomplete="new-password" required>
                        <p id="registrationStatus" role="status" hidden></p>
                        <button class="ms-primary" type="submit">Registrar empresa</button>
                    </form>
<p class="access-recovery"><a href="index.php">Volver a iniciar sesión</a></p>
<?php require __DIR__ . '/internal/access-end.php'; ?>
