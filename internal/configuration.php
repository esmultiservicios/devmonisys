<?php
// Deployment, the HTTP runtime and CLI workers must resolve the same private file.
// The probe only needs its location, even when the JSON or the database is unavailable.
final class MonisysConfigError extends RuntimeException {}

function monisys_config_override(): ?string
{
    $override = getenv('MONISYS_CONFIG_FILE', true);
    return is_string($override) && trim($override) !== '' ? str_replace('\\', '/', trim($override)) : null;
}

function monisys_config_path(?string $destination = null): string
{
    $project = dirname(__DIR__);
    $windows = PHP_OS_FAMILY === 'Windows';
    $home = $windows ? dirname($project, 2) : '/home/esmultiservicios';
    $default = str_replace('\\', '/', $home).'/credentials/monisys/config.json';
    $path = monisys_config_override() ?? $default;
    if (!preg_match($windows ? '~^[a-zA-Z]:/~' : '~^/~', $path)
        || preg_match('~(?:^|/)\.\.?(?:/|$)|[\x00-\x1f]~', $path)
        || is_link($path) || is_link(dirname($path))) {
        throw new MonisysConfigError('Ubicación privada inválida');
    }

    $dir = @realpath(dirname($path));
    if ($dir === false) {
        throw new MonisysConfigError('Directorio privado inexistente o inaccesible');
    }
    $roots = [$project, $_SERVER['DOCUMENT_ROOT'] ?? '', $destination, $home.'/public_html', $home.'/repositories'];
    if ($windows) array_push($roots, 'C:/laragon/www', $home.'/www');
    foreach ($roots as $root) {
        if (!$root || !($base = @realpath($root))) continue;
        if (stripos($dir.DIRECTORY_SEPARATOR, $base.DIRECTORY_SEPARATOR) === 0) {
            throw new MonisysConfigError('Ubicación privada inválida');
        }
    }
    if (!$windows && $path === $default && $dir !== dirname($default)) {
        throw new MonisysConfigError('Ubicación privada inválida');
    }
    return $dir.DIRECTORY_SEPARATOR.basename($path);
}

function monisys_read_config(string $file, ?string &$contents = null): array
{
    if (is_link($file)) throw new MonisysConfigError('Ubicación privada inválida');
    if (!file_exists($file)) throw new MonisysConfigError('Archivo privado inexistente');
    if (!is_file($file) || !is_readable($file)) throw new MonisysConfigError('Archivo privado ilegible');
    if (PHP_OS_FAMILY !== 'Windows' && ((fileperms($file) | fileperms(dirname($file))) & 0077)) {
        throw new MonisysConfigError('Permisos privados inválidos (directorio 0700, archivo 0600)');
    }
    $raw = @file_get_contents($file);
    if ($raw === false) throw new MonisysConfigError('Archivo privado ilegible');
    $config = json_decode($raw, true);
    if (!is_array($config) || (!is_array($config['panel'] ?? null) && !is_array($config['monitor'] ?? null))) {
        throw new MonisysConfigError('JSON privado inválido o sin secciones de servicio');
    }
    $contents = $raw;
    return $config;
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
    try {
        $connection = @new mysqli($db['host'], $db['username'], $db['password'], $db['name'], $db['port']);
        if (!$connection->connect_errno) return $connection;
    } catch (Throwable) {
        // Keep driver diagnostics, server identities and credentials out of output.
    }
    throw new MonisysConfigError("Conexión de base fallida ($process)");
}
