<?php
require_once __DIR__ . '/session.php';

function totp_key(): string
{
    $value = monisys_configuration()['panel']['totp_key'] ?? null;
    $key = is_string($value) ? base64_decode($value, true) : false;
    if (!$key || strlen($key) !== 32) {
        monisys_unavailable('clave del segundo factor');
    }
    return $key;
}

function totp_seal(string $secret, int $id): string
{
    $nonce = random_bytes(12);
    $cipher = openssl_encrypt($secret, 'aes-256-gcm', totp_key(), OPENSSL_RAW_DATA,
        $nonce, $tag, "MoniSys:totp:$id");
    if ($cipher === false) {
        throw new RuntimeException();
    }
    return base64_encode($nonce . $tag . $cipher);
}

function totp_open(string $box, int $id, ?string $key = null): string
{
    $raw = base64_decode($box, true);
    if (!$raw || strlen($raw) !== 48) {
        throw new RuntimeException();
    }
    $secret = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $key ?? totp_key(), OPENSSL_RAW_DATA,
        substr($raw, 0, 12), substr($raw, 12, 16), "MoniSys:totp:$id");
    if ($secret === false) {
        throw new RuntimeException();
    }
    return $secret;
}

// 20 bytes give exactly 32 Base32 symbols without padding.
function totp_base32(string $secret): string
{
    $bits = '';
    foreach (str_split($secret) as $byte) {
        $bits .= sprintf('%08b', ord($byte));
    }
    $encoded = '';
    foreach (str_split($bits, 5) as $chunk) {
        $encoded .= 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'[bindec($chunk)];
    }
    return $encoded;
}

function totp_match(string $secret, string $code, int $last): ?int
{
    $now = intdiv(time(), 30);
    foreach ([$now, $now - 1, $now + 1] as $step) {
        $digest = hash_hmac('sha1', pack('J', $step), $secret, true);
        $offset = ord($digest[19]) & 15;
        $number = unpack('N', substr($digest, $offset, 4))[1] & 0x7fffffff;
        if (hash_equals(sprintf('%06d', $number % 1000000), $code)) {
            return $step > $last ? $step : null;
        }
    }
    return null;
}

function access_expired(array $account): bool
{
    return (int)$account['has_expiration'] === 1 && $account['expiration_date'] !== null
        && date('Y-m-d') >= $account['expiration_date'];
}

function access_rotate(): void
{
    $_SESSION = [];
    if (!@session_regenerate_id(true)) {
        monisys_unavailable('sesión');
    }
}

function access_grant(array $account): void
{
    access_rotate();
    $_SESSION = [
        'user_id' => (string)$account['usuarios_id'],
        'rol' => $account['rol'],
        'clientes_id' => (string)$account['clientes_id'],
        'has_expiration' => (string)$account['has_expiration'],
        'expiration_date' => $account['expiration_date'],
        'session_revision' => (string)$account['session_revision'],
    ];
}

function factor_csrf(): string
{
    return $_SESSION['factor_csrf'] ??= bin2hex(random_bytes(32));
}

function challenge_valid(): bool
{
    return isset($_SESSION['challenge']) && $_SESSION['challenge']['until'] > time();
}

function factor_reply(array $result, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($result);
    exit;
}
