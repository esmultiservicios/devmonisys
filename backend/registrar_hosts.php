<?php
require_once __DIR__ . '/../internal/inventory_access.php';
$company = monisys_inventory_company('hosts');
require_once __DIR__ . '/Database.php';

$action = $_POST['submitType'] ?? null;
if (!in_array($action, ['registrar', 'modificar'], true)) {
    monisys_inventory_error(400, 'Operación de inventario inválida.');
}

$database = new Database();
$data = [
    'nombre' => strtoupper($_POST['host']),
    'ubicacion' => $_POST['ubicacion'],
    'estado' => $_POST['estado'],
    'host' => $_POST['ip'],
    'port' => $_POST['port'],
    'tipos_id' => $_POST['tipo'],
    'activo' => $_POST['activo'] ?? 1,
];
$endpoint = ['clientes_id' => $company, 'host' => $data['host'], 'port' => $data['port']];

if ($action === 'registrar') {
    if ($database->consultarTabla('hosts', ['hosts_id'], $endpoint, '')) {
        echo 'error-existe: El equipo ya está registrado.';
        exit;
    }

    $data['hosts_id'] = $database->obtenerCorrelativo('hosts', 'hosts_id');
    $data['clientes_id'] = $company;
    $data['estado'] = 1;
    $data['date_create'] = date('y-m-d h:m:s');

    echo $database->insertarRegistro('hosts', array_keys($data), array_values($data))
        ? 'success'
        : 'error: No se pudo registrar el equipo.';
    exit;
}

$scope = monisys_host_scope($company, $_POST['hosts_id'] ?? null);
$current = monisys_find_host($database, $scope, ['host', 'port']);
if ($data['host'] !== (string) $current['host'] || $data['port'] !== (string) $current['port']) {
    if ($database->consultarTabla('hosts', ['hosts_id'], $endpoint, '')) {
        echo 'error-existe: El equipo ya está registrado.';
        exit;
    }
}

echo $database->actualizarRegistros('hosts', $data, $scope)
    ? 'success'
    : 'error: No se pudo modificar el equipo.';
