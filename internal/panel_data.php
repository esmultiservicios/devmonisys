<?php
function panel_rows(mysqli $db, string $query, array $params = []): array
{
    return $db->execute_query($query, $params)->fetch_all(MYSQLI_ASSOC);
}

function panel_roles(mysqli $db): array
{
    $filter = $_SESSION['rol'] === 'superadmin' ? '' : " WHERE nombre IN ('user','admin')";
    return panel_rows($db, "SELECT rols_id AS id,nombre FROM rols$filter ORDER BY nombre");
}

function panel_data(mysqli $db, string $module, int $company): array
{
    if ($module === 'servicios' || ($module === 'reportes' && ($_GET['type'] ?? '') === 'summary')) {
        require_once __DIR__ . '/services.php';
        return service_snapshot($db,$company);
    }
    if ($module === 'reportes') {
        require_once __DIR__ . '/event_report.php';
        return event_report($db, $company);
    }
    $result = ['manage' => $_SESSION['rol'] !== 'user'];
    if (in_array($module, ['hosts','inicio','grupos'], true)) {
        $result['groups'] = panel_rows($db,
            'SELECT t.tipos_id AS id,t.nombre,COUNT(h.hosts_id) AS total FROM tipos t
             LEFT JOIN hosts h ON h.tipos_id=t.tipos_id AND h.clientes_id=?
             GROUP BY t.tipos_id,t.nombre ORDER BY t.nombre', [$company]);
    }
    if (in_array($module, ['hosts','inicio'], true)) {
        $result['devices'] = panel_rows($db,
            "SELECT h.hosts_id AS id,h.nombre,h.host,h.port,h.ubicacion,h.activo,h.tipos_id,t.nombre AS grupo,
                    (SELECT MAX(l.fecha) FROM logs l WHERE l.clientes_id=h.clientes_id AND l.hosts_id=h.hosts_id
                     AND l.mensaje LIKE 'Estado actualizado con éxito para el host: %' AND
                     (l.mensaje LIKE '% con el estado up' OR l.mensaje LIKE '% con el estado down')) AS lectura,
                    h.estado FROM hosts h LEFT JOIN tipos t ON t.tipos_id=h.tipos_id
             WHERE h.clientes_id=? ORDER BY h.nombre,h.hosts_id", [$company]);
        foreach ($result['devices'] as &$device) {
            $device['status'] = !$device['activo'] ? 'Inactivo' : (!$device['lectura']
                ? 'Sin datos' : ($device['estado'] ? 'Operativo' : 'Crítico'));
        }
        unset($device);
    }
    if ($module === 'inicio' || $module === 'historial') {
        $limit = $module === 'inicio' ? ' LIMIT 5' : '';
        $result['events'] = panel_rows($db,
            "SELECT l.id,l.fecha,l.mensaje,h.nombre,h.host FROM logs l
             JOIN hosts h ON h.clientes_id=l.clientes_id AND h.hosts_id=l.hosts_id
             WHERE l.clientes_id=? ORDER BY l.fecha DESC,l.id DESC$limit", [$company]);
    }
    if ($module === 'inicio') {
        $result['history'] = panel_rows($db,
            'SELECT DATE(l.fecha) AS day, COUNT(*) AS total FROM logs l
             JOIN hosts h ON h.clientes_id=l.clientes_id AND h.hosts_id=l.hosts_id
             WHERE l.clientes_id=? GROUP BY DATE(l.fecha) ORDER BY day DESC LIMIT 14', [$company]);
        $result['totals'] = $db->execute_query(
            "SELECT COUNT(*) AS events, COUNT(CASE WHEN mensaje LIKE 'Estado actualizado con éxito para el host: %'
             AND (mensaje LIKE '% con el estado up' OR mensaje LIKE '% con el estado down') THEN 1 END) AS readings
             FROM logs WHERE clientes_id=?", [$company])->fetch_assoc();
    }
    if ($module === 'usuarios') {
        $result['roles'] = panel_roles($db);
        $result['users'] = panel_rows($db,
            'SELECT u.usuarios_id AS id,u.nombre,u.email,u.estado,u.rols_id,r.nombre AS rol
             FROM usuarios u JOIN rols r USING(rols_id) WHERE u.clientes_id=? ORDER BY u.nombre', [$company]);
        $result['self'] = (int)$_SESSION['user_id'];
    }
    if ($module === 'correos') {
        $result['emails'] = panel_rows($db,
            'SELECT clientes_correo_id AS id,email FROM clientes_correo WHERE clientes_id=? ORDER BY email', [$company]);
    }
    return $result;
}
