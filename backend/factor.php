<?php
require_once __DIR__ . '/../internal/totp.php';
require_once __DIR__ . '/configGenerales.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
monisys_start_session();
$action = $_POST['action'] ?? '';
$challenge = $action === 'verify';
if (!$challenge) {
    monisys_require_session();
}
if (!in_array($action, ['start', 'enable', 'verify', 'renew', 'disable'], true)
    || !is_string($_POST['csrf'] ?? null) || !hash_equals(factor_csrf(), $_POST['csrf'])
    || ($challenge && !challenge_valid())) {
    factor_reply(['message' => 'Vuelve a iniciar sesión.'], 403);
}

$id = (int)($challenge ? $_SESSION['challenge']['id'] : $_SESSION['user_id']);
$revision = $challenge ? $_SESSION['challenge']['revision'] : $_SESSION['session_revision'];
$db = monisys_database('panel');
try {
    // Serialize factor use and password/session changes on the same account.
    $db->begin_transaction();
    $user = $db->execute_query(
        'SELECT u.usuarios_id, u.clientes_id, u.pass, u.has_expiration, u.expiration_date,
                u.session_revision, r.nombre AS rol
         FROM usuarios u JOIN rols r USING (rols_id) WHERE usuarios_id = ? FOR UPDATE', [$id]
    )->fetch_assoc();
    if (!$user || (string)$user['session_revision'] !== $revision || access_expired($user)) {
        $db->rollback();
        factor_reply(['message' => 'Vuelve a iniciar sesión.'], 403);
    }
    $row = $db->execute_query('SELECT * FROM account_totp WHERE usuarios_id = ? FOR UPDATE', [$id])->fetch_assoc();
    $setup = in_array($action, ['start', 'enable'], true);
    if ($setup === isset($row['secret_box'])) {
        $db->rollback();
        factor_reply(['message' => 'El estado cambió. Actualiza la página.'], 409);
    }
    $now = time();
    $window = (int)($row['window_start'] ?? 0);
    $attempts = (int)($row['failures'] ?? 0);
    if ($window + 600 <= $now) {
        $window = $now;
        $attempts = 0;
    }
    if ($attempts >= 5) {
        $db->rollback();
        factor_reply(['message' => 'Límite de intentos alcanzado. Espera diez minutos.'], 429);
    }
    if ($action === 'start') {
        $secret = random_bytes(20);
        $_SESSION['setup'] = ['box' => totp_seal($secret, $id), 'until' => $now + 600];
        $db->commit();
        factor_reply(['key' => totp_base32($secret), 'label' => "MoniSys:Cuenta-$id"]);
    }
    if ($setup && ($_SESSION['setup']['until'] ?? 0) <= $now) {
        $db->rollback();
        factor_reply(['message' => 'La configuración venció. Actualiza la página y vuelve a empezar.'], 409);
    }
    $box = $setup ? $_SESSION['setup']['box'] : $row['secret_box'];
    $last = (int)($row['last_step'] ?? 0);
    $hashes = json_decode($row['backup_hashes'] ?? '[]', true, 16, JSON_THROW_ON_ERROR);
    $code = is_string($_POST['code'] ?? null) ? strtoupper(str_replace([' ', '-'], '', trim($_POST['code']))) : '';
    $valid = false;
    if (preg_match('/^[0-9]{6}$/D', $code)) {
        $step = totp_match(totp_open($box, $id), $code, $last);
        if ($step !== null) {
            $last = $step;
            $valid = true;
        }
    } elseif (!$setup && preg_match('/^[A-F0-9]{20}$/D', $code)) {
        $index = array_search(hash('sha256', $code), $hashes, true);
        if ($index !== false) {
            unset($hashes[$index]);
            $valid = true;
        }
    }
    if (!$valid || (!$challenge && !$setup && (!is_string($_POST['password'] ?? null)
        || !password_verify($_POST['password'], $user['pass'])))) {
        $db->execute_query(
            'INSERT INTO account_totp (usuarios_id, failures, window_start) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE failures = VALUES(failures), window_start = VALUES(window_start)',
            [$id, $attempts + 1, $window]
        );
        $db->commit();
        factor_reply(['message' => 'Verifica tus datos y usa un código vigente que no hayas usado.'], 422);
    }

    $result = ['ok' => true];
    if ($action === 'disable') {
        $db->execute_query('DELETE FROM account_totp WHERE usuarios_id = ?', [$id]);
    } else {
        if (!$challenge) {
            $hashes = [];
            for ($i = 0; $i < 8; $i++) {
                $plain = strtoupper(bin2hex(random_bytes(10)));
                $hashes[] = hash('sha256', $plain);
                $result['codes'][] = implode('-', str_split($plain, 5));
            }
        }
        $db->execute_query(
            'INSERT INTO account_totp (usuarios_id, secret_box, last_step, backup_hashes) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE secret_box = VALUES(secret_box), last_step = VALUES(last_step),
             backup_hashes = VALUES(backup_hashes), failures = 0, window_start = 0',
            [$id, $box, $last, json_encode(array_values($hashes))]
        );
    }
    if (!$challenge) {
        $db->execute_query('UPDATE usuarios SET session_revision = session_revision + 1 WHERE usuarios_id = ?', [$id]);
        $user['session_revision']++;
    }
    $db->commit();
    access_grant($user);
    factor_reply($result);
} catch (Throwable) {
    $db->rollback();
    monisys_unavailable('verificación');
}
