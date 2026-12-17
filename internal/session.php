<?php

require_once __DIR__ . '/runtime.php';

function monisys_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (!@session_start([
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'cookie_httponly' => 1,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ])) {
        monisys_unavailable('sesión');
    }
}

function monisys_require_session(?string $redirect = null): void
{
    monisys_start_session();
    $user = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($user && isset($_SESSION['session_revision'])) {
        try {
            $account = monisys_database('panel')->execute_query(
                'SELECT session_revision, nombre FROM usuarios WHERE usuarios_id = ?', [$user]
            )->fetch_row();
        } catch (Throwable) {
            monisys_unavailable('validación de sesión');
        }
        if ($account && (string) $account[0] === $_SESSION['session_revision']) {
            $_SESSION['account_name'] = (string) $account[1];
            return;
        }
    }
    if ($user) {
        $_SESSION = [];
        session_destroy();
    }

    header('Cache-Control: no-store');
    if ($redirect !== null) {
        header('Location: ' . $redirect, true, 302);
    } else {
        http_response_code(401);
        header('Content-Type: application/json; charset=UTF-8');
        echo '{"message":"Inicia sesión para continuar."}';
    }
    exit;
}
