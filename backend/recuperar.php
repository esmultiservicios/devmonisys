<?php

require_once __DIR__ . '/../internal/recovery.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

$action = $_POST['action'] ?? '';
try {
    if ($action === 'request') {
        $email = $_POST['email'] ?? null;
        monisys_recovery_enqueue(monisys_database('panel'), is_string($email) ? trim($email) : '', $_SERVER['REMOTE_ADDR'] ?? '');
        $message = MONISYS_RECOVERY_ACK;
    } elseif ($action === 'reset') {
        $password = $_POST['password'] ?? null;
        $token = $_POST['token'] ?? null;
        if (!is_string($password) || strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0") || $password !== ($_POST['confirm'] ?? null)) {
            http_response_code(422);
            $message = 'Las contraseñas deben coincidir y tener al menos 12 caracteres y hasta 72 bytes.';
        } elseif (!is_string($token) || !monisys_recovery_change(monisys_database('panel'), $token, $password)) {
            http_response_code(400);
            $message = 'El enlace es inválido, ya se usó o venció. Solicita uno nuevo.';
        } else {
            $message = 'Contraseña actualizada. Ya puedes iniciar sesión.';
        }
    } else {
        http_response_code(400);
        $message = 'Solicitud inválida.';
    }
    echo json_encode(['message' => $message], JSON_UNESCAPED_UNICODE);
} catch (Throwable) {
    monisys_unavailable('recuperación');
}
