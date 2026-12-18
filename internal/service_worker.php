<?php
require_once __DIR__.'/maintenance.php';
// Solo se llama desde setStatus.php --servicios. El panel no puede conceder destinos.
function service_target(array $service, array $targets): ?array
{
    foreach ($targets as $target) {
        if (!is_array($target) || !isset($target['company'],$target['device'],$target['host'],$target['type'],$target['ip'])) continue;
        if ($target['company'] !== (int)$service['clientes_id'] || $target['device'] !== (int)$service['hosts_id']
            || $target['host'] !== $service['host'] || $target['type'] !== $service['tipo']
            || ($target['port'] ?? null) !== ($service['puerto'] === null ? null : (int)$service['puerto'])
            || ($target['path'] ?? null) !== $service['ruta']) continue;
        if (!filter_var($target['ip'],FILTER_VALIDATE_IP,FILTER_FLAG_IPV4)
            || !filter_var($target['host'],FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME)) continue;
        if (filter_var($target['host'],FILTER_VALIDATE_IP) && $target['ip'] !== $target['host']) continue;
        return $target;
    }
    return null;
}

function service_measure(array $target, ?int $expected): array
{
    $ip = $target['ip'];
    $start = hrtime(true);
    $port = $target['port'] ?? null;
    $host = $target['host'];
    $reason = 'No se pudo establecer la conexión';
    switch ($target['type']) {
        case 'ICMP':
            $ok = enviarPing($ip);
            $reason = 'Sin respuesta ICMP';
            break;
        case 'TCP':
            $socket = @fsockopen($ip,$port,$errno,$error,4);
            $ok = (bool)$socket;
            if ($socket) fclose($socket);
            break;
        case 'TLS':
            $ssl = ['peer_name'=>$host,'capture_peer_cert'=>true,'verify_peer'=>true,'verify_peer_name'=>true];
            if (isset($target['ca'])) $ssl['cafile'] = $target['ca'];
            $stream = @stream_socket_client("tls://$ip:$port",$errno,$error,4,STREAM_CLIENT_CONNECT,
                stream_context_create(['ssl'=>$ssl]));
            if (!$stream && network_unreachable($errno)) return [null,null,'Sin conectividad del sondeo'];
            if (!$stream) return [0,null,'No se pudo validar el certificado TLS'];
            $cert = openssl_x509_parse(stream_context_get_params($stream)['options']['ssl']['peer_certificate']);
            fclose($stream);
            return [1,floor(($cert['validTo_time_t']-time())/86400),'Certificado válido'];
        case 'HTTP':
        case 'HTTPS':
            $url = strtolower($target['type'])."://$host:$port".$target['path'];
            $handle = curl_init($url);
            curl_setopt_array($handle,[
                CURLOPT_RESOLVE=>["$host:$port:$ip"], CURLOPT_PROXY=>'', CURLOPT_FOLLOWLOCATION=>false,
                CURLOPT_TIMEOUT=>5, CURLOPT_WRITEFUNCTION=>static fn($h,$chunk)=>strlen($chunk)
            ]);
            if (isset($target['ca'])) curl_setopt($handle,CURLOPT_CAINFO,$target['ca']);
            $received = curl_exec($handle);
            $code = curl_getinfo($handle,CURLINFO_RESPONSE_CODE);
            $errno = curl_getinfo($handle,CURLINFO_OS_ERRNO);
            $ok = $received && $code === $expected;
            if ($received) $reason = "HTTP $code · se esperaba $expected";
            break;
        default:
            throw new LogicException('Tipo de servicio no admitido.');
    }
    if (!$ok && network_unreachable($errno ?? 0)) return [null,null,'Sin conectividad del sondeo'];
    return [(int)$ok,round((hrtime(true)-$start)/1e6,2),$ok?'Respuesta correcta':$reason];
}

function network_unreachable(int $errno): bool
{
    // ENETDOWN / ENETUNREACH on Linux and Winsock. A refused connection is a real reading.
    return in_array($errno,[100,101,10050,10051],true);
}

function service_cycle(mysqli $db): void
{
    $targets = monisys_configuration()['monitor']['targets'] ?? [];
    if (!is_array($targets) || !$targets) throw new DomainException('Sin destinos autorizados.');
    $db->set_charset('utf8mb4');
    $rows = $db->query('SELECT s.*,h.host FROM servicios s JOIN hosts h ON h.clientes_id=s.clientes_id
        AND h.hosts_id=s.hosts_id WHERE h.activo=1 AND s.activo=1 AND s.baja IS NULL');
    while ($row = $rows->fetch_assoc()) {
        $target = service_target($row,$targets);
        if (!$target) continue;
        $platform = strtolower(rtrim($target['host'],'.')) === 'monisys.app';
        if ($platform && maintenance_state()['stage'] !== 'ready') continue;
        [$ok,$value,$message] = service_measure($target,$row['esperado']);
        if ($platform && maintenance_state()['stage'] !== 'ready') continue;
        if ($ok === null) {
            error_log('MoniSys: sin conectividad del sondeo. Medición omitida.');
            continue;
        }
        $db->execute_query('INSERT INTO servicio_lecturas(clientes_id,servicio_id,revision,destino,fecha,correcto,valor,motivo)
            SELECT s.clientes_id,s.id,s.revision,h.host,UTC_TIMESTAMP(),?,?,? FROM servicios s
            JOIN hosts h ON h.clientes_id=s.clientes_id AND h.hosts_id=s.hosts_id
            WHERE s.clientes_id=? AND s.id=? AND s.revision=? AND h.host=? AND h.activo=1 AND s.activo=1 AND s.baja IS NULL',
            [$ok,$value,$message,$row['clientes_id'],$row['id'],$row['revision'],$row['host']]);
    }
}
