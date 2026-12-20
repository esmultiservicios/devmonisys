<?php
// Destination policy used by the existing CLI publisher.
if (PHP_SAPI !== 'cli') exit(1);

function hosting_path_is_plain(string $path): bool
{
    if (is_link($path)) return false;
    if (!file_exists($path)) return true;
    $resolved = realpath($path);
    if ($resolved === false) return false;
    if (PHP_OS_FAMILY === 'Windows') {
        return strcasecmp(str_replace('\\','/',$resolved), str_replace('\\','/',$path)) === 0;
    }
    return $resolved === $path;
}

function hosting_file(string $path, int $limit = 131072): ?string
{
    clearstatcache(true, $path);
    $name = basename($path);
    ensure(hosting_path_is_plain($path), "Enlace en destino ($name)");
    if (!file_exists($path)) return null;
    ensure(is_file($path) && is_readable($path) && filesize($path) <= $limit, "Archivo de hosting inválido ($name)");
    $bytes = file_get_contents($path, false, null, 0, $limit + 1);
    ensure(is_string($bytes) && strlen($bytes) <= $limit, "No se pudo leer ($name)");
    return $bytes;
}

function hosting_php_setting(string $key, string $value, bool $flag = false): bool
{
    // MultiPHP writes quoted strings in Apache and may omit the quotes in INI.
    if (preg_match('/^(["\x27])(.*)\1$/D', $value, $quoted)) $value = $quoted[2];
    if (in_array($key, ['display_errors','expose_php'], true)) {
        return in_array(strtolower($value), ['off','false','no','0'], true);
    }
    if (in_array($key, ['log_errors','zlib.output_compression'], true)) {
        return in_array(strtolower($value), ['on','off','true','false','yes','no','0','1'], true);
    }
    if ($flag) return false;
    if ($key === 'error_log') {
        // cPanel's account logs are outside the public and staging trees.
        return preg_match('~^/home/esmultiservicios/logs/[A-Za-z0-9_-][A-Za-z0-9_.-]*\.log$~D', $value)
            && hosting_path_is_plain(dirname($value)) && hosting_path_is_plain($value)
            && (!file_exists($value) || is_file($value));
    }
    if ($key === 'session.save_path') {
        return preg_match('~^/[a-zA-Z0-9_./-]+$~D', $value)
            && !preg_match('~//|/\.\.?(?:/|$)|^/home/esmultiservicios/(?:public_html|repositories)(?:/|$)~', $value);
    }
    return in_array($key, ['max_execution_time','max_input_time','max_input_vars','memory_limit',
        'post_max_size','session.gc_maxlifetime','upload_max_filesize'], true)
        && (bool)preg_match('/^(?:-1|[0-9]+[KMG]?)$/iD', $value);
}

function validate_hosting_ini(string $bytes, string $name): void
{
    ensure(!preg_match('/[\x00-\x08\x0b-\x1f\x7f]/', str_replace("\r\n", "\n", $bytes)),
        "Caracteres de control en configuración ($name)");
    foreach (preg_split('/\r\n|\n/', $bytes) as $i => $line) {
        $line = trim($line, " \t");
        if ($line === '' || str_starts_with($line, ';') || $line === '[PHP]') continue;
        $context = "$name, línea ".($i + 1);
        ensure(preg_match('/^([\w.]+)[ \t]*=[ \t]*(.+)$/D', $line, $parts), "Sintaxis INI sin reconocer ($context)");
        ensure(hosting_php_setting($parts[1], $parts[2]), "Ajuste PHP incompatible ($context, {$parts[1]})");
    }
}

function validate_htaccess_hosting(string $local): void
{
    $block = $module = null;
    $seen = [];
    $handler = false;
    $lines = preg_split('/\r\n|\n/', $local);
    for ($i = 0; $i < count($lines); ++$i) {
        $raw = $lines[$i];
        $line = trim($raw, " \t");
        $error = '.htaccess local incompatible (línea '.($i + 1).')';
        if (preg_match('/^# php -- (BEGIN|END) cPanel-generated handler, do not edit$/D', $line, $m)) {
            $kind = 'handler';
        } elseif (preg_match('/^# (BEGIN|END) cPanel-generated php ini directives, do not edit$/D', $line, $m)) {
            $kind = 'ini';
        } else {
            $kind = null;
        }
        if ($kind !== null) {
            if ($m[1] === 'BEGIN') {
                ensure($block === null && !isset($seen[$kind]), "$error. Bloque cPanel duplicado o anidado");
                $seen[$kind] = true;
                $block = $kind;
            } else {
                ensure($block === $kind && $module === null && ($kind !== 'handler' || $handler), "$error. Bloque cPanel incompleto");
                $block = null;
            }
            continue;
        }
        if ($line === '' || str_starts_with($line, '#')) {
            ensure(!str_ends_with($line, '\\') && !preg_match('/^#.*(?:BEGIN|END).*cPanel-generated/i', $line),
                "$error. Marcador o continuación no reconocidos");
            continue;
        }
        if ($block === null) {
            if (preg_match('/^Options(?:[ \t]+-(?:Indexes|MultiViews))+$/D', $line)
                || preg_match('/^Header[ \t]+always[ \t]+set[ \t]+(?:Strict-Transport-Security|X-Content-Type-Options|X-Frame-Options|Referrer-Policy)[ \t]+"[A-Za-z0-9 ;=_-]+"$/Di', $line)) continue;
            if ($line === 'RewriteCond %{HTTPS} off'
                && preg_match('~^[ \t]*RewriteRule[ \t]+\^[ \t]+https://monisys\.app%\{REQUEST_URI\}[ \t]+\[(?:R=301,L|L,R=301)\][ \t]*$~D',
                    $lines[$i + 1] ?? '')) {
                ++$i;
                continue;
            }
            throw new RuntimeException("$error. Directiva local no reconocida. Revisar con el administrador");
        }
        if (preg_match('/^<IfModule (\w+)>$/D', $line, $m)) {
            $allowed = $block === 'handler' ? ['mime_module'] : ['php_module','php8_module','php85_module','lsapi_module'];
            ensure($module === null && in_array($m[1], $allowed, true), "$error. Módulo cPanel no reconocido");
            $module = $m[1];
        } elseif ($line === '</IfModule>') {
            ensure($module !== null, "$error. Cierre de módulo inesperado");
            $module = null;
        } elseif ($block === 'handler') {
            ensure($module === 'mime_module' && !$handler
                && preg_match('/^AddHandler[ \t]+application\/x-httpd-ea-php85[ \t]+\.php(?:[ \t]+\.(?:php8|phtml)){0,2}$/D', $line),
                "$error. Handler PHP distinto de ea-php85 o no reconocido");
            $handler = true;
        } else {
            ensure($module !== null && preg_match('/^php_(value|flag)[ \t]+([\w.]+)[ \t]+(.+)$/D', $line, $m),
                "$error. Sintaxis PHP administrada no reconocida");
            ensure(hosting_php_setting($m[2], $m[3], $m[1] === 'flag'), "$error. Ajuste PHP incompatible ({$m[2]})");
        }
    }
    ensure($block === null, '.htaccess local con bloque cPanel sin cerrar');
}

function compose_htaccess(string $candidate, string $local): string
{
    ensure(!preg_match('/[\x00-\x08\x0b-\x1f\x7f]/', str_replace("\r\n", "\n", $local)),
        '.htaccess contiene caracteres de control');
    $begin = '# BEGIN MoniSys';
    $end = '# END MoniSys';
    preg_match_all('/^# BEGIN MoniSys ([0-9a-f]{64})\r?\n(.*?)\r?\n# END MoniSys(?:\r?\n|$)/ms',
        $local, $blocks, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
    ensure(count($blocks) <= 1, '.htaccess contiene bloques MoniSys duplicados');
    if ($blocks) {
        [[$matched, $offset], [$sha], [$rules]] = $blocks[0];
        ensure(hash('sha256', str_replace("\r\n", "\n", $rules)) === $sha, '.htaccess contiene cambios dentro del bloque MoniSys');
        $local = substr_replace($local, '', $offset, strlen($matched));
    } else {
        // Exact legacy block, independent of future changes in the candidate.
        $legacy = '/^Options -Indexes -MultiViews\r?\n(?:(?!^Options\b).)*?^<\/FilesMatch>(?:\r?\n|$)/ms';
        $local = preg_replace_callback($legacy, static function (array $match): string {
            $rules = trim(str_replace("\r\n", "\n", $match[0]));
            return hash('sha256', $rules) === '051b8095a4d51796d4443e39cde03839e99eefb88837cc1b982e75bbe1b8cb87' ? '' : $match[0];
        }, $local, 1);
    }
    ensure(!str_contains($local, $begin) && !str_contains($local, $end), '.htaccess contiene marcadores MoniSys incompletos');
    validate_htaccess_hosting($local);
    $rules = trim(str_replace("\r\n", "\n", $candidate));
    $generated = $begin.' '.hash('sha256', $rules)."\n".$rules."\n".$end."\n";
    return (str_contains($local, "\r\n") ? str_replace("\n", "\r\n", $generated) : $generated).$local;
}

function hosting_directories(string $root): void
{
    foreach (['cgi-bin', '.well-known'] as $name) {
        $path = "$root/$name";
        ensure(hosting_path_is_plain($path), "Enlace en destino ($name)");
        if (!file_exists($path)) continue;
        ensure(is_dir($path) && is_readable($path), "Directorio de hosting inválido ($name)");
        foreach (new FilesystemIterator($path) as $entry) {
            ensure($name === '.well-known' && hosting_path_is_plain($entry->getPathname()) && $entry->isDir()
                && in_array($entry->getFilename(), ['acme-challenge','pki-validation'], true),
                "Contenido de hosting no reconocido ($name)");
            foreach (new FilesystemIterator($entry->getPathname()) as $token) {
                $pattern = $entry->getFilename() === 'acme-challenge' ? '/^[A-Za-z0-9_-]+$/D' : '/^[A-Za-z0-9_-]+\.txt$/Di';
                ensure(hosting_path_is_plain($token->getPathname()) && $token->isFile() && preg_match($pattern, $token->getFilename()),
                    "Archivo de validación de certificado inesperado ($name)");
            }
        }
    }
}

function hosting_destination(string $root, string $privateFile, array $files, array $state): array
{
    foreach (['php.ini','.user.ini'] as $name) {
        $bytes = hosting_file("$root/$name");
        if ($bytes !== null) validate_hosting_ini($bytes, $name);
    }
    hosting_directories($root);
    $allowed = ['php.ini','.user.ini','.htaccess','.well-known','cgi-bin','monisys-origin.txt','index.html'];
    if (isset($state['candidate']) || is_file("$root/availability.php")) {
        foreach (array_keys($files) as $file) $allowed[] = explode('/', $file)[0];
    }
    ensure(!array_diff(scandir($root), ['.','..',...$allowed]), 'El DocumentRoot contiene archivos ajenos');
    $index = hosting_file("$root/index.html", 1048576);
    if ($index !== null) {
        $receipt = dirname($privateFile).'/index-html.sha256';
        ensure(!isset($state['published']), 'index.html inesperado después de la primera publicación');
        $approved = hosting_file($receipt, 66);
        ensure($approved !== null && (PHP_OS_FAMILY === 'Windows' || ((fileperms($receipt) & 0777) === 0600
            && fileowner($receipt) === fileowner(dirname($privateFile))))
            && hash_equals(hash('sha256', $index), trim($approved)),
            'index.html sin aprobación. Revisar la página inicial y su huella privada');
    }
    $original = hosting_file("$root/.htaccess");
    $combined = compose_htaccess(file_get_contents('.htaccess'), $original ?? '');
    return [$original, $combined, $index];
}
