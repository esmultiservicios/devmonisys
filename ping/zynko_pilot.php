<?php
require_once __DIR__ . '/../internal/runtime.php';
monisys_cli_only();
require_once __DIR__ . '/../internal/service_worker.php';
require_once __DIR__ . '/../internal/panel_data.php';
require_once __DIR__ . '/../internal/services.php';

const ZYNKO_TARGET = [
    'company' => 4, 'device' => 2, 'host' => 'zynkocloud.app', 'type' => 'HTTPS',
    'ip' => '13.140.230.254', 'port' => 443, 'path' => '/',
];

try {
    [$mode, $config, $start, $end] = array_pad(array_slice($argv, 1), 4, '');
    if (!in_array($mode, ['run', 'resumen'], true) || !ctype_digit($start) ||
        !ctype_digit($end) || (int)$end - (int)$start !== 86400 || !is_file($config)) {
        throw new InvalidArgumentException('Indica run o resumen, el archivo privado y los límites de 24 horas en Unix UTC.');
    }
    putenv('MONISYS_CONFIG_FILE=' . $config);
    $settings = monisys_configuration()['monitor'] ?? [];
    $targets = $settings['targets'] ?? [];
    if (count($targets) !== 1 || array_diff_assoc(ZYNKO_TARGET, $targets[0]) ||
        ($settings['database']['host'] ?? '') !== '127.0.0.1' ||
        ($settings['database']['name'] ?? '') !== 'esmultiservicios_monisys') {
        throw new RuntimeException('La autorización o la base local no coincide con el piloto.');
    }
    $db = monisys_database('monitor');
    $db->set_charset('utf8mb4');
    if ($mode === 'run') {
        $now = time();
        if ($now < (int)$start || $now >= (int)$end) exit(0);
        if ((int)$db->query("SELECT GET_LOCK('monisys.zynko.piloto',0)")->fetch_row()[0] !== 1) exit(0);
        $services = panel_rows($db, 'SELECT s.*,h.host FROM servicios s JOIN hosts h
            ON h.clientes_id=s.clientes_id AND h.hosts_id=s.hosts_id
            WHERE s.activo=1 AND s.baja IS NULL AND h.activo=1');
        $matches = array_values(array_filter($services, fn($row) => service_target($row, $targets) !== null));
        if (count($matches) !== 1 || (int)$matches[0]['id'] !== 1 ||
            (int)$matches[0]['esperado'] !== 200 || (int)$matches[0]['umbral'] !== 1000) {
            throw new RuntimeException('El servicio activo, el umbral o el código esperado no coincide.');
        }
        $slot = (int)$start + intdiv($now - (int)$start, 300) * 300;
        if (panel_rows($db, 'SELECT id FROM servicio_lecturas
                WHERE clientes_id=4 AND servicio_id=1 AND fecha>=? AND fecha<? LIMIT 1',
                [gmdate('Y-m-d H:i:s', $slot), gmdate('Y-m-d H:i:s', $slot + 300)])) exit(0);
        service_cycle($db);
        exit(0);
    }

    $counts = ['Operativo' => 0, 'Degradado' => 0, 'Caído' => 0];
    $values = [];
    $rows = panel_rows($db, 'SELECT fecha,correcto,valor,motivo FROM servicio_lecturas
        WHERE clientes_id=4 AND servicio_id=1 AND destino=? AND fecha>=? AND fecha<? ORDER BY fecha,id',
        [ZYNKO_TARGET['host'], gmdate('Y-m-d H:i:s', (int)$start), gmdate('Y-m-d H:i:s', (int)$end)]);
    foreach ($rows as $row) {
        $at = strtotime($row['fecha'] . ' UTC');
        [$state] = service_state($row + ['activo' => 1, 'equipo' => 1, 'tipo' => 'HTTPS',
            'vigencia' => 15, 'umbral' => 1000], $at);
        $counts[$state]++;
        if ($row['valor'] !== null) $values[] = (float)$row['valor'];
    }
    sort($values);
    $n = count($values);
    echo json_encode(['lecturas' => count($rows), 'estados' => $counts, 'latencias' => $n,
        'mediana_ms' => $n ? ($values[intdiv($n - 1, 2)] + $values[intdiv($n, 2)]) / 2 : null,
        'maximo_ms' => $n ? max($values) : null], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, ($e instanceof InvalidArgumentException || get_class($e) === RuntimeException)
        ? $e->getMessage() . PHP_EOL : "No se pudo ejecutar el piloto.\n");
    exit(1);
}
