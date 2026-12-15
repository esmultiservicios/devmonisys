param(
    [Parameter(Mandatory)][ValidateSet('Start', 'Stop', 'Run')][string]$Action,
    [Parameter(Mandatory)][string]$Config,
    [string]$Php = 'C:/laragon/bin/php/php-8.5.13-nts-Win32-vs17-x64/php.exe'
)

$ErrorActionPreference = 'Stop'
$Config = (Resolve-Path -LiteralPath $Config).Path
$panel = (Get-Content -LiteralPath $Config -Raw | ConvertFrom-Json).panel
if ($panel.database.host -ne '127.0.0.1' -or $panel.database.name -ne 'monisys_qa' -or
    $panel.database.port -le 1023 -or $panel.database.port -eq 3306 -or
    $panel.mail.method -ne 'qa_smtp' -or $panel.mail.qa_smtp.host -ne '127.0.0.1') {
    throw 'El programador solo admite MariaDB QA y buzón en loopback.'
}
$flag = "$Config.recovery-enabled"
if ($Action -eq 'Stop') {
    if (Test-Path -LiteralPath $flag) { Remove-Item -LiteralPath $flag }
    return
}
if ($Action -eq 'Start') {
    New-Item -ItemType File -Path $flag -Force | Out-Null
    Start-Process -FilePath (Get-Process -Id $PID).Path -WindowStyle Hidden -ArgumentList @(
        '-NoProfile', '-File', ('"' + $PSCommandPath + '"'), '-Action', 'Run',
        '-Config', ('"' + $Config + '"'), '-Php', ('"' + $Php + '"')
    ) -PassThru
    return
}

# Single reader even when Start is repeated. Closing the process releases the handle.
try {
    $guard = [IO.File]::Open("$Config.recovery-lock", 'OpenOrCreate', 'ReadWrite', 'None')
} catch [IO.IOException] {
    exit 0
}
try {
    $env:MONISYS_CONFIG_FILE = $Config
    while (Test-Path -LiteralPath $flag) {
        & $Php (Join-Path $PSScriptRoot '../recovery-worker.php') 2>> "$Config.recovery.log"
        Start-Sleep -Seconds 2
    }
} finally {
    $guard.Dispose()
}
