<?php
function panel_field(string $key, bool $required = true, int $max = 100): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value) || ($required && trim($value) === '') || mb_strlen($value) > $max) {
        throw new DomainException('Revisa los campos obligatorios y su longitud.');
    }
    return trim($value);
}

function panel_write(mysqli $db, string $module, int $company): void
{
    $action = panel_field('operation');
    if (!in_array($action, ['create','edit','delete','monitor'], true)) throw new DomainException('Operación inválida.');
    if ($module === 'servicios') {
        require_once __DIR__ . '/services.php';
        service_write($db,$company,$action);
        unset($_SESSION['services_at'][$company]);
        return;
    }
    [$table,$key] = match ($module) {
        'grupos' => ['tipos','tipos_id'],
        'hosts' => ['hosts','hosts_id'],
        'usuarios' => ['usuarios','usuarios_id'],
        'correos' => ['clientes_correo','clientes_correo_id'],
        default => throw new DomainException('Solo consulta.', 403),
    };
    $create = $action === 'create';
    $id = $create ? 0 : filter_var(panel_field('id'), FILTER_VALIDATE_INT);
    $scope = "$key=?";
    $params = [$id];
    if ($module !== 'grupos') {
        $scope .= ' AND clientes_id=?';
        $params[] = $company;
    }
    $roles = $module === 'usuarios' ? array_column(panel_roles($db), 'id') : [];
    if (!$create) {
        $row = $db->execute_query("SELECT * FROM $table WHERE $scope FOR UPDATE", $params)->fetch_assoc();
        if (!$id || !$row) throw new DomainException('Registro no disponible.', 404);
        if ($module === 'usuarios' && ($id === (int)$_SESSION['user_id'] || !in_array($row['rols_id'], $roles))) {
            throw new DomainException('No puedes modificar esta cuenta.', 403);
        }
    }
    if ($action === 'monitor') {
        $value = panel_field('activo');
        if ($module !== 'hosts' || !in_array($value, ['0','1'], true)) throw new DomainException('Estado inválido.');
        $db->execute_query("UPDATE hosts SET activo=? WHERE $scope", [$value, ...$params]);
        return;
    }
    if ($action === 'delete') {
        if ($module === 'grupos' && $db->execute_query('SELECT 1 FROM hosts WHERE tipos_id=? LIMIT 1',[$id])->num_rows) {
            throw new DomainException('El grupo todavía tiene dispositivos.', 409);
        }
        if ($module === 'hosts' && $db->execute_query('SELECT 1 FROM logs WHERE hosts_id=? AND clientes_id=? LIMIT 1',$params)->num_rows) {
            throw new DomainException('Hay eventos asociados. Puedes inactivar el dispositivo.', 409);
        }
        if ($module === 'hosts' && $db->execute_query('SELECT 1 FROM servicios WHERE hosts_id=? AND clientes_id=? AND baja IS NULL LIMIT 1',$params)->num_rows) {
            throw new DomainException('Primero retira los servicios del dispositivo.',409);
        }
        $db->execute_query("DELETE FROM $table WHERE $scope", $params);
        return;
    }
    $values = [];
    if ($module !== 'correos') $values['nombre'] = panel_field('nombre');
    if ($module === 'grupos') {
        if ($db->execute_query('SELECT 1 FROM tipos WHERE nombre=? AND tipos_id<>?',[$values['nombre'],$id])->num_rows) {
            throw new DomainException('El grupo ya existe.',409);
        }
    }
    if ($module === 'hosts') {
        $values['host'] = panel_field('host');
        $values['port'] = panel_field('port', false, 5);
        $values['ubicacion'] = panel_field('ubicacion', false);
        $values['activo'] = panel_field('activo');
        $values['tipos_id'] = panel_field('tipos_id');
        if (!in_array($values['activo'], ['0','1'], true)
            || !ctype_digit($values['tipos_id'])
            || !$db->execute_query('SELECT 1 FROM tipos WHERE tipos_id=?',[$values['tipos_id']])->num_rows) {
            throw new DomainException('Selecciona un grupo y un estado válidos.');
        }
        if (!filter_var($values['host'], FILTER_VALIDATE_IP) &&
            !filter_var($values['host'], FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            throw new DomainException('Escribe una IP o un nombre de host válido.');
        }
        if ($values['port'] !== '' && (!ctype_digit($values['port']) || (int)$values['port'] < 1 || (int)$values['port'] > 65535)) {
            throw new DomainException('El puerto debe estar entre 1 y 65535.');
        }
        if ($db->execute_query('SELECT 1 FROM hosts WHERE clientes_id=? AND host=? AND port=? AND hosts_id<>?',
            [$company,$values['host'],$values['port'],$id])->num_rows) throw new DomainException('El dispositivo ya existe.',409);
        if ($create) $values['estado'] = 1;
    }
    if ($module === 'usuarios' || $module === 'correos') {
        $values['email'] = panel_field('email');
        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) throw new DomainException('Revisa el correo.');
        if ($module === 'correos' && $db->execute_query(
            'SELECT 1 FROM clientes_correo WHERE clientes_id=? AND email=? AND clientes_correo_id<>?',
            [$company,$values['email'],$id])->num_rows) throw new DomainException('El destinatario ya existe.',409);
    }
    if ($module === 'usuarios') {
        $values['rols_id'] = panel_field('rols_id');
        $values['estado'] = panel_field('estado');
        if (!in_array($values['rols_id'],$roles) || !in_array($values['estado'],['1','0'],true)) {
            throw new DomainException('Rol o estado no permitido.',403);
        }
        if ($create) {
            $password = $_POST['password'] ?? '';
            if (!is_string($password) || strlen($password)<8 || strlen($password)>72 || str_contains($password,"\0")) {
                throw new DomainException('Usa una contraseña de 8 a 72 bytes.');
            }
            $values['pass'] = password_hash($password, PASSWORD_DEFAULT);
            $values['has_expiration'] = $_SESSION['has_expiration'];
            $values['expiration_date'] = $_SESSION['expiration_date'];
        } else {
            $values['session_revision'] = $row['session_revision'] + 1;
        }
    }
    if ($create) {
        if ($module !== 'grupos') $values['clientes_id'] = $company;
        if ($module !== 'usuarios') {
            $values[$key] = $db->query("SELECT COALESCE(MAX($key),0)+1 FROM $table")->fetch_row()[0];
        }
        $columns = implode(',',array_keys($values));
        $bind = implode(',',array_fill(0,count($values),'?'));
        $db->execute_query("INSERT INTO $table ($columns,date_create) VALUES ($bind,NOW())",array_values($values));
    } else {
        $set = implode('=?,',array_keys($values)) . '=?';
        $db->execute_query("UPDATE $table SET $set WHERE $scope", [...array_values($values), ...$params]);
    }
}
