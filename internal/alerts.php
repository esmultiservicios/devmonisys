<?php
require_once __DIR__.'/services.php';
require_once __DIR__.'/maintenance.php';
const ALERT_CAUSES = ['latency','offline','stale'];

function alerts_enabled(mysqli $db): bool
{
    return $db->query('SELECT DATABASE()')->fetch_row()[0] === 'monisys_qa';
}

// Positive streaks count breaches, negative streaks count recoveries.
function alert_step(array $rule, ?array $reading, int $streak, bool $open): array
{
    if ($rule['causa'] === 'latency' && (!$reading || !$reading['correcto'] || $reading['valor'] === null)) return [0,null];
    if ($rule['causa'] === 'offline' && !$reading) return [0,null];
    $bad = match ($rule['causa']) {
        'latency' => $reading['valor'] > $rule['umbral'],
        'offline' => !$reading['correcto'] && !str_starts_with($reading['motivo'],'HTTP '),
        'stale' => !$reading,
    };
    if ($open === $bad) return [0,null];
    $streak = $bad ? max(0,$streak)+1 : min(0,$streak)-1;
    if ($streak >= $rule['apertura']) return [0,'open'];
    if (-$streak >= $rule['cierre']) return [0,'close'];
    return [$streak,null];
}

function alert_write(mysqli $db, int $company): void
{
    $op = panel_field('operation');
    if ($op === 'ack') {
        $db->execute_query('UPDATE incidentes SET reconocimiento=UTC_TIMESTAMP(),usuario=?
            WHERE clientes_id=? AND id=? AND reconocimiento IS NULL AND fin IS NULL',
            [$_SESSION['user_id'],$company,service_number('id',PHP_INT_MAX)]);
        if (!$db->affected_rows) throw new DomainException('Incidente no disponible para reconocimiento.',409);
        return;
    }
    if ($op !== 'save') throw new DomainException('Operación inválida.');
    $id = service_number('servicio_id',PHP_INT_MAX);
    $cause = panel_field('causa');
    $s = $db->execute_query('SELECT revision,tipo FROM servicios WHERE clientes_id=? AND id=? AND baja IS NULL FOR UPDATE',[$company,$id])->fetch_assoc();
    if (!$s) throw new DomainException('Servicio no disponible.',404);
    if (!in_array($cause,ALERT_CAUSES,true) || ($cause==='latency' && $s['tipo']==='TLS')) {
        throw new DomainException('Causa incompatible con el servicio.');
    }
    $active = service_number('activa',1,0);
    if ($active && !alerts_enabled($db)) throw new DomainException('Activación pendiente de aprobación.',403);
    $threshold = $cause==='latency' ? service_number('umbral',60000) : 0;
    $start = $cause==='stale' ? 1 : service_number('apertura',100);
    $end = service_number('cierre',100);
    $frequency = service_number('frecuencia',1440);
    $db->execute_query('SELECT activa FROM alerta_reglas WHERE clientes_id=? AND servicio_id=? AND causa=? FOR UPDATE',[$company,$id,$cause]);
    if ($db->execute_query('SELECT id FROM incidentes WHERE clientes_id=? AND servicio_id=? AND causa=? AND abierto=1 FOR UPDATE',[$company,$id,$cause])->fetch_row()) {
        throw new DomainException('Espera la recuperación antes de editar esta regla.',409);
    }
    $last = $db->execute_query('SELECT COALESCE(MAX(id),0) FROM servicio_lecturas WHERE clientes_id=? AND servicio_id=?',[$company,$id])->fetch_row()[0];
    $db->execute_query('INSERT INTO alerta_reglas
        (clientes_id,servicio_id,causa,umbral,apertura,cierre,frecuencia,activa,cursor_id,ultima,revision)
        VALUES (?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP(),?) ON DUPLICATE KEY UPDATE
        umbral=VALUES(umbral),apertura=VALUES(apertura),cierre=VALUES(cierre),frecuencia=VALUES(frecuencia),
        activa=VALUES(activa),cursor_id=VALUES(cursor_id),ultima=VALUES(ultima),revision=VALUES(revision),racha=0',
        [$company,$id,$cause,$threshold,$start,$end,$frequency,$active,$last,$s['revision']]);
}

function alert_process(mysqli $db, int $company): void
{
    if (!alerts_enabled($db)) return;
    $db->begin_transaction();
    try {
        $rules = panel_rows($db,'SELECT r.*,h.host,h.activo AS device_on,s.activo,s.revision AS actual
            FROM alerta_reglas r JOIN servicios s ON s.clientes_id=r.clientes_id AND s.id=r.servicio_id
            JOIN hosts h ON h.clientes_id=s.clientes_id AND h.hosts_id=s.hosts_id
            WHERE r.clientes_id=? AND r.activa=1 AND s.baja IS NULL ORDER BY r.servicio_id,r.causa FOR UPDATE',[$company]);
        foreach ($rules as $rule) alert_evaluate($db,$rule);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

function alert_evaluate(mysqli $db, array $r): void
{
    $key = [$r['clientes_id'],$r['servicio_id'],$r['causa']];
    $open = (bool)$db->execute_query('SELECT id FROM incidentes WHERE clientes_id=? AND servicio_id=? AND causa=? AND abierto=1 FOR UPDATE',$key)->fetch_row();
    $now = time();
    $last = strtotime($r['ultima'].' UTC');
    $streak = $r['racha'];
    $cursor = $r['cursor_id'];
    $period = 60*$r['frecuencia'];
    $deadline = $period + min(30,intdiv($period,2));
    $window = maintenance_state();
    $paused = !$r['device_on'] || !$r['activo'];
    $rows = panel_rows($db,'SELECT id,fecha,valor,correcto,motivo FROM servicio_lecturas
        WHERE clientes_id=? AND servicio_id=? AND revision=? AND destino=? AND id>? AND fecha<=? ORDER BY id FOR UPDATE',
        [$key[0],$key[1],$r['actual'],$r['host'],$cursor,gmdate('Y-m-d H:i:s',$now)]);
    if ($paused || $r['revision'] != $r['actual']) {
        $streak=0;
        $last=$now;
        if ($paused && $rows) $cursor=end($rows)['id'];
        if ($paused) $rows=[];
    }
    $step = function(?array $reading,int $at) use ($db,$r,$key,&$open,&$streak) {
        [$streak,$event]=alert_step($r,$reading,$streak,$open);
        $date=gmdate('Y-m-d H:i:s',$at);
        if ($event==='open') {
            $db->execute_query('INSERT INTO incidentes(clientes_id,servicio_id,causa,inicio,umbral,revision) VALUES(?,?,?,?,?,?)',
                [...$key,$date,$r['umbral'],$r['actual']]);
            $open=true;
        } elseif ($event==='close') {
            $db->execute_query('UPDATE incidentes SET fin=? WHERE clientes_id=? AND servicio_id=? AND causa=? AND abierto=1',[$date,...$key]);
            $open=false;
        }
    };
    foreach ($rows as $row) {
        $at=strtotime($row['fecha'].' UTC');
        $cursor=$row['id'];
        if ($at < $last && $r['revision']==$r['actual']) continue;
        $due = maintenance_deadline($last,$deadline,$window,$r['host']);
        if ($at >= $due) $step(null,$due);
        $step($row,$at);
        $last=$at;
    }
    $due = maintenance_deadline($last,$deadline,$window,$r['host']);
    if (!$paused && $now >= $due) $step(null,$due);
    $db->execute_query('UPDATE alerta_reglas SET cursor_id=?,racha=?,ultima=?,revision=?
        WHERE clientes_id=? AND servicio_id=? AND causa=?',
        [$cursor,$streak,gmdate('Y-m-d H:i:s',$last),$r['actual'],...$key]);
}

function alert_data(mysqli $db,int $company): array
{
    $enabled=alerts_enabled($db);
    $services=panel_rows($db,'SELECT id,nombre,tipo FROM servicios WHERE clientes_id=? AND baja IS NULL ORDER BY nombre',[$company]);
    $rules=panel_rows($db,'SELECT * FROM alerta_reglas WHERE clientes_id=?',[$company]);
    $incidents=panel_rows($db,'SELECT i.*,s.nombre,s.tipo,s.baja FROM incidentes i JOIN servicios s
        ON s.id=i.servicio_id AND s.clientes_id=i.clientes_id WHERE i.clientes_id=?
        ORDER BY i.fin IS NULL DESC,i.inicio DESC,i.id DESC',[$company]);
    $today=gmdate('Y-m-d',time()-21600);
    foreach ($incidents as &$item) {
        $item['history']=array_reverse(panel_rows($db,'SELECT fecha,valor,motivo,correcto FROM servicio_lecturas
            WHERE clientes_id=? AND servicio_id=? AND revision=? AND fecha<=? ORDER BY fecha DESC,id DESC LIMIT 6',
            [$company,$item['servicio_id'],$item['revision'],$item['fin']??gmdate('Y-m-d H:i:s')]));
    }
    return compact('enabled','services','rules','incidents','today');
}
