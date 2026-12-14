<?php
require_once __DIR__ . '/../internal/session.php';
monisys_require_session();

    require_once "../backend/Database.php";

    $database = new Database();
    $clientes_id = $_SESSION['clientes_id'];

    $tablaClientes = "clientes";
    $camposClientes = ["image"];
    $condicionesClientes = ["clientes_id" => $clientes_id];
    $orderBy = "";
    $resultadoClientes = $database->consultarTabla($tablaClientes, $camposClientes, $condicionesClientes, $orderBy);

    if (!empty($resultadoClientes)) {
        $image = $resultadoClientes[0]['image'];
    } else {
        $image = "logo.png";
    }
    
    $imageVersion = time(); // Generar un valor de tiempo único
    $imageNombre = $image ? $image . "?v=$imageVersion" : "logo.png?v=$imageVersion";
    
    // Devolver la URL completa de la imagen
    $imageUrl = "../img/logos/" . $imageNombre;
    
    echo $imageUrl;
?>