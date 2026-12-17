<?php
require_once __DIR__ . '/../internal/runtime.php';
require_once __DIR__ . '/configGenerales.php';

function registration_reply(string $message, int $status): never
{
    http_response_code($status);
    echo json_encode(['message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    registration_reply('Petición inválida.', 405);
}

$data = [];
foreach (['empresa', 'rtn', 'usuario', 'telefono', 'email', 'pass'] as $field) {
    $value = $_POST[$field] ?? null;
    $data[$field] = is_string($value) ? ($field === 'pass' ? $value : trim($value)) : '';
}
if ($data['empresa'] === '' || strlen($data['empresa']) > 255
    || !preg_match('/^[0-9]{1,32}$/D', $data['rtn'])
    || $data['usuario'] === '' || strlen($data['usuario']) > 255
    || $data['telefono'] === '' || strlen($data['telefono']) > 64
    || strlen($data['email']) > 254 || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)
    || strlen($data['pass']) < 8 || strlen($data['pass']) > 72 || str_contains($data['pass'], "\0")) {
    registration_reply('Revisa los datos y usa una contraseña de 8 a 72 bytes.', 422);
}

$db = monisys_database('panel');
try {
    $db->set_charset('utf8mb4');
    $db->begin_transaction();
    $db->execute_query(
        'INSERT INTO clientes (empresa, telefono, rtn, image, estado, date_create, usuarios_id)
         VALUES (?, ?, ?, ?, 1, CURRENT_TIMESTAMP, 1)',
        [$data['empresa'], $data['telefono'], $data['rtn'], '']
    );
    $company = $db->insert_id;
    $db->execute_query(
        'INSERT INTO usuarios (clientes_id, nombre, email, pass, rols_id, has_expiration, expiration_date, estado, date_create)
         VALUES (?, ?, ?, ?, 2, 1, ?, 1, CURRENT_TIMESTAMP)',
        [$company, $data['usuario'], $data['email'], password_hash($data['pass'], PASSWORD_DEFAULT),
            date('Y-m-d', strtotime('+7 days'))]
    );
    $db->commit();
    registration_reply('Empresa registrada. Ya puedes iniciar sesión.', 201);
} catch (Throwable $exception) {
    $db->rollback();
    if ($exception instanceof mysqli_sql_exception && $exception->getCode() === 1062) {
        registration_reply('El RTN o el correo ya están registrados.', 409);
    }
    error_log('MoniSys: no se pudo guardar el alta de empresa y cuenta.');
    registration_reply('No pudimos registrar la empresa. Inténtalo más tarde.', 500);
}
