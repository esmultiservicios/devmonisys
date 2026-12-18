# Alertas e incidentes · Cierre de QA

17 de diciembre de 2026. Evidencia de la ejecución en MariaDB QA, Apache aislado y Edge. La bandeja se encuentra en /frontend/alertas.php.

## Resultado funcional

| Flujo | Comprobación |
| --- | --- |
| Regla de latencia | Alta desde Edge y consulta SQL de 1000 ms, tres lecturas para abrir, dos para recuperar y cinco minutos de frecuencia. |
| Racha interrumpida | Dos respuestas lentas, un intervalo vacío y otra respuesta lenta dejaron cero incidentes. La tercera consecutiva posterior al hueco abrió uno. |
| Causas | Se comprobaron latencia alta, fallo de conexión y lectura vencida en servicios distintos. Una lectura faltante corta la racha. El evaluador admite hasta 30 segundos de retraso sobre la frecuencia. |
| Concurrencia | Tres procesos de evaluación simultáneos dejaron una apertura por servicio y causa. Se verificaron reintentos y dos evaluadores concurrentes durante la recuperación. |
| Reconocimiento | El estado pasó a En revisión y el segundo reconocimiento devolvió 409. Una respuesta de 1000 ms mantuvo el incidente abierto y la siguiente de 895 ms lo resolvió. La línea de tiempo mostró la recuperación. |
| Aislamiento | Norte y Sur solo vieron sus incidentes. Guardar reglas de la otra empresa devolvió 404 en ambos sentidos. Reconocer un incidente ajeno devolvió 409. El rol user recibió 403 en página y API. |
| Interfaz | Edge en 1440 × 900 y 390 × 844 emulado, claro y oscuro. Selección por teclado con Enter, foco en detalle, filtros, acceso a Ver servicio y cero excepciones JavaScript. |
| Regresión | Servicios y Resumen de operatividad devolvieron datos idénticos para el mismo corte. El servicio recuperado figuró Operativo. |

## Operación y publicación futura

La migración incremental 006_alertas.sql crea alerta_reglas e incidentes y requiere servicios de la migración 005. El índice único impide dos incidentes abiertos para la misma empresa, servicio y causa. El procesamiento usa transacciones, bloqueo de reglas y cursor de lecturas. Se ejecuta al cargar la bandeja en QA o mediante el evaluador CLI ping/alertas.php. Los avisos se presentan dentro del panel.

La migración se aplicó en QA y en la base habitual local tras respaldo privado. La activación está limitada por el servidor a monisys_qa. Una publicación futura requiere aplicar 006 donde falte y aprobar por separado el cambio de habilitación y la frecuencia de ejecución. El piloto HTTPS tiene su propia ventana y no activa reglas.

El alcance candidato incluye este informe, frontend/alertas.php, asset/js/alerts.js, internal/alerts.php, ping/alertas.php, internal/db/006_alertas.sql y los cambios específicos de Alertas en frontend/header.php, asset/css/premium.css, asset/js/operations.js, asset/js/services.js, backend/panel.php, internal/inventory_access.php, internal/panel.php e internal/db/Start-MonisysQa.ps1. Seleccionar por fragmentos en los archivos compartidos con Mi perfil. Las capturas están fuera del repositorio.
