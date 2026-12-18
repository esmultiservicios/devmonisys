# MoniSys · Configuración segura y acceso web

13 de diciembre de 2026 · Continuación de [la línea base](../qa/FASE_00_LINEA_BASE.md)

## Configuración externa

- Copiar [la plantilla sin secretos](../../internal/config.example.json) a una ubicación protegida fuera del repositorio y de todos los DocumentRoot. Por ejemplo, `C:/laragon/etc/monisys/qa.json` queda fuera de `C:/laragon/www`. Limitar mediante permisos del sistema quién puede leer ese archivo.
- Publicación, web, sonda y workers comparten [el resolvedor privado](../../internal/configuration.php). Con el entorno limpio de WEB01 usan `/home/esmultiservicios/credentials/monisys/config.json`. En este Laragon usan `C:/laragon/credentials/monisys/config.json`, calculado desde la carpeta que contiene www. Confirmar directorio y propietario en WEB01 antes del [aprovisionamiento inicial](PUBLICACION_CONTINUIDAD.md).
- Una ruta absoluta explícita en `MONISYS_CONFIG_FILE` tiene prioridad. Se conserva para entornos aislados, por ejemplo `FcgidInitialEnv MONISYS_CONFIG_FILE "C:/laragon/etc/monisys/qa.json"`. Si la ruta explícita falla, se detiene la lectura. Alinear cualquier excepción en web, CLI y cron. En WEB01 la instalación convencional funciona con la variable ausente en todos ellos.
- Completar `panel.database` y `monitor.database` con sus cuentas asignadas. El inicio de sesión y las demás rutas que solo necesitan datos leen únicamente su sección de BD. Cada operación que necesita correo exige la configuración de transporte de su propio proceso.
- La aplicación devuelve HTTP 503 con un mensaje genérico ante configuración ausente o inválida. Los procesos CLI terminan con código 1. El registro de errores identifica el componente sin publicar la ruta del archivo, los valores ni el mensaje del proveedor.

### Métodos de correo

Cada proceso elige explícitamente `panel.mail.method` o `monitor.mail.method`. La plantilla deja la selección vacía.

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

## Pendiente del DDL

Con la estructura sanitizada y MariaDB QA independiente se podrán comprobar el inicio de sesión con cuentas ficticias, roles y pertenencia a empresas, altas, ediciones, bajas, estados e historial. La comprobación de sesión de esta fase deja pendiente validar los permisos por rol y el aislamiento entre empresas con datos. La integración y las pruebas de transporte de correo quedan pendientes por separado.

Durante las pruebas no se conectó a WEB01, bases reales ni servicios de correo. No se ejecutaron sondeos ni envíos. Los secretos se retiraron del código activo. Las revisiones anteriores de Git quedan fuera del cambio.
