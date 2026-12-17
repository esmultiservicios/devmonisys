<?php

require_once __DIR__ . '/session.php';

function monisys_inventory_company(string $module, bool $view = false): int
{
    monisys_require_session($view ? '../index.php' : null);

    $operators = ['superadmin', 'admin', 'reseller'];
    $roles = match ($module) {
        'inicio' => [...$operators, 'user'],
        'hosts', 'servicios', 'alertas', 'historial', 'reportes', 'grupos', 'usuarios', 'correos' => $operators,
        default => [],
    };
    $company = filter_var($_SESSION['clientes_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($company === false || !in_array($_SESSION['rol'] ?? null, $roles, true)) {
        if ($view) {
            http_response_code(403);
            header('Cache-Control: no-store');
            require __DIR__ . '/../frontend/pagina_sin_permisos.php';
            exit;
        }
        monisys_inventory_error(403, 'No tienes permiso para esta operación.');
    }

    return $company;
}

function monisys_inventory_error(int $status, string $message): never
{
    http_response_code($status);
    header('Cache-Control: no-store');
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

function monisys_host_scope(int $company, mixed $hostId): array
{
    $id = filter_var($hostId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        monisys_inventory_error(404, 'Equipo no encontrado.');
    }

    return ['hosts_id' => $id, 'clientes_id' => $company];
}

function monisys_find_host(Database $database, array $scope, array $fields): array
{
    $hosts = $database->consultarTabla('hosts', $fields, $scope, '');
    if (empty($hosts)) {
        monisys_inventory_error(404, 'Equipo no encontrado.');
    }

    return $hosts[0];
}
