<?php
// Run from the managed checkout, never from the live directory.
if (PHP_SAPI !== 'cli') exit(1);
require_once dirname(__DIR__).'/maintenance.php';
require_once dirname(__DIR__).'/totp.php';
require_once __DIR__.'/migration_plan.php';
require_once __DIR__.'/cpanel_destination.php';
umask(0077);
ini_set('display_errors','0');
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function ensure(bool $ok, string $message): void
{
    if (!$ok) throw new RuntimeException($message);
}

function save_stage(string $stage): void
{
    global $dir,$state;
    $now = time();
    if ($stage!=='recovery' && isset($state['start']) && in_array($state['stage'],['drain','backup','copy','verify'],true)) {
        $state['samples'][$state['stage']] = $now-$state['start'];
    }
    $state['stage'] = $stage;
    $state['start'] = $now;
    if ($stage === 'ready') {
        $state['windows'][] = [$state['opened'],$now];
        unset($state['opened']);
        $state['durations'] = $state['samples'];
        unset($state['samples']);
    }
    $json = json_encode($state,JSON_THROW_ON_ERROR);
    ensure(file_put_contents("$dir/next",$json) === strlen($json) && rename("$dir/next","$dir/state.json"),'Estado');
    echo gmdate('c')." $stage\n";
}

function lease(string $name, bool $wait = true)
{
    global $dir;
    $handle = fopen("$dir/$name.lock",'c+');
    ensure($handle && flock($handle,LOCK_EX | ($wait ? 0 : LOCK_NB)),"Bloqueo $name");
    return $handle;
}

function install_file(string $source,string $target,bool $public, ?string $contents = null): void
{
    $parent = dirname($target);
    if (!is_dir($parent)) {
        $mask = umask($public ? 0022 : 0077);
        ensure(mkdir($parent,$public ? 0755 : 0700,true),'Directorio');
        umask($mask);
    }
    $tmp = tempnam($parent,'.release-');
    try {
        ensure($tmp && ($contents === null ? copy($source,$tmp) : file_put_contents($tmp,$contents) === strlen($contents))
            && chmod($tmp,$public ? 0644 : 0600)
            && rename($tmp,$target),'Instalación');
    } finally {
        if ($tmp && is_file($tmp)) unlink($tmp);
    }
}

function manifest(): array
{
    $result = [];
    $files = shell_exec('git ls-files -z');
    ensure(is_string($files) && str_ends_with($files,"\0"),'Inventario Git');
    foreach (explode("\0",$files) as $file) {
        if (!preg_match('~^(?:\.htaccess|(?:index|registro|recuperar|verificar|availability)\.php'
            .'|(?:backend|frontend|internal|phpmailer|ping/phpmailer)/[a-zA-Z0-9_.-]+\.php'
            .'|ping/(?:Database|index|setStatus|alertas)\.php'
            .'|(?:asset/css|fontawesome/css)/[\w.-]+\.css|asset/js/[\w.-]+\.(?:js|LICENSE\.txt)'
            .'|fontawesome/webfonts/[\w.-]+\.(?:woff2|ttf)|img/(?:logos/)?[\w.-]+\.(?:png|jpeg|jpg|svg|gif|webp))$~D',$file)) continue;
        ensure(is_file($file) && !is_link($file),'Origen inválido');
        $result[$file] = hash_file('sha256',$file);
    }
    foreach (['index.php','.htaccess','internal/configuration.php','internal/runtime.php','internal/maintenance.php','internal/maintenance-view.php',
        'availability.php','asset/css/maintenance.css','asset/js/availability.js','backend/panel.php',
        'frontend/servicios.php','frontend/alertas.php','frontend/reportes.php'] as $required) {
        ensure(isset($result[$required]),"Falta $required");
    }
    return $result;
}

function candidate_sha(): string
{
    $sha = trim((string)shell_exec('git rev-parse --verify HEAD'));
    $scope = PHP_OS_FAMILY==='Windows' ? '--untracked-files=no' : '--untracked-files=normal';
    ensure(preg_match('/^[0-9a-f]{40}$/D',$sha) && trim((string)shell_exec('git branch --show-current'))==='main'
        && trim((string)shell_exec("git --no-optional-locks status --porcelain $scope && echo CLEAN"))==='CLEAN'
        && !preg_match('/^[a-zS] /m',(string)shell_exec('git ls-files -v')), 'Revisar HEAD, main e integridad del clon Git');
    return $sha;
}

function domain_data(string $operation): array
{
    $data = json_decode((string)shell_exec('/usr/local/cpanel/bin/uapi --output=json DomainInfo '.$operation),true);
    ensure(($data['result']['status'] ?? null)==1 && is_array($data['result']['data'] ?? null),
        'UAPI DomainInfo no disponible. Verificar permisos con WHM');
    return $data['result']['data'];
}

function require_addon_domain(array $domains): void
{
    ensure(($domains['main_domain'] ?? '')==='esmultiservicios.com'
        && in_array('monisys.app',$domains['addon_domains'] ?? [],true)
        && !in_array('monisys.app',$domains['parked_domains'] ?? [],true),'Dominio compartido o sin alta independiente');
}

function validate_destination(string $root,string $url): void
{
    $production = $url==='https://monisys.app';
    if ($production) {
        ensure($root==='/home/esmultiservicios/public_html/monisys.app'
            && getcwd()==='/home/esmultiservicios/repositories/devmonisys','Ruta WEB01 incorrecta');
        require_addon_domain(domain_data('list_domains'));
        $domain = domain_data('single_domain_data domain=monisys.app');
        ensure(rtrim($domain['documentroot'] ?? '','/')===$root,'DocumentRoot incorrecto');
    } else {
        ensure(PHP_OS_FAMILY==='Windows' && monisys_config_override()!==null
            && preg_match('~^http://127\.0\.0\.1:[1-9][0-9]{3,4}$~D',$url)
            && basename($root)==='monisys.app' && !str_starts_with(strtolower(str_replace('\\','/',$root)),'c:/laragon/www/'),
            'Destino QA inválido');
    }
    ensure(is_dir($root) && is_writable($root) && !is_link($root)
        && !str_starts_with(strtolower(getcwd().DIRECTORY_SEPARATOR),strtolower($root.DIRECTORY_SEPARATOR))
        && !str_starts_with(strtolower($root.DIRECTORY_SEPARATOR),strtolower(getcwd().DIRECTORY_SEPARATOR)), 'Destino sin aislamiento o escritura');
    $proof = "$root/monisys-origin.txt";
    ensure(!is_link($proof) && is_file($proof) && preg_match('/^[0-9a-f]{64}\n?$/D',$marker=file_get_contents($proof)),
        'Falta identificador público monisys-origin.txt');
    $probe = curl_init("$url/monisys-origin.txt");
    curl_setopt_array($probe,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>8]);
    ensure(curl_exec($probe)===$marker && curl_getinfo($probe,CURLINFO_RESPONSE_CODE)===200,'Identidad HTTP del destino incorrecta');
    if ($production) {
        $probe = curl_init('https://esmultiservicios.com/monisys.app/monisys-origin.txt');
        curl_setopt_array($probe,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>8]);
        ensure(curl_exec($probe)!==false && in_array(curl_getinfo($probe,CURLINFO_RESPONSE_CODE),[403,404],true),
            'Verificar aislamiento de la subcarpeta bajo el sitio corporativo');
    }
}

function validate_database(array $config, bool $planning=false, ?string $approval=null): void
{
    global $url,$sha;
    $key = $config['panel']['totp_key'] ?? null;
    ensure(is_string($key) && strlen($key)===44 && strlen($raw=(string)base64_decode($key,true))===32
        && base64_encode($raw)===$key,'Clave TOTP ausente o inválida');
    $panel = $config['panel']['database'] ?? [];
    $production = $url==='https://monisys.app';
    ensure(is_array($panel) && monisys_panel_database_matches($panel,$production),'Revisar identidad de la base institucional o QA');
    $mode = monisys_panel_privilege_mode($config);
    $institutional = $mode === 'institutional_shared';
    $db = monisys_connect($config,'panel');
    $db->set_charset('utf8mb4');
    ensure($db->query('SELECT DATABASE()')->fetch_row()[0]===$panel['name'],'La conexión seleccionó otro esquema');
    $maria = str_contains($db->server_info,'MariaDB');
    if ($production) ensure(str_contains($db->server_info,'10.11.') && str_contains($db->server_info,'MariaDB'),'Revisar versión MariaDB de WEB01');
    if ($institutional) ensure($maria,'El perfil institucional requiere MariaDB');
    $grants = schema_privileges($db,$institutional);
    require_privileges($grants,['SELECT','INSERT','UPDATE','DELETE']);
    $allowed = ['SELECT','INSERT','UPDATE','DELETE'];
    if ($planning) array_push($allowed,'CREATE','ALTER','REFERENCES');
    if ($institutional) echo "Privilegios del panel: perfil institucional compartido autorizado.\n";
    else ensure(!array_diff($grants,$allowed),'Revisar privilegios adicionales o retirar DDL del panel');
    if ($approval!==null) {
        ensure((int)$db->query("SELECT GET_LOCK('monisys.schema',0)")->fetch_row()[0]===1,'Otra migración en curso');
    }
    $pending = migration_plan($db);
    if ($db->query("SHOW TABLES LIKE 'account_totp'")->num_rows) {
        $boxes = $db->query('SELECT usuarios_id,secret_box FROM account_totp WHERE secret_box IS NOT NULL',MYSQLI_USE_RESULT);
        while ($row=$boxes->fetch_assoc()) {
            try { totp_open($row['secret_box'],(int)$row['usuarios_id'],$raw); }
            catch (Throwable) { throw new RuntimeException('Recuperar clave TOTP original o revisar inscripción'); }
        }
        $boxes->free();
    }
    $monitor = $config['monitor']['database'] ?? [];
    ensure(is_array($monitor),'Configuración de monitor inválida');
    if (!empty($config['monitor']['targets']) || !empty($config['monitor']['mail']['method'])
        || array_filter(array_diff_key($monitor,['port'=>true]))) {
        foreach (['host','port','name'] as $field) {
            ensure(($monitor[$field] ?? null)===$panel[$field],'Destino de monitor incompatible');
        }
        ensure(strtolower($monitor['username'] ?? '')!=='root' && $monitor['username']!==$panel['username'],'Usar cuenta exclusiva de monitor');
        $worker = monisys_connect($config,'monitor');
        $allowed = ['SELECT','INSERT','UPDATE'];
        $rights = schema_privileges($worker);
        require_privileges($rights,!empty($config['monitor']['mail']['method']) ? $allowed : ['SELECT','INSERT']);
        ensure(!array_diff($rights,$allowed),'Revisar privilegios del monitor');
        $worker->close();
    }
    if ($pending) {
        echo 'Pendientes: '.implode(', ',array_keys($pending)).PHP_EOL;
        ensure($planning,'Esquema incompleto. Revisar plan');
        $needed = $maria ? ['CREATE'] : ['CREATE','REFERENCES'];
        if (isset($pending['003_session_revision.sql'])) $needed[]='ALTER';
        if ($institutional || $approval!==null) require_privileges($grants,$needed);
        $account = $db->query('SELECT CURRENT_USER()')->fetch_row()[0];
        $digest = hash('sha256',json_encode([$sha,$panel['host'],$panel['name'],$panel['port'],$mode,$account,$pending],JSON_THROW_ON_ERROR));
        echo "Plan SHA-256 $digest\n";
        if ($approval!==null) {
            ensure(hash_equals($digest,$approval),'Plan distinto del autorizado');
            foreach ($pending as $name=>$statements) {
                echo "Aplicando $name\n";
                foreach ($statements as $statement) $db->query($statement);
                ensure(migration_plan($db)===array_diff_key($pending,[$name=>true]),"Comprobar $name antes de continuar");
                unset($pending[$name]);
                echo "Verificada $name\n";
            }
        }
    }
    if (!$pending) echo "Esquema verificado 001–006. Reglas desactivadas.\n";
    $db->close();
}

function validate_site(string $root,string $url,array $files): void
{
    foreach ($files as $file=>$hash) ensure(hash_file('sha256',"$root/$file")===$hash,"Copia $file");
    ensure(hosting_file("$root/index.html",1048576)===null,'index.html reapareció durante la publicación');
    validate_database(monisys_read_config(monisys_config_path($root)));
    foreach (['availability.php'=>503,''=>503,'index.php'=>503,'backend/panel.php?module=servicios'=>503,
        'asset/js/availability.js'=>200,'php.ini'=>403,'.user.ini'=>403,'internal/runtime.php'=>403] as $path=>$expected) {
        $request = curl_init("$url/$path");
        curl_setopt_array($request,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>8]);
        $retry = false;
        curl_setopt($request,CURLOPT_HEADERFUNCTION,static function ($handle,string $line) use (&$retry): int {
            if (strncasecmp($line,'Retry-After:',12)===0) $retry = trim(substr($line,12))==='10';
            return strlen($line);
        });
        $body = curl_exec($request);
        ensure($body!==false && curl_getinfo($request,CURLINFO_RESPONSE_CODE)===$expected,'HTTP /'.$path);
        if ($expected===503) {
            ensure($retry,'Retry-After /'.$path);
            if ($path==='' || $path==='index.php') ensure(str_contains($body,'id="maintenance"'),'Pantalla');
            else ensure((json_decode($body,true)['stage'] ?? '')==='verify','Estado web');
        } elseif ($expected===200) ensure(hash('sha256',$body)===$files[$path],'Recurso');
    }
}

$command = $argv[1] ?? '';
$root = realpath($argv[2] ?? '');
$url = rtrim($argv[3] ?? '','/');
$planning = in_array($command,['plan','migrate'],true);
$active = false;

function diagnostic(Throwable $e): string
{
    if ($e instanceof mysqli_sql_exception) return 'SQL código '.(int)$e->getCode().'. Revisar estructura, permisos y último paso';
    return $e instanceof RuntimeException ? $e->getMessage() : 'Validación fallida';
}

try {
    ensure(in_array($command,['deploy','hold','check','provision','plan','migrate'],true)
        && $argc===($command==='migrate' ? 5 : 4),'Revisar comando y argumentos');
    ensure(chdir(dirname(__DIR__,2)),'Directorio de origen');
    $errors = [];
    $check = static function(string $label,callable $test) use (&$errors) {
        try { return $test(); }
        catch (Throwable $e) { $errors[] = $label.' — '.diagnostic($e); return null; }
    };
    $check('PHP',static function() {
        $missing = array_filter(['mysqli','mysqlnd','curl','tokenizer','openssl','mbstring','session','ctype','gd','fileinfo'],
            static fn($ext)=>!extension_loaded($ext));
        ensure(PHP_VERSION_ID>=80200 && !$missing && function_exists('shell_exec') && function_exists('token_get_all')
            && in_array('aes-256-gcm',openssl_get_cipher_methods(),true),'Revisar PHP 8.2+, shell_exec, AES-GCM y extensiones '.implode(', ',$missing));
        echo 'CLI '.PHP_VERSION.PHP_EOL;
    });
    $sha = $check('Git','candidate_sha');
    if ($sha) echo "Candidato $sha\n";
    $files = $check('Inventario','manifest');
    $check('Destino',static function() use ($root,$url,$argv) {
        ensure($root && str_replace('\\','/',$root)===str_replace('\\','/',$argv[2]),'Usar ruta física absoluta del sitio');
        validate_destination($root,$url);
    });
    echo monisys_config_override()!==null ? "MONISYS_CONFIG_FILE definida.\n" : "MONISYS_CONFIG_FILE ausente. Ruta institucional.\n";
    $privateFile = $check('Configuración privada',static fn()=>monisys_config_path($root ?: null,$command==='provision'));
    if ($privateFile) {
        $dir = maintenance_dir($privateFile);
        $check('Estado privado',static function() use ($dir) {
            ensure($dir && is_writable(dirname($dir)) && !is_link($dir)
                && (!file_exists($dir) || (is_dir($dir) && is_writable($dir))),'Directorio de mantenimiento inválido');
            foreach (['state.json','next','deploy.lock','web.lock','workers.lock'] as $name) {
                ensure(!is_link("$dir/$name") && (!file_exists("$dir/$name") || (is_file("$dir/$name")
                    && is_readable("$dir/$name") && is_writable("$dir/$name"))),'Estado o bloqueo inseguro');
            }
        });
        $source = $privateFile;
        if ($command==='provision' || ($planning && !file_exists($privateFile))) {
            $source = dirname($privateFile).'/.env.pending';
            if (basename($privateFile)!=='.env' || file_exists($privateFile)) $errors[]='Ya existe configuración privada o destino distinto de .env. Se conserva.';
        }
        if (strtolower(pathinfo($source,PATHINFO_EXTENSION))==='json') echo "Configuración JSON transitoria.\n";
        $config = $check('Archivo privado',static function() use ($source,&$contents) {
            if (PHP_OS_FAMILY!=='Windows' && is_file($source)) {
                $owner = function_exists('posix_geteuid') ? posix_geteuid() : fileowner(__FILE__);
                ensure(fileowner($source)===$owner && fileowner(dirname($source))===$owner
                    && (fileperms($source)&0777)===0600 && (fileperms(dirname($source))&0777)===0700,
                    'Revisar propietario y permisos 0700/0600');
            }
            return monisys_read_config($source,$contents);
        });
        if (!$config) {
            $pending = dirname($privateFile).'/.env.pending';
            if ($source === $privateFile && basename($privateFile) === '.env' && !file_exists($privateFile)
                && !is_link($privateFile) && is_file($pending) && !is_link($pending)) {
                $errors[]='Instalación inicial pendiente: ejecutar plan, migrate si corresponde, provision y check antes de Deploy HEAD Commit';
            } else {
                $errors[]='Revisar '.(monisys_config_override() ? 'la ruta explícita' : monisys_config_default()).' y el procedimiento de aprovisionamiento';
            }
        }
    }
    if ($errors) throw new RuntimeException(implode(PHP_EOL,$errors));
    $installed = is_file("$root/availability.php");
    $state = is_dir($dir) ? maintenance_state() : ['stage'=>'ready'];
    ensure(!is_dir($dir) || isset($state['start']),'Estado incompleto. Revisar respaldo privado');
    ensure(in_array($state['stage'],['ready','database','recovery','drain','backup','copy','verify'],true),'Estado privado desconocido');
    foreach (['candidate','published'] as $field) {
        ensure(!isset($state[$field]) || preg_match('/^[0-9a-f]{40}$/D',$state[$field]),'Revisar SHA privado');
    }
    echo 'Estado '.$state['stage'].' · último SHA verificado '.($state['published'] ?? 'sin registro').PHP_EOL;
    [$localRules,$combinedRules,$initialPage] = hosting_destination($root,$privateFile,$files,$state);
    $files['.htaccess'] = hash('sha256',$combinedRules);
    ensure($command!=='hold' || $state['stage']==='ready','Ventana activa');
    ensure($installed || $command!=='hold','Instalar primero el control de mantenimiento');
    $changes = [];
    $pause = $command==='hold';
    foreach ($files as $file=>$hash) {
        $path = "$root/$file";
        $check = $root;
        foreach (explode('/',$file) as $part) {
            $check .= '/'.$part;
            ensure(!is_link($check),'Enlace en destino');
        }
        ensure(!file_exists($path) || (is_file($path) && is_readable($path)),'Destino incompatible');
        $parent = dirname($path);
        while (!file_exists($parent)) $parent = dirname($parent);
        ensure(is_dir($parent) && is_writable($parent),'Directorio de destino sin escritura');
        if (is_file($path) && hash_file('sha256',$path)===$hash) continue;
        if (str_ends_with($file,'.php')) {
            token_get_all(file_get_contents($file),TOKEN_PARSE);
        }
        $changes[] = $file;
        if (preg_match('~^(internal|ping|phpmailer)/~',$file)) $pause = true;
    }
    echo 'Inventario '.count($files).' · cambios '.count($changes).PHP_EOL;
    if ($installed) {
        $probe = curl_init("$url/availability.php");
        curl_setopt_array($probe,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>8]);
        $observed = json_decode((string)curl_exec($probe),true);
        ensure(curl_getinfo($probe,CURLINFO_RESPONSE_CODE)===($state['stage']==='ready' ? 200 : 503)
            && ($observed['stage'] ?? '')===$state['stage'],'Sonda inicial y estado privado divergentes');
    }
    if ($command==='migrate') {
        ensure((!$installed && !is_dir($dir)) || ($installed && $state['stage']==='database' && ($state['paused'] ?? false)),
            'Requiere instalación inicial o ventana database');
        $migrationLock = fopen($source,'rb');
        ensure($migrationLock && flock($migrationLock,LOCK_EX|LOCK_NB),'Otra operación privada en curso');
        if ($installed) {
            $deployment = lease('deploy',false);
            ensure(maintenance_state()===$state,'Ventana de BD modificada');
        } else {
            ensure(!is_dir($dir),'Cambio de instalación concurrente');
        }
        ensure($sha===candidate_sha() && stream_get_contents($migrationLock)===$contents,'Cambio concurrente');
        validate_database($config,true,$argv[4]);
        exit;
    }
    if ($command!=='hold') validate_database($config,$planning);
    if ($planning) exit;
    if ($command==='provision') {
        $pending = $source;
        $guard = fopen($source,'rb');
        ensure($guard && flock($guard,LOCK_EX|LOCK_NB) && stream_get_contents($guard)===$contents,'Cambio concurrente de .env.pending');
        // Exclusive creation also works on hosts that disallow hard links.
        $output = @fopen($privateFile,'xb');
        ensure((bool)$output,'No se pudo crear el archivo privado de forma exclusiva');
        $written = @fwrite($output,$contents)===strlen($contents) && @fflush($output);
        fclose($output);
        if (!$written) {
            @unlink($privateFile);
            throw new MonisysConfigError('Escritura privada incompleta. Verificar espacio disponible');
        }
        fclose($guard);
        ensure(@file_get_contents($pending)===$contents && @unlink($pending),
            'Configuración instalada. Revisar la copia pendiente del directorio privado');
        echo "Aprovisionamiento verificado.\n";
        exit;
    }
    if ($command==='check') {
        ensure($state['stage']==='ready' || $state['stage']==='database','Revisar recuperación antes de reintentar');
        echo "Preflight correcto.\n";
        exit;
    }
    $guard = fopen($privateFile,'rb');
    ensure($guard && flock($guard,LOCK_SH|LOCK_NB),'Migración en curso');
    if (!is_dir($dir)) ensure(mkdir($dir,0700),'Directorio privado');
    $deployment = lease('deploy',false);
    ensure($sha===candidate_sha() && @file_get_contents($privateFile)===$contents &&
        (!is_file("$dir/state.json") || maintenance_state()===$state),'Cambio concurrente. Repetir preflight');
    ensure(hosting_destination($root,$privateFile,$files,$state)===[$localRules,$combinedRules,$initialPage],
        'Cambió el destino de hosting. Repetir preflight');
    $state['candidate'] = $sha;
    $state['opened'] ??= time();
    $active = true;
    register_shutdown_function(function() use (&$active) {
        if ($active) save_stage('recovery');
    });
    if ($pause || ($state['paused'] ?? false)) {
        $state['paused'] = true;
        $state['pauseStart'] ??= time();
    }
    save_stage('drain');
    if ($installed) {
        $probe = curl_init("$url/availability.php");
        curl_setopt_array($probe,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>8]);
        $observed = json_decode((string)curl_exec($probe),true);
        ensure(curl_getinfo($probe,CURLINFO_RESPONSE_CODE)===503 && ($observed['stage'] ?? '')==='drain','El sitio no reconoce la ventana');
    }
    $web = lease('web');
    if ($state['paused'] ?? false) $workers = lease('workers');
    if ($command==='hold') {
        save_stage('database');
        $active = false;
        exit;
    }
    save_stage('backup');
    $backup = "$dir/backup-".gmdate('Ymd-His').'-'.bin2hex(random_bytes(4));
    foreach ($changes as $file) {
        if (is_file("$root/$file")) {
            install_file("$root/$file","$backup/$file",false);
            if ($file==='.htaccess') ensure(hosting_file("$backup/$file")===$localRules,'Cambió .htaccess durante el respaldo');
        }
    }
    if ($initialPage!==null) {
        install_file("$root/index.html","$backup/index.html",false);
        ensure(hosting_file("$backup/index.html",1048576)===$initialPage,'Cambió index.html durante el respaldo');
        echo 'Respaldo privado de index.html: '.basename($backup).PHP_EOL;
    }
    save_stage('copy');
    // Install the lock namespace bridge before changing how the configuration path resolves.
    if (($position = array_search('internal/maintenance.php',$changes,true)) !== false) {
        unset($changes[$position]);
        array_unshift($changes,'internal/maintenance.php');
    }
    // Keep an incomplete first installation retryable under the external traffic restriction.
    if (!$installed && ($position=array_search('availability.php',$changes,true))!==false) {
        unset($changes[$position]);
        $changes[] = 'availability.php';
    }
    foreach ($changes as $file) {
        if ($file==='.htaccess') {
            ensure(hosting_file("$root/$file")===$localRules,'cPanel cambió .htaccess durante la copia. Reintentar');
            install_file($file,"$root/$file",true,$combinedRules);
        } else {
            install_file($file,"$root/$file",true);
        }
    }
    if ($initialPage!==null) {
        ensure(hosting_file("$root/index.html",1048576)===$initialPage && unlink("$root/index.html"),
            'index.html cambió o no se pudo retirar. Revisar respaldo');
    }
    save_stage('verify');
    validate_site($root,$url,$files);
    ensure($sha===candidate_sha() && $contents===@file_get_contents($privateFile),'Cambió la revisión o configuración');
    $beforeReopening = $state;
    if ($state['paused'] ?? false) {
        $state['gaps'][] = [$state['pauseStart'],time()];
        unset($state['paused'],$state['pauseStart']);
    }
    $state['published'] = $sha;
    try { save_stage('ready'); }
    catch (Throwable $error) { $state = $beforeReopening; throw $error; }
    $active = false;
    echo "SHA verificado $sha\n";
} catch (Throwable $error) {
    fwrite(STDERR,"Publicación detenida: ".diagnostic($error).PHP_EOL);
    exit(1);
}
