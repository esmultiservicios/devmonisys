<?php
require_once __DIR__ . '/../internal/session.php';

monisys_start_session();
$_SESSION = [];
$params = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires' => time() - 3600,
    'path' => $params['path'],
    'domain' => $params['domain'],
    'secure' => $params['secure'],
    'httponly' => $params['httponly'],
    'samesite' => $params['samesite'],
]);
session_destroy();

header('Cache-Control: no-store');
header('Location: ../index.php', true, 302);
exit;
