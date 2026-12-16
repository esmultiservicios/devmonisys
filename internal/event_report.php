<?php
function report_date(string $key, string $fallback): string
{
    $value = $_GET[$key] ?? $fallback;
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)
        || !checkdate((int)substr($value,5,2), (int)substr($value,8), (int)substr($value,0,4))) {
        throw new DomainException('Revisa las fechas del período.');
    }
    return $value;
}

function event_severity(string $message): string
{
    if (str_starts_with($message, 'Error al actualizar el estado para el host:')) return 'Advertencia';
    if (str_starts_with($message, 'Estado actualizado con éxito para el host:')) {
        if (str_ends_with($message, ' con el estado down')) return 'Crítico';
        if (str_ends_with($message, ' con el estado up')) return 'Informativo';
    }
    return 'Sin clasificar';
}

function event_report(mysqli $db, int $company): array
{
    $today = new DateTimeImmutable('today', new DateTimeZone('America/Tegucigalpa'));
    $start = report_date('start', $today->modify('first day of -5 months')->format('Y-m-d'));
    $end = report_date('end', $today->format('Y-m-d'));
    if ($start > $end) throw new DomainException('La fecha inicial debe ser anterior o igual a la final.');
    $group = $_GET['group'] ?? '';
    $level = $_GET['severity'] ?? '';
    $levels = ['Crítico','Advertencia','Informativo','Sin clasificar'];
    if (($group !== '' && (!is_string($group) || !ctype_digit($group))) ||
        ($level !== '' && !in_array($level, $levels, true))) {
        throw new DomainException('Revisa los filtros del reporte.');
    }
    $groups = panel_rows($db, 'SELECT tipos_id AS id,nombre FROM tipos ORDER BY nombre');
    $params = [$company, $start, $end . ' 23:59:59'];
    $where = '';
    if ($group !== '') {
        $where = ' AND h.tipos_id=?';
        $params[] = $group;
    }
    $events = panel_rows($db,
        "SELECT l.fecha,l.mensaje,h.nombre,t.nombre AS grupo FROM logs l
         JOIN hosts h ON h.clientes_id=l.clientes_id AND h.hosts_id=l.hosts_id
         LEFT JOIN tipos t ON t.tipos_id=h.tipos_id
         WHERE l.clientes_id=? AND l.fecha BETWEEN ? AND ?$where ORDER BY l.fecha DESC,l.id DESC", $params);
    $rows = [];
    $months = [];
    $critical = 0;
    foreach ($events as $event) {
        $severity = event_severity($event['mensaje']);
        if ($level !== '' && $severity !== $level) continue;
        $rows[] = [$event['fecha'],$event['nombre'],$event['grupo'] ?? 'Sin grupo',$severity,$event['mensaje']];
        if ($severity === 'Crítico') $critical++;
        $month = substr($event['fecha'],0,7);
        $months[$month] = ($months[$month] ?? 0) + 1;
    }
    $series = [];
    if ($rows) {
        $cursor = new DateTimeImmutable(substr($start,0,7).'-01');
        $until = new DateTimeImmutable($end);
        while ($cursor <= $until) {
            $month = $cursor->format('Y-m');
            $series[] = ['day'=>$month, 'total'=>$months[$month] ?? 0];
            $cursor = $cursor->modify('+1 month');
        }
    }
    return compact('groups','levels','start','end','rows','series','critical');
}
