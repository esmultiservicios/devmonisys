<?php
// The web pool and CLI share the same external configuration path and OS account.
function maintenance_dir(): ?string
{
    $config = getenv('MONISYS_CONFIG_FILE', true);
    if (!$config || !($directory = realpath(dirname($config)))) return null;
    foreach ([dirname(__DIR__), $_SERVER['DOCUMENT_ROOT'] ?? '', PHP_OS_FAMILY === 'Windows' ? 'C:/laragon/www' : ''] as $root) {
        if (!$root || !($base = realpath($root))) continue;
        if (stripos($directory.DIRECTORY_SEPARATOR, $base.DIRECTORY_SEPARATOR) === 0) return null;
    }
    return $directory.'/.maintenance-'.hash('sha256',basename($config));
}

function maintenance_state(): array
{
    $dir = maintenance_dir();
    if (!$dir || !is_dir($dir)) return ['stage'=>'ready'];
    $data = json_decode((string)@file_get_contents($dir.'/state.json'),true);
    return is_array($data) && isset($data['stage']) ? $data : ['stage'=>'recovery','paused'=>true];
}

function maintenance_public(array $data): array
{
    $stage = $data['stage'];
    $elapsed = time()-($data['start'] ?? time());
    $duration = $data['durations'][$stage] ?? 0;
    return ['stage'=>$stage, 'remaining'=>$duration > $elapsed ? $duration-$elapsed : null];
}

function maintenance_reply(array $state, bool $probe = false): never
{
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    if ($state['stage'] !== 'ready') {
        http_response_code(503);
        header('Retry-After: 10');
        header('X-Monisys-Maintenance: 1');
    }
    $status = maintenance_public($state);
    if ($probe || str_contains($_SERVER['SCRIPT_NAME'],'/backend/') || $_SERVER['REQUEST_METHOD']==='POST') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($status + ['message'=>$probe ? $status['stage'] : 'Mantenimiento en curso.']);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        require __DIR__.'/maintenance-view.php';
    }
    exit;
}

function maintenance_gate(): void
{
    static $lease = null;
    if (PHP_SAPI === 'cli' || $lease) return;
    $dir = maintenance_dir();
    if (!$dir || !is_dir($dir)) return;
    $state = maintenance_state();
    if ($state['stage'] !== 'ready') maintenance_reply($state);
    $lease = @fopen($dir.'/web.lock','r');
    if (!$lease || !flock($lease, LOCK_SH|LOCK_NB)) maintenance_reply(['stage'=>'drain']);
    // A deploy may have started between reading the state and taking the lease.
    $state = maintenance_state();
    if ($state['stage'] !== 'ready') maintenance_reply($state);
}

function maintenance_worker(string $name): void
{
    static $leases = [];
    $dir = maintenance_dir();
    if (!$dir || !is_dir($dir)) return;
    foreach (['workers',$name] as $lock) {
        $handle = fopen("$dir/$lock.lock",'c+');
        if (!$handle) exit(1);
        if (!flock($handle, ($lock==='workers' ? LOCK_SH : LOCK_EX)|LOCK_NB)) exit(0);
        $leases[] = $handle;
    }
    if (maintenance_state()['paused'] ?? false) exit(0);
}

// Count only unobserved time outside registered pauses. Never manufacture readings.
function maintenance_deadline(int $last, int $seconds, ?array $state = null, string $host = ''): int
{
    $deadline = $last+$seconds;
    $state ??= maintenance_state();
    $platform = strtolower(rtrim($host,'.')) === 'monisys.app';
    $intervals = $platform ? ($state['windows'] ?? []) : ($state['gaps'] ?? []);
    foreach ($intervals as [$start,$end]) {
        if ($end <= $last || $start >= $deadline || $end <= $start) continue;
        // Allow the first scheduled run after resumption, even if one tick was skipped.
        $deadline = $end+$seconds;
    }
    if ($platform && isset($state['opened']) && $state['opened'] < $deadline) return PHP_INT_MAX;
    if (($state['paused'] ?? false) && ($state['pauseStart'] ?? 0) < $deadline) return PHP_INT_MAX;
    return $deadline;
}
