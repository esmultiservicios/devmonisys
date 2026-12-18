# MoniSys · Centro de operaciones y administración

16 de diciembre de 2026 · Revisión visual local en Laragon

## Entornos comprobados

- [Login habitual](http://devmonisys.test/index.php) respondió 200. [Inicio](http://devmonisys.test/frontend/inicio.php) redirigió al login con 302 en una solicitud anónima. La API de Inicio devolvió 401 en ese mismo estado. Edge comprobó Tab, Shift+Tab, ambos ojos, Enter, Espacio, foco visible y metadatos de autocompletado. No se probaron sugerencias del gestor de contraseñas de un perfil personal.
- El panel autenticado y todas las escrituras de esta entrega se probaron en [QA aislado](http://127.0.0.1:33454/index.php), con Apache de Laragon, MariaDB en 127.0.0.1 puerto 33347 y buzón local. La base habitual es esmultiservicios_monisys. La entrega no requiere nuevas migraciones.
- Los archivos de prueba y las capturas están fuera del repositorio en la subcarpeta panel de visualizaciones de la sesión. Edge headless usó 1440 × 875 y 390 × 844, temas claro y oscuro y datos ficticios. El recorrido de vistas terminó con cero errores JS y cero solicitudes a recursos externos.

## Resultados

| Módulo | Evidencia |
| --- | --- |
| Acceso | Registro desde Edge, alta del administrador y entrada en su empresa. Recuperación por SMTP local, contraseña nueva y segundo factor conservado. |
| Centro de operaciones | Empresa vacía, llamada a agregar el primer dispositivo y foco inicial. Al guardar apareció un dispositivo sin lectura. Después se cargaron cinco lecturas sintéticas. El panel mostró seis dispositivos, cuatro operativos, uno crítico y uno sin datos. |
| Dispositivos | Alta, edición y eliminación en Edge. Persistencia SQL para Norte y Sur. Un equipo con historial devolvió 409 al intentar la baja. |
| Grupos | Alta, edición y baja desde Edge y en ambas empresas. El mismo grupo fue visible en la segunda empresa con cero equipos propios. La baja de un grupo en uso devolvió 409. |
| Eventos | Lectura limitada a la empresa, búsqueda y detalle. El servidor rechazó la escritura con 403. |
| Usuarios | Alta, edición y baja en Edge y en ambas empresas. Se rechazaron la eliminación propia y la asignación de un rol superior por un administrador. Los cambios de usuario incrementan su revisión de sesión. |
| Destinatarios | Alta, edición y baja desde Edge, comprobadas contra SQL en ambas empresas. El esquema solo almacena el correo por empresa. |
| Mi perfil y seguridad | Activación con código calculado de forma independiente, verificación, consumo y regeneración de respaldos, rechazo de reutilización, desactivación autorizada y límite. Las capturas ocultan el QR. |
| Permisos | Norte y Sur probaron en ambos sentidos que un registro ajeno de dispositivos, usuarios o destinatarios no aparece en el listado. Edición y baja ajenas devolvieron 404 y SQL conservó el valor original. El rol user recibió 403 para las cinco rutas administrativas y acceso de lectura a Inicio. |

La sintaxis de los archivos PHP intervenidos se comprobó con PHP 8.5.13. Las rutas de las páginas existentes se conservan. Las escrituras de la interfaz usan el controlador compartido con validación de sesión, módulo, empresa y token de formulario. Las rutas anteriores de cuentas y destinatarios también requieren el token en las escrituras.

## Interpretación de la actividad

El estado inicial de hosts por sí solo no demuestra una lectura. El panel reconoce los mensajes de actualización satisfactoria que deja el proceso existente para estados up y down. Los equipos inactivos se cuentan aparte. La serie representa cantidad de eventos por fecha y se muestra a partir de dos fechas con actividad, hasta catorce fechas. El esquema habitual guarda fecha sin hora, de modo que no se calcula latencia ni porcentaje de disponibilidad. Los registros de QA se simularon directamente en su base, sin arrancar sondeos.

El catálogo de grupos es compartido. Si aún está vacío, el alta ofrece un enlace a Grupos para crear el primero. Las cuentas y los destinatarios se administran en el contexto de la empresa activa. El correo del vhost habitual sigue pendiente de configuración. Las funciones de recuperación y entrega se validaron únicamente con el buzón de QA.

