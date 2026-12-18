<?php
require_once __DIR__.'/maintenance.php';
const SERVICE_STATES = ['Operativo','Degradado','Caído','Sin datos','Lectura vencida','Pausado'];

function service_number(string $key, int $max, int $min = 1): int
{
    $value = filter_var(panel_field($key), FILTER_VALIDATE_INT);
    if ($value === false || $value < $min || $value > $max) {
        throw new DomainException('Revisa el rango de los campos numéricos.');
    }
    return $value;
}

function service_write(mysqli $db, int $company, string $action): void
{
    $id = $action === 'create' ? null : service_number('id', PHP_INT_MAX);
    if ($id) {
        $old = $db->execute_query('SELECT * FROM servicios WHERE clientes_id=? AND id=? AND baja IS NULL FOR UPDATE',
            [$company,$id])->fetch_assoc();
        if (!$old) throw new DomainException('Servicio no disponible.',404);
        if ($action === 'delete') {
            $db->execute_query('UPDATE servicios SET baja=UTC_TIMESTAMP(),activo=0 WHERE clientes_id=? AND id=?',[$company,$id]);
            return;
        }
        if ($action === 'monitor') {
            $db->execute_query('UPDATE servicios SET activo=? WHERE clientes_id=? AND id=?',
                [service_number('activo',1,0),$company,$id]);
            return;
        }
    }
    $host = service_number('hosts_id',PHP_INT_MAX);
    if (!$db->execute_query('SELECT 1 FROM hosts WHERE clientes_id=? AND hosts_id=? FOR UPDATE',[$company,$host])->fetch_row()) {
        throw new DomainException('Dispositivo no disponible.',404);
    }
    $type = panel_field('tipo');
    if (!in_array($type,['HTTP','HTTPS','TCP','ICMP','TLS'],true)) throw new DomainException('Plantilla inválida.');
    $web = in_array($type,['HTTP','HTTPS'],true);
    $path = $web ? panel_field('ruta',true,512) : null;
    if ($web && !preg_match('~^/(?!/)[a-zA-Z0-9._/%+-]*$~D',$path)) {
        throw new DomainException('Usa una ruta desde / sin parámetros ni credenciales.');
    }
    $fields = [
        'hosts_id'=>$host,'tipo'=>$type,'ruta'=>$path,
        'puerto'=>$type === 'ICMP' ? null : service_number('puerto',65535),
        'esperado'=>$web ? service_number('esperado',599,100) : null,
    ];
    $changed = false;
    if ($id) foreach ($fields as $key=>$value) {
        if ((string)$old[$key] !== (string)$value) $changed = true;
    }
    $fields += ['nombre'=>panel_field('nombre'),'activo'=>service_number('activo',1,0),
        'umbral'=>service_number('umbral',$type === 'TLS' ? 3650 : 60000),
        'vigencia'=>service_number('vigencia',10080)];
    $set = implode('=?,',array_keys($fields)).'=?';
    if ($id) {
        $db->execute_query("UPDATE servicios SET $set,revision=revision+? WHERE clientes_id=? AND id=?",
            [...array_values($fields),(int)$changed,$company,$id]);
    } else {
        $db->execute_query("INSERT INTO servicios SET $set,clientes_id=?",[...array_values($fields),$company]);
    }
}

function service_state(array $row, int $now): array
{
    if (!$row['activo'] || !$row['equipo']) return ['Pausado',$row['equipo']?'Monitoreo pausado manualmente':'Dispositivo pausado'];
    if (!$row['fecha']) return ['Sin datos','Esperando la primera comprobación'];
    $last = strtotime($row['fecha'].' UTC');
    $validity = $row['vigencia']*60;
    if ($now >= $last+$validity) {
        if ($now < maintenance_deadline($last,$validity,null,$row['host'] ?? '')) return ['Sin datos','Esperando una medición tras la pausa programada'];
        return ['Lectura vencida','Última lectura fuera de vigencia'];
    }
    if (!$row['correcto']) return ['Caído',$row['motivo']];
    $tls = $row['tipo'] === 'TLS';
    if ($tls ? $row['valor'] <= $row['umbral'] : $row['valor'] > $row['umbral']) {
        return ['Degradado',$tls?'Certificado próximo a vencer':'Respuesta por encima del umbral'];
    }
    return ['Operativo',$tls?'Certificado vigente':'Respuesta dentro del umbral'];
}

function service_snapshot(mysqli $db, int $company): array
{
    // La referencia pertenece a la sesión. Los archivos reutilizan la misma consulta.
    $now = time();
    $ref = $_SESSION['services_at'][$company] ?? 0;
    if (!$ref || $now-$ref >= 300 || isset($_GET['refresh'])) {
        $_SESSION['services_at'][$company] = $ref = $now;
    }
    $reference = gmdate('Y-m-d H:i:s',$ref-21600);
    $hosts = panel_rows($db,'SELECT hosts_id AS id,nombre,host FROM hosts WHERE clientes_id=? ORDER BY nombre,hosts_id',[$company]);
    $services = panel_rows($db,
        "SELECT s.*,h.host,h.nombre AS dispositivo,h.activo AS equipo,t.nombre AS grupo,h.tipos_id,
            l.fecha,l.valor,l.correcto,l.motivo
         FROM servicios s JOIN hosts h ON h.clientes_id=s.clientes_id AND h.hosts_id=s.hosts_id
         LEFT JOIN tipos t ON t.tipos_id=h.tipos_id
         LEFT JOIN servicio_lecturas l ON l.id=(
            SELECT r.id FROM servicio_lecturas r WHERE r.clientes_id=s.clientes_id AND r.servicio_id=s.id
            AND r.revision=s.revision AND CAST(r.destino AS BINARY)=CAST(h.host AS BINARY)
            AND r.fecha<=? ORDER BY r.fecha DESC,r.id DESC LIMIT 1)
         WHERE s.clientes_id=? AND s.baja IS NULL ORDER BY s.id", [gmdate('Y-m-d H:i:s',$ref),$company]);
    $totals = array_fill_keys(SERVICE_STATES,0);
    foreach ($services as &$row) {
        [$row['status'],$row['reason']] = service_state($row,$ref);
        $row['measurement'] = $row['valor'] === null ? '—' : (float)$row['valor'].($row['tipo']==='TLS'?' días':' ms');
        $row['fecha'] = $row['fecha'] ? gmdate('Y-m-d H:i:s',strtotime($row['fecha'].' UTC')-21600) : 'Sin lectura';
        $totals[$row['status']]++;
    }
    return compact('services','hosts','reference','totals');
}
