# Mantenimiento Premium · Publicación y continuidad

## Antes de publicar

1. En cPanel → Domains verificar que el Document Root de monisys.app sea **/home/esmultiservicios/public_html/monisys.app**. Esta ruta sigue pendiente de confirmación. Si difiere, corregir el argumento de .cpanel.yml y los comandos de esta guía antes del commit. Confirmar en Git Version Control que MONISYS - Staging usa /home/esmultiservicios/repositories/devmonisys, main y el origen correcto. Registrar Last Deployed SHA y fecha.
2. PHP web y CLI 8.2 o superior deben compartir usuario y sistema de archivos local con flock. La ubicación convencional de .env funciona también con el entorno limpio de cPanel y cron. Revisar los overrides anteriores. Comprobar mysqli, curl, tokenizer, shell_exec para git ls-files, Git en PATH, HTTPS de retorno al propio dominio, certificados, espacio privado para respaldos y actualización de OPcache al reemplazar archivos. Excluir de caché el PHP y los 503.
3. Revisar que .htaccess permita las reglas de acceso del proyecto. La receta conserva las directivas adicionales del servidor si ya contienen el bloque completo del proyecto. Ante una divergencia combinar las reglas en el servidor antes de reintentar. Excluir enlaces simbólicos del árbol de archivos administrados. Confirmar que los directorios internal, ping y phpmailer están protegidos por Apache.
4. Mantener un respaldo restaurable de la versión pública completa, configuración externa y base antes del primer despliegue. Confirmar prerrequisitos 001 o esquema equivalente, 002–004 de acceso, 005 de Servicios y 006 de Alertas. Verificar las claves foráneas y el índice unico de incidentes. Confirmar cero reglas activas en el esquema habitual. Esta entrega no agrega SQL. El script comprueba columnas con SELECT LIMIT 0. Para cambios de esquema, seguir la ventana especial siguiente.
5. **Primera instalación sobre una versión sin este mecanismo**. Programar un corte controlado desde el alojamiento, drenar tráfico y cron que escriban y dejar pasar las comprobaciones HTTP del servidor. La versión anterior carece de los bloqueos y de la pantalla. Mantener esa protección si falla el primer copiado. En las publicaciones siguientes el control ya instalado gestiona la ventana.

## Aprovisionamiento inicial del propietario en WEB01

La tarea reportada terminó con código 1 antes de copiar archivos. La variable MONISYS_CONFIG_FILE estaba ausente y faltaba el archivo convencional de esa revisión, `/home/esmultiservicios/credentials/monisys/config.json`. El registro del ejecutor indica fin de tarea y cola vacía aunque la interfaz continuara mostrando queued.

Después de **Update from Remote** y antes de **Deploy HEAD Commit**, confirmar en Domains el DocumentRoot y en File Manager el propietario de la carpeta privada y el sitio. Confirmar que PHP web, PHP CLI y cron puedan leerla, incluido cualquier límite open_basedir. Usar un directorio 0700 y archivos 0600 fuera del DocumentRoot bajo la cuenta cPanel. Desde esa cuenta, verificar el binario que usará la tarea. La receta conserva `php` en PATH. Si Terminal y la tarea tienen entornos distintos, verificar el binario de la tarea con el administrador de WEB01.

```sh
cd /home/esmultiservicios/repositories/devmonisys
command -v php
php -v
php -m
install -d -m 0700 /home/esmultiservicios/credentials/monisys
```

Si ya existe `.env`, pasar a **check**. Si falta, copiar la plantilla ficticia a `.env.pending` y completar esa copia privada en File Manager. Confirmar el esquema y la cuenta autorizada, respaldar la base y verificar las migraciones 001–006 o su esquema equivalente. El publicador consulta columnas con SELECT LIMIT 0. El propietario verifica también restricciones, índices y permisos de escritura. [Contrato de variables](CONFIGURACION_Y_ACCESO.md)

```sh
umask 077
cp -n internal/monisys.env.example /home/esmultiservicios/credentials/monisys/.env.pending
chmod 0600 /home/esmultiservicios/credentials/monisys/.env.pending
```

Si hay un JSON en uso, respaldarlo y transcribir la configuración al formato nuevo conservando base, destinos, cuentas y **la misma clave TOTP**. Si se desconoce la clave de una instalación con TOTP activo, recuperarla del respaldo. Solo en una instalación nueva generar una clave de 32 bytes en Base64 con el gestor de secretos. Confirmar la lectura del archivo con todas las cuentas de servicio habilitadas.

Con `.env` y `config.json` en la misma carpeta se comparte el directorio de mantenimiento anterior. La versión anterior sigue usando su configuración durante drain. Mantener el JSON hasta verificar el cambio. Si hay un override explícito anterior, alinearlo en web, CLI y cron después de la validación. Si el JSON usaba un nombre o carpeta distintos, coordinar el cambio con los escritores detenidos y respaldar y trasladar el directorio de estado fuera de una ventana activa. Ver [Continuidad](../planificacion/CONTINUIDAD.md).

Ejecutar **provision** solo cuando falta `.env`, tras completar `.env.pending`. El comando valida la base y crea el archivo de forma exclusiva con permisos privados. Un segundo intento protege la configuración instalada. Tras el éxito retira la copia pendiente. Si se interrumpe la escritura, revisar ambos archivos en privado. Ejecutar **check** en toda instalación nueva o modificada.

```sh
php internal/db/publish.php provision /home/esmultiservicios/public_html/monisys.app https://monisys.app
php internal/db/publish.php check /home/esmultiservicios/public_html/monisys.app https://monisys.app
```

Si una terminal tiene un override anterior, usar la ruta institucional explícitamente para el aprovisionamiento inicial y check. La asignación rige solo para ese comando.

```sh
MONISYS_CONFIG_FILE=/home/esmultiservicios/credentials/monisys/.env php internal/db/publish.php provision /home/esmultiservicios/public_html/monisys.app https://monisys.app
MONISYS_CONFIG_FILE=/home/esmultiservicios/credentials/monisys/.env php internal/db/publish.php check /home/esmultiservicios/public_html/monisys.app https://monisys.app
```

Esperar **Esquema verificado** y salida 0. El aviso de variable ausente identifica el uso de la ruta convencional. Un aviso de JSON transitorio indica que el cambio a .env aún no se ha completado. Si falla conexión, revisar servidor, base y permisos. Si se indica una tabla, revisar su estructura y permiso SELECT. Los fallos previos a drain conservan el estado y los archivos públicos. Con la ruta institucional operativa, publicar desde **Deploy HEAD Commit**.

## Secuencia del propietario

1. Revisar el diff de la entrega y comprobar el diff preparado. Para la corrección de 4673c38 utilizar el [inventario de configuración privada](../qa/CONFIGURACION_PUBLICACION_QA.md). Hacer Commit y Push a origin/main. Registrar el SHA completo.
2. En el clon gestionado limpio ejecutar **Update from Remote**. Verificar que HEAD sea idéntico al SHA del push. Comprobar el destino y la receta en la raíz. Si procede una migración, seguir el apartado siguiente antes de continuar.
3. Ejecutar **Deploy HEAD Commit**. La receta ejecuta PHP desde el clon. Verificar en la salida drain → backup → copy → verify → ready. En las siguientes publicaciones el proceso comprueba que la sonda del dominio observe drain antes de sobrescribir archivos. Espera las solicitudes en curso, respalda los archivos que cambiarán en backup-UTC-identificador junto al estado privado y sustituye cada archivo por renombrado. La copia se limita al inventario Git filtrado. No limpia archivos ajenos u obsoletos. El respaldo incremental contiene únicamente versiones anteriores de archivos reemplazados.
4. La comprobación compara SHA-256, consulta la estructura de la base y valida por HTTP la sonda, portada, panel y JavaScript de disponibilidad durante el 503. Solo entonces se publica ready. Comprobar Last Deployed SHA y abrir /availability.php (200, stage ready). Probar Login, Servicios, Alertas, Reportes y cierre de sesión con la cuenta autorizada. Verificar cron en su próximo turno y confirmar que las reglas siguen desactivadas. Revisar los errores del alojamiento.

## Ventana para mantenimiento de BD

Solo para una versión que ya tenga instalada la protección. Desde la terminal del propietario con el mismo entorno privado, ejecutar después de Update from Remote y antes de modificar la BD.

```sh
cd /home/esmultiservicios/repositories/devmonisys
php internal/db/publish.php hold /home/esmultiservicios/public_html/monisys.app https://monisys.app
```

Esperar la confirmación database y el 503 de la sonda. Obtener el volcado consistente de estructura y datos del esquema exacto, guardar SHA-256 y comprobar restauración aislada. Aplicar solo las migraciones aprobadas pendientes por el mecanismo versionado y comprobarlas. Si el proceso queda incompleto, mantener la ventana. Una vez validado el esquema, **Deploy HEAD Commit** continúa y verifica el sitio. Evitar tareas de publicación simultáneas. La receta jamás importa SQL ni crea un volcado de BD.

## Continuidad y recuperación

Consultar [continuidad y recuperación](../planificacion/CONTINUIDAD.md) para gestionar pausas, incidentes y reintentos.
