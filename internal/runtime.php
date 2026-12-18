<?php
require_once __DIR__.'/maintenance.php';
maintenance_gate();

function monisys_unavailable(string $component): never
{
    error_log('MoniSys: servicio no disponible (' . $component . ').');
    $response = ['message' => 'El servicio no está disponible temporalmente.'];

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $response['message'] . PHP_EOL);
        exit(1);
    }

    http_response_code(503);
    header('Retry-After: 10');
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

function monisys_configuration(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $location = getenv('MONISYS_CONFIG_FILE', true);
    $file = is_string($location) && $location !== '' && !str_contains($location, "\0")
        ? @realpath($location)
        : false;
    if ($file === false || !@is_file($file)) {
        monisys_unavailable('configuración');
    }

    $projectRoot = dirname(__DIR__);
    // Laragon también puede servir el proyecto desde el DocumentRoot general.
    $roots = [$projectRoot, $_SERVER['DOCUMENT_ROOT'] ?? ''];
    $laragonWebRoot = PHP_OS_FAMILY === 'Windows' ? @realpath('C:/laragon/www') : false;
    if ($laragonWebRoot !== false) {
        $roots[] = $laragonWebRoot;
    }
    $path = str_replace('\\', '/', $file);
    foreach ($roots as $root) {
        if ($root === '' || ($canonicalRoot = @realpath($root)) === false) {
            continue;
        }
        $prefix = rtrim(str_replace('\\', '/', $canonicalRoot), '/') . '/';
        $insideRoot = PHP_OS_FAMILY === 'Windows'
            ? strncasecmp($path, $prefix, strlen($prefix)) === 0
            : str_starts_with($path, $prefix);
        if ($insideRoot) {
            monisys_unavailable('ubicación de configuración');
        }
    }

    $contents = @file_get_contents($file);
    $decoded = is_string($contents) ? json_decode($contents, true) : null;
    if (!is_array($decoded)) {
        monisys_unavailable('configuración');
    }

    return $config = $decoded;
}

function monisys_service_settings(mixed $settings, string $service, array $strings): array
{
    if (!is_array($settings) || !is_int($settings['port'] ?? null)
        || $settings['port'] < 1 || $settings['port'] > 65535) {
        monisys_unavailable($service);
    }
    foreach ($strings as $key) {
        if (!is_string($settings[$key] ?? null) || trim($settings[$key]) === '') {
            monisys_unavailable($service);
        }
    }
    return $settings;
}

function monisys_database(string $process): mysqli
{
    $db = monisys_service_settings(
        monisys_configuration()[$process]['database'] ?? null,
        'base de datos',
        ['host', 'name', 'username', 'password']
    );
    try {
        $connection = @new mysqli($db['host'], $db['username'], $db['password'], $db['name'], $db['port']);
        if ($connection->connect_errno === 0) {
            return $connection;
        }
    } catch (mysqli_sql_exception | Error) {
        // El diagnóstico público no incluye mensajes del controlador ni datos de conexión.
    }
    monisys_unavailable('conexión de base de datos');
}

function monisys_mail_settings(string $process): array
{
    $mail = monisys_configuration()[$process]['mail'] ?? null;
    $method = $mail['method'] ?? null;
    if ($method === 'qa_smtp' && $process === 'panel') {
        $db = monisys_configuration()['panel']['database'] ?? [];
        $smtp = $mail['qa_smtp'] ?? [];
        if (($db['host'] ?? '') !== '127.0.0.1' || ($db['name'] ?? '') !== 'monisys_qa'
            || ($db['port'] ?? 3306) === 3306 || ($smtp['host'] ?? '') !== '127.0.0.1'
            || !is_int($smtp['port'] ?? null) || $smtp['port'] < 1024 || $smtp['port'] > 65535) {
            monisys_unavailable('buzón QA');
        }
        return ['port' => $smtp['port'], 'qa_only' => true, 'registration_bcc' => []];
    }
    if ($method === 'microsoft_graph') {
        monisys_unavailable('Microsoft Graph pendiente de integración');
    }
    if ($method !== 'microsoft365_smtp') {
        monisys_unavailable('método de correo');
    }

    $smtp = monisys_service_settings(
        $mail['microsoft365_smtp'] ?? null,
        'SMTP de Microsoft 365',
        ['host', 'username', 'password', 'encryption', 'from_address', 'from_name']
    );
    if (!in_array($smtp['encryption'], ['tls', 'ssl'], true)
        || !filter_var($smtp['from_address'], FILTER_VALIDATE_EMAIL)) {
        monisys_unavailable('smtp');
    }
    if ($process === 'panel') {
        $bcc = $mail['registration_bcc'] ?? null;
        if (!is_array($bcc)) {
            monisys_unavailable('smtp');
        }
        foreach ($bcc as $address => $name) {
            if (!filter_var($address, FILTER_VALIDATE_EMAIL) || !is_string($name)) {
                monisys_unavailable('smtp');
            }
        }
        $smtp['registration_bcc'] = $bcc;
    }
    return $smtp;
}

function monisys_configure_mail(\PHPMailer\PHPMailer\PHPMailer $mail, array $smtp): void
{
    $mail->isSMTP();
    if ($smtp['qa_only'] ?? false) {
        $mail->Host = '127.0.0.1';
        $mail->Port = $smtp['port'];
        $mail->SMTPAutoTLS = false;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom('monisys@example.test', 'MoniSys QA');
        return;
    }
    $mail->SMTPKeepAlive = true;
    $mail->Host = $smtp['host'];
    $mail->SMTPAuth = true;
    $mail->Username = $smtp['username'];
    $mail->Password = $smtp['password'];
    $mail->SMTPSecure = $smtp['encryption'];
    $mail->Port = $smtp['port'];
    $mail->setFrom($smtp['from_address'], $smtp['from_name']);
    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';
}

function monisys_cli_only(): void
{
    if (PHP_SAPI !== 'cli') {
        http_response_code(403);
        exit;
    }
}
