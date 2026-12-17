<?php
require_once __DIR__ . '/../internal/inventory_access.php';
require_once __DIR__ . '/../internal/panel_data.php';
require_once __DIR__ . '/../internal/panel_write.php';
header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');
$module = $_GET['module'] ?? '';
$company = monisys_inventory_company(is_string($module) ? $module : '');
$db = monisys_database('panel');
try {
    $db->set_charset('utf8mb4');
    if ($module === 'alertas') {
        require_once __DIR__.'/../internal/alerts.php';
    }
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $result = $module === 'alertas' ? alert_data($db,$company) : panel_data($db,$module,$company);
        echo json_encode($result, JSON_THROW_ON_ERROR);
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['panel_token'])
        || !hash_equals($_SESSION['panel_token'], $_SERVER['HTTP_X_PANEL_TOKEN'] ?? '')) {
        monisys_inventory_error(403, 'Actualiza la página antes de continuar.');
    }
    // El esquema local heredado asigna IDs manuales. Serializar el cálculo y la inserción.
    if ((int)$db->query("SELECT GET_LOCK(CONCAT(DATABASE(),'.panel'),5)")->fetch_row()[0] !== 1) {
        monisys_inventory_error(409, 'Vuelve a intentar en unos segundos.');
    }
    if ($module === 'alertas' && ($_POST['operation'] ?? '') === 'evaluate') {
        alert_process($db,$company);
        echo '{"ok":true}';
        exit;
    }
    $db->begin_transaction();
    if (isset($legacyPanel) && $module === 'correos' && $_POST['operation'] === 'delete') {
        $row = $db->execute_query('SELECT clientes_correo_id FROM clientes_correo WHERE clientes_id=? AND email=? FOR UPDATE',
            [$company, panel_field('email')])->fetch_row();
        if (!$row) throw new DomainException('Destinatario no disponible.',404);
        $_POST['id'] = (string)$row[0];
    }
    if ($module === 'alertas') {
        alert_write($db,$company);
    } else {
        panel_write($db, $module, $company);
    }
    $db->commit();
    if (isset($legacyPanel)) {
        header('Content-Type: text/plain; charset=utf-8');
        echo 'success';
    } else {
        echo '{"ok":true}';
    }
} catch (DomainException $e) {
    $db->rollback();
    monisys_inventory_error($e->getCode() ?: 422, $e->getMessage());
} catch (Throwable $e) {
    $db->rollback();
    if ($e->getCode() === 1062) monisys_inventory_error(409, 'Ya existe un registro con esos datos.');
    monisys_unavailable('operaciones');
} finally {
    $db->close();
}
