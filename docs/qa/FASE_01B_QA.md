# MoniSys · Validación con dos empresas en MariaDB QA

## Fase 01B.1 · Esquema reconstruido

La fuente es el código actual del panel y la lectura de `ping/Database.php` y sus llamadas. [001_monisys.sql](../../internal/db/001_monisys.sql) es la primera versión para una base vacía. [qa_fixtures.sql](../../internal/db/qa_fixtures.sql) carga exclusivamente datos ficticios de dos empresas, ocho cuentas de los cuatro roles existentes, equipos, eventos y destinatarios de prueba.

| Área | Deducido del código | Decisión del esquema nuevo |
| --- | --- | --- |
| Cuenta y rol | `usuarios` usa correo, hash, empresa, rol, estado y vigencia. `rols` devuelve el nombre y el registro público fija `admin` en ID 2. | PK por ID, correo global único porque el acceso consulta por correo, claves foráneas a empresa y rol; nombres de rol únicos. Los demás IDs iniciales de rol son asignaciones de esta versión. |
| Empresas | `clientes` guarda empresa, RTN, teléfono, logo, estado, creación y el usuario que registra. Las altas consultan por RTN y pueden crear la empresa antes de la cuenta. | RTN textual con unicidad y un índice implícito. `usuarios_id` de la empresa queda como referencia informativa para evitar una FK circular y preservar el alta que usa una identidad de sistema heredada. |
| Inventario y estado | `hosts` enlaza empresa y tipo; guarda dirección, puerto opcional, nombre, ubicación, estado, activo y fecha de alta. Los estados del panel filtran por empresa y activo. El sondeo escribe el estado en `hosts`. | FK a empresa y tipo, índice por empresa/activo y unicidad por empresa/dirección/puerto. Se conserva `''` como puerto vacío. Los dos indicadores del host se restringen a 0 o 1. |
| Grupos | `tipos` se consulta por ID o nombre y las rutas existentes lo tratan como catálogo compartido. | Catálogo global con nombre único y sin FK a empresa. Cambiarlo a grupos por empresa requeriría una regla de producto confirmada. |
| Historial | `logs` guarda identificador, empresa, equipo, fecha y mensaje. El borrado web comprueba si el equipo tiene historial. | Índice por empresa/fecha y FK compuesta empresa/equipo. La base rechaza eventos cruzados y el borrado de equipos con historial. No hay cascadas. |
| Destinatarios | `clientes_correo` usa empresa, dirección y fecha y lo consultan el panel y el sondeo. | FK a empresa y correo único dentro de la empresa. |

Para las PK se usó `AUTO_INCREMENT` compatible con los IDs explícitos aún escritos por el panel. Las inserciones heredadas con `MAX+1` siguen sujetas a carreras; la PK evita duplicados, pero no reintenta la operación. Quedaron fuera de esta matriz los métodos del sondeo sin llamadas encontradas que consultan `hosts.hosts` y `clientes.nombre`, y una rama de edición de empresa que intenta escribir el nombre de un logo en `clientes.has_expiration`. Las columnas canónicas observadas son `hosts.host`, `clientes.empresa` y `usuarios.has_expiration`. La política de expiración, la semántica de cuentas inactivas y la normalización de puertos y direcciones requieren confirmación antes de cambiar el comportamiento.

### Levantar QA desde cero

Usar los binarios portables de MariaDB 11.4 para Windows. Ejecutar con PowerShell 7 desde el proyecto. Elegir un directorio de instancia fuera de `C:/laragon/www` y un puerto libre distinto de 3306. La inicialización crea el directorio de datos, la base `monisys_qa`, credenciales locales aleatorias y los dos archivos de configuración externos. El puerto escucha solo en `127.0.0.1`. El proceso se ejecuta sin registrarse como servicio y sin opciones globales de MySQL. [MariaDB para Windows](https://mariadb.com/docs/server/server-management/install-and-upgrade-mariadb/installing-mariadb/binary-packages/installing-mariadb-windows-zip-packages)

```powershell
$binarios = 'C:/ruta/externa/mariadb-11.4.14-winx64'
$instancia = 'C:/ruta/externa/monisys-qa'
./internal/db/Start-MonisysQa.ps1 -MariaDbHome $binarios -InstanceRoot $instancia
./internal/db/Test-MonisysQa.ps1 -MariaDbHome $binarios -InstanceRoot $instancia
& "$binarios/bin/mariadb-admin.exe" "--defaults-file=$instancia/qa-client.ini" shutdown
```

Usar la misma raíz y el mismo puerto para reiniciar los datos inicializados. Para repetir desde cero, indicar un directorio de instancia nuevo. La prueba web usa el PHP 8.5.13 y Apache de Laragon con su propia configuración temporal y deja un registro Apache fuera del repositorio. La configuración de aplicación solo contiene la conexión del panel QA.

### Evidencia con SQL real · 14 de diciembre de 2026

Se inicializó `monisys_qa` en MariaDB 11.4.14 Win64 en `127.0.0.1:33317`, con directorio de datos independiente y sin servicio de Windows. Se ejecutó [la matriz web](../../internal/db/Test-MonisysQa.ps1) a través de Apache 2.4.54 y PHP 8.5.13. Pasaron **173 solicitudes web** con ocho cuentas ficticias.

| Flujo | Resultado observado |
| --- | --- |
| Inicio y cierre de sesión | Ocho contraseñas incorrectas rechazadas, ocho inicios correctos, cierre con 302 y rechazo 401 al volver a usar cada cookie anterior. |
| Rol y empresa | Los perfiles `superadmin`, `admin` y `reseller` accedieron a sus vistas y datos. `user` conservó inicio y estados, recibió 403 en tres vistas y nueve rutas privadas por empresa. |
| Inventario permitido | Los tres roles con permiso, en ambas empresas, consultaron sus propios equipos. Se comprobó con SQL la persistencia de seis altas, seis modificaciones y seis bajas. Al finalizar, las filas coincidían con las iniciales. |
| Inventario denegado | Dieciocho solicitudes de detalle, modificación y baja sobre equipos ajenos devolvieron 404. Las consultas SQL antes y después de cada solicitud confirmaron que inventario, historial y grupos permanecieron iguales. La baja de un equipo propio con historial tampoco eliminó datos. |
| Estados, historial y grupos | Estados e historial excluyeron los registros de la otra empresa. Ambas empresas vieron el mismo grupo. Los metadatos de MariaDB confirmaron que `tipos` carece de columna de empresa, según la decisión del esquema 001. |
| Restricciones negativas en MariaDB | Se verificaron los errores 1452 por historial ligado a un equipo ajeno, 1451 por baja de un equipo con historial, 4025 por indicador fuera de 0/1 y 1062 por dirección/puerto duplicados en una empresa. Las pruebas confirmaron que las filas quedaron intactas. |

La matriz no confirmó fallas nuevas que requirieran cambios en el panel o el sondeo. Permanecen pendientes los flujos ajenos a la matriz, las reglas heredadas señaladas arriba y el comportamiento con datos históricos reales. Se apagaron el Apache temporal y MariaDB al terminar. Los archivos de la instancia y el directorio de datos se conservaron fuera del repositorio. No se iniciaron sondeos ni envíos de correo.

## Antecedentes de las ejecuciones anteriores

## 14 de diciembre de 2026 · Verificación con SQL real bloqueada

El DDL anunciado no estaba disponible en este turno. La búsqueda local no encontró el archivo en el proyecto ni en las ubicaciones de adjuntos revisadas. Tampoco se encontró un ejecutable de MariaDB en PATH. Se conservaron los controles existentes. No se importó un esquema supuesto ni se usó MySQL de Laragon para sustituir a MariaDB.

| Comprobación solicitada | Estado de esta ejecución |
| --- | --- |
| Inicio y cierre de sesión con cuentas ficticias | Pendiente. Falta el DDL para crear las cuentas y sus roles según el esquema existente. |
| Permisos e inventario a través de las rutas web | Pendiente contra MariaDB. Los 63 casos de la ejecución anterior usaron persistencia simulada. |
| Integridad tras solicitudes denegadas | Sin evidencia SQL. Cuando se pueda ejecutar la matriz, comparar antes y después las filas de inventario e historial de ambas empresas mediante una conexión local de lectura. Verificar también que los casos permitidos produzcan el cambio preciso esperado. |
| Restricciones y alcance de grupos | Sin confirmar. Revisar llaves, restricciones de unicidad y propiedad de `tipos` en el DDL y en los metadatos importados. El uso de un catálogo compartido en el código no basta para establecer su alcance en el esquema o la regla de producto. |

No hubo fallas nuevas confirmadas en QA ni cambios de código. No se abrió ninguna conexión a una base, no se ejecutaron sondeos ni se enviaron correos.

## Seguimiento · Controles de acceso corregidos

El DDL queda fuera de esta ejecución. Los resultados de inspección inicial se conservan más abajo como antecedente. La corrección no cambia el esquema.

| Flujo | Corrección y alcance |
| --- | --- |
| Permisos de módulos | [El control compartido](../../internal/inventory_access.php#L5) comprueba sesión, empresa válida y rol antes de abrir la conexión. Conserva los permisos del menú existente. `superadmin`, `admin` y `reseller` acceden a hosts, historial, grupos e inicio. `user` conserva inicio y estados. Un rol sin permiso recibe 403 en el servidor. |
| Inventario | El [detalle](../../backend/editar_hosts.php#L6), la [modificación](../../backend/registrar_hosts.php#L40) y la [baja](../../backend/delete_hosts.php#L11) comparten un alcance con ID de host y empresa de la sesión. Un equipo inexistente o fuera de ese alcance devuelve 404. Las escrituras conservan los dos filtros. El alta toma la empresa de la sesión y la comprobación de dirección y puerto se limita a esa empresa. |
| Historial y estados | El [historial](../../backend/llenar_historial.php#L18) filtra eventos por empresa y busca el equipo asociado dentro del mismo alcance. Si no encuentra un equipo propio, omite su ID y metadatos. [Estados](../../backend/obtener_estados.php#L3) conserva el acceso de los cuatro roles del menú y usa la empresa validada. |
| Catálogo de grupos | Las rutas de la vista, listado, alta, baja y selector aplican el rol en servidor. El código existente trata `tipos` como catálogo compartido. Su posible pertenencia por empresa queda pendiente de confirmar con el DDL y la regla del producto. |

### Comprobado localmente

- **63 casos** ejecutados con PHP 8.5.13, sesiones locales y registros ficticios de dos empresas en una clase de persistencia simulada. Se ejecutó el código de las rutas PHP en CLI y se comprobó el estado de respuesta y los filtros que cada ruta entregó a persistencia.
- Para los tres roles con permisos de inventario y en ambas empresas se verificaron detalle y modificación propios, además del 404 en detalle, modificación y baja de la otra empresa. En las solicitudes rechazadas únicamente se intentó una lectura acotada y no se llamó a escritura. Una baja propia sin historial llegó al borrado simulado y una con historial quedó bloqueada.
- Se verificaron listados por empresa, la omisión de metadatos ante una referencia cruzada en historial y la entrega de la empresa de sesión al flujo de estados. `user` recibió 403 sin llegar a persistencia en nueve rutas de inventario, historial y grupos, y conservó acceso al flujo de estados. Se verificaron también el rechazo anónimo y el rechazo de una sesión sin empresa válida.
- **16 archivos PHP** pasaron `php -n -l` con PHP 8.5.13. `git diff --check` pasó. Estos resultados cubren la lógica PHP y las condiciones de acceso. La ejecución de SQL y el comportamiento de sus restricciones quedan pendientes.

**Pendiente en MariaDB QA.** Importar el DDL revisado en una instancia independiente, sembrar cuentas y equipos ficticios, comprobar el login/logout real y repetir la matriz sobre persistencia MariaDB. Confirmar índices y restricciones de dirección/puerto, la relación empresa–host–historial y el tratamiento del historial al eliminar un equipo. Validar también el alta con las restricciones reales. Los controles aplicados usan la empresa de sesión incluso para los roles administrativos. Cualquier excepción entre empresas requiere una regla confirmada.

## Antecedente · Revisión inicial antes de los cambios

## Aprobado

Ningún flujo de esta fase se aprobó. La evidencia disponible es de inspección de código. No se ejecutaron pruebas HTTP ni consultas.

## Falló en revisión de código

| Flujo | Ruta y control que falta |
| --- | --- |
| Acceso por rol | [Hosts](../../frontend/hosts.php) e [historial](../../frontend/historial.php) llaman a un [control de sesión](../../internal/session.php#L22) que valida la identidad sin comprobar el rol. La [comprobación del menú](../../asset/js/script.js#L30) corre en el navegador. Falta aplicar el permiso de cada operación en el servidor. |
| Inventario, consulta de detalle | [backend/editar_hosts.php](../../backend/editar_hosts.php) consulta el equipo por su ID sin comprobar que pertenezca a la empresa autorizada por la sesión. |
| Inventario, modificación | [backend/registrar_hosts.php](../../backend/registrar_hosts.php#L50) lee el equipo y lo actualiza condicionando por su ID. Falta exigir el alcance de la empresa en la lectura y en ambas ramas de actualización. |
| Inventario, eliminación | [backend/delete_hosts.php](../../backend/delete_hosts.php#L15) condiciona la baja por ID del equipo. La comprobación de historial no acredita que el usuario tenga permiso sobre el equipo. Falta validar rol y propiedad antes de comprobar el historial y ejecutar la baja. |

## Bloqueado por el DDL

El DDL de MoniSys no apareció entre los adjuntos accesibles del chat ni en la búsqueda local del proyecto y Descargas. Laragon dispone de MySQL 8.0.30. No se encontró una instalación de MariaDB disponible en las ubicaciones revisadas. No se importó ningún archivo ni se creó una instancia con un esquema supuesto.

| Flujo pendiente | Evidencia y comprobación pendiente |
| --- | --- |
| Dos empresas, cuentas y perfiles | Importar primero la estructura revisada en MariaDB independiente y crear datos ficticios con cuentas de los roles existentes. |
| Inicio y cierre de sesión | [Login](../../backend/login.php#L29) comprueba el hash y [logout](../../backend/cerrar_sesion.php#L15) destruye la sesión. Pendiente probar acceso válido e inválido con cuentas ficticias y rechazo tras cerrar sesión. |
| Acceso por rol | Medir para cada rol un permiso concedido y un permiso denegado por el servidor. La brecha estática descrita impide aprobar el control. |
| Listado de inventario | [backend/llenar_hosts.php](../../backend/llenar_hosts.php#L19) filtra el listado por la empresa de la sesión. Pendiente comprobar que incluya el equipo propio y excluya el ajeno. El detalle y las mutaciones requieren resultados separados. |
| Estados | [backend/obtener_estados.php](../../backend/obtener_estados.php#L11) toma la empresa de la sesión y [la consulta](../../backend/Database.php#L25) filtra por ella. Pendiente comprobar que devuelva estados propios y excluya los ajenos. |
| Historial | [backend/llenar_historial.php](../../backend/llenar_historial.php#L19) filtra los eventos por empresa. La [consulta del equipo asociado](../../backend/llenar_historial.php#L29) usa solo su ID. Revisar si el DDL garantiza que evento y equipo pertenecen a la misma empresa y comprobar la exclusión de datos ajenos en QA. |

No se modificaron el esquema, el código ni las instalaciones de base de datos. No se accedió a WEB01, no se ejecutaron sondeos y no se enviaron correos.
