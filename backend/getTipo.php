<?php
require_once __DIR__ . '/../internal/inventory_access.php';
monisys_inventory_company('hosts');

// Importamos la clase Database
require_once "Database.php";

// Creamos una instancia de la clase Database
$database = new Database();

$tablaTipos = "tipos";
$camposTipos = ["tipos_id", "nombre"];
$condicionesTipos = [""];
$orderBy = "";
$resultadoTipos = $database->consultarTabla($tablaTipos, $camposTipos, $condicionesTipos, $orderBy);

if (!empty($resultadoTipos)) {
	// Generar las opciones del select
	$options = '';
	foreach ($resultadoTipos as $row) {
		$tipoId = $row['tipos_id'];
		$nombre = $row['nombre'];
		// Agregar la opción al string de opciones
		$options .= "<option value='$tipoId'>$nombre</option>";
	}

	echo $options;
}else{
	echo '<option value="">No hay registros</option>';
}
?>