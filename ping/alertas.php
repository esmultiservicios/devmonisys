<?php
require_once __DIR__.'/../internal/runtime.php';
monisys_cli_only();
maintenance_worker('alerts');
require_once __DIR__.'/../internal/panel_data.php';
require_once __DIR__.'/../internal/alerts.php';
$db=monisys_database('panel');
$db->set_charset('utf8mb4');
if (!alerts_enabled($db)) exit(0);
foreach (panel_rows($db,'SELECT DISTINCT clientes_id FROM alerta_reglas WHERE activa=1') as $row) {
    alert_process($db,$row['clientes_id']);
}
