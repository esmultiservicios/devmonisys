<?php

require_once __DIR__ . '/runtime.php';

const MONISYS_RECOVERY_ACK = 'Si hay una cuenta asociada, recibirás un correo con las instrucciones.';

function monisys_recovery_enqueue(mysqli $db, string $email, string $ip): void
{
    $valid = strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL);
    $period = intdiv(time(), 900);
    $db->begin_transaction();
    try {
        $allowed = true;
        foreach (['ip' => [$ip, 10], 'email' => [$valid ? strtolower($email) : '', 3]] as $scope => [$value, $limit]) {
            $bucket = hash('sha256', $scope . ':' . $value, true);
            $db->execute_query(
                'INSERT INTO password_recovery_limits (bucket, period, attempts) VALUES (?, ?, 1)
                 ON DUPLICATE KEY UPDATE attempts = IF(period = VALUES(period), LEAST(attempts + 1, 1000), 1), period = VALUES(period)',
                [$bucket, $period]
            );
            $attempts = $db->execute_query('SELECT attempts FROM password_recovery_limits WHERE bucket = ?', [$bucket])->fetch_row()[0];
            if ($attempts > $limit) {
                $allowed = false;
                break;
            }
        }
        if ($allowed && $valid) {
            $db->execute_query(
                'INSERT INTO password_recovery_requests (email, expires_at) VALUES (?, UTC_TIMESTAMP() + INTERVAL 15 MINUTE)',
                [$email]
            );
        }
        $db->commit();
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    }
}

function monisys_recovery_change(mysqli $db, string $token, string $password): bool
{
    if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
        return false;
    }
    $hash = hash('sha256', $token, true);
    $query = 'SELECT usuarios_id FROM password_recovery_tokens WHERE token_hash = ? AND expires_at > UTC_TIMESTAMP()';
    $owner = $db->execute_query($query, [$hash])->fetch_row();
    if (!$owner) {
        return false;
    }
    $user = $owner[0];
    $replacement = password_hash($password, PASSWORD_DEFAULT);
    $db->begin_transaction();
    try {
        // El bloqueo de cuenta serializa la emisión y el consumo de sus enlaces.
        $account = $db->execute_query('SELECT usuarios_id FROM usuarios WHERE usuarios_id = ? AND estado = 1 FOR UPDATE', [$user])->fetch_row();
        if (!$account || !$db->execute_query($query . ' FOR UPDATE', [$hash])->fetch_row()) {
            $db->rollback();
            return false;
        }
        $db->execute_query('UPDATE usuarios SET pass = ?, session_revision = session_revision + 1 WHERE usuarios_id = ?', [$replacement, $user]);
        $db->execute_query('DELETE FROM password_recovery_tokens WHERE usuarios_id = ?', [$user]);
        $db->commit();
        return true;
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    }
}
