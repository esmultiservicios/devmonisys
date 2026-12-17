<?php
// Mantiene el formato de las rutas anteriores, con las mismas reglas de empresa que el panel.
require_once __DIR__ . '/inventory_access.php';
require_once __DIR__ . '/panel_data.php';
$company = monisys_inventory_company($module);
$route = basename($_SERVER['SCRIPT_NAME'], '.php');
$read = in_array($route, ['llenar_usuarios','llenar_correos','editar_users'], true);
if ($read) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    try {
        $db = monisys_database('panel');
        $db->set_charset('utf8mb4');
        if ($route === 'editar_users') {
            $user = $db->execute_query(
                'SELECT usuarios_id,clientes_id,nombre,email,rols_id,estado FROM usuarios WHERE clientes_id=? AND usuarios_id=?',
                [$company, $_POST['usuarios_id'] ?? null]
            )->fetch_row();
            if (!$user) monisys_inventory_error(404, 'Cuenta no disponible.');
            echo json_encode($user);
            exit;
        }
        $rows = $module === 'correos'
            ? panel_rows($db,'SELECT clientes_correo_id,email,clientes_id FROM clientes_correo WHERE clientes_id=?',[$company])
            : panel_rows($db,'SELECT u.usuarios_id,u.clientes_id,u.nombre,u.email,u.rols_id,u.estado,r.nombre AS rol,c.empresa
                FROM usuarios u JOIN rols r USING(rols_id) JOIN clientes c USING(clientes_id) WHERE u.clientes_id=?',[$company]);
        echo json_encode(['data'=>$rows,'echo'=>1,'totalrecords'=>count($rows),'totaldisplayrecords'=>count($rows)]);
    } catch (Throwable) {
        monisys_unavailable('consulta de cuentas');
    }
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') monisys_inventory_error(405, 'Se requiere POST.');
$_GET['module'] = $module;
$_POST['operation'] = match ($route) {
    'delete_email','delete_users' => 'delete',
    'registrar_correos' => 'create',
    'registrar_usuarios' => match ($_POST['submitType'] ?? '') {
        'registrar' => 'create', 'modificar' => 'edit', default => '',
    },
};
if ($module === 'usuarios') {
    $_POST['id'] = $_POST['usuarios_id'] ?? '';
    $_POST['rols_id'] = $_POST['rols'] ?? '';
    $_POST['email'] = $_POST['correo'] ?? '';
    $_POST['password'] = $_POST['contrasena'] ?? '';
}
$legacyPanel = true;
require __DIR__ . '/../backend/panel.php';
