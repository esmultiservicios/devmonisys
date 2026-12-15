<?php
require_once __DIR__ . '/../internal/session.php';
require_once __DIR__ . '/configGenerales.php';
require_once __DIR__ . '/Database.php';

header('Content-Type: application/json; charset=UTF-8');
$response = array(); // Para almacenar el mensaje de respuesta

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    monisys_start_session();
    $database = new Database();

    // Obtiene los valores del formulario
    $email = $_POST["email"];
    $password = $_POST["password"];
    $current_date = date('Y-m-d');

    // Obtiene los datos del usuario desde la base de datos
    $tabla = "usuarios";
    $campos = ["usuarios_id", "clientes_id", "email", "pass", "rols_id", "estado", "has_expiration", "expiration_date", "session_revision"];
    $condiciones = ["email" => $email];
    $orderBy = "";
    $usuarios = $database->consultarTabla($tabla, $campos , $condiciones, $orderBy);

    if (!empty($usuarios)) {
        $userData = $usuarios[0];

        // Verifica la contraseña
        if (password_verify($password, $userData['pass'])) {   

            if($userData['has_expiration'] === "1") {
                if ($userData['expiration_date'] !== null) {
                    if (strtotime($current_date) >= strtotime($userData['expiration_date'])) {
                        $response['message'] = 'Lo sentimos su periodo de prueba a expirado.';
                    }else{
                        // Obtiene el rol del usuario desde la tabla de roles
                        $condicionesRoles = ["rols_id" => $userData['rols_id']];
                        $orderBy = "";
                        $roles = $database->consultarTabla("rols", ["nombre"], $condicionesRoles, $orderBy);

                        if (!empty($roles)) {
                            $userRole = $roles[0]['nombre'];
                        } else {
                            // Si no se encuentra el rol, establece un valor predeterminado (puedes ajustarlo según tu lógica)
                            $userRole = "user";
                        }

                        // Inicia sesión y asigna el rol del usuario
                        $_SESSION['user_id'] = $userData['usuarios_id'];
                        $_SESSION['rol'] = $userRole;
                        $_SESSION['clientes_id'] = $userData['clientes_id'];
                        $_SESSION['has_expiration'] = $userData['has_expiration'];
                        $_SESSION['expiration_date'] = $userData['expiration_date'];

                        // Agrega un mensaje de éxito al array de respuesta
                        $response['message'] = 'success';                        
                    }
                }else{
                    // Obtiene el rol del usuario desde la tabla de roles
                    $condicionesRoles = ["rols_id" => $userData['rols_id']];
                    $orderBy = "";
                    $roles = $database->consultarTabla("rols", ["nombre"], $condicionesRoles, $orderBy);

                    if (!empty($roles)) {
                        $userRole = $roles[0]['nombre'];
                    } else {
                        // Si no se encuentra el rol, establece un valor predeterminado (puedes ajustarlo según tu lógica)
                        $userRole = "user";
                    }

                    // Inicia sesión y asigna el rol del usuario
                    $_SESSION['user_id'] = $userData['usuarios_id'];
                    $_SESSION['rol'] = $userRole;
                    $_SESSION['clientes_id'] = $userData['clientes_id'];
                    $_SESSION['has_expiration'] = $userData['has_expiration'];
                    $_SESSION['expiration_date'] = $userData['expiration_date'];                    

                    // Agrega un mensaje de éxito al array de respuesta
                    $response['message'] = 'success';                      
                }
            }else{
                // Obtiene el rol del usuario desde la tabla de roles
                $condicionesRoles = ["rols_id" => $userData['rols_id']];
                $orderBy = "";
                $roles = $database->consultarTabla("rols", ["nombre"], $condicionesRoles, $orderBy);

                if (!empty($roles)) {
                    $userRole = $roles[0]['nombre'];
                } else {
                    // Si no se encuentra el rol, establece un valor predeterminado (puedes ajustarlo según tu lógica)
                    $userRole = "user";
                }

                // Inicia sesión y asigna el rol del usuario
                $_SESSION['user_id'] = $userData['usuarios_id'];
                $_SESSION['rol'] = $userRole;
                $_SESSION['clientes_id'] = $userData['clientes_id'];
                $_SESSION['has_expiration'] = $userData['has_expiration'];
                $_SESSION['expiration_date'] = $userData['expiration_date']; 

                // Agrega un mensaje de éxito al array de respuesta
                $response['message'] = 'success';
            }
        } else {
            // Agrega un mensaje de error al array de respuesta
            $response['message'] = 'Credenciales inválidas. Inténtalo de nuevo.';
        }
    } else {
        // Agrega un mensaje de error al array de respuesta
        $response['message'] = 'Usuario no encontrado. Inténtalo de nuevo.';
    }
} else {
    // Agrega un mensaje de error al array de respuesta
    header('Allow: POST');
    http_response_code(405);
    $response['message'] = 'Petición inválida.';
}

if (($response['message'] ?? null) === 'success') {
    if (!@session_regenerate_id(true)) {
        $_SESSION = [];
        monisys_unavailable('sesión');
    }
    $_SESSION['session_revision'] = (string) $userData['session_revision'];
}

// Devuelve la respuesta como JSON
echo json_encode($response);
