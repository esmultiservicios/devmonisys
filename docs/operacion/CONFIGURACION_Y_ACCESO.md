# MoniSys · Configuración segura y acceso web

13 de diciembre de 2026 · Continuación de [la línea base](../qa/FASE_00_LINEA_BASE.md)

## Configuración institucional 2027

- Web, CLI, publicador y workers comparten el mismo resolvedor. En Laragon la ruta institucional es `C:/credentials/monisys/.env`. En WEB01 es `/home/esmultiservicios/credentials/monisys/.env`. La sonda solo usa la ubicación para leer el estado de mantenimiento. [Resolvedor](../../internal/configuration.php)
- Una ruta absoluta explícita en `MONISYS_CONFIG_FILE` tiene prioridad. Alinear cualquier excepción en web, CLI y cron. Un override inválido o inaccesible detiene la operación. En WEB01 la ruta institucional funciona con entorno limpio.
- Durante la transición se conserva la lectura de archivos `.json` explícitos. Si falta el `.env` institucional, también se admite el `config.json` convencional anterior en WEB01 o `C:/laragon/credentials/monisys/config.json`. Si existe un `.env` inválido o ilegible, se detiene la lectura. Retirar JSON y overrides anteriores tras verificar el cambio. [Procedimiento](PUBLICACION_CONTINUIDAD.md)
- Guardar el archivo fuera de Git y de todos los DocumentRoot. En Unix usar directorio 0700 y archivos 0600 bajo la cuenta que ejecuta PHP y cPanel. En Windows limitar la ACL a la cuenta de servicio y al propietario.
- Completar `panel.database` y `monitor.database` con sus cuentas asignadas. El inicio de sesión y las demás rutas que solo necesitan datos leen únicamente su sección de BD. Cada operación que necesita correo exige la configuración de transporte de su propio proceso.
- La aplicación devuelve HTTP 503 con un mensaje genérico ante configuración ausente o inválida. Los procesos CLI terminan con código 1. El registro de errores identifica el componente sin publicar la ruta del archivo, los valores ni el mensaje del proveedor.

### Contrato del archivo

UTF-8 sin BOM, una asignación por línea y comentarios con `#` en líneas propias. Los valores planos son literales y se recortan los espacios exteriores. Usar cadenas JSON entre comillas dobles para espacios exteriores, comillas y barras invertidas. No hay expansión de variables o comandos. Se rechazan claves desconocidas o repetidas. [Plantilla ficticia](../../internal/monisys.env.example)

| Variables | Uso |
| --- | --- |
| `PANEL_DB_HOST`, `PANEL_DB_PORT`, `PANEL_DB_NAME`, `PANEL_DB_USERNAME`, `PANEL_DB_PASSWORD` | Obligatorias para la base del panel. Puerto entero de 1 a 65535. |
| `PANEL_DB_PRIVILEGE_MODE` | Opcional. `strict` por defecto. `institutional_shared` habilita expresamente la cuenta institucional compartida para el panel en MariaDB. |
| `PANEL_TOTP_KEY` | Obligatoria en el preflight y para TOTP. Conservar la clave existente de 32 bytes en Base64. |
| `PANEL_RECOVERY_BASE_URL` | Opcional. Origen HTTPS cuando se habilita el worker de recuperación. |
| `MONITOR_DB_HOST`, `MONITOR_DB_PORT`, `MONITOR_DB_NAME`, `MONITOR_DB_USERNAME`, `MONITOR_DB_PASSWORD` | Al habilitar monitor, proporcionar la cuenta de sondeo del mismo esquema, host y puerto del panel. |
| `MONITOR_TARGETS` | Lista JSON en una línea para sondeo. Conserva `company`, `device`, `host`, `type`, `ip` y, según el destino, `port`, `path` y `ca`. ID y puertos se expresan como enteros JSON. |
| `PANEL_MAIL_METHOD`, `MONITOR_MAIL_METHOD` | Opcionales. Con `microsoft365_smtp` completar `SMTP_HOST`, `SMTP_PORT`, `SMTP_USERNAME`, `SMTP_PASSWORD`, `SMTP_ENCRYPTION`, `SMTP_FROM_ADDRESS` y `SMTP_FROM_NAME` bajo el prefijo `PANEL_` o `MONITOR_`. |
| `PANEL_MAIL_REGISTRATION_BCC` | Objeto JSON en una línea con direcciones y nombres. Usar `{}` para SMTP del panel cuando no haya copias ocultas. |
| `PANEL_QA_SMTP_HOST`, `PANEL_QA_SMTP_PORT` | Solo con `PANEL_MAIL_METHOD=qa_smtp`, base ficticia `monisys_qa` en loopback y puerto aislado. |

### Cuenta institucional compartida

En WEB01, el propietario agrega `PANEL_DB_PRIVILEGE_MODE=institutional_shared` en la copia privada que aprovisionará. Cualquier otro valor debe ser `strict`. El perfil institucional exige permisos directos de lectura y escritura en `esmultiservicios_monisys` y, si hay migraciones, los permisos DDL del plan. Acepta permisos de esquema adicionales sin cambiarlos. El preflight rechaza privilegios globales administrativos, roles y GRANT OPTION detectable en metadatos globales, de esquema, tabla y columna. El DBA revisa también delegación de rutinas y proxy sin leer hashes. El monitor conserva su política y su usuario separados.

El resolvedor fija la identidad autorizada de la base para la conexión del panel en este perfil. Las consultas del instalador y de la aplicación usan ese esquema. La cuenta sigue pudiendo operar en otros esquemas según sus concesiones en MariaDB. Ante un fallo que permita ejecutar SQL arbitrario con esa cuenta, los otros sistemas seguirían expuestos. Una cuenta dedicada con permisos mínimos ofrece aislamiento en el servidor. [Procedimiento de WEB01](PUBLICACION_CONTINUIDAD.md#finalizar-web01-desde-el-estado-actual)

### Alta en WEB01

[Orden de instalación, generación privada y comandos del propietario](PUBLICACION_CONTINUIDAD.md). Usar la plantilla como formato. En .env se conserva la parte derecha completa tras el primer signo igual. No hay comentarios al final, comillas simples de shell ni sustitución de variables. Evitar caracteres de control, espacios exteriores sin comillas, BOM, claves repetidas o variables no listadas. Los ejemplos de la plantilla son ficticios.

- `PANEL_DB_HOST` es localhost si se confirmó el socket local o 127.0.0.1 por TCP. `PANEL_DB_PORT` es el decimal real de MariaDB (habitualmente 3306, el socket local puede ignorarlo). `PANEL_DB_NAME=esmultiservicios_monisys`. Username completo de cPanel, distinto de root. Escribir la contraseña en una cadena JSON de una línea. `#`, `$`, `=` y espacios interiores son literales. Usar `\"` para comilla doble y `\\` para una barra inversa. Ejemplo de sintaxis ficticio `"demo#= $\\ruta\"fin\""` (escapar las comillas internas). Verificar el valor en privado.
- `PANEL_TOTP_KEY` usa Base64 estándar canónico de 32 bytes aleatorios, 44 caracteres incluidos el signo igual final y sin saltos. El procedimiento genera el valor dentro de la copia privada. El publicador comprueba decodificación estricta, longitud, recodificación y apertura de las inscripciones existentes. Recuperar la misma clave del respaldo si ya había cuentas. No regenerarla durante una actualización.
- Monitor opcional con los cinco campos equivalentes, cuenta distinta y mismo host, puerto y esquema. Cada elemento de `MONITOR_TARGETS` lleva company y device enteros, host idéntico al inventario, type en HTTP, HTTPS, TCP, ICMP o TLS e ip IPv4 aprobada. Port entero, path y ca de texto cuando correspondan. Sin destinos autorizados dejar ese cron deshabilitado.
- Con recuperación habilitada usar `PANEL_RECOVERY_BASE_URL=https://monisys.app`. Cada bloque SMTP usa host, puerto decimal, usuario y contraseña de texto, encryption tls o ssl, from_address válido y from_name de texto. El mapa registration_bcc asocia dirección a nombre. QA SMTP se excluye de producción. La validación de conexión de BD no autentica SMTP ni valida entregabilidad.
- En transición JSON preservar la estructura, las claves y el estado privado. El .env institucional tiene prioridad al aparecer. Si había un override, alinear las tres ejecuciones antes del corte. En la misma carpeta .env y config.json comparten bloqueos. Para otra carpeta aplicar la [continuidad](../planificacion/CONTINUIDAD.md) con escritores detenidos. Conservar copia verificable hasta aceptar la transición.

### Métodos de correo

Cada proceso elige explícitamente su método de correo. La plantilla institucional deja la selección comentada.

- **`microsoft365_smtp`** conserva el método del código anterior. Panel y sondeo usaban PHPMailer con SMTP autenticado de Microsoft 365 y STARTTLS. Cargar los parámetros de la sección `microsoft365_smtp`. La plantilla propone TLS en el puerto 587 y reserva `registration_bcc` del panel para las copias ocultas de las altas. Usar un objeto vacío si el entorno no requiere esas copias.
- **`microsoft_graph`** reserva la sección `microsoft_graph` para la integración futura. Seleccionarlo devuelve el error controlado incluso con SMTP completo. Quedan pendientes la autenticación, el envío y la validación del flujo en la fase de integración.

Una selección vacía o desconocida también falla de forma controlada. El sistema no cambia de transporte automáticamente. La configuración real del sitio y de las tareas quedó sin aprovisionar en esta fase.

## Clasificación de rutas

| Clase | Tratamiento |
| --- | --- |
| Públicas | Portada, CSS, JS, imágenes, fuentes y pantalla de autorización. `backend/login.php` y `backend/registro_cliente.php` aceptan el POST de la interfaz. El cierre de sesión conserva su redirección a la portada. |
| Vistas privadas | Inicio, empresas, correos, grupos, historial, hosts, perfil y usuarios validan sesión antes de producir HTML. Sin sesión redirigen a la portada. |
| Endpoints privados | Los listados y acciones de empresas, correos, grupos, hosts, perfiles y usuarios, junto con estado, historial, catálogos, rol e imagen de empresa, comprueban la sesión antes de abrir BD o ejecutar acciones. Sin sesión devuelven 401 JSON. |
| Archivos internos | Apache bloquea `internal/`, las bibliotecas PHPMailer, `ping/`, las clases de BD y envío, la configuración general, los parciales PHP del frontend y los archivos con rutas ocultas. Los puntos de entrada de sondeo también comprueban que se ejecuten por CLI antes de hacer trabajo. |

## Evidencia en Laragon

Apache 2.4.54 y FastCGI con PHP 8.5.13 se ejecutaron en un puerto temporal de `127.0.0.1` sobre este checkout. El Apache temporal permitió el `.htaccess` del proyecto y se apagó al terminar.

| Prueba | Resultado |
| --- | --- |
| Portada y recursos | HTTP 200 para la portada, `index.php`, nueve recursos CSS/JS/imágenes y la pantalla de autorización. |
| Acceso anónimo | 27 endpoints devolvieron HTTP 401 JSON y 8 vistas redirigieron con HTTP 302 a la portada. |
| Acceso directo a internos | HTTP 403 en 16 peticiones, incluidos el cargador, la plantilla, los archivos de correo y los puntos de sondeo. |
| Ausencia de configuración | Los POST públicos de acceso y registro devolvieron HTTP 503 JSON. Un endpoint privado devolvió el mismo 503 después de aceptar una sesión sintética. |
| Sesión sintética local | Inicio respondió HTTP 200. El cierre respondió HTTP 302 y eliminó el archivo de sesión temporal. La cookie anterior volvió a recibir HTTP 302 al solicitar Inicio. |
| Selección de correo | Se configuraron en memoria ambos perfiles SMTP con datos ficticios. Graph seleccionado y método vacío devolvieron error con SMTP válido disponible. SMTP incompleto, JSON malformado y una configuración dentro del DocumentRoot también fueron rechazados. |
| Sintaxis | `php -n -l` con PHP 8.5.13 pasó en 72 archivos PHP. |

## Contexto histórico anterior al DDL

Con la estructura sanitizada y MariaDB QA independiente se podrán comprobar el inicio de sesión con cuentas ficticias, roles y pertenencia a empresas, altas, ediciones, bajas, estados e historial. La comprobación de sesión de esta fase deja pendiente validar los permisos por rol y el aislamiento entre empresas con datos. La integración y las pruebas de transporte de correo quedan pendientes por separado.

Durante las pruebas no se conectó a WEB01, bases reales ni servicios de correo. No se ejecutaron sondeos ni envíos. Los secretos se retiraron del código activo. Las revisiones anteriores de Git quedan fuera del cambio.
