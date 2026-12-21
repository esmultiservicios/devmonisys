<?php
// Deployment, the HTTP runtime and CLI workers must resolve the same private file.
// The probe only needs its location, even when the JSON or the database is unavailable.
final class MonisysConfigError extends RuntimeException {}

function monisys_config_override(): ?string
{
    $override = getenv('MONISYS_CONFIG_FILE', true);
    return is_string($override) && trim($override) !== '' ? str_replace('\\', '/', trim($override)) : null;
}

function monisys_config_default(): string
{
    return PHP_OS_FAMILY === 'Windows'
        ? 'C:/credentials/monisys/.env'
        : '/home/esmultiservicios/credentials/monisys/.env';
}

function monisys_config_path(?string $destination = null, bool $provision = false): string
{
    $project = dirname(__DIR__);
    $windows = PHP_OS_FAMILY === 'Windows';
    $home = '/home/esmultiservicios';
    $default = monisys_config_default();
    $path = monisys_config_override() ?? $default;
    if (!$provision && $path === $default && !@file_exists($default) && !@is_link($default)) {
        // Transitional compatibility for installations that used the old default.
        $legacy = $windows ? 'C:/laragon/credentials/monisys/config.json' : dirname($default).'/config.json';
        // An unreadable existing directory must not be treated as an absent file.
        $private = dirname($default);
        if ((!@file_exists($private) || (@is_readable($private) && ($windows || @is_executable($private))))
            && (@file_exists($legacy) || @is_link($legacy))) {
            $path = $legacy;
        }
    }
    if (!preg_match($windows ? '~^[a-zA-Z]:/~' : '~^/~', $path)
        || preg_match('~(?:^|/)\.\.?(?:/|$)|[\x00-\x1f]~', $path)
        || @is_link($path) || @is_link(dirname($path))) {
        throw new MonisysConfigError('Ubicación privada inválida');
    }

    $dir = @realpath(dirname($path));
    if ($dir === false) {
        throw new MonisysConfigError('Directorio privado inexistente o inaccesible');
    }
    $roots = [$project, $_SERVER['DOCUMENT_ROOT'] ?? '', $destination];
    if ($windows) $roots[] = 'C:/laragon/www';
    else array_push($roots, $home.'/public_html', $home.'/repositories');
    foreach ($roots as $root) {
        if (!$root || !($base = @realpath($root))) continue;
        if (stripos(rtrim($dir, '/\\').DIRECTORY_SEPARATOR, rtrim($base, '/\\').DIRECTORY_SEPARATOR) === 0) {
            throw new MonisysConfigError('Ubicación privada inválida');
        }
    }
    if (!$windows && in_array($path, [$default, dirname($default).'/config.json'], true) && $dir !== dirname($default)) {
        throw new MonisysConfigError('Ubicación privada inválida');
    }
    return $dir.DIRECTORY_SEPARATOR.basename($path);
}

function monisys_parse_env(string $raw): array
{
    $schema = [
        'PANEL_TOTP_KEY'=>['panel','totp_key'],
        'PANEL_DB_PRIVILEGE_MODE'=>['panel','privilege_mode'],
        'PANEL_RECOVERY_BASE_URL'=>['panel','recovery','base_url'],
        'PANEL_MAIL_REGISTRATION_BCC'=>['panel','mail','registration_bcc'],
        'PANEL_QA_SMTP_HOST'=>['panel','mail','qa_smtp','host'],
        'PANEL_QA_SMTP_PORT'=>['panel','mail','qa_smtp','port'],
        'MONITOR_TARGETS'=>['monitor','targets'],
    ];
    foreach (['panel','monitor'] as $process) {
        $prefix = strtoupper($process);
        foreach (['host','port','name','username','password'] as $field) {
            $schema[$prefix.'_DB_'.strtoupper($field)] = [$process,'database',$field];
        }
        $schema[$prefix.'_MAIL_METHOD'] = [$process,'mail','method'];
        foreach (['host','port','username','password','encryption','from_address','from_name'] as $field) {
            $schema[$prefix.'_SMTP_'.strtoupper($field)] = [$process,'mail','microsoft365_smtp',$field];
        }
    }
    $config = $seen = [];
    foreach (preg_split('/\r\n|\n|\r/', $raw) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        if (!preg_match('/^([A-Z][A-Z0-9_]*)\s*=(.*)$/D', $line, $match)) {
            throw new MonisysConfigError('Sintaxis .env inválida');
        }
        $key = $match[1];
        if (!isset($schema[$key]) || isset($seen[$key])) {
            throw new MonisysConfigError('Variable .env desconocida o repetida');
        }
        $seen[$key] = true;
        $value = trim($match[2]);
        $segments = $schema[$key];
        if (in_array($key, ['PANEL_MAIL_REGISTRATION_BCC','MONITOR_TARGETS'], true)) {
            $decoded = json_decode($value);
            if (($key === 'PANEL_MAIL_REGISTRATION_BCC' && !is_object($decoded))
                || ($key === 'MONITOR_TARGETS' && !is_array($decoded))) {
                throw new MonisysConfigError('Mapa de destinatarios o lista de destinos .env inválidos');
            }
            $value = json_decode($value, true);
        } else {
            if (str_starts_with($value, '"')) {
                $value = json_decode($value);
                if (!is_string($value)) throw new MonisysConfigError('Cadena .env inválida');
            }
            if (preg_match('/[\x00-\x1f\x7f]/', $value)) throw new MonisysConfigError('Cadena .env inválida');
            if (end($segments) === 'port') {
                if (!ctype_digit($value) || (int)$value < 1 || (int)$value > 65535) {
                    throw new MonisysConfigError('Puerto .env inválido');
                }
                $value = (int)$value;
            }
        }
        $entry = &$config;
        foreach ($segments as $segment) $entry = &$entry[$segment];
        $entry = $value;
        unset($entry);
    }
    return $config;
}

function monisys_read_config(string $file, ?string &$contents = null): array
{
    if (@is_link($file)) throw new MonisysConfigError('Ubicación privada inválida');
    if (!@file_exists($file)) throw new MonisysConfigError('Archivo privado inexistente');
    if (!@is_file($file) || !@is_readable($file)
        || (PHP_OS_FAMILY !== 'Windows' && !(@fileperms($file) & 0400))) {
        throw new MonisysConfigError('Archivo privado ilegible');
    }
    if (PHP_OS_FAMILY !== 'Windows' && ((@fileperms($file) | @fileperms(dirname($file))) & 0077)) {
        throw new MonisysConfigError('Permisos privados inválidos (directorio 0700, archivo 0600)');
    }
    $raw = @file_get_contents($file);
    if ($raw === false) throw new MonisysConfigError('Archivo privado ilegible');
    $legacy = strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'json';
    $config = $legacy ? json_decode($raw, true) : monisys_parse_env($raw);
    if (!is_array($config) || (!is_array($config['panel'] ?? null) && !is_array($config['monitor'] ?? null))) {
        throw new MonisysConfigError($legacy ? 'JSON privado inválido o sin secciones de servicio' : 'Configuración .env vacía');
    }
    $contents = $raw;
    return $config;
}

function monisys_panel_privilege_mode(array $config): string
{
    $panel = $config['panel'] ?? [];
    $mode = array_key_exists('privilege_mode', $panel) ? $panel['privilege_mode'] : 'strict';
    if (!in_array($mode, ['strict', 'institutional_shared'], true)) {
        throw new MonisysConfigError('PANEL_DB_PRIVILEGE_MODE inválido');
    }
    return $mode;
}

function monisys_panel_database_matches(array $database, bool $production): bool
{
    $name = $database['name'] ?? '';
    return is_string($name)
        && strtolower((string)($database['username'] ?? '')) !== 'root'
        && in_array($database['host'] ?? '', $production ? ['localhost','127.0.0.1'] : ['127.0.0.1'], true)
        && ($production ? $name === 'esmultiservicios_monisys'
            : preg_match('/^monisys_qa(?:_[a-z0-9]+)?$/D', $name) && ($database['port'] ?? 3306) !== 3306);
}

function monisys_connect(array $config, string $process): mysqli
{
    $db = $config[$process]['database'] ?? null;
    $invalid = "Configuración de base inválida ($process)";
    if (!is_array($db) || !is_int($db['port'] ?? null) || $db['port'] < 1 || $db['port'] > 65535) {
        throw new MonisysConfigError($invalid);
    }
    foreach (['host','name','username','password'] as $key) {
        if (!is_string($db[$key] ?? null) || trim($db[$key]) === '') throw new MonisysConfigError($invalid);
    }
    if (monisys_panel_privilege_mode($config) === 'institutional_shared') {
        if (!monisys_panel_database_matches($db, PHP_OS_FAMILY !== 'Windows')) {
            throw new MonisysConfigError('Revisar identidad de la base institucional o QA');
        }
        if ($process === 'monitor') {
            $panel = $config['panel']['database'] ?? [];
            foreach (['host','port','name'] as $field) {
                if ($db[$field] !== ($panel[$field] ?? null)) {
                    throw new MonisysConfigError('Destino de monitor incompatible');
                }
            }
            if ($db['username'] === ($panel['username'] ?? null)) {
                throw new MonisysConfigError('Usar cuenta exclusiva de monitor');
            }
        }
    }
    try {
        $connection = @new mysqli($db['host'], $db['username'], $db['password'], $db['name'], $db['port']);
        if (!$connection->connect_errno) return $connection;
    } catch (Throwable) {
        // Keep driver diagnostics, server identities and credentials out of output.
    }
    throw new MonisysConfigError("Conexión de base fallida ($process)");
}
