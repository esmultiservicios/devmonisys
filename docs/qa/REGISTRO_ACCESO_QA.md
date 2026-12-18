# Registro y avisos de acceso

## Vhost habitual

- http://devmonisys.test/registro.php devolvió HTTP 200. Apache 2.4.54 sirvió el proyecto devmonisys con PHP 8.2.30.
- El POST de login con un correo ficticio inexistente devolvió HTTP 503 y el JSON «El servicio no está disponible temporalmente». El log de PHP de Laragon, `C:/laragon/tmp/php_errors.log`, registró «MoniSys: servicio no disponible (configuración)» a las 20:26:26 del 15 de diciembre de 2026, hora de Tegucigalpa.
- El MySQL local de puerto 3306 contiene `esmultiservicios_monisys`. No se pudo confirmar una conexión activa del vhost a esa base porque el cargador falla al leer su configuración. El POST vacío de registro, después del cambio, devuelve 422 sin escribir.
- El registro anterior instanciaba el servicio de correo antes de validar y guardar. También podía devolver éxito tras guardar la empresa aunque fallara la cuenta, y el correo de bienvenida incluía la contraseña ingresada. El nuevo contrato devuelve JSON, guarda ambos registros en una transacción y permite entrar al confirmarla. Ya no envía ese correo de bienvenida.
- El DDL local tiene claves primarias manuales y carece de índices únicos por RTN y correo. También carece de las tablas y columnas de recuperación y 2FA. Se exportó únicamente estructura para reproducir estas diferencias en QA.

## Prueba aislada

Clon local con los mismos nombres de esquema y tablas, Apache y PHP 8.2.30. La base es independiente de MySQL de Laragon y solo contiene datos ficticios. Se aplicó la adaptación de estructura heredada y las migraciones 002, 003 y 004. La configuración se cargó con el mismo mecanismo externo y credenciales independientes.

1. Abre [Registro QA](http://127.0.0.1:33444/registro.php) y completa empresa, RTN, contacto, teléfono, correo y contraseña ficticios.
2. Pulsa **Crear empresa y acceso**. Una respuesta 201 confirma que tanto la empresa como su administrador quedaron guardados. La cuenta queda activa al registrarla.
3. Abre [Inicio de sesión QA](http://127.0.0.1:33444/index.php) e ingresa el correo y la contraseña. Comprueba el nombre de la empresa en la barra superior.
4. El mismo formulario con el mismo RTN y correo devuelve 409. Edge y una consulta SQL confirmaron un único registro de empresa y un único administrador vinculado.

## Interfaz

- Se consultó el componente de ZYNKO en modo lectura. MoniSys tiene un componente local con seis estados, barra y pausa por puntero o foco. El estado de carga toma su resultado de la respuesta real. Los errores de validación conservan el aviso en la vista.
- Edge headless comprobó los controles por ratón y teclado y los atributos de autocompletado de los cinco campos. La sugerencia del gestor de contraseñas de un perfil real de Edge queda por comprobar. Las capturas están fuera del repositorio en la carpeta de visualizaciones `access-edge`.
- El diálogo para abandonar el desafío usa SweetAlert2 local con su licencia. Los flujos modificados no invocan los diálogos nativos.

## Vhost habitual habilitado

El 15 de diciembre de 2026 se identificó MySQL 8.0.30 de Laragon en 127.0.0.1:3306, con directorio C:/laragon/data/mysql-8 y esquema esmultiservicios_monisys. La revisión previa encontró una empresa y una cuenta, sin duplicados por RTN o correo, IDs negativos de usuario ni cuentas sin empresa.

Se completó el volcado antes de migrar. Está en el directorio privado de Windows MoniSys-Laragon, con nombre esmultiservicios_monisys-before-access-20261215-204408.sql y SHA-256 64E2C6E28EA9F52F20350E2996BE462B0D44C5CA29697F8A208F093854F1B55B. Tras aplicar la adaptación heredada y migraciones 002–004, coincidieron los conteos y las sumas de comprobación de las columnas preexistentes en las dos tablas. El vhost usa una configuración privada fuera de la raíz web y una cuenta MySQL limitada al esquema. La clave TOTP queda en esa configuración. El correo del vhost queda pendiente de configurar.

[Registro habitual](http://devmonisys.test/registro.php) · [Inicio de sesión habitual](http://devmonisys.test/index.php)

- Edge confirmó el alta, el rechazo del reintento y el inicio de sesión en la empresa correcta. SQL confirmó una empresa y una cuenta administradora de la prueba. Se retiró únicamente la pareja ficticia creada para esa comprobación.
- Para una empresa nueva, completa Registro e inicia sesión con el correo y la contraseña elegidos. Si ya existe, un administrador autorizado debe crear la cuenta desde Usuarios en la empresa correspondiente.
- El componente compartido deja las acciones principales inmediatamente después del último campo y coloca los ojos a continuación en la secuencia de teclado, con su posición visual original. La comprobación en Edge usa Tab, Shift+Tab, Enter y Espacio, verifica foco visible y comprueba los atributos de autocompletado. Queda pendiente observar las sugerencias del gestor de contraseñas con un perfil real de Edge.
- Las capturas nuevas están en la carpeta de visualizaciones access-edge, fuera del repositorio.
En el clon de puerto 33444 se repitió únicamente la matriz de teclado y presentación en escritorio y móvil, con el mismo resultado. El alta y el inicio de sesión allí conservan la evidencia anterior.
