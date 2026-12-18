# Mantenimiento Premium · QA en Laragon

Base local main 548e7df. PHP 8.2.30 con servidor web de pruebas en 127.0.0.1:33790, MySQL 8.0.30 aislado en 33789 con monisys_qa y migraciones 001–006, Edge headless y datos ficticios. Se ensayó el comando PHP de la receta desde una copia desechable con inventario Git independiente. El ensayo local cubre PHP, archivos y HTTP. El alojamiento, la lectura del YAML por cPanel y las directivas de Apache quedan para la verificación del propietario.

| Ensayo | Evidencia |
|---|---|
| Copia y preflight | 184 archivos publicados en QA. Sin piloto, SQL, configuración JSON, scripts de QA o documentación. Se observaron copias privadas de los archivos reemplazados. |
| Activación | hold terminó en database. Portada, registro, recuperación, verificación, Servicios, Alertas, Reportes, sonda, API de Servicios y POST de Login dieron 503 con Retry-After 10 y X-Monisys-Maintenance 1. Logos, fuente, CSS y JS disponibles con 200. |
| Operación en curso | Un bloqueo compartido web de seis segundos mantuvo drain. El worker de Servicios pudo adquirir su turno en una publicación compatible. El proceso pasó a ready tras liberarse el bloqueo. |
| Estimación | Bloqueo temporal de usuarios en MySQL QA para prolongar verify durante dos publicaciones. En la segunda, tres etapas terminadas y aproximadamente diez segundos con base en la ejecución previa. Con duración cero se observó la animación indeterminada. |
| Fallo y recuperación | Se sustituyó temporalmente el puerto de la BD del panel por uno sin escucha en la configuración ficticia. El despliegue terminó con error, la sonda conservó recovery y el botón mostró recuperación pendiente. Restaurar el puerto y repetir deploy produjo ready. |
| Sesión y escrituras | Login ficticio correcto. La vista de Servicios pasó a mantenimiento al recibir 503 en una escritura. El log HTTP registró un único POST de Servicios. Edge volvió automáticamente a /frontend/servicios.php y pudo leer las tres API con 200 sin otro login. Se renderizaron Servicios, Alertas con dos incidentes y Reportes. |
| Continuidad | Una conexión TCP rechazada en loopback registró offline. Dos evaluaciones conservaron una sola apertura. En hold se omitieron mediciones y eventos. Se verificó el intervalo real registrado y se simuló aparte una pausa histórica de 150 s. La evaluación mantuvo abierto offline sin generar stale durante esa pausa. |
| Reanudación | Un segundo proceso de Servicios durante el bloqueo de su tarea omitió el sondeo. Tras reanudar se comprobaron dos lecturas y una apertura por SQL directo. Una lectura de la herramienta de pruebas devolvió texto vacío, por lo que se corroboraron los conteos directamente. Un hueco no planificado de 300 s abrió stale. Una tercera lectura real cerró solo stale y conservó offline. |
| Código | Sintaxis PHP de 15 archivos, node --check del cliente y git diff --check correctos. |

Los procesos y la copia de prueba se retiraron. Las capturas y registros privados quedan fuera del repositorio en el directorio local Monisys-Maintenance-QA-548e7df dentro de LocalAppData. Capturas en shots con los nombres desktop-check.png, mobile-check.png, ventana.png, recuperacion.png, mobile.png y reapertura.png. El cambio de idioma y tema se verificó en Edge a 1440 × 900 y 390 × 844 emulado.

## Archivos de la entrega

- .cpanel.yml
- availability.php
- asset/css/maintenance.css
- asset/js/availability.js
- frontend/css.php
- frontend/pagina_sin_permisos.php
- internal/access-start.php
- internal/alerts.php
- internal/db/publish.php
- internal/maintenance-view.php
- internal/maintenance.php
- internal/recovery-worker.php
- internal/runtime.php
- internal/service_worker.php
- internal/services.php
- ping/alertas.php
- ping/index.php
- ping/setStatus.php
- AGENTS.md
- docs/planificacion/PLAN_MAESTRO_v0.3_MANTENIMIENTO.md
- docs/operacion/PUBLICACION_CONTINUIDAD.md
- docs/qa/MANTENIMIENTO_QA.md
