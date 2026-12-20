# MoniSys · Configuración privada del publicador

## Configuración institucional 2027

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
