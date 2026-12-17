param(
    [Parameter(Mandatory)][string]$MariaDbHome,
    [Parameter(Mandatory)][string]$InstanceRoot,
    [ValidateRange(1024, 65535)][int]$Port = 33317
)

$ErrorActionPreference = 'Stop'
$OutputEncoding = [Text.UTF8Encoding]::new($false)
$instance = [IO.Path]::GetFullPath($InstanceRoot)
$project = (Resolve-Path (Join-Path $PSScriptRoot '../..')).Path
$webRoots = @($project, (Split-Path $project -Parent))
foreach ($webRoot in $webRoots) {
    if ($instance.Equals($webRoot, 'OrdinalIgnoreCase') -or
        $instance.StartsWith($webRoot.TrimEnd('\') + '\', 'OrdinalIgnoreCase')) {
        throw 'El directorio de QA debe quedar fuera del árbol web de Laragon.'
    }
}
$bin = Join-Path (Resolve-Path -LiteralPath $MariaDbHome).Path 'bin'
$server = Join-Path $bin 'mariadbd.exe'
$client = Join-Path $bin 'mariadb.exe'
$installer = Join-Path $bin 'mariadb-install-db.exe'
$version = & $server --no-defaults --version
if ($LASTEXITCODE -ne 0 -or $version -notmatch 'MariaDB') { throw 'Se requiere MariaDB Server.' }

$listener = [Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback, $Port)
try { $listener.Start() } finally { $listener.Stop() }
if ($Port -eq 3306) { throw 'Usa un puerto distinto del MySQL de Laragon.' }

$null = New-Item -ItemType Directory -Path $instance -Force
$data = Join-Path $instance 'data'
$admin = Join-Path $instance 'qa-client.ini'
$appConfig = Join-Path $instance 'monisys-config.json'
$fresh = !(Test-Path -LiteralPath $data)
if ($fresh) {
    if ((Test-Path -LiteralPath $admin) -or (Test-Path -LiteralPath $appConfig)) {
        throw 'Los archivos de una instancia anterior ya existen. Usa otro directorio.'
    }
    $rootSecret = [guid]::NewGuid().ToString('N') + [guid]::NewGuid().ToString('N')
    $panelSecret = [guid]::NewGuid().ToString('N') + [guid]::NewGuid().ToString('N')
    & $installer "--datadir=$data" "--port=$Port" "--password=$rootSecret" --silent
    if ($LASTEXITCODE -ne 0) { throw 'Falló la creación del directorio de datos.' }

    @('[client]', 'host=127.0.0.1', "port=$Port", 'protocol=tcp', 'user=root', "password=$rootSecret") |
        Set-Content -LiteralPath $admin -Encoding ascii
    $key = New-Object byte[] 32
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    try { $rng.GetBytes($key) } finally { $rng.Dispose() }
    @{
        panel = @{
            totp_key = [Convert]::ToBase64String($key)
            database = @{host='127.0.0.1'; port=$Port; name='monisys_qa'; username='monisys_qa_panel'; password=$panelSecret}
        }
    } | ConvertTo-Json -Depth 4 | Set-Content -LiteralPath $appConfig -Encoding utf8
}

if (!(Test-Path -LiteralPath $admin) -or !(Test-Path -LiteralPath $appConfig) -or
    !(Select-String -LiteralPath $admin -Pattern "^port=$Port$" -Quiet)) {
    throw 'La instancia existente no tiene la configuración QA esperada para el puerto indicado.'
}
$process = Start-Process -FilePath $server -WindowStyle Hidden -PassThru -ArgumentList @(
    '--no-defaults', "--datadir=`"$data`"", '--bind-address=127.0.0.1', "--port=$Port",
    '--skip-name-resolve', "--log-error=`"$(Join-Path $instance 'mariadb.log')`""
)
try {
    $running = $null
    for ($attempt = 0; $attempt -lt 35; $attempt++) {
        if ($process.HasExited) { break }
        $running = & $client "--defaults-file=$admin" --host=127.0.0.1 --protocol=tcp "--port=$Port" --batch --skip-column-names --execute='SELECT @@datadir, @@port, VERSION()' 2>$null
        if ($LASTEXITCODE -eq 0) { break }
        Start-Sleep -Milliseconds 300
    }
    $identity = "$running" -split "`t"
    if ($identity.Count -ne 3 -or $identity[1] -ne "$Port" -or $identity[2] -notmatch 'MariaDB' -or
        [IO.Path]::GetFullPath($identity[0]).TrimEnd('\') -ne $data.TrimEnd('\')) {
        throw 'La conexión no identificó el MariaDB QA esperado. Revisa mariadb.log.'
    }

    if ($fresh) {
        $provision = @"
CREATE DATABASE monisys_qa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'monisys_qa_panel'@'127.0.0.1' IDENTIFIED BY '$panelSecret';
GRANT SELECT, INSERT, UPDATE, DELETE ON monisys_qa.* TO 'monisys_qa_panel'@'127.0.0.1';
"@
        $provision | & $client "--defaults-file=$admin" --host=127.0.0.1 --protocol=tcp "--port=$Port"
        if ($LASTEXITCODE -ne 0) { throw 'Falló la creación de monisys_qa.' }
        foreach ($sql in @('001_monisys.sql', '002_password_recovery.sql', '003_session_revision.sql', '004_totp.sql', '005_services.sql', '006_alertas.sql', 'qa_fixtures.sql')) {
            Get-Content -LiteralPath (Join-Path $PSScriptRoot $sql) -Raw -Encoding utf8 |
                & $client "--defaults-file=$admin" --host=127.0.0.1 --protocol=tcp "--port=$Port" --default-character-set=utf8mb4 monisys_qa
            if ($LASTEXITCODE -ne 0) { throw "Falló la importación de $sql." }
        }
        New-Item -ItemType File -Path (Join-Path $instance 'initialized') | Out-Null
    } elseif (!(Test-Path -LiteralPath (Join-Path $instance 'initialized'))) {
        throw 'La inicialización anterior quedó incompleta. Usa otro directorio para reconstruir QA.'
    }
    [pscustomobject]@{Version=$identity[2]; Address="127.0.0.1:$Port"; Database='monisys_qa'; Pid=$process.Id; AppConfig=$appConfig; ClientConfig=$admin}
} catch {
    if (!$process.HasExited) { Stop-Process -Id $process.Id }
    throw
}
