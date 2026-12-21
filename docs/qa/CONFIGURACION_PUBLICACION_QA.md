# MoniSys · Configuración privada del publicador

## Cuenta institucional compartida · base 7bdcfd9

El plan informado desde WEB01 rechazó permisos de esquema adicionales después de pasar dominio, hosting e inventario de 185 archivos. Se revisaron el hilo «01 - Infraestructura y Publicaciones WEB01» de ZYNKO, el preflight de seguridad, el instalador y la guía canónica. ZYNKO abre la conexión sobre la BD de su configuración privada y valida el esquema, las dependencias y la autorización de migraciones. MoniSys adopta ese perímetro sin importar el instalador ni los supervisores de ZYNKO. Mantiene además su perfil estricto predeterminado y los controles de delegación.

MariaDB 10.11.14 portátil, Apache 2.4.54 y PHP 8.5.13 de Laragon, con puertos de loopback, clonado desechable y archivos privados ficticios. El publicador corrigió el candidato de trabajo en el clon de ensayo fijando el SHA base en el comprobador temporal, sin preparar un commit. Se usaron el inventario real, DDL versionado, la aplicación y sus comprobaciones HTTP. Dos bases iniciaron con la definición y cuatro filas canónicas de rols. Un tercer esquema tenía un registro centinela y permisos amplios para la cuenta que compartía el esquema MoniSys de su caso y el esquema vecino.

| Control | Resultado |
| --- | --- |
| Selección explícita y perfil estricto | El usuario con permisos adicionales recibió código 1 por defecto. El valor de modo inválido se rechazó. Con `institutional_shared` explícito, `plan` devolvió código 0 y huella. En la segunda base estricta el alta exigió retirar DDL temporal antes de completar `provision` y `check`. |
| Seguridad y autorización | Código 1 por PROCESS global, GRANT OPTION en otro esquema, rol otorgado, falta de DELETE o ALTER y destino ajeno. Ningún plan rechazado emitió una huella autorizable. El instalador rechazó una huella errónea sin modificar rols. La conexión de la aplicación rechazó el esquema vecino aun cuando la cuenta tenía permisos en él. |
| Instalación y operación | En ambos perfiles, plan, migrate, provision, check y deploy culminaron en 0. Se conservó rols con cuatro filas, llegaron las otras 14 tablas y se verificaron 006 y las reglas desactivadas. Se comparó el centinela del esquema vecino (tablas, DDL y datos) y el inventario de permisos de ambos esquemas antes y después de instalar, con igualdad exacta. |
| Mantenimiento y reintento | hold llegó a database. La raíz devolvió 503 con Retry-After 10. Un fallo inducido en el JavaScript dejó recovery con el SHA anterior. El reintento publicó con cero cambios y devolvió ready y HTTP 200. |
| Privacidad | Los logs del publicador y archivos publicados se comprobaron contra la contraseña ficticia. La evidencia conserva estados y códigos de salida sin valores privados. |

También pasaron la sintaxis PHP, la comprobación de 14 bloques de Bash y git diff --check. Una prueba sin conexión comprobó el rechazo del panel y el monitor ante otro esquema y del monitor cuando intenta usar la cuenta del panel. Se retiraron los recursos temporales del ensayo. La restauración productiva sigue pendiente. En este turno se reutiliza la evidencia previa de restauración aislada de un volcado sintético, descrita más abajo. [Procedimiento para WEB01](../operacion/PUBLICACION_CONTINUIDAD.md#finalizar-web01-desde-el-estado-actual)

## Homologación con el bloque MultiPHP de WEB01 · base d0a3d99

Se volvió a consultar el hilo «01 - Infraestructura y Publicaciones WEB01» de ZYNKO, `bin/cpanel-release.php`, `bin/cpanel-deploy.php` y la guía canónica, en lectura. El hilo registra el SHA 8acdcde y 20 recursos HTTPS cotejados con cPanel, con recibo privado y WSS aún pendientes en ese reporte. ZYNKO conserva los bloques generados al construir el candidato, controla handlers ajenos al bloque, respalda .user.ini e inventaría los bytes finales. MoniSys comparte composición, inventario y respaldo, y conserva su propio flujo autoritativo para instalación parcial, mantenimiento de aplicación y PHP 8.5. El supervisor WSS y el ejecutor de ZYNKO corresponden a sus servicios y no son dependencias de MoniSys.

El bloqueo del plan era la política de valores PHP, que carecía de una categoría para rutas privadas de logs. Se comparte la validación de valores entre bloques y archivos INI. Se distinguen flags, tamaños y rutas, con diagnóstico de clave y línea sin registrar los valores. `error_log` se restringe al directorio privado de logs de la cuenta, a un archivo .log y a rutas sin enlaces. El comando deploy exige .env definitivo, con diagnóstico específico si detecta .env.pending antes del alta.

### Ensayo completo con el bloque suministrado

Apache 2.4.54 y PHP 8.5.13 FastCGI de Laragon, con MariaDB 10.11.14 portátil en loopback. Se extrajo el bloque exacto de WEB01 del encargo, en UTF-8 y LF, con SHA-256 `3f5eefb9d869963d7d67e1981d38af8b23389370d2653004b6efce8e6e307b25`. Incluye ambos IfModule de MultiPHP y las dos apariciones de error_log y log_errors, además del handler ea-php85. En un clon desechable se invocó el publicador actualizado con su auxiliar bajo nombres de prueba. Se mantuvieron la comprobación real del SHA base y la validación SQL y HTTP.

| Caso | Resultado |
| --- | --- |
| A · raíz como WEB01 | Únicamente .htaccess exacto, .well-known y marcador. Deploy previo al alta salió 1 y señaló la secuencia de instalación. Plan salió 0 desde .env.pending. |
| B · configuración INI | Mismo bloque y archivos INI representativos con error_log y log_errors en valores citados y sin comillas. Plan, migración, aprovisionamiento, check y despliegue terminaron en 0. Ambos INI quedaron idénticos byte por byte. |
| C, D y K · base parcial y flujo completo | Las dos bases empezaron con rols y sus cuatro filas. En A se rechazaron DDL sin permisos y una huella alterada, conservando rols como única tabla. El plan autorizado terminó en 006, con 15 tablas, roles originales, índice unico y cero reglas activas. Se retiró CREATE y ALTER antes de provision. .env conservó los bytes de .env.pending y el pendiente se retiró. Check salió 0. |
| E–H · repetición y regeneración | En A y B dos publicaciones con salida 0 y cero cambios en la segunda. Bloques de hosting conservados byte por byte y un único bloque MoniSys. Cuando se regeneró el bloque de hosting con otro valor de log_errors, se conservó su nuevo contenido. |
| I · incompatibilidades | Se rechazaron error_log en una ruta pública o con recorrido, error_log como flag, auto_prepend_file, handler 8.2, duplicación de bloques y error_log público en .user.ini. El preflight no modificó las configuraciones probadas. |
| J · mantenimiento y SHA | Se forzó HTTP 500 en el JavaScript. Salida 1 y estado recovery con el último SHA intacto. Raíz y POST devolvieron 503 con Retry-After 10. El .htaccess regenerado quedó en el respaldo. Al reintentar, salida 0, ready y portada 200. HTTP 403 en php.ini, .user.ini e internos. |

Windows ejecutó las reglas de Apache y sirvió MoniSys mediante FastCGI. Los módulos php8 y LSAPI de cPanel quedaron como bloques condicionales preservados. La escritura real en logs, las ACL y la aceptación efectiva de WEB01 corresponden a la verificación del propietario. [Procedimiento para WEB01](../operacion/PUBLICACION_CONTINUIDAD.md#finalizar-web01-desde-el-estado-actual)

## Compatibilidad con los archivos de cPanel · base b170a55

El propietario confirmó addon_domain, marcador HTTPS y 404 vía el sitio corporativo. `plan` se detuvo primero por el inventario privado de hosting y después por la exigencia de un bloque MoniSys preexistente en .htaccess. En ZYNKO se revisó en lectura `bin/cpanel-release.php`, que conserva bloques cPanel al generar el archivo público, y `bin/cpanel-deploy.php`, que mantiene .user.ini fuera de la carga gestionada. MoniSys aplica esos principios en su publicador, con validación de contenido, un bloque delimitado y el mecanismo de respaldo que ya existía.

En Laragon se usó Apache 2.4.54, PHP 8.5.13 FastCGI, un puerto de loopback, rutas desechables y configuración ficticia. La prueba ejecutó el publicador de trabajo desde un clon temporal, con la revisión base fijada solo en la copia de ensayo para evitar crear un commit. El contenido y la verificación HTTP de la aplicación fueron reales. MySQL 8.0.30 se probó en una instancia desechable y el preflight se detuvo por la representación de `rols`. Para este ensayo específico se aisló la llamada a la comprobación de BD. Para SQL y permisos sigue vigente el ensayo previo con MariaDB 10.11.14 descrito más abajo. No se ejercitaron UAPI ni HTTPS reales de WEB01 en la simulación.

| Caso | Evidencia local |
| --- | --- |
| A · cPanel completo | El destino tenía .htaccess con el handler y ajustes sintéticos, php.ini, .user.ini, index.html, .well-known, cgi-bin y marcador. Código 1 sin autorización de la página. Tras aprobar su huella y repetir, copia de 185 archivos, estado ready, SHA base registrado y archivos PHP de hosting intactos. El respaldo conservó, byte por byte, index.html y .htaccess anterior. |
| B · WEB01 representado | Sin index.html, php.ini ni .user.ini. Preflight y despliegue 0. El publicador no creó los archivos retirados. También pasó la actualización desde el bloque institucional anterior sin marcadores. |
| C–F · repetición y regeneración | Segunda publicación 0 con cero cambios. Mantiene CRLF en el fixture y un único bloque MoniSys. Tras regenerar el .htaccess de cPanel con un valor nuevo, se reintegró el bloque y se preservaron los nuevos bytes de hosting. |
| G · rechazos | Código 1 ante marcador o ruta incorrectos, archivos ajenos, cambios dentro del bloque, reescritura ajena, ajuste PHP desconocido, token de certificado peligroso, una unión de directorio de Windows y página que reaparece tras una publicación. La creación de un enlace simbólico de archivo no estuvo disponible en Windows. |
| H–I · continuidad | Se inyectó HTTP 500 al JavaScript de disponibilidad. El deploy salió 1, dejó recovery y conservó el último SHA. La raíz respondió 503 con Retry-After 10 y mostró mantenimiento. El respaldo del .htaccess regenerado coincidió con el original. Retirado el fallo, deploy 0, ready y portada 200. Apache denegó php.ini, .user.ini y el runtime interno, y sirvió el token ACME sintético. |

El corte externo sigue siendo necesario en la primera instalación. Queda por verificar la variante exacta de los archivos de hosting, la cuenta de BD y el funcionamiento real de cPanel tras la revisión del propietario. [Procedimiento y recuperación](../operacion/PUBLICACION_CONTINUIDAD.md)

## Instalación integral y publicación segura · 20 de diciembre de 2026

Base local y del último intento reportado `74efd417237191f26044623bbd59425dbe45fdc5`. Falló antes de copiar por ausencia de .env. El alias corporativo y el esquema limitado a rols también impiden aceptar WEB01. Ninguna conexión a WEB01 ni a BD habituales. [Diagnóstico y procedimiento del propietario](../operacion/PUBLICACION_CONTINUIDAD.md)

### Referencia e implementación

Se consultó el hilo de Codex «01 - Infraestructura y Publicaciones WEB01» de ZYNKO y, en lectura, su .cpanel.yml, public/install.php, bin/cpanel-deploy.php, bin/cpanel-preflight.sh, docs/CPANEL_GIT_DEPLOYMENT.md y docs/INSTALACION-Y-RECUPERACION.md. En el cierre 8acdcde coincidían Git/cPanel y 20 recursos HTTPS. Quedaban pendientes recibo privado, supervisor y WSS. No se localizó un acta del primer instalador productivo. Su código y guía separan alta sobre BD vacía, configuración externa, sellado, preflight, actualización y recuperación. Se reutiliza el principio de control por SHA y estructura, sin trasladar instalador web, systemd, claves ni tablas ajenas.

En MoniSys el mecanismo QA Start-MonisysQa.ps1 ya recorría 001–006 y añadía fixtures. Se mantuvo como referencia independiente. El único archivo nuevo, [migration_plan.php](../../internal/db/migration_plan.php), es un auxiliar CLI del publicador para consolidar esos SQL, contrastar SHOW CREATE y calcular pendientes. El antiguo SELECT LIMIT 0 solo comprobaba parte de las columnas. El auxiliar carece de conexión o ejecución autónoma. La gramática se limita a las migraciones revisadas. Cualquier ampliación exige revisar inventario y comparación. Se reutilizó totp_open para contrastar una clave pendiente sin publicarla.

### Ensayo aislado

PHP 8.2.30 de Laragon y MariaDB 10.11.14 Win64 portátil, SHA-256 de distribución `838b7d91b871a30c2e42e5ceff9c6859ddd061b57328fb7cb51154af9bd8ddf4`. Instancia privada 127.0.0.1:38351 sin servicio de sistema, HTTP PHP en 127.0.0.1:38453. Credenciales ficticias y MONISYS_CONFIG_FILE de proceso. En un clon temporal local sin cambios en los ficheros versionados se ejecutó el publicador actualizado con nombre de ensayo, usando el auxiliar y una referencia al decodificador TOTP actualizado. La carga web fue el inventario real de HEAD. Esto permite verificar el SHA base sin preparar el índice ni crear un commit. La próxima revisión del propietario necesita su propia verificación. La selección convencional sin override y la transición JSON tienen evidencia anterior más abajo.

| Prueba | Resultado observado |
| --- | --- |
| A, B, C y D | Vacía, solo rols con las cuatro semillas, solo rols vacía y prefijo hasta 005 convergieron en 15 tablas. La quinta comprobación sobre el estado completo no encontró pendientes. Sin privilegio REFERENCES en MariaDB. |
| Equivalencia independiente | SHA-256 `e69e0fcf77c3334d9a53b4f459ad65fdd038665d2a992888a2ea1b6aab697afa` en referencia y cuatro recorridos. Se usó la salida por lotes de SHOW CREATE TABLE en orden de SHOW TABLES, omitiendo solo el contador AUTO_INCREMENT de tabla y agregando las filas ordenadas de rols. |
| Rechazos de estructura | Código 1 para rols con estructura o nombres divergentes, 002 interrumpida, pérdida de unicidad en incidentes o cambio de acción FK. No se corrigieron datos automáticamente. |
| Integridad y permisos | Código 1 por mala contraseña, permisos insuficientes de uso o DDL, permiso sobrante DROP, huella de plan distinta y migrate sobre sitio activo sin ventana database. Base vacía intacta tras denegar DDL. |
| Privado | Ausencia, sintaxis inválida y clave defectuosa rechazadas. provision 0 con contenido idéntico, retiro del pendiente, segundo intento 1 sin sobrescritura. La lectura con bloqueo exclusivo en Windows se corrigió usando el propio descriptor. |
| Aislamiento | Prueba local de la función de decisión con inventario ficticio de addon, alias, conflicto y ausencia. Se rechazó la raíz literal corporativa antes de cualquier conexión. En HTTP se rechazaron ruta incorrecta, marcador distinto y contenido ajeno. No se creó el estado ni se copiaron archivos durante estos rechazos. |
| Copia inicial completa | check 0, deploy de ensayo 0. 185 cambios, verificación y ready. Ninguna plantilla privada, documento, SQL, publicador, auxiliar ni piloto en la copia. Se buscaron las dos contraseñas y clave generadas en el sitio y registros de HTTP/publicador, sin coincidencias. |
| Sesión y TOTP | Login admin, usuario sin permiso 403, desafío TOTP y acceso autorizado tras verificar código. Rechazo de otra clave válida de 32 bytes. La sesión admin anterior siguió abriendo Servicios, Alertas y Reportes tras la ventana. |
| Fallo y continuidad | hold 0, portada y POST 503 con Retry-After 10. Fallo inyectado del JS en verificación, salida 1 y recovery con último SHA intacto. Reintento 0 y ready. Servicios TCP de loopback, Alertas y recuperación sin correo en cola. Lecturas acumuladas 1 → 1 → 1 → 2 antes, durante, en recuperación y al reabrir. Cero reglas activas en QA. |
| Restauración | mariadb-dump consistente de la referencia sintética y restauración en otra BD de la instancia. Coincidieron 15 SHOW CREATE TABLE y 15 CHECKSUM TABLE. |
| Revisión separada | Comparación contra la importación directa, pruebas negativas de DDL, destino y acceso, revisión de rutas de fallo y del diff. Sintaxis PHP, fragmentos PHP del procedimiento, enlaces y git diff --check. Revisión local del mismo equipo, sin auditor externo. |

Registro saneado del ensayo final, UTC del 20 de diciembre. Candidato y último SHA verificado `74efd417237191f26044623bbd59425dbe45fdc5` en el clon de QA.

```text
22:09:19 drain → backup → copy
22:09:20 verify
22:09:21 ready       exit 0
22:09:28 database    exit 0
22:09:31 verify → recovery   HTTP asset/js/availability.js   exit 1
22:09:34 drain → backup → copy → verify
22:09:35 ready       exit 0
```

Se separó el tiempo del proceso de despliegue del arranque, clon y resto del ensayo. La copia completa con verificaciones terminó en 4,75 s y la recuperación en 3,33 s. El límite anterior de 70 s no se reprodujo en el publicador. Sin traza de aquel corte no es posible atribuirle una causa concreta. Se cerraron servidor HTTP e instancia MariaDB y se retiraron el entorno temporal, clon, bases, scripts, binarios y registros privados. Solo queda el resumen saneado.

**Pendiente en WEB01** validar UAPI real, vhosts y aislamiento del padre, permisos y usuario Unix, PHP efectivo de tarea y pool, open_basedir, inventario y rol real, permisos indirectos, claves y respaldo productivo, HTTPS/SMTP, cron y el SHA que apruebe el propietario. No se acreditan Linux, Apache de WEB01 ni cPanel con este ensayo de Windows.

## Configuración institucional 2027 · histórico

Base de esta entrega `0552e12` en `main`. El registro de WEB01 aportado por el propietario muestra que el publicador seleccionó la ruta convencional de esa revisión porque MONISYS_CONFIG_FILE estaba ausente. Faltaba `/home/esmultiservicios/credentials/monisys/config.json`. La tarea terminó con código 1 antes de copiar y el ejecutor registró la cola vacía. La interfaz continuó mostrando queued.

La entrega amplía el resolvedor, el preflight y el aprovisionamiento existentes. La configuración institucional usa .env en las rutas aprobadas. Web y workers conservan la estructura interna que consumían con JSON. Se conserva la ventana de mantenimiento y el espacio de estado de config.json para el cambio de formato en el mismo directorio. La referencia de ZYNKO se consultó en su código, instalador y guía de despliegue, sin abrir archivos de producción. [Contrato](../operacion/CONFIGURACION_Y_ACCESO.md) · [Procedimiento](../operacion/PUBLICACION_CONTINUIDAD.md)

La entrega carece de DDL nuevo. El siguiente hito es aprovisionar la configuración de WEB01 y validar el esquema existente 001–006, el PHP CLI de la tarea, la reapertura y el SHA publicado. No hay etiqueta de versión comercial en el repositorio. Esta revisión se identifica por su base y el SHA que asigne el propietario al commit.

### Comprobaciones de la revisión institucional

Se ejecutó PHP 8.2.30 y MySQL 8.0.30 de Laragon, con puerto de loopback, credenciales ficticias y esquema monisys_qa aislado. La comprobación del valor por defecto en PHP Windows devolvió C:/credentials/monisys/.env. Para probar la resolución automática sin tocar esa carpeta, la copia desechable dirigió las rutas fijas a sus propios archivos privados. En ese entorno se verificó también la prioridad de MONISYS_CONFIG_FILE y la selección del JSON anterior.

| Comprobación | Evidencia |
| --- | --- |
| Preflight y diagnóstico | Código 1 para ausencia, sintaxis malformada, clave duplicada, campos de BD ausentes, archivo ilegible, ruta web, MySQL inaccesible y esquema sin 006. El destino quedó vacío en los rechazos comprobados. |
| Lectura denegada | El proceso PHP confirmó archivo ilegible con el archivo ficticio abierto sin permiso de lectura compartida en Windows. |
| Aprovisionamiento | El JSON de transición y el .env usan el mismo contrato de conexión. .env.pending válido se instaló y el segundo intento se detuvo al existir .env. Se comprobó una contraseña ficticia con comillas, almohadilla, barra invertida y símbolo de dólar. |
| Instalación nueva | Copia aislada del publicador con sus entradas y dependencias de prueba. La verificación HTTP y de esquema terminó en ready. El destino excluyó .env, la plantilla y los SQL. |
| Actualización desde JSON | Login y alta TOTP con el cargador anterior. El publicador nuevo detectó un fallo de sonda simulado con código 1 y el sitio anterior mostró recovery con 503. El reintento llegó a ready. La sesión anterior siguió autorizada y una sesión nueva completó el desafío TOTP ya inscrito. Se conservó un solo directorio de mantenimiento. |
| Mantenimiento y workers | hold devolvió database. La portada respondió 503 y Retry-After de 10 segundos. Servicios, Alertas y recuperación se ejecutaron antes, durante y después de la pausa. El servicio TCP ficticio de loopback conservó una lectura durante la pausa y registró otra tras reabrir. Cero reglas activas en la base ficticia. La cola de correo estuvo vacía. |
| Privacidad | Coincidieron los bytes del .env instalado y de la copia validada. El JSON anterior se conservó. Las salidas del publicador y el log HTTP quedaron libres de los valores ficticios comprobados. |
| Verificación estática | Sintaxis de los tres PHP modificados con PHP 8.2.30 y git diff --check. El inventario por extensión y ruta conserva excluidos el archivo privado, la plantilla y el SQL. |

El primer ensayo con una copia más amplia agotó el límite de tiempo de la prueba. El ensayo dirigido de las rutas y workers de esta entrega se completó con salida 0. La matriz histórica de Apache, los permisos Unix y la aceptación de cPanel no se repitieron. Quedan por confirmar la ubicación y los permisos efectivos en WEB01, el esquema y los servicios externos.

### Implementación anterior con JSON

Base revisada en Laragon, rama main, commit 4673c38. La tarea de cPanel llegó a PHP y falló antes de copiar archivos. Esa versión requería MONISYS_CONFIG_FILE en el entorno local de cada proceso y agrupaba ruta, archivo y permisos bajo un mismo mensaje. El mensaje de WEB01 no permite atribuir el incidente a una sola de esas condiciones. La existencia de la carpeta por sí sola no proporciona el JSON ni acredita la base.

## Referencia consultada en ZYNKO

Se revisaron en solo lectura estos archivos bajo C:/laragon/www/zynko.

- .cpanel.yml y bin/cpanel-deploy.sh envían el HEAD al flujo de despliegue y esperan el resultado. docs/CPANEL_GIT_DEPLOYMENT.md documenta el ejecutor privado de systemd. bin/cpanel-deploy.php verifica la ubicación del .env de la cuenta y lee una política independiente en credentials/zynko/deploy.json.
- app/Support/Environment.php define zynkoEnvFile. Una variable de proceso ZYNKO_ENV_FILE explícita tiene prioridad. En Windows busca C:/credentials/zynko/.env y C:/laragon/credentials/zynko/.env. En WEB01 usa /home/esmultiservicios/credentials/zynko/.env. public/index.php, websocket/server.php, bin/service-monitor.php y bin/zynko-php.sh utilizan ese resolvedor.
- public/install.php comprueba el directorio privado y escribe la configuración inicial mediante writeEnv, con umask 0077 y apertura exclusiva. app/Support/EnvManager.php utiliza la misma ubicación para cambios posteriores con bloqueo, respaldo y reemplazo.

MoniSys conserva el publicador PHP de su receta y la plantilla propia internal/config.example.json. Solo adopta el patrón de ubicación compartida y creación exclusiva. El nuevo módulo internal/configuration.php da servicio a la web, CLI, sonda y workers. La sonda obtiene el directorio de estado sin leer el JSON ni abrir la BD. La ubicación seleccionada para WEB01 es /home/esmultiservicios/credentials/monisys/config.json. El archivo y su base de producción siguen pendientes de verificación del propietario. Ver [aprovisionamiento y continuidad](../operacion/PUBLICACION_CONTINUIDAD.md).

## Evidencia de QA

Se ejecutó el publicador desde una copia temporal independiente con PHP 8.2.30, MySQL 8.0.30 de Laragon, puertos aleatorios de loopback, cuentas ficticias y escritorio Windows. Se conservaron únicamente variables de sistema necesarias para lanzar procesos. PHP CLI, PHP web y workers arrancaron sin MONISYS_CONFIG_FILE salvo las pruebas explícitas de prioridad. La copia separó repositories/devmonisys, public_html/monisys.app y credentials/monisys bajo una misma raíz de prueba.

| Prueba | Resultado observado |
|---|---|
| Variable ausente | Aviso de uso de la ruta convencional. Con el archivo válido, check y deploy finalizaron con código 0. |
| Ausencia, ilegibilidad, formato y ubicación | Código 1 y diagnósticos separados para archivo inexistente, directorio colocado donde se esperaba un archivo, JSON malformado, ruta relativa y ruta dentro de la raíz web. |
| Conexión, esquema y TOTP | Puerto sin servicio, esquema con 001–005 sin 006 y clave vacía devolvieron código 1. Se identificó alerta_reglas. El destino permaneció vacío en los fallos previos a la copia. |
| Prioridad explícita | Un override inexistente bloqueó check aunque había JSON convencional válido. Un override válido pasó. |
| Instalación | Con 001–006 y datos ficticios, provision instaló el archivo. El segundo intento falló de forma controlada. Se verificó igualdad de bytes de config.json al final del ensayo. |
| Publicación | Primera apertura ready a las 02:21:28 UTC del 18 de diciembre de 2026. El destino excluyó JSON y la carpeta internal/db. Login ficticio por HTTP respondió 200 y success. |
| Workers y mantenimiento | ping/alertas.php, ping/setStatus.php --servicios e internal/recovery-worker.php finalizaron con código 0. El sondeo TCP a loopback produjo una lectura. hold dejó la portada en 503 con Retry-After 10. Se mantuvo una lectura durante la pausa. |
| Fallo y reintento | Se simuló una sonda inaccesible en una publicación posterior. Código 1 y recovery. El reintento contra la URL correcta llegó a ready a las 02:21:34 UTC. Tras reanudar había dos lecturas, un único directorio de estado y el JSON original. |

La simulación empleó el servidor HTTP de PHP y rutas completas de Windows para las sesiones. Los nombres abreviados de la carpeta temporal ocasionaron un 503 de sesión en un ensayo previo. El ciclo completo pasó con la ruta canónica. Se retiraron la instancia y los archivos temporales. Las comprobaciones de permisos Unix, del usuario de cPanel, del dominio y de los servicios externos corresponden al propietario. La prueba del worker de correo usó una cola vacía.

## Inventario del ajuste

- docs/qa/CONFIGURACION_PUBLICACION_QA.md
- docs/operacion/CONFIGURACION_Y_ACCESO.md
- docs/operacion/PUBLICACION_CONTINUIDAD.md
- internal/configuration.php
- internal/db/publish.php
- internal/maintenance.php
- internal/runtime.php
