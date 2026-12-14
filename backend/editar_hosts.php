<?php
require_once __DIR__ . '/../internal/inventory_access.php';
$company = monisys_inventory_company('hosts');
require_once __DIR__ . '/Database.php';

$scope = monisys_host_scope($company, $_POST['hosts_id'] ?? null);
$database = new Database();
$fields = ['hosts_id', 'clientes_id', 'host', 'port', 'nombre', 'ubicacion', 'estado', 'tipos_id', 'activo'];
$host = monisys_find_host($database, $scope, $fields);
echo json_encode(array_values($host));
