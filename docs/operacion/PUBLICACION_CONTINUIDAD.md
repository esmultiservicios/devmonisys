# MoniSys · Instalación, publicación y recuperación en WEB01

**WEB01 pendiente de primera publicación.** Sobre `d0a3d99` el propietario confirmó addon_domain, DocumentRoot independiente, PHP web y CLI 8.5.14, marcador HTTPS y rechazo 404 desde el sitio corporativo. Existe `.env.pending` con modo 0600, conexión informada y TOTP generado. La base conserva `rols` canónica. El deployment terminó en código 1 antes de copiar porque aún faltaba el `.env` definitivo. El plan sí tomó `.env.pending` y se detuvo al validar `error_log` en el bloque MultiPHP. Para decidir si el intento terminó, usar el código y la salida de la tarea de cPanel. El rótulo «in progress» puede persistir tras su finalización.

Solo el propietario opera WEB01 tras autorizar la ventana. Detenerse ante cualquier diferencia, error o paso sin respaldo. Conservar resultados saneados con UTC, código y SHA. No compartir archivos de cuenta, volcados, salidas de configuración o secretos. [QA local](../qa/CONFIGURACION_PUBLICACION_QA.md) · [Configuración](CONFIGURACION_Y_ACCESO.md) · [Recuperación](../planificacion/CONTINUIDAD.md)

## Finalizar WEB01 desde el estado actual

1. El propietario revisa la entrega y ejecuta **Commit → Push → Update from Remote**. En cPanel se mantiene el corte inicial. Confirmar que Staging muestra el SHA aprobado. El dominio, PHP, marcador, carpeta privada, `.env.pending` y TOTP ya están preparados.
2. Conservar el respaldo `destino-inicial.KGDK2VoQ`. Si requiere recuperar una opción operativa, consultarla en el respaldo y configurarla solo para monisys.app mediante [MultiPHP INI Editor](#recuperar-la-configuración-respaldada-de-web01). Dejar `index.html` archivado.
3. Confirmar en cPanel y con el DBA que la cuenta de BD, incluida la indicada `esmultiservicios_root`, sea exclusiva y con los privilegios de [la tabla de permisos](#3-inspección-respaldo-y-cuenta-de-bd). Si es compartida, asignar una exclusiva y actualizar la conexión en `.env.pending` conservando el TOTP. Antes de autorizar DDL, respaldar la BD y verificar la restauración en un clon aislado.

**Terminal cPanel como esmultiservicios**. Establecer las rutas y verificar el SHA. `plan` usa `.env.pending` mientras falte `.env`. Exigir salida 0 y revisar la huella y la secuencia, incluidos el resto de 001 y la dependencia 005 → 006.

```bash
(
  set -euo pipefail
  cd /home/esmultiservicios/repositories/devmonisys
  read -r -p 'SHA aprobado del candidato: ' approved_sha
  test "$(git rev-parse HEAD)" = "$approved_sha"
  monisys_php=/opt/cpanel/ea-php85/root/usr/bin/php
  site=/home/esmultiservicios/public_html/monisys.app
  "$monisys_php" internal/db/publish.php plan "$site" https://monisys.app
)
```

**DDL autorizado y respaldo verificado**. Conceder CREATE y ALTER temporalmente solo sobre la base de MoniSys. Ejecutar `migrate` con la huella revisada, de nuevo desde Terminal como esmultiservicios. Retirar los privilegios temporales aunque falle. Si falla, detenerse y conciliar el esquema antes de aprovisionar.

```bash
(
  set -euo pipefail
  cd /home/esmultiservicios/repositories/devmonisys
  read -r -p 'SHA-256 del plan autorizado: ' plan_sha
  /opt/cpanel/ea-php85/root/usr/bin/php internal/db/publish.php migrate \
    /home/esmultiservicios/public_html/monisys.app https://monisys.app "$plan_sha"
)
```

**Tras retirar los permisos temporales**, ejecutar el aprovisionamiento único y el preflight. Si la instalación ya tiene un `.env` aprobado, omitir `provision`.

```bash
(
  set -euo pipefail
  cd /home/esmultiservicios/repositories/devmonisys
  monisys_php=/opt/cpanel/ea-php85/root/usr/bin/php
  site=/home/esmultiservicios/public_html/monisys.app
  "$monisys_php" internal/db/publish.php provision "$site" https://monisys.app
  "$monisys_php" internal/db/publish.php check "$site" https://monisys.app
)
```

Con `Preflight correcto`, el propietario ejecuta **Deploy HEAD Commit**. Esperar salida 0, estado ready, SHA verificado idéntico a Staging y comprobaciones HTTP y funcionales del [apartado de aceptación](#5-deploy-y-aceptación). Mantener desactivadas las reglas habituales. Los apartados siguientes amplían cada operación y conservan el procedimiento para recuperación o una instalación desde cero.

## 1. Aislar el dominio antes de escribir en el sitio

**Lectura, esmultiservicios, Terminal cPanel**. Guardar el inventario privado. El propietario ya completó la separación. Para esta instalación solo verificar lo ya configurado. Los pasos de cambio de infraestructura de este apartado quedan reservados para una recuperación o una instalación donde siga existiendo el alias. Mantener intactos el dominio principal, su raíz y el resto de la cuenta.

```bash
id -un
/usr/local/cpanel/bin/uapi --output=json DomainInfo list_domains
/usr/local/cpanel/bin/uapi --output=json DomainInfo single_domain_data domain=esmultiservicios.com
stat -c '%U:%G %a %n' "$HOME/credentials/monisys"
```

**Lectura, administrador WHM/root**. Confirmar límite de dominios adicionales, propiedad, vhosts HTTP/HTTPS, alias y DocumentRoot. Comprobar si hay proxy, caché, exclusiones de AutoSSL o manejadores específicos.

```bash
/usr/local/cpanel/bin/whmapi1 domainuserdata domain=esmultiservicios.com
/usr/local/cpanel/bin/whmapi1 domainuserdata domain=monisys.app
apachectl -S
apachectl -t
```

**Cambio de infraestructura con autorización y restauración ensayada**.

1. En WHM → Backup Restoration confirmar un respaldo completo restaurable de la cuenta y la fecha. Obtener además copia externa de archivos, configuración privada, inclusiones de Apache, zona autoritativa y SSL/TLS. Inventariar en Zone Editor A, AAAA, CNAME, MX, TXT, SPF, DKIM, DMARC, CAA, TTL y DNSSEC si aplica. Registrar Email Routing, cuentas, cuotas, reenviadores, filtros, certificados y pruebas de web y correo de los sitios afectados. Coordinar DNS y correo si la zona es local. La retirada borra entradas DNS y del vhost y puede interrumpir el correo. Si no se puede proteger el servicio, detenerse y coordinar con el proveedor.
2. cPanel → Domains → Manage de **monisys.app**. La raíz compartida impide cambiarla directamente. Solo tras el respaldo retirar exclusivamente el alias mediante Remove Domain. En Domains → Create a New Domain elegir dominio registrado, introducir monisys.app, desmarcar Share document root, elegir **public_html/monisys.app** relativo al home, comprobar la ruta resultante sin prefijo duplicado y el subdominio asociado libre, y confirmar. No borrar archivos ni zonas a mano. [Gestión del dominio](https://docs.cpanel.net/cpanel/domains/domains/manage-the-domain/) · [Alta independiente](https://docs.cpanel.net/cpanel/domains/domains/create-a-new-domain/)
3. Conciliar inmediatamente la zona y correo con el inventario, verificar recepción y envío, SSL/TLS Status y AutoSSL de monisys.app y www. Repetir consultas en ambos dominios. Exigir addon_domains para monisys.app y documentroot exacto en single_domain_data. Comprobar HTTPS de la empresa y demás dominios. Revisar el subdominio generado y restringir cualquier acceso alternativo. Mantener el tráfico público y cron de MoniSys suspendidos por el alojamiento durante la primera copia, permitiendo las sondas desde WEB01.
4. La nueva raíz es hija física de la corporativa. El administrador debe impedir servirla por el vhost padre, también mediante www y alias. Comprobar primero si ya está aislada. En EasyApache 4, si hace falta y tras revisar rutas existentes, añadir solo en los vhosts corporativos de esa cuenta una inclusión dedicada `monisys-isolation.conf` en `/etc/apache2/conf.d/userdata/{std,ssl}/2_4/esmultiservicios/esmultiservicios.com/` (un fichero en cada directorio, sin sobrescribir). Contenido para ese padre únicamente, previa validación del administrador.

```apache
<Directory "/home/esmultiservicios/public_html/monisys.app">
    Require all denied
</Directory>
```

**Cambio root** solo si se incorporó la inclusión y se autorizó la recarga. Si falla una comprobación, restaurar la inclusión anterior y regenerar antes de recargar. Validar de nuevo redirecciones HTTPS y configuración heredada. [Inclusiones por vhost](https://docs.cpanel.net/ea4/apache/modify-apache-virtual-hosts-with-include-files/)

```bash
/usr/local/cpanel/scripts/rebuildhttpdconf && apachectl -t && /usr/local/cpanel/scripts/restartsrv_httpd
```

**Recuperación del dominio.** Si no se consigue la separación, mantener bloqueada la publicación. Con WHM y bajo la misma autorización, restituir la asociación anterior de monisys.app como alias con Share document root, la zona, rutas de correo, certificados e inclusiones respaldadas. Antes de revertir el bloqueo del padre asegurar que la subcarpeta no exponga contenido de MoniSys. Repetir pruebas de todos los servicios afectados. Evitar restauraciones globales sobre cambios posteriores.

## 2. Identidad y prerrequisitos de la cuenta

El propietario revisa los cambios, ejecuta Commit → Push a origin/main → Update from Remote en **MONISYS - Staging** y compara el SHA completo antes de usar los comandos nuevos. No pulsar Deploy todavía. Desde aquí todos los comandos salvo indicación contraria son de **esmultiservicios** en una misma terminal Bash. Las variables siguientes solo abrevian rutas sin secretos.

```bash
cd /home/esmultiservicios/repositories/devmonisys || exit 1
site=/home/esmultiservicios/public_html/monisys.app
origin=https://monisys.app
private=/home/esmultiservicios/credentials/monisys
git status -sb
git rev-parse HEAD
monisys_php=/opt/cpanel/ea-php85/root/usr/bin/php
test -x "$monisys_php" || exit 1
"$monisys_php" -v
"$monisys_php" -m
"$monisys_php" -r 'echo ini_get("open_basedir"),PHP_EOL;'
/usr/local/cpanel/bin/uapi --output=json DomainInfo single_domain_data domain=monisys.app
realpath "$site"
ls -la "$site"
df -h "$site" "$private"
```

Comprobar main limpio, origen correcto, SHA idéntico al aprobado, Last Deployed SHA y fecha anteriores. En WEB01 MultiPHP Manager figura con ea-php85 y el binario de la cuenta reportó PHP 8.5.14. El php del PATH de Staging reportó 8.2.37 sin fileinfo y el preflight lo rechazó. Usar el binario explícito en Terminal y en la receta. En una terminal nueva repetir las variables del bloque anterior. Verificar mysqli con mysqlnd, cURL, OpenSSL AES-256-GCM, mbstring, ctype, session, gd y fileinfo. En CLI exigir además tokenizer, shell_exec, Git y UAPI. En WHM confirmar el usuario efectivo de PHP-FPM, ACL, sesión persistente, OPcache que reconozca reemplazos y open_basedir que permita sitio, sesiones y carpeta privada. Verificar PHP web independientemente. El CLI no acredita el pool. Comprobar cuota e inodos para temporales y copias, flock local, mod_rewrite, AllowOverride, salida HTTPS con CA válida, exclusión de caché de PHP, sonda, marcador y 503. El publicador combina las reglas de MoniSys con los bloques verificados de cPanel y valida el hash de los bytes combinados. Admite php.ini y .user.ini de configuración PHP reconocida, .well-known con tokens ACME o de validación de certificados, cgi-bin vacío y el marcador. Los enlaces, las reglas que no reconoce y los archivos ajenos impiden continuar. Una directiva local no reconocida requiere revisar su función con el administrador antes de ampliar el contrato. HTTPS configurado en el vhost se conserva. Se admite también la regla local literal hacia monisys.app condicionada a HTTPS desactivado. Mantener libres de caché la portada y la sonda.

**Alta única autorizada de marcador público** si falta. En WEB01 ya se confirmó y debe conservarse. Crear solo tras verificar el vhost y destino vacío de aplicación. Identifica los bytes servidos, no concede acceso. Conservarlo en las actualizaciones. Ante un fichero previo inspeccionarlo sin regenerarlo.

```bash
"$monisys_php" -r '$d=$argv[1]; if(realpath($d)!=="/home/esmultiservicios/public_html/monisys.app" || is_link($d))exit(1); $f=$d."/monisys-origin.txt"; $h=fopen($f,"xb"); if(!$h || fwrite($h,bin2hex(random_bytes(32)))!==64 || !chmod($f,0644))exit(1);' "$site"
curl -fsS "$origin/monisys-origin.txt" | cmp - "$site/monisys-origin.txt"
curl -sS -o /dev/null -w '%{http_code}\n' https://esmultiservicios.com/monisys.app/monisys-origin.txt
```

Exigir 200 y coincidencia exacta en el dominio, 403 o 404 en la ruta del padre. Comprobar también www, alias y puertos 80/443 hasta el destino final. El publicador exige la ruta física, origen, dominio adicional, DocumentRoot UAPI, marcador HTTPS y rechazo en el padre. Si falta UAPI o diverge su salida, detener y revisar con WHM. No sustituir el control por redirecciones.

## Recuperar la configuración respaldada de WEB01

**cPanel**. En MultiPHP Manager confirmar ea-php85 y en MultiPHP INI Editor abrir solo monisys.app. Mantener el corte inicial. La restauración requiere autorización y una copia privada verificable. Si el editor ya regeneró opciones actuales, conservarlas y conciliar en el editor los valores imprescindibles que falten. El publicador conserva los archivos de cPanel y recrea únicamente su bloque de aplicación si cPanel lo retira. Evitar cambios en MultiPHP mientras haya una publicación en curso.

**Terminal como esmultiservicios, lectura**. En la misma sesión con `site` y `private` del apartado 2, revisar en privado el origen y el destino. Comparar valores con el editor y con PHP 8.5 antes de decidir. No enviar archivos ni salidas que puedan incluir configuración privada.

```bash
saved="$private/destino-inicial.KGDK2VoQ"
test -d "$saved" && test ! -L "$saved" || exit 1
for name in php.ini .user.ini index.html; do
  if [ -f "$saved/$name" ] && [ ! -L "$saved/$name" ]; then
    stat -c '%U:%G %a %n' -- "$saved/$name"
    sha256sum -- "$saved/$name"
  fi
  if [ -e "$site/$name" ] || [ -L "$site/$name" ]; then
    stat -c '%U:%G %a %n' -- "$site/$name"
  fi
done
```

**Recuperación autorizada en cPanel**. Comparar en privado los valores respaldados con los vigentes. Si falta una opción necesaria, abrir Software → MultiPHP INI Editor → monisys.app y guardar solamente el valor aprobado. Dejar a cPanel regenerar sus archivos. Conservar las opciones actuales y el respaldo completo. Verificar después con `plan` y `check`. El publicador reconoce los ajustes de logging de MultiPHP. `error_log` admite archivos `.log` dentro del directorio privado `/home/esmultiservicios/logs/`, con exclusión de rutas públicas, recorridos de directorio y enlaces. `log_errors` sigue siendo un flag y el handler debe corresponder a ea-php85. Mantener `index.html` archivado.

**Primer destino que aún tenga index.html**. El nombre y el HTML por sí solos no acreditan el origen. El propietario identifica en privado la página de construcción, contrasta su contenido con el respaldo o evidencia del proveedor y autoriza esos bytes concretos. Mientras el sitio esté cerrado, ejecutar una sola vez como esmultiservicios, con el respaldo ya comprobado.

```bash
test -f "$site/index.html" && test ! -L "$site/index.html" || exit 1
umask 077
page_sha=$(sha256sum -- "$site/index.html") || exit 1
(set -o noclobber; printf '%s\n' "${page_sha%% *}" > "$private/index-html.sha256") || exit 1
```

Sin la huella privada o ante un cambio de contenido, el preflight se detiene. El despliegue respaldará la página y la retirará solo después de copiar la aplicación. Los comandos de lectura y aprovisionamiento nunca la mueven. Tras verificar la primera publicación, archivar la autorización junto con el respaldo. Una página reaparecida en una instalación publicada exige revisar su origen.

## 3. Inspección, respaldo y cuenta de BD

**Solo lectura** en cPanel → phpMyAdmin → esmultiservicios_monisys → SQL, con acceso autorizado. WEB01 mostró únicamente rols. La consulta vacía a mysql.db no basta para deducir permisos. Comprobar además en cPanel usuarios asociados y hacer revisar con el DBA concesiones globales, roles, tablas, vistas, eventos, rutinas y triggers. Revisar los valores de rols en privado.

```sql
SELECT DATABASE(), VERSION(), @@port, @@character_set_database, @@foreign_key_checks, @@unique_checks, @@check_constraint_checks;
SHOW FULL TABLES;
SHOW TRIGGERS;
-- Solo si existe rols
SHOW CREATE TABLE rols;
SHOW INDEX FROM rols;
SELECT rols_id,nombre FROM rols ORDER BY rols_id;
```

Exigir los tres controles a 1 y utf8mb4 predeterminado para 002 y 004. Si difiere, pedir al DBA un ajuste del valor por defecto en un clon y autorizarlo por separado tras comprobar el respaldo. No convertir datos existentes en bloque. Si rols tiene otras columnas revisar primero su definición. Se requiere InnoDB, utf8mb4_unicode_ci, rols_id INT UNSIGNED NOT NULL AUTO_INCREMENT PK, nombre VARCHAR(32) NOT NULL y UNIQUE uq_rols_nombre. Autorizar continuidad solo con tabla vacía o exactamente 1 superadmin, 2 admin, 3 reseller y 4 user. Conservar cualquier variante, obtener copia, ensayar conciliación en clon y requerir decisión del propietario. No ejecutar el SQL heredado o fixtures.

**Antes de DDL** detener escritores. Primera instalación bajo el corte externo. Para actualizar un sitio protegido usar la ventana del apartado 6. Exportar estructura, datos y objetos del esquema exacto, conservar concesiones por separado y una copia privada fuera de WEB01. Requerir restauración de prueba sin errores en MariaDB 10.11 aislada y comparar SHOW CREATE, claves, filas, permisos y controles de la aplicación. Para el administrador autorizado de BD en WEB01, solo lectura en origen y creación de respaldo privado, con autenticación local administrada por WHM y sin poner la contraseña en el comando. Si el perfil de respaldo no está disponible, usar la exportación personalizada SQL equivalente del DBA.

```bash
umask 077
backup=$(mktemp -d /root/monisys-backup.XXXXXXXX) || exit 1
mariadb-dump --single-transaction --quick --hex-blob --triggers --events --routines esmultiservicios_monisys > "$backup/base.sql" &&
test -s "$backup/base.sql" && (cd "$backup" && sha256sum base.sql > base.sha256 && sha256sum -c base.sha256)
```

**Cambio por el propietario en [cPanel → Manage My Databases](https://docs.cpanel.net/cpanel/databases/manage-my-databases/)**. Confirmar la BD existente en Current Databases. En Add New User crear un usuario exclusivo con Password Generator y guardarlo en el gestor privado, o verificar un usuario exclusivo existente. Usar el nombre completo con prefijo mostrado. En Add User To Database elegir ese usuario y esmultiservicios_monisys → Add → seleccionar permisos → Make Changes. Revisar Privileged Users y confirmar permisos efectivos al conectar con esa cuenta. Nada global, root, GRANT OPTION ni ALL PRIVILEGES.

| Cuenta | Permisos directos únicamente en esta BD |
| --- | --- |
| Panel, recuperación y ping/alertas.php | SELECT, INSERT, UPDATE, DELETE |
| Durante la instalación autorizada | Añadir temporalmente CREATE para tablas y ALTER si queda 003. Si solo falta 006, añadir CREATE. Revocar al terminar, incluso ante fallo. Los índices se definen al crear las tablas. [Privilegios MariaDB](https://mariadb.com/docs/server/reference/sql-statements/account-management-sql-statements/grant) |
| Monitor separado, si se habilita | SELECT e INSERT para Servicios. Añadir UPDATE para estados de hosts. Comprobar por separado sus destinos y correo. |

## 4. Preparar el archivo privado y consolidar SQL

La carpeta ya existe con esmultiservicios:esmultiservicios y 0700. En WEB01 conservar .env.pending y su TOTP. Si la cuenta de BD indicada es esmultiservicios_root, confirmar primero que es exclusiva de MoniSys y que sus permisos corresponden a la tabla anterior. Si es compartida o tiene concesiones incompatibles, asignar una cuenta exclusiva y actualizar solo los datos de conexión en la copia privada. Archivos de la cuenta 0600. El orden se debe a que plan y migrate pueden leer .env.pending antes de instalar .env, mientras que provision exige un esquema completo y privilegios habituales. [Contrato y transición JSON](CONFIGURACION_Y_ACCESO.md)

**Escritura privada única para el caso confirmado de WEB01**, tras comprobar ausencia de instalación previa y de segundos factores que haya que recuperar. Genera la clave solo dentro de la copia, sin imprimirla. Si hay .env, usarlo y omitir provision. Si existe .env.pending, completar esa copia. Si había otro archivo, respaldarlo y conservar exactamente la clave TOTP y las cuentas en la transición.

```bash
umask 077
"$monisys_php" -r '
$d="/home/esmultiservicios/credentials/monisys";
if(realpath($d)!==$d || (fileperms($d)&0777)!==0700)exit(1);
foreach([".env",".env.pending","config.json"] as $name)if(file_exists("$d/$name") || is_link("$d/$name"))exit(1);
$s=file_get_contents("internal/monisys.env.example");
$s=str_replace("PANEL_TOTP_KEY=\"\"","PANEL_TOTP_KEY=".base64_encode(random_bytes(32)),$s,$n);
if($n!==1)exit(1);
$h=fopen("$d/.env.pending","xb");
if(!$h || fwrite($h,$s)!==strlen($s) || !fflush($h))exit(1);
'
stat -c '%U:%G %a %n' "$private/.env.pending"
```

En File Manager → Settings → Show Hidden Files, editar exclusivamente la copia privada. Usar el host local y puerto confirmados, nombre completo de BD y usuario y contraseña JSON. Conservar la clave generada en el respaldo privado. No pegar valores en terminal, mensajes, grabaciones o Git. Confirmar modo y propietario tras guardar. No habilitar monitor o correo sin sus datos completos.

Confirmar que no existe un override inesperado en ningún proceso. Usar los comandos agrupados de [Finalizar WEB01](#finalizar-web01-desde-el-estado-actual) para consultar el plan. Revisar el listado y la huella antes de conceder DDL.

| Estado observado | Plan permitido |
| --- | --- |
| A · base vacía | 001 con cuatro roles → 002 recuperación → 003 sesión → 004 TOTP → 005 Servicios → 006 Alertas |
| B · solo rols canónica | Omitir su creación. Insertar las cuatro semillas únicamente si está vacía. Completar 001 y continuar en orden |
| C · prefijo íntegro | Solo el sufijo pendiente, en particular 005 antes de 006 |
| D · 15 tablas verificadas | Ningún DDL. Omitir migrate y privilegios temporales |

El publicador consolida en memoria los seis ficheros numerados de internal/db. Compara SHOW CREATE TABLE y las semillas antes de actuar y después de cada migración. No existe tabla de versiones en 001–006. No se inventan asientos. Conservar el log privado por SHA y etapa. Bloquear y revisar objetos ajenos, secuencias incompletas, nombres inesperados, semillas distintas y estructuras heredadas. No forzar IF NOT EXISTS, reimportar 001, repetir ALTER o usar DROP. SQL manual solo tras diseñar y ensayar una conciliación excepcional aprobada en clon.

**Solo con pendientes, respaldo restaurado en ensayo, ventana, DDL temporal y autorización concreta**. En Bash introducir la huella pública de 64 hexadecimales del plan revisado. El comando revalida el plan bajo bloqueo. El DDL puede confirmar parcialmente. Cualquier fallo exige detenerse y volver a inspeccionar. Si no hay pendientes, saltar este bloque.


Retirar de inmediato CREATE y ALTER en Current Databases → Privileged Users → usuario → Make Changes. Confirmar salida 0 y esquema 001–006, FK de alerta_reglas a servicios, FK de incidentes a alerta_reglas, abierto generado e índice único compuesto unico. Las reglas permanecen desactivadas.

```sql
SHOW CREATE TABLE servicio_lecturas;
SHOW CREATE TABLE alerta_reglas;
SHOW CREATE TABLE incidentes;
SELECT COUNT(*) FROM alerta_reglas WHERE activa<>0;
```

**Aprovisionamiento único** si falta .env. Valida y crea de forma exclusiva, retira el pendiente tras éxito. Si se interrumpe, comparar ambos en privado y conservar copias antes de decidir. **Preflight de lectura** al terminar. Exigir código 0, Preflight correcto, inventario y SHA esperado. Un aviso de variable ausente es normal con la ruta convencional.


## 5. Deploy y aceptación

**Archivo de configuración .cpanel.yml.** El siguiente YAML describe la receta versionada que ejecuta cPanel. Los bloques Bash de esta guía se ejecutan en Terminal como esmultiservicios.

```yaml
---
deployment:
  tasks:
    - /opt/cpanel/ea-php85/root/usr/bin/php internal/db/publish.php deploy /home/esmultiservicios/public_html/monisys.app https://monisys.app
```

En **cPanel → Cron Jobs**, editar únicamente el campo Command de las tareas de MoniSys que ya estén autorizadas. Conservar rutas, argumentos, horarios y redirecciones. Usar la ruta absoluta del binario, ya que cron tiene su propio entorno. Por ejemplo, para Servicios desde el árbol publicado, el comando base es:

```text
/opt/cpanel/ea-php85/root/usr/bin/php /home/esmultiservicios/public_html/monisys.app/ping/setStatus.php --servicios
```

Aplicar el mismo prefijo a las tareas habilitadas de hosts, Alertas y recuperación. Mantenerlas suspendidas hasta autorizar la reapertura de la primera instalación. En Laragon usar el ejecutable local de PHP. El preflight conserva su mínimo de PHP 8.2 y comprueba las extensiones disponibles.

**Solo el propietario** pulsa Deploy HEAD Commit tras todos los controles. La receta de .cpanel.yml ejecuta el publicador del clon. Durante deploy quedan excluidos el DDL, el aprovisionamiento y los volcados. Guarda candidate y conserva published hasta verificar los archivos, esquema y HTTP. Comprueba drain por el dominio ya instalado, espera bloqueos web y workers, respalda los ficheros reemplazados en backup-UTC-identificador y copia por renombrado. Verifica SHA-256, sonda, portada, panel y JS durante mantenimiento. El respaldo incremental conserva los ficheros reemplazados y el index.html autorizado que vaya a retirarse. Conservar copia integral anterior. El control verifica la portada raíz durante mantenimiento, Retry-After y el rechazo HTTP de los archivos internos y de configuración PHP. La selección de portada da prioridad exclusiva a index.php.

Exigir salida 0, drain → backup → copy → verify → ready y SHA verificado igual al commit, HEAD y Last Deployed SHA. Si cPanel sigue mostrando queued o in progress, consultar la salida y el código final de la tarea con WHM antes de relanzar. Comprobar como esmultiservicios en lectura.

```bash
git rev-parse HEAD
"$monisys_php" internal/db/publish.php check "$site" "$origin"
curl -fsS "$origin/availability.php"
curl -sS -o /dev/null -w '%{http_code}\n' "$origin/internal/runtime.php"
```

Esperar estado ready, último SHA verificado correcto, cero cambios de inventario y cero reglas activas. HTTP 200 para sonda, portada y recursos y 403 para internos, ping y phpmailer. Verificar login, Mi perfil, TOTP, permisos, Servicios, Alertas, Reportes, cierre de sesión y siguiente turno de cron sin duplicar tareas. El esquema nuevo solo crea roles. Para una instalación vacía acordar con el propietario el alta de la primera empresa por Registro (admin ID de rol 2, prueba de siete días), sin cuentas ficticias ni promoción automática. Validar destinos, recuperación y SMTP antes de habilitarlos. Confirmar sitio corporativo, correo y demás dominios antes de retirar el corte externo.

## 6. Publicaciones posteriores y fallo

**Commit → Push a origin/main → Update from Remote → comprobar HEAD → Deploy HEAD Commit → verificación del apartado 5.** Sin credenciales nuevas ni reinstalación. Si una revisión exige DDL, tras Update revisar plan y, solo con la protección ya instalada, ejecutar como esmultiservicios antes del respaldo y del cambio.

```bash
"$monisys_php" internal/db/publish.php hold "$site" "$origin"
curl -i "$origin/availability.php"
```

Exigir database, 503 y Retry-After. Respaldar con escritores detenidos, repetir plan, migrar con autorización y validar tras retirar DDL. Deploy HEAD Commit reabre. Si falla antes de drain, corregir sin tocar el destino. Ante recovery o interrupción mantener el cierre, comprobar causa y estado, conservar copia del fallo y reintentar únicamente con autorización. En la primera instalación conservar el corte externo. Para código volver a una revisión compatible por el flujo del propietario. Para datos restaurar el respaldo verificado en aislamiento y conciliar escrituras antes de sustituir una base. Nunca borrar state.json para reabrir. [Continuidad](../planificacion/CONTINUIDAD.md)
