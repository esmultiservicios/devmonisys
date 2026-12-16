# Servicios y resumen de operatividad

16 de diciembre de 2026 · Laragon local · Cambios para revisión

## Acceso y datos

- [Servicios](http://devmonisys.test/frontend/servicios.php) abre el listado. Plantillas y Agregar servicio llevan a la selección, seguida del formulario por tipo.
- [Reportes](http://devmonisys.test/frontend/reportes.php) conserva Eventos por período y ofrece Resumen de operatividad en Tipo de reporte.
- El menú y las rutas usan los mismos roles de Dispositivos. El servidor obtiene la empresa de la sesión y valida el dispositivo y el servicio en esa empresa. Cada servicio se puede consultar, editar, pausar, reactivar o retirar. Una baja conserva las lecturas. Para retirar el dispositivo primero deben retirarse los servicios asociados.
- La migración incremental `internal/db/005_services.sql` agrega servicios y servicio_lecturas. Se aplicó en MariaDB QA y en esmultiservicios_monisys de MySQL local. Antes se hizo una copia privada en MoniSys-Laragon, archivo `before-services-20261216-065707.sql`. Coincidieron las sumas de comprobación de clientes, usuarios, hosts y logs antes y después. No se cargaron ejemplos en la base compartida.
- Se verificaron la portada del vhost (200), la redirección de Servicios sin sesión (302) y una consulta sin registros con la configuración del panel. La prueba autenticada se hizo en el Apache aislado de QA.

## Comprobaciones y estados

El modo CLI `php ping/setStatus.php --servicios` ejecuta un ciclo independiente del recorrido heredado y del correo. No se programó en la instancia habitual. Requiere la conexión privada de monitor y la lista `monitor.targets` fuera de la raíz web. Sin autorizaciones no se realizan comprobaciones. Cada autorización debe coincidir con la empresa (company), el dispositivo (device), el nombre o dirección registrados (host), el protocolo (type), su IPv4 fija (ip), el puerto (port, salvo ICMP) y la ruta exacta (path, solo HTTP y HTTPS). La autoridad de certificación privada opcional se indica en ca. El panel no administra esta lista. El modo de servicios no sigue redirecciones HTTP. No se cambió la ejecución heredada sin argumentos.

HTTP y HTTPS validan el código esperado. TCP mide el establecimiento de la conexión. ICMP mide la duración de la comprobación, incluido el proceso local. TLS valida el certificado y cuenta días completos hasta su vencimiento. Los cambios de destino, protocolo o respuesta esperada separan las lecturas anteriores de las actuales. La consulta usa la asignación actual del equipo.

| Prioridad | Estado | Criterio |
| --- | --- | --- |
| 1 | Pausado | El dispositivo o el servicio está deshabilitado. |
| 2 | Sin datos | Falta la primera lectura aplicable. |
| 3 | Lectura vencida | La antigüedad alcanza la vigencia configurada en minutos. |
| 4 | Caído | La comprobación vigente falló. |
| 5 | Degradado | Se supera el umbral de duración o quedan tantos días de certificado como el límite de aviso o menos. |
| 6 | Operativo | Resultado correcto dentro del umbral. |

Se tomó como criterio de atención la suma de degradados, caídos y vencidos. Los valores iniciales editables son 15 minutos de vigencia, 1000 ms de umbral y 30 días para TLS. Las lecturas se guardan en UTC. El listado y el resumen comparten el corte de sesión por empresa durante cinco minutos, con hora visible de Honduras. Actualizar lecturas renueva el corte. Las exportaciones vuelven a consultar el servidor y exigen revisar el resumen si cambió.

## Evidencia de QA

Edge sin interfaz en 1440 × 900 y vista móvil emulada de 390 × 844. Apache en 127.0.0.1:33454 y MariaDB 11.4.14 en 127.0.0.1:33347, monisys_qa. Servicios temporales de prueba restringidos al bucle local. Ningún envío de correo.

| Flujo | Resultado |
| --- | --- |
| Alta y consulta | Se crearon siete servicios en el equipo de Norte y dos en el de Sur desde los formularios. Se abrió el detalle y se comprobó el filtro Atención con tres resultados. |
| Trabajador | HTTPS correcto, HTTP con respuesta demorada, TCP correcto y luego fallido al detener el servicio local, certificado TLS válido con 89 días e ICMP correcto. Un destino TCP sin autorización quedó sin lectura. |
| Edición y pausa | Se guardó la vigencia de 25 minutos y se verificó en SQL la secuencia de pausa, reactivación y nueva pausa. Se comprobó también la prioridad de la pausa del dispositivo y el límite exacto de vigencia. |
| Baja | El servicio temporal salió del listado y conservó dos lecturas. |
| Antigüedad | Se ajustaron a 43 minutos las marcas de tiempo del certificado ficticio de Norte para simular su vencimiento de lectura. |
| Aislamiento | El controlador de escritura rechazó con código 404 alta en equipo ajeno, edición, cambio de estado y baja en ambos sentidos. Una comparación de todos los servicios en la transacción confirmó ocho rechazos sin cambios. |
| Permisos | El usuario de consulta de Sur recibió HTTP 403 en la página de servicios, su API y el resumen. La cuenta ficticia de consulta de Norte estaba inactiva y se dejó intacta. |
| Eventos por período | Regresión en Norte con 27 eventos, 15 críticos y 12 filtrados. Pasaron la vista previa, las descargas XLSX y PDF, el estado vacío y el rechazo por rol. |

### Resumen y archivos

| Empresa y corte UTC−6 | Total | Operativo | Degradado | Caído | Sin datos | Vencida | Pausado | Atención |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| Norte 06:56:58 | 6 | 1 | 1 | 1 | 1 | 1 | 1 | 3 |
| Sur 06:57:04 | 2 | 1 | 1 | 0 | 0 | 0 | 0 | 1 |

Se compararon listado, fecha de corte, barras y filas de vista previa en Edge. Una consulta independiente de MariaDB recalculó los estados al corte de cada archivo. Se leyeron los libros con openpyxl y los PDF con pypdf. Coincidieron estados, totales, nombres y valores visibles de barras, incluidos los ceros. Las capturas y los archivos Operatividad-Norte y Operatividad-Sur se conservan fuera del proyecto. Al terminar los servicios temporales, las lecturas de QA pueden pasar a vencidas en cortes posteriores.
