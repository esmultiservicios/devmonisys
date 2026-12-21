<?php
// Private CLI helper of publish.php. Only the reviewed grammar of 001–006 is supported.
if (PHP_SAPI !== 'cli') exit(1);

function migration_sources(): array
{
    $sources = [];
    foreach (glob(__DIR__.'/[0-9][0-9][0-9]_*.sql') as $file) {
        ensure(!is_link($file) && is_readable($file), 'Fuente SQL inaccesible');
        $sources[basename($file)] = str_replace("\r\n", "\n", file_get_contents($file));
    }
    ensure(array_keys($sources) === ['001_monisys.sql','002_password_recovery.sql','003_session_revision.sql',
        '004_totp.sql','005_services.sql','006_alertas.sql'], 'Revisar inventario de migraciones');
    return $sources;
}

// Compare the canonical DDL with the server's rendering. Preserve column order, names,
// defaults, signedness, keys, FK actions, CHECKs, enum literals and generated expressions.
function table_shape(string $ddl): array
{
    ensure((bool)preg_match('~\((.*)\)\s*ENGINE=InnoDB(?: AUTO_INCREMENT=\d+)?(?: DEFAULT CHARSET=utf8mb4(?: COLLATE=([\w]+))?)?$~isD',trim($ddl),$body),
        'Motor, codificación u opciones de tabla incompatibles');
    $columns = $keys = [];
    foreach (preg_split('/,\s*\n/', trim($body[1])) as $line) {
        $line = str_replace(chr(96),'',trim($line));
        $line = preg_replace_callback("~'[^']*'|[^']+~",static fn($m)=>$m[0][0]==="'" ? $m[0] : strtolower($m[0]),$line);
        $line = preg_replace('/\s+/',' ',$line);
        $line = preg_replace(['/\s*([(,])\s*/','/\s*\)/'],['$1',')'],$line);
        $line = preg_replace('/^constraint \w+ /','',$line);
        if (preg_match('/^(?:primary key|unique key|key |foreign key|check\()/', $line)) {
            $keys[] = preg_replace('/^check\(\((\w+ in\(.+\))\)\)$/','check($1)',$line);
            continue;
        }
        if (str_ends_with($line,' primary key')) {
            $keys[] = 'primary key('.explode(' ',$line)[0].')';
            $line = substr($line,0,-12);
            if (!str_contains($line,' not null')) $line = str_replace(' auto_increment',' not null auto_increment',$line);
        }
        $line = preg_replace('/\b(tinyint|smallint|int|bigint)\(\d+\)/','$1',$line);
        $line = preg_replace("/default '([0-9]+)'/","default $1",$line);
        $line = str_replace(['current_timestamp()',' collate ascii_general_ci','(fin is null)',' default null'],
            ['current_timestamp','','fin is null',''],$line);
        if ($line === 'backup_hashes longtext character set utf8mb4 collate utf8mb4_bin check(json_valid(backup_hashes))') {
            $line = 'backup_hashes json';
        }
        $columns[] = preg_replace('/(?<!not) null$/','',$line);
    }
    sort($keys);
    return [$columns,$keys,$body[2] ?? null];
}

function schema_privileges(mysqli $db, bool $institutional = false): array
{
    // cPanel grants on a specific database. Do not log SHOW GRANTS (may contain authentication data).
    $account = "GRANTEE=CONCAT(QUOTE(SUBSTRING_INDEX(CURRENT_USER(),'@',1)), '@', QUOTE(SUBSTRING_INDEX(CURRENT_USER(),'@',-1)))";
    ensure(!$db->query("SELECT 1 FROM information_schema.USER_PRIVILEGES
        WHERE $account AND (PRIVILEGE_TYPE<>'USAGE' OR IS_GRANTABLE='YES') LIMIT 1")->num_rows,
        'Revisar privilegios globales de la cuenta');
    if ($institutional) {
        ensure(!$db->query('SELECT 1 FROM information_schema.APPLICABLE_ROLES LIMIT 1')->num_rows,
            'El perfil institucional requiere permisos directos sin roles');
        foreach (['SCHEMA_PRIVILEGES','TABLE_PRIVILEGES','COLUMN_PRIVILEGES'] as $scope) {
            ensure(!$db->query("SELECT 1 FROM information_schema.$scope
                WHERE $account AND IS_GRANTABLE='YES' LIMIT 1")->num_rows,'GRANT OPTION incompatible con el perfil institucional');
        }
    }
    $rows = $db->query("SELECT PRIVILEGE_TYPE,IS_GRANTABLE FROM information_schema.SCHEMA_PRIVILEGES
        WHERE REPLACE(TABLE_SCHEMA,CHAR(92),'')=DATABASE() AND $account")->fetch_all();
    ensure(!in_array('YES',array_column($rows,1),true),'Retirar GRANT OPTION');
    return array_column($rows,0);
}

function require_privileges(array $grants,array $required): void
{
    $missing = array_diff($required,$grants);
    ensure(!$missing,'Faltan permisos directos de esquema: '.implode(', ',$missing));
}

function migration_plan(mysqli $db): array
{
    $sources = migration_sources();
    $checks = str_contains($db->server_info,'MariaDB') ? ' AND @@check_constraint_checks=1' : '';
    ensure((int)$db->query("SELECT @@foreign_key_checks=1 AND @@unique_checks=1 $checks")->fetch_row()[0]===1,
        'Activar comprobaciones de integridad en la conexión');
    $existing = array_column($db->query('SHOW FULL TABLES')->fetch_all(),0);
    $definitions = $steps = $expectedRoles = [];
    foreach ($sources as $name=>$sql) {
        $sql = trim(preg_replace('/^--.*$/m','',$sql));
        foreach (preg_split('/;\s*(?:\n|$)/', $sql,-1,PREG_SPLIT_NO_EMPTY) as $statement) {
            if (preg_match('/^CREATE TABLE (?:IF NOT EXISTS )?(\w+) \(/',$statement,$m)) {
                $definitions[$m[1]] = $statement;
                $done = in_array($m[1],$existing,true);
            } elseif (preg_match('/^ALTER TABLE usuarios ADD COLUMN (session_revision .+)$/D',$statement,$m)) {
                $done = in_array('usuarios',$existing,true)
                    && in_array('session_revision',array_column($db->query('SHOW COLUMNS FROM usuarios')->fetch_all(),0),true);
                if ($done) $definitions['usuarios'] = str_replace("\n    PRIMARY KEY", "\n    ".$m[1].",\n    PRIMARY KEY",$definitions['usuarios']);
            } elseif (str_starts_with($statement,'INSERT INTO rols ')) {
                preg_match_all("/\((\d+), '([a-z]+)'\)/",$statement,$roles,PREG_SET_ORDER);
                foreach ($roles as $role) $expectedRoles[(int)$role[1]] = $role[2];
                ensure(count($expectedRoles)===4,'Revisar semillas de roles');
                $done = false;
                if (in_array('rols',$existing,true)) {
                    ensure(table_shape($definitions['rols'])===table_shape($db->query('SHOW CREATE TABLE rols')->fetch_row()[1]),'Definición de rols incompatible');
                    $rows = $db->query('SELECT rols_id,nombre FROM rols ORDER BY rols_id LIMIT 5')->fetch_all();
                    ensure(!$rows || (count($rows)===4 && array_column($rows,1,0)===$expectedRoles),'Datos de rols incompatibles. Conservar y conciliar');
                    $done = (bool)$rows;
                }
            } else {
                throw new RuntimeException('Sentencia SQL pendiente de revisión');
            }
            $steps[$name][] = [$statement,$done];
        }
    }
    ensure(!array_diff($existing,array_keys($definitions)),'Objetos adicionales. Revisar el esquema antes de continuar');
    foreach ($existing as $table) {
        [$cols,$keys,$collation] = table_shape($definitions[$table]);
        [$liveCols,$liveKeys,$liveCollation] = table_shape($db->query("SHOW CREATE TABLE $table")->fetch_row()[1]);
        ensure($cols===$liveCols && $keys===$liveKeys && (!$collation || $collation===$liveCollation),
            "Definición incompatible ($table). Revisar SHOW CREATE TABLE");
    }
    $pending = [];
    foreach ($steps as $name=>$group) {
        $count = 0;
        foreach ($group as [$statement,$done]) {
            if (!$done) $pending[$name][] = $statement;
            else {
                ensure(!$pending,'Migraciones fuera de orden');
                ++$count;
            }
        }
        ensure(!$count || $count===count($group) || ($existing===['rols'] && $name==='001_monisys.sql'),
            "Instalación interrumpida ($name). Conciliar con el respaldo");
    }
    if (isset($pending['002_password_recovery.sql']) || isset($pending['004_totp.sql'])) {
        ensure($db->query('SELECT @@character_set_database')->fetch_row()[0]==='utf8mb4',
            'Revisar utf8mb4 predeterminado antes de crear tablas de acceso');
    }
    if (in_array('alerta_reglas',$existing,true)) {
        ensure(!$db->query('SELECT 1 FROM alerta_reglas WHERE activa<>0 LIMIT 1')->num_rows,'Revisar reglas activas sin modificarlas');
    }
    return $pending;
}
