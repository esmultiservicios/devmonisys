param(
    [Parameter(Mandatory)][string]$MariaDbHome,
    [Parameter(Mandatory)][string]$InstanceRoot,
    [string]$LaragonRoot = 'C:/laragon'
)

$ErrorActionPreference = 'Stop'
$instance = (Resolve-Path -LiteralPath $InstanceRoot).Path
$client = Join-Path (Resolve-Path -LiteralPath $MariaDbHome).Path 'bin/mariadb.exe'
$admin = Join-Path $instance 'qa-client.ini'
if (!(Test-Path -LiteralPath (Join-Path $instance 'initialized'))) { throw 'Inicializa primero la instancia QA.' }
$appConfig = (Join-Path $instance 'monisys-config.json').Replace('\','/')
$dbSettings = (Get-Content -LiteralPath $appConfig -Raw | ConvertFrom-Json).panel.database
if ($dbSettings.host -ne '127.0.0.1' -or $dbSettings.name -ne 'monisys_qa' -or
    $dbSettings.port -lt 1024 -or $dbSettings.port -gt 65535 -or $dbSettings.port -eq 3306) {
    throw 'Se requiere la configuración de una base monisys_qa local e independiente.'
}
$clientOptions = @("--defaults-file=$admin", '--host=127.0.0.1', '--protocol=tcp', "--port=$($dbSettings.port)",
    '--batch', '--skip-column-names', '--default-character-set=utf8mb4', 'monisys_qa')
function Read-Sql([string]$query) {
    $output = & $client @clientOptions "--execute=$query"
    if ($LASTEXITCODE -ne 0) { throw 'Falló una comprobación SQL local.' }
    $output
}
$identity = ((Read-Sql 'SELECT @@datadir, VERSION()') -split "`t")
if ($identity.Count -ne 2 -or $identity[1] -notmatch 'MariaDB' -or
    [IO.Path]::GetFullPath($identity[0]).TrimEnd('\') -ne (Join-Path $instance 'data')) {
    throw 'La conexión no corresponde a esta instancia MariaDB QA.'
}

$project = (Resolve-Path (Join-Path $PSScriptRoot '../..')).Path.Replace('\','/')
$run = (New-Item -ItemType Directory -Path (Join-Path $instance ('web-' + [guid]::NewGuid().ToString('N')))).FullName.Replace('\','/')
$null = New-Item -ItemType Directory "$run/sessions","$run/ini"
"session.save_path = `"$run/sessions`"" | Set-Content -LiteralPath "$run/ini/qa.ini" -Encoding ascii
$laragon = (Resolve-Path -LiteralPath $LaragonRoot).Path.Replace('\','/')
$apache = "$laragon/bin/apache/httpd-2.4.54-win64-VS16"
$php = "$laragon/bin/php/php-8.5.13-nts-Win32-vs17-x64"
$listen = [Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback, 0)
$listen.Start()
$port = $listen.LocalEndpoint.Port
$listen.Stop()
$base = "http://127.0.0.1:$port"
@"
ServerRoot "$apache"
Listen 127.0.0.1:$port
ServerName 127.0.0.1
PidFile "$run/httpd.pid"
ErrorLog "$run/apache.log"
LoadModule authz_core_module modules/mod_authz_core.so
LoadModule dir_module modules/mod_dir.so
LoadModule mime_module modules/mod_mime.so
LoadModule rewrite_module modules/mod_rewrite.so
LoadModule fcgid_module "$laragon/etc/apache2/modules/mod_fcgid-2.3.10-win64-VS16.so"
TypesConfig "$apache/conf/mime.types"
DocumentRoot "$project"
DirectoryIndex index.php
FcgidInitialEnv PHPRC "$php"
FcgidInitialEnv PHP_INI_SCAN_DIR "$run/ini"
FcgidInitialEnv MONISYS_CONFIG_FILE "$appConfig"
FcgidInitialEnv PATH "$php;C:/Windows/System32;C:/Windows"
<Directory "$project">
  AllowOverride All
  Options FollowSymLinks ExecCGI
  Require all granted
</Directory>
<FilesMatch "[.]php$">
  AddHandler fcgid-script .php
  FcgidWrapper "$php/php-cgi.exe" .php
</FilesMatch>
"@ | Set-Content -LiteralPath "$run/httpd.conf" -Encoding ascii
$web = Start-Process -FilePath "$apache/bin/httpd.exe" -ArgumentList '-f',"`"$run/httpd.conf`"" -WindowStyle Hidden -PassThru

$script:checks = 0
function Request-Qa($uri, $expected, $session, $body = $null) {
    $request = @{Uri="$base/$uri"; WebSession=$session; SkipHttpErrorCheck=$true; SkipHeaderValidation=$true
        MaximumRedirection=0; NoProxy=$true; ErrorAction='SilentlyContinue'; TimeoutSec=5}
    if ($null -ne $body) { $request.Method='POST'; $request.Body=$body }
    $reply = Invoke-WebRequest @request
    if (!$reply -or [int]$reply.StatusCode -ne $expected) {
        throw "$uri esperaba HTTP $expected, recibió $($reply.StatusCode). Registro Apache: $run/apache.log"
    }
    $script:checks++
    $reply
}

function Snapshot {
    (Read-Sql 'SELECT * FROM hosts ORDER BY hosts_id; SELECT * FROM logs ORDER BY id; SELECT * FROM tipos ORDER BY tipos_id;') -join "`n"
}

try {
    $browser = [Microsoft.PowerShell.Commands.WebRequestSession]::new()
    $ready = $false
    for ($attempt=0; $attempt -lt 20; $attempt++) {
        try { $null = Request-Qa 'index.php' 200 $browser; $ready=$true; break } catch { Start-Sleep -Milliseconds 350 }
    }
    if (!$ready) { throw "Apache temporal no respondió. Revisa $run/apache.log." }
    $baseline = Snapshot
    $password = 'monisys-fixture-local'
    $constraints = @(
        @{sql="INSERT INTO logs (clientes_id, hosts_id, mensaje) VALUES (101,2001,'Cruce QA')"; code=1452},
        @{sql="DELETE FROM hosts WHERE hosts_id=1001"; code=1451},
        @{sql="UPDATE hosts SET activo=2 WHERE hosts_id=1001"; code=4025},
        @{sql="INSERT INTO hosts (clientes_id,host,port,nombre,tipos_id) VALUES (101,'192.0.2.10','','Duplicado QA',10)"; code=1062}
    )
    foreach ($constraint in $constraints) {
        $diagnostic = & $client @clientOptions "--execute=START TRANSACTION; $($constraint.sql); ROLLBACK;" 2>&1
        if ($LASTEXITCODE -eq 0 -or "$diagnostic" -notmatch "ERROR $($constraint.code)" -or (Snapshot) -cne $baseline) {
            throw "No se demostró la restricción MariaDB $($constraint.code)."
        }
    }
    $groups = Read-Sql "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='monisys_qa' AND table_name='tipos' AND column_name='clientes_id'"
    if ($groups -ne '0') { throw 'La estructura del catálogo de grupos difiere de la versión 001.' }
    'SQL: FK compuesta, baja restringida, indicador binario y unicidad por empresa rechazaron cambios; catálogo compartido confirmado.'

    foreach ($site in @(
        @{name='norte'; company=101; own=1001; other=2001; event='EVENTO-QA-NORTE'; foreignEvent='EVENTO-QA-SUR'; host='HOST-NORTE-HISTORIAL'; foreignHost='HOST-SUR-HISTORIAL'},
        @{name='sur'; company=202; own=2001; other=1001; event='EVENTO-QA-SUR'; foreignEvent='EVENTO-QA-NORTE'; host='HOST-SUR-HISTORIAL'; foreignHost='HOST-NORTE-HISTORIAL'}
    )) {
        foreach ($role in 'super','admin','reseller','user') {
            $browser = [Microsoft.PowerShell.Commands.WebRequestSession]::new()
            $login = @{email="$role.$($site.name)@example.test"; password=$password}
            $invalid = Request-Qa 'backend/login.php' 200 $browser @{email=$login.email; password='incorrecta'}
            if (($invalid.Content | ConvertFrom-Json).message -eq 'success') { throw 'Contraseña inválida aceptada.' }
            $null = Request-Qa 'backend/obtener_estados.php' 401 $browser @{}
            $response = Request-Qa 'backend/login.php' 200 $browser $login
            if (($response.Content | ConvertFrom-Json).message -ne 'success') { throw "Login falló en $role.$($site.name)." }
            $null = Request-Qa 'frontend/inicio.php' 200 $browser
            $states = (Request-Qa 'backend/obtener_estados.php' 200 $browser @{}).Content
            if ($states -notmatch [regex]::Escape($site.host) -or $states -match [regex]::Escape($site.foreignHost)) { throw 'Estados fuera del alcance.' }
            $before = Snapshot
            $edit = @{hosts_id=$site.other; submitType='modificar'; clientes_id=$site.company
                host='QA Temporal'; ip='192.0.2.80'; port='80'; ubicacion='QA'; tipo=10; estado=1; activo=1}

            if ($role -eq 'user') {
                foreach ($page in 'hosts','historial','grupos') { $null = Request-Qa "frontend/$page.php" 403 $browser }
                foreach ($endpoint in 'llenar_hosts','llenar_historial','editar_hosts','registrar_hosts','delete_hosts','getTipo','llenar_grupo','registrar_tipos','delete_grupo') {
                    $null = Request-Qa "backend/$endpoint.php" 403 $browser $edit
                }
                if ((Snapshot) -cne $before) { throw 'Un rol denegado alteró inventario o historial.' }
            } else {
                foreach ($page in 'hosts','historial','grupos') { $null = Request-Qa "frontend/$page.php" 200 $browser }
                $hosts = (Request-Qa 'backend/llenar_hosts.php' 200 $browser @{}).Content
                $history = (Request-Qa 'backend/llenar_historial.php' 200 $browser @{}).Content
                if ($hosts -notmatch [regex]::Escape($site.host) -or $hosts -match [regex]::Escape($site.foreignHost) -or
                    $history -notmatch $site.event -or $history -match $site.foreignEvent) { throw 'Listado o historial fuera del alcance.' }
                $types = (Request-Qa 'backend/getTipo.php' 200 $browser @{}).Content
                if ($types -notmatch 'Equipos QA compartidos') { throw 'Falta el grupo compartido.' }
                foreach ($endpoint in 'editar_hosts','registrar_hosts','delete_hosts') {
                    $null = Request-Qa "backend/$endpoint.php" 404 $browser $edit
                    if ((Snapshot) -cne $before) { throw "$endpoint alteró datos con un ID de otra empresa." }
                }
                $detail = (Request-Qa 'backend/editar_hosts.php' 200 $browser @{hosts_id=$site.own}).Content | ConvertFrom-Json
                if ($detail[0] -ne $site.own -or $detail[1] -ne $site.company) { throw 'Detalle propio incorrecto.' }
                $protected = (Request-Qa 'backend/delete_hosts.php' 200 $browser @{hosts_id=$site.own;host=$site.host}).Content
                if ($protected -notmatch '^error-existe' -or (Snapshot) -cne $before) { throw 'La baja alteró un equipo con historial.' }

                $edit.submitType='registrar'
                if ((Request-Qa 'backend/registrar_hosts.php' 200 $browser $edit).Content.Trim() -ne 'success') { throw 'Alta propia falló.' }
                $id = Read-Sql "SELECT hosts_id FROM hosts WHERE clientes_id=$($site.company) AND host='192.0.2.80'"
                if (!$id -or "$id" -notmatch '^\d+$') { throw 'El alta no persistió en la empresa de sesión.' }
                $edit.hosts_id=[int]$id
                $edit.submitType='modificar'
                $edit.ip='192.0.2.81'
                $edit.host='QA Temporal editado'
                if ((Request-Qa 'backend/registrar_hosts.php' 200 $browser $edit).Content.Trim() -ne 'success' -or
                    (Read-Sql "SELECT COUNT(*) FROM hosts WHERE hosts_id=$id AND clientes_id=$($site.company) AND host='192.0.2.81' AND nombre='QA TEMPORAL EDITADO'") -ne '1') {
                    throw 'Modificación propia no persistió.'
                }
                if ((Request-Qa 'backend/delete_hosts.php' 200 $browser $edit).Content.Trim() -ne 'success' -or (Snapshot) -cne $before) {
                    throw 'La baja propia no restauró las filas originales.'
                }
            }
            $activeCookie = $browser.Cookies.GetCookies([uri]$base)['PHPSESSID']
            if (!$activeCookie) { throw 'La sesión autenticada no emitió su cookie.' }
            $replay = [Microsoft.PowerShell.Commands.WebRequestSession]::new()
            $replay.Cookies.Add([uri]$base, [Net.Cookie]::new($activeCookie.Name, $activeCookie.Value, $activeCookie.Path))
            $null = Request-Qa 'backend/cerrar_sesion.php' 302 $browser @{}
            $null = Request-Qa 'backend/obtener_estados.php' 401 $browser @{}
            $null = Request-Qa 'backend/obtener_estados.php' 401 $replay @{}
            "Cuenta QA $role.$($site.name): verificada."
        }
    }
    if ((Snapshot) -cne $baseline) { throw 'Las filas del inventario o historial cambiaron al finalizar.' }
    "OK: $script:checks solicitudes web y comparación de filas en MariaDB. Registro Apache: $run/apache.log"
} finally {
    if (!$web.HasExited) { Stop-Process -Id $web.Id }
}
