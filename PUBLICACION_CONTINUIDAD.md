# Mantenimiento Premium · Publicación y continuidad

## Antes de publicar

1. En cPanel → Domains verificar que el Document Root de monisys.app sea **/home/esmultiservicios/public_html/monisys.app**. Esta ruta sigue pendiente de confirmación. Si difiere, corregir el argumento de .cpanel.yml y los comandos de esta guía antes del commit. Confirmar en Git Version Control que MONISYS - Staging usa /home/esmultiservicios/repositories/devmonisys, main y el origen correcto. Registrar Last Deployed SHA y fecha.
2. PHP web y CLI 8.2 o superior deben compartir usuario y sistema de archivos local con flock. La ubicación convencional del JSON funciona incluso cuando cPanel y los cron arrancan con el entorno limpio. Revisar que cualquier MONISYS_CONFIG_FILE anterior concuerde con la ruta de todos los procesos. La carpeta privada debe admitir escritura del propietario y estar fuera de cualquier Document Root. Comprobar mysqli, curl, tokenizer, shell_exec para git ls-files, Git en PATH, HTTPS de retorno al propio dominio, certificados, espacio privado para respaldos y actualización de OPcache al reemplazar archivos. Excluir de caché el PHP y los 503.
3. Revisar que .htaccess permita las reglas de acceso del proyecto. La receta conserva las directivas adicionales del servidor si ya contienen el bloque completo del proyecto. Ante una divergencia combinar las reglas en el servidor antes de reintentar. Excluir enlaces simbólicos del árbol de archivos administrados. Confirmar que los directorios internal, ping y phpmailer están protegidos por Apache.
4. Mantener un respaldo restaurable de la versión pública completa, configuración externa y base antes del primer despliegue. Confirmar prerrequisitos 001 o esquema equivalente, 002–004 de acceso, 005 de Servicios y 006 de Alertas. Verificar las claves foráneas y el índice unico de incidentes. Confirmar cero reglas activas en el esquema habitual. Esta entrega no agrega SQL. El script comprueba columnas con SELECT LIMIT 0. Para cambios de esquema, seguir la ventana especial siguiente.
5. **Primera instalación sobre una versión sin este mecanismo**. Programar un corte controlado desde el alojamiento, drenar tráfico y cron que escriban y dejar pasar las comprobaciones HTTP del servidor. La versión anterior carece de los bloqueos y de la pantalla. Mantener esa protección si falla el primer copiado. En las publicaciones siguientes el control ya instalado gestiona la ventana.

## Aprovisionamiento inicial del propietario en WEB01

Después de **Update from Remote** del ajuste y antes del primer **Deploy HEAD Commit**, verificar en File Manager que la carpeta ya creada corresponde a `/home/esmultiservicios/credentials/monisys`. Restringir la carpeta a 0700 y los JSON a 0600 bajo el usuario de la cuenta. Confirmar que PHP web, PHP CLI y cron pueden leer esa ubicación, incluido cualquier límite open_basedir. Evitar enlaces simbólicos. El JSON de producción y la BD de WEB01 quedan pendientes de confirmación.

Si existe `config.json`, conservar su contenido y sus claves y pasar directamente a **check**. Si falta, preparar una sola vez **config.pending.json** en esa carpeta privada con la estructura de [la plantilla](internal/config.example.json). Se puede copiar la plantilla desde el clon con File Manager y completar la copia privada con su editor. Guardar JSON UTF-8 sin BOM. Mantener el clon limpio y los valores privados fuera de Git, del sitio y de los comandos.

- Confirmar en cPanel el esquema seleccionado y su usuario autorizado. Completar panel.database con host, port entero, name, username y password reales. Validar primero la base y las migraciones 001–006 indicadas arriba. El publicador consulta tablas y columnas con SELECT LIMIT 0. El propietario comprueba índices, relaciones y permisos de escritura según el rol. El aprovisionamiento carece de DDL.
- Conservar panel.totp_key de la instalación existente. Si hay cuentas TOTP y se desconoce la clave, recuperar la original del respaldo. Solo para una instalación nueva generar 32 bytes aleatorios codificados en Base64 mediante el gestor de secretos del propietario. Configurar panel.recovery.base_url con https://monisys.app y el correo que se habilite.
- Si se habilita monitor, poner en monitor.database el mismo host, puerto y esquema con la cuenta del sondeo. Completar solo destinos autorizados y transportes habilitados. Si aún está inactivo, dejar vacíos los campos de monitor de la plantilla. Los controles de publicación comprueban conexión del monitor configurado. El correo y los sondeos externos se verifican por separado.

En **cPanel → Terminal**, desde la cuenta del propietario, ejecutar el siguiente bloque una vez si falta config.json. Sustituir el destino únicamente si Domains confirma otra ruta y la receta ya se corrigió.

```sh
cd /home/esmultiservicios/repositories/devmonisys
php internal/db/publish.php provision /home/esmultiservicios/public_html/monisys.app https://monisys.app
```

El comando valida la copia pendiente y crea config.json de forma exclusiva con permisos privados. Una segunda ejecución protege el archivo instalado. Tras el éxito retira la copia pendiente. Si se interrumpe la escritura, revisar ambos archivos en privado antes de reintentar. Para comprobar una instalación existente o recién aprovisionada, ejecutar desde el mismo clon esta consulta de solo lectura.

```sh
php internal/db/publish.php check /home/esmultiservicios/public_html/monisys.app https://monisys.app
```

Esperar **Esquema verificado** y salida 0. El aviso de variable ausente identifica el uso de la ruta convencional. Si aparece un error de conexión, revisar el servidor, la base y permisos con el administrador. Si se indica una tabla, revisar su estructura y permiso SELECT. Los fallos previos a drain conservan el estado de mantenimiento anterior y los archivos públicos. Cuando la instalación esté verificada, las publicaciones normales se ejecutan desde **Deploy HEAD Commit** sin editar archivos ni definir variables en una terminal.

## Secuencia del propietario

1. Revisar el diff de la entrega y comprobar el diff preparado. Para la corrección de 4673c38 utilizar el [inventario de configuración privada](CONFIGURACION_PUBLICACION_QA.md). Hacer Commit y Push a origin/main. Registrar el SHA completo.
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

El directorio privado .maintenance- seguido del hash del nombre del archivo de configuración contiene state.json, bloqueos y respaldos. El reemplazo de estado es atómico. La respuesta pública solo expone etapa, tiempo restante y mensaje. La estimación usa la duración de la misma etapa en el último despliegue satisfactorio menos el tiempo transcurrido. Sin muestra positiva o al vencerla aparece movimiento indeterminado. El contador de etapas corresponde a pasos terminados. La sonda comprueba la ventana de publicación, no la salud general de la base. El 503 genérico del runtime conserva su significado propio.

La interfaz consulta la sonda cada 30 segundos en las vistas normales y cada 10 en mantenimiento. Un 503 identificado del panel sustituye la vista por el mantenimiento mediante GET. La navegación conserva la URL interna actual. El regreso vuelve a pasar por los permisos y la vigencia normal de sesión. Tras una interrupción comprobar el resultado de una escritura antes de repetirla manualmente. Las ediciones locales sin guardar pueden perderse al salir de la vista.

Los workers compatibles continúan durante cambios de interfaz. Al actualizar internal, ping o phpmailer, o al solicitar hold, se drenan y pausan las tareas. Los cron concurrentes del mismo tipo se omiten. Las ventanas y pausas se registran en segundos Unix. Reanudar con el próximo cron, sin repetir turnos omitidos. El evaluador concede el primer plazo de lectura tras la pausa, conserva incidentes y evalúa las lecturas reales. El sondeo de la propia monisys.app omite mediciones durante su ventana. Una negativa TCP constituye una lectura fallida. ENETDOWN y ENETUNREACH identificables en TCP, TLS o cURL omiten la medición y dejan un diagnóstico local. Un timeout por sí solo no identifica el origen de la pérdida. La ausencia prolongada fuera de una pausa sigue su regla de lectura vencida. La pérdida de conectividad del navegador solo afecta el indicador local.

Si falla una fase activa, conservar recovery y revisar el log de despliegue. Si el proceso fue terminado abruptamente, puede quedar visible la última etapa registrada. Corregir la causa y volver a ejecutar Deploy HEAD Commit del SHA aprobado. Para revertir código, preparar una revisión recuperable que conserve la protección y repetir el flujo. Si la revisión previa carece del control, usar el corte externo y el respaldo completo. Comprobar posibles archivos agregados por la entrega fallida. Para daño de datos, mantener suspendidas las escrituras, preservar una copia del fallo, restaurar desde el respaldo privado verificado y conciliar operaciones posteriores antes de reabrir. Evitar borrar el estado para forzar la apertura.
