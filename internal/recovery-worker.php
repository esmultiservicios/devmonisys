<?php

require_once __DIR__ . '/recovery.php';
monisys_cli_only();
maintenance_worker('mail');

require_once __DIR__ . '/../phpmailer/Exception.php';
require_once __DIR__ . '/../phpmailer/PHPMailer.php';
require_once __DIR__ . '/../phpmailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

$panel = monisys_configuration()['panel'] ?? [];
$origin = rtrim((string) ($panel['recovery']['base_url'] ?? ''), '/');
$qa = ($panel['mail']['method'] ?? '') === 'qa_smtp';
$parts = parse_url($origin);
if (!$parts || !filter_var($origin, FILTER_VALIDATE_URL) || empty($parts['host'])
    || isset($parts['user']) || isset($parts['query']) || isset($parts['fragment'])
    || (!$qa && ($parts['scheme'] ?? '') !== 'https')
    || ($qa && (!preg_match('#\Ahttp://127\.0\.0\.1:[0-9]{4,5}\z#', $origin)
        || ($panel['database']['host'] ?? '') !== '127.0.0.1'
        || ($panel['database']['port'] ?? 3306) === 3306
        || ($panel['database']['name'] ?? '') !== 'monisys_qa'))) {
    monisys_unavailable('URL de recuperación');
}
$smtp = monisys_mail_settings('panel');

$db = monisys_database('panel');
$db->query('DELETE FROM password_recovery_tokens WHERE expires_at <= UTC_TIMESTAMP()');
$db->query('DELETE FROM password_recovery_requests WHERE expires_at <= UTC_TIMESTAMP()');
$db->execute_query('DELETE FROM password_recovery_limits WHERE period < ?', [intdiv(time(), 900) - 4]);

for ($count = 0; $count < 25; $count++) {
    $db->begin_transaction();
    try {
        $job = $db->query('SELECT id, email FROM password_recovery_requests ORDER BY id LIMIT 1 FOR UPDATE SKIP LOCKED')->fetch_assoc();
        if (!$job) {
            $db->commit();
            break;
        }
        $account = $db->execute_query(
            'SELECT usuarios_id, email FROM usuarios WHERE email = ? AND estado = 1 FOR UPDATE',
            [$job['email']]
        )->fetch_assoc();
        $db->execute_query('DELETE FROM password_recovery_requests WHERE id = ?', [$job['id']]);
        if ($account) {
            $token = bin2hex(random_bytes(32));
            $hash = hash('sha256', $token, true);
            $db->execute_query(
                'INSERT INTO password_recovery_tokens VALUES (?, ?, UTC_TIMESTAMP() + INTERVAL 30 MINUTE)',
                [$hash, $account['usuarios_id']]
            );
        }
        $db->commit();
    } catch (Throwable) {
        $db->rollback();
        monisys_unavailable('cola de recuperación');
    }
    if (!$account) {
        continue;
    }
    try {
        $mail = new PHPMailer(true);
        monisys_configure_mail($mail, $smtp);
        $mail->Timeout = 8;
        $mail->CharSet = 'UTF-8';
        $mail->isHTML(false);
        $mail->addAddress($account['email']);
        $mail->Subject = 'Recuperar acceso a MoniSys';
        $mail->Body = "Abre este enlace de un solo uso. Vence en 30 minutos.\n\n"
            . $origin . '/recuperar.php#' . $token
            . "\n\nSi no solicitaste el cambio, puedes ignorar este mensaje.";
        $mail->send();
    } catch (Throwable) {
        $db->execute_query('DELETE FROM password_recovery_tokens WHERE token_hash = ?', [$hash]);
        error_log('MoniSys: no se pudo entregar un enlace de recuperación.');
    }
}
