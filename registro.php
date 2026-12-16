<?php
$accessTitle = 'Registrar empresa';
$accessHeadingId = 'registration-title';
$accessScript = 'registration.js';
$accessVariant = 'registration';
require __DIR__ . '/internal/access-field.php';
require __DIR__ . '/internal/access-start.php';
?>
<p class="access-back"><a href="index.php"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver a iniciar sesión</a></p>
<h1 id="registration-title">Registrar empresa</h1>
<p class="access-intro">Crea tu empresa y la cuenta del administrador.</p>
<form id="registroForm" class="access-registration" method="post" action="backend/registro_cliente.php">
    <fieldset>
        <legend>Datos de la empresa</legend>
        <div class="access-fields access-company-fields">
            <?php monisys_access_field('company', 'Empresa', 'building', 'Nombre comercial', ['name' => 'empresa', 'autocomplete' => 'organization']); ?>
            <?php monisys_access_field('rtn', 'RTN', 'id-card', 'RTN de la empresa', ['name' => 'rtn', 'inputmode' => 'numeric', 'pattern' => '[0-9]+']); ?>
            <?php monisys_access_field('person', 'Nombre de contacto', 'user', 'Nombre completo', ['name' => 'usuario', 'autocomplete' => 'name']); ?>
            <?php monisys_access_field('phone', 'Teléfono', 'phone', 'Número de contacto', ['name' => 'telefono', 'type' => 'tel', 'autocomplete' => 'tel']); ?>
        </div>
    </fieldset>
    <fieldset>
        <legend>Cuenta de administrador</legend>
        <div class="access-fields">
            <?php monisys_access_field('registrationEmail', 'Correo electrónico', 'envelope', 'nombre@empresa.com', ['name' => 'email', 'type' => 'email', 'autocomplete' => 'email']); ?>
            <?php monisys_access_field('registrationPassword', 'Contraseña', 'lock', 'Crea una contraseña', ['name' => 'pass', 'type' => 'password', 'minlength' => '8', 'autocomplete' => 'new-password']); ?>
            <?php monisys_access_field('confirmPassword', 'Confirmar contraseña', 'lock', 'Repite la contraseña', ['type' => 'password', 'minlength' => '8', 'autocomplete' => 'new-password']); ?>
        </div>
    </fieldset>
    <p id="registrationStatus" class="ms-recovery-status" role="status" tabindex="-1" hidden></p>
    <button class="ms-primary access-submit" type="submit"><span>Crear empresa y acceso</span><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
</form>
<?php require __DIR__ . '/internal/access-end.php'; ?>
