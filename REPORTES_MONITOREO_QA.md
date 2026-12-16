# MoniSys · Controles y reportes de monitoreo

16 de diciembre de 2026 · Edge sin interfaz, escritorio de 1440 × 900 y vista móvil emulada de 390 × 844. Apache de QA en 127.0.0.1:33454 y MariaDB independiente en 127.0.0.1:33347, base monisys_qa.

## Pruebas funcionales

| Flujo | Evidencia observada |
| --- | --- |
| Dispositivos | Foco inicial en Nombre. Alta en dos columnas y edición móvil en una. Al guardar y volver a consultar, hosts.activo pasó de 1 a 0 y volvió a 1. El equipo pausado conservó el indicador Crítico de la última lectura. |
| Usuarios | usuarios.estado pasó de 1 a 0 y volvió a 1. El formulario reabierto mostró la cuenta inactiva antes de reactivarla. |
| Filtros y menú | Atención seleccionó el único equipo crítico. Pausados seleccionó el dispositivo deshabilitado. Se abrió Acciones y se editó desde la tarjeta en ambos tamaños. |
| Reportes | Los administradores de Norte y Sur consultaron el mismo grupo global Servidores QA. Cada vista previa mostró 12 eventos propios y ninguno de la otra empresa. Advertencia devolvió el estado vacío sin acciones de exportación. |
| Permisos | El rol user recibió 403 en frontend/reportes.php y backend/panel.php?module=reportes. La exportación vuelve a consultar esta última ruta y comprueba que el resultado siga vigente. Se reutiliza el permiso de Eventos. |
| Sitio habitual | HTTP 200 en http://devmonisys.test/ y 302 al abrir Reportes sin sesión. Solo se modificaron datos sintéticos en QA. |

## Contraste con MariaDB

Se contaron los registros de logs unidos a hosts por empresa y dispositivo para el grupo 701, agrupando por empresa y mes. Cada empresa tenía un dispositivo de prueba con nombre distinto y esta distribución en 2026.

| Medida | Jul | Ago | Sep | Oct | Nov | Dic | Total |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| Eventos | 2 | 3 | 4 | 5 | 6 | 7 | 27 |
| Críticos | 1 | 2 | 2 | 3 | 3 | 4 | 15 |

Del 1 de septiembre al 31 de diciembre, al seleccionar Crítico, los indicadores mostraron 12 registrados y 12 críticos. Se descargaron dos XLSX y dos PDF en Edge. La lectura independiente con openpyxl y pypdf confirmó 12 filas de la empresa correspondiente en cada archivo. El resumen de Excel y las barras del PDF mostraron 2, 3, 3 y 4. Capturas y archivos de prueba se conservaron fuera del repositorio.

## Criterios y alcance

El esquema carece de una columna de severidad. Se interpretan los mensajes existentes de actualización de estado. Una lectura down cuenta como Crítico, up como Informativo y un error de actualización como Advertencia. Los demás mensajes quedan Sin clasificar. Se cuentan eventos individuales, incluso lecturas consecutivas del mismo estado. El grupo se obtiene de la asignación actual del dispositivo.

El gráfico del inicio indica eventos por fecha. Reportes usa meses calendario, incluye meses intermedios con cero y presenta barras horizontales en móvil. El PDF organiza hasta seis meses por bloque. Los recursos de exportación se sirven localmente. No se cambió el esquema ni se ejecutaron sondeos.
