<?php
require_once __DIR__ . '/../internal/totp.php';
require_once __DIR__ . '/configGenerales.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    factor_reply(['message' => 'Petición inválida.'], 405);
}

monisys_start_session();
try {
    $account = monisys_database('panel')->execute_query(
        'SELECT u.usuarios_id, u.clientes_id, u.pass, u.has_expiration, u.expiration_date,
                u.session_revision, r.nombre AS rol, t.secret_box IS NOT NULL AS enabled
         FROM usuarios u JOIN rols r USING (rols_id)
         LEFT JOIN account_totp t USING (usuarios_id) WHERE u.email = ? AND u.estado=1',
        [is_string($_POST['email'] ?? null) ? $_POST['email'] : '']
    )->fetch_assoc();
    if (!$account || !is_string($_POST['password'] ?? null) || !password_verify($_POST['password'], $account['pass'])) {
        factor_reply(['message' => 'Credenciales inválidas. Inténtalo de nuevo.']);
    }
    if (access_expired($account)) {
        factor_reply(['message' => 'Tu periodo de prueba ha expirado.']);
    }
    if ($account['enabled']) {
        access_rotate();
        $_SESSION['challenge'] = [
            'id' => $account['usuarios_id'], 'revision' => (string)$account['session_revision'],
            'until' => time() + 300,
        ];
        factor_reply(['message' => 'challenge']);
    }
    access_grant($account);
    factor_reply(['message' => 'success']);
} catch (Throwable) {
    monisys_unavailable('acceso');
}
