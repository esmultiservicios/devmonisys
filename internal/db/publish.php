<?php
// Run from the managed checkout, never from the live directory.
if (PHP_SAPI !== 'cli') exit(1);
require_once dirname(__DIR__).'/maintenance.php';
umask(0077);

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

function install_file(string $source,string $target,bool $public): void
{
    $parent = dirname($target);
    if (!is_dir($parent)) {
        $mask = umask($public ? 0022 : 0077);
        ensure(mkdir($parent,$public ? 0755 : 0700,true),'Directorio');
        umask($mask);
    }
    $tmp = tempnam($parent,'.release-');
    try {
        ensure($tmp && copy($source,$tmp) && chmod($tmp,$public ? 0644 : 0600)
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

function validate_database(array $config): void
{
    $key = $config['panel']['totp_key'] ?? null;
    ensure(is_string($key) && strlen((string)base64_decode($key,true))===32,'Clave TOTP ausente o inválida');
    $db = monisys_connect($config,'panel');
    $tables = [
        'usuarios'=>'usuarios_id,clientes_id,rols_id,email,pass,estado,has_expiration,expiration_date,session_revision',
        'rols'=>'rols_id,nombre','clientes'=>'clientes_id,empresa,rtn','clientes_correo'=>'clientes_id,email',
        'tipos'=>'tipos_id,nombre','hosts'=>'hosts_id,clientes_id,host,activo','logs'=>'clientes_id,hosts_id,fecha,mensaje',
        'password_recovery_limits'=>'bucket,period,attempts','password_recovery_requests'=>'id,email,expires_at',
        'password_recovery_tokens'=>'token_hash,usuarios_id,expires_at','account_totp'=>'usuarios_id,secret_box,last_step,backup_hashes',
        'servicios'=>'clientes_id,id,revision,activo,baja','servicio_lecturas'=>'id,servicio_id,revision,fecha,correcto',
        'alerta_reglas'=>'clientes_id,servicio_id,causa,activa,cursor_id','incidentes'=>'clientes_id,servicio_id,causa,abierto',
    ];
    foreach ($tables as $table=>$columns) {
        try {
            if (@$db->query("SELECT $columns FROM $table LIMIT 0")) continue;
        } catch (mysqli_sql_exception) {
            // Surface only the known table name, never the driver's message.
        }
        throw new MonisysConfigError("Esquema incompatible o lectura denegada ($table)");
    }
    $db->close();
    $monitor = $config['monitor']['database'] ?? [];
    if (!is_array($monitor)) throw new MonisysConfigError('Configuración de monitor inválida');
    if (!empty($config['monitor']['targets']) || !empty($config['monitor']['mail']['method'])
        || array_filter(array_diff_key($monitor,['port'=>true]))) {
        foreach (['host','port','name'] as $field) {
            ensure(($monitor[$field] ?? null)===$config['panel']['database'][$field],'Destino de monitor incompatible');
        }
        $worker = monisys_connect($config,'monitor');
        $worker->close();
    }
}

function validate_site(string $root,string $url,array $files): void
{
    foreach ($files as $file=>$hash) ensure(hash_file('sha256',"$root/$file")===$hash,"Copia $file");
    validate_database(monisys_read_config(monisys_config_path($root)));
    foreach (['availability.php'=>503,'index.php'=>503,'backend/panel.php?module=servicios'=>503,
        'asset/js/availability.js'=>200] as $path=>$expected) {
        $request = curl_init("$url/$path");
        curl_setopt_array($request,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>8]);
        $body = curl_exec($request);
        ensure($body && curl_getinfo($request,CURLINFO_RESPONSE_CODE)===$expected,"HTTP $path");
        if ($path==='index.php') ensure(str_contains($body,'id="maintenance"'),'Pantalla');
        elseif ($expected===503) ensure((json_decode($body,true)['stage'] ?? '')==='verify','Estado web');
        else ensure(hash('sha256',$body)===$files[$path],'Recurso');
    }
}

$command = $argv[1] ?? '';
$root = realpath($argv[2] ?? '');
$url = rtrim($argv[3] ?? '','/');

$active = false;
try {
    ensure(in_array($command,['deploy','hold','check','provision'],true) && $root && is_dir($root) && is_writable($root)
        && $root!==dirname(__DIR__,2) && preg_match('~^https://monisys\.app$|^http://127\.0\.0\.1:\d+$~D',$url),'Destino');
    echo monisys_config_override() !== null
        ? "MONISYS_CONFIG_FILE definida. Se valida la ruta explícita.\n"
        : "MONISYS_CONFIG_FILE ausente. Se valida la ruta privada convencional.\n";
    $file = monisys_config_path($root, $command === 'provision');
    $dir = maintenance_dir($file);
    ensure($dir && is_writable(dirname($dir)) && !is_link($dir)
        && (!is_dir($dir) || is_writable($dir)),'Directorio de mantenimiento inválido o sin escritura');
    ensure(PHP_VERSION_ID>=80200 && extension_loaded('mysqli') && extension_loaded('curl')
        && function_exists('shell_exec') && function_exists('token_get_all'),'PHP');
    if ($command==='provision') {
        ensure(basename($file)==='.env','Aprovisionar en .env. Usar check para validar un JSON transitorio.');
        ensure(!file_exists($file),'Ya existe configuración privada. Se conserva.');
        $pending = dirname($file).'/.env.pending';
        validate_database(monisys_read_config($pending,$contents));
        // Exclusive creation also works on hosts that disallow hard links.
        $output = @fopen($file,'xb');
        ensure((bool)$output,'No se pudo crear el archivo privado de forma exclusiva');
        $written = @fwrite($output,$contents)===strlen($contents) && @fflush($output);
        fclose($output);
        if (!$written) {
            @unlink($file);
            throw new MonisysConfigError('Escritura privada incompleta. Verificar espacio disponible');
        }
        ensure(@file_get_contents($pending)===$contents && @unlink($pending),
            'Configuración instalada. Revisar la copia pendiente del directorio privado');
        echo "Aprovisionamiento verificado.\n";
        exit;
    }
    if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'json') {
        echo "Configuración JSON transitoria. Preparar el .env institucional antes de retirar el JSON.\n";
    }
    $config = monisys_read_config($file);
    if ($command!=='hold') {
        validate_database($config);
        echo "Configuración y conexión verificadas.\n";
    }
    if ($command==='check') {
        echo "Esquema verificado.\n";
        exit;
    }
    chdir(dirname(__DIR__,2));
    $files = manifest();
    if (!is_dir($dir)) ensure(mkdir($dir,0700),'Directorio privado');
    $deployment = lease('deploy',false);
    $state = is_file("$dir/state.json") ? maintenance_state() : ['stage'=>'ready'];
    ensure($command!=='hold' || $state['stage']==='ready','Ventana activa');
    $installed = is_file("$root/availability.php");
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
        if (is_file($path) && hash_file('sha256',$path)===$hash) continue;
        if ($file==='.htaccess' && is_file($path)) {
            $rules = str_replace("\r\n","\n",file_get_contents($file));
            ensure(str_contains(str_replace("\r\n","\n",file_get_contents($path)),trim($rules)),
                'Revisar y combinar las directivas locales de .htaccess');
            $files[$file] = hash_file('sha256',$path);
            continue;
        }
        if (str_ends_with($file,'.php')) {
            token_get_all(file_get_contents($file),TOKEN_PARSE);
        }
        $changes[] = $file;
        if (preg_match('~^(internal|ping|phpmailer)/~',$file)) $pause = true;
    }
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
        if (is_file("$root/$file")) install_file("$root/$file","$backup/$file",false);
    }
    save_stage('copy');
    // Install the lock namespace bridge before changing how the configuration path resolves.
    if (($position = array_search('internal/maintenance.php',$changes,true)) !== false) {
        unset($changes[$position]);
        array_unshift($changes,'internal/maintenance.php');
    }
    foreach ($changes as $file) install_file($file,"$root/$file",true);
    save_stage('verify');
    validate_site($root,$url,$files);
    if ($state['paused'] ?? false) {
        $state['gaps'][] = [$state['pauseStart'],time()];
        unset($state['paused'],$state['pauseStart']);
    }
    save_stage('ready');
    $active = false;
} catch (Throwable $error) {
    fwrite(STDERR,"Publicación detenida: ".($error instanceof RuntimeException && !$error instanceof mysqli_sql_exception ? $error->getMessage() : 'validación').PHP_EOL);
    if ($error instanceof MonisysConfigError && !$active) {
        $location = monisys_config_override() !== null ? 'la ruta privada de MONISYS_CONFIG_FILE' : monisys_config_default();
        $action = $command === 'provision' ? 'Validar .env.pending en el directorio privado' : 'Ejecutar check tras preparar .env';
        fwrite(STDERR,"Revisar $location. $action según docs/operacion/PUBLICACION_CONTINUIDAD.md.\n");
    }
    exit(1);
}
