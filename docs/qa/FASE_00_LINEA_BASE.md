# MoniSys · Fase 00 en Laragon

13 de diciembre de 2026 · Revisión del checkout `f8a38b9`

La portada, sus recursos, la pantalla de autorización y la redirección de cierre de sesión funcionan por HTTP sin base de datos. Para validar el acceso real y las vistas con datos se requiere el DDL de MariaDB y una instancia QA independiente. El plan maestro y los siete bocetos se revisaron como referencia de alcance para las fases posteriores, incluido el NOC móvil, el segundo factor, las alertas y las integraciones con ZYNKO y NIVO.

## Entorno y dependencias

| Componente | Evidencia local |
| --- | --- |
| Apache | Apache 2.4.54 Win64. `httpd -t` devolvió `Syntax OK` con la configuración instalada. El DocumentRoot general es `C:/laragon/www`. El virtual host `devmonisys.test` declara `C:/laragon/www/devmonisys` para los puertos 80 y 443, con `AllowOverride All`. |
| PHP CLI | `php -v` dio 8.1.10 ZTS x64. `php --ini` localizó el INI en la carpeta de esa versión. `php -m` confirmó `mysqli`, `mysqlnd`, `pdo_mysql`, `session`, `openssl`, `mbstring`, `curl`, `gd` y `fileinfo`. |
| PHP web | La configuración de Laragon incluye `fcgid.conf` con el ejecutable de PHP 8.5.13 NTS. Una sonda temporal mediante el mismo Apache, módulo FastCGI y ejecutable devolvió PHP **8.5.13**, SAPI `cgi-fcgi` y `mysqlnd 8.5.13`. La sonda confirmó las mismas nueve extensiones enumeradas arriba. El virtual host habitual se revisó por configuración. Las peticiones se hicieron al Apache temporal en loopback. |
| Base de datos | Laragon tiene binarios de **MySQL 8.0.30**. No se encontró un servidor MariaDB instalado en Laragon o disponible en PATH, ni DDL, dump o migraciones dentro del proyecto. No se usó MySQL como sustituto de MariaDB y no se abrió ninguna conexión de base de datos. |
| Activos del proyecto | Los archivos locales identifican Bootstrap **4.6.0**, jQuery **3.6.0**, DataTables **1.10.12**, Buttons **1.6.5**, Bootstrap Select **1.13.14**, Font Awesome Free **6.4.2**, Popper y SweetAlert con llamadas `swal()`. PHPMailer tiene copias para panel y sondeo con **6.8.0** y archivos heredados **5.1**. No hay manifiestos Composer ni npm en el checkout. |

## Pruebas ejecutadas

Para probar sin cargar la configuración de datos heredada, se levantó un Apache temporal en `127.0.0.1`, con acceso permitido solo a las rutas de la tabla que podían ejecutarse sin BD y a sus recursos. Se conservó el DocumentRoot del proyecto y se apagó el servidor al terminar. Las peticiones fueron GET y no enviaron formularios.

| Ruta o comprobación | Resultado observado |
| --- | --- |
| `/` y [index.php](../../index.php) | **200**. El HTML procesado contiene `loginForm`, `registroForm` y `recuperarContrasenaForm`, sin código PHP crudo. |
| Bootstrap, estilos de acceso, jQuery, Popper, Font Awesome, `scriptlogin.js` e imágenes | **200**, con tipos CSS, JavaScript e imagen según el recurso. Se comprobó la entrega de archivos. |
| [frontend/pagina_sin_permisos.php](../../frontend/pagina_sin_permisos.php) | **200** con “Autorización Requerida”. Esta prueba cubre el contenido de la pantalla. La autorización de cuentas y rutas autenticadas queda pendiente. |
| [backend/cerrar_sesion.php](../../backend/cerrar_sesion.php) | **302** hacia `/index.php` desde una sesión anónima. Queda pendiente comprobar la invalidación de una sesión autenticada. |
| `backend/login.php`, `frontend/inicio.php`, `ping/index.php` y `backend/sendEmail.php` | **403 del Apache temporal**. La lista de acceso impidió que se ejecutara su PHP. |
| Sintaxis | `php -n -l` pasó en **70/70** archivos PHP, tanto con 8.1.10 como con 8.5.13. El lint comprueba sintaxis. |

Chrome en modo sin interfaz no abrió el canal de diagnóstico. El comportamiento interactivo de los formularios queda sin verificar en navegador. En el código, [scriptlogin.js](../../asset/js/scriptlogin.js) enlaza los envíos de acceso y registro y abre el formulario de recuperación. No se encontró en ese flujo un envío de recuperación implementado.

## Bloqueos

- **Cuenta y sesión.** [backend/login.php](../../backend/login.php) requiere datos de `usuarios` y `rols`. Queda pendiente validar credenciales ficticias, asignación de empresa y rol, acceso a vistas autenticadas y cierre de una sesión real. La recuperación de extremo a extremo y el segundo factor siguen pendientes como flujos de producto.
- **Perfil, empresas, usuarios e inventario.** Los listados, altas, cambios, bajas y permisos dependen de datos en `clientes`, `usuarios`, `rols`, `hosts`, `tipos` y `clientes_correo`. Las rutas de registro pueden invocar el envío de correo. La prueba funcional requiere datos ficticios y mantener el transporte de correo inactivo.
- **Inicio e historial.** [backend/obtener_estados.php](../../backend/obtener_estados.php) y [backend/llenar_historial.php](../../backend/llenar_historial.php) requieren el esquema y datos para comprobar estados, filtros e historial. Las referencias de tablas en PHP no bastan para verificar tipos, relaciones, índices ni restricciones.
- **Sondeo y notificaciones.** Solo se revisaron sus puntos de entrada. No se ejecutaron `ping/index.php`, `ping/setStatus.php` ni el envío de correo. No se proporcionó una definición de cron para confirmar programación o frecuencia. No hubo conexión a WEB01.

## Orden recomendado para la Fase 01A

1. **Aislar la configuración y las rutas.** Externalizar la configuración de [backend/Database.php](../../backend/Database.php), [ping/Database.php](../../ping/Database.php) y [backend/sendEmail.php](../../backend/sendEmail.php). Hacer explícito el entorno QA en el arranque y limitar los puntos de entrada públicos para que el sondeo y el transporte de correo queden fuera del acceso web.
2. **Conseguir el DDL sanitizado y montar MariaDB QA.** Obtener estructura sin filas, versión del motor, modo SQL y zona horaria. Crear una instancia local con puerto y directorio de datos propios y cargar empresas, roles, usuarios y hosts ficticios. Fijar la versión objetivo de PHP para la consola de QA y el servidor web, dado que hoy son distintas.
3. **Cerrar primero cuenta y permisos.** Centralizar sesión, autorización por empresa y consultas parametrizadas en login, perfil y manejo de logos, empresas, usuarios y hosts. Validar después estados e historial con los mismos datos ficticios, incluidos los casos de acceso entre empresas.

El único cambio en el proyecto es este informe. No se generó ZIP ni commit.
