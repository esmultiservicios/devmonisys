# Piloto HTTPS de ZYNKO durante 24 horas

## Cierre de la ventana

La consulta de solo lectura a MySQL local recuperó 283 lecturas en 283 de los 288 intervalos previstos (98,3 %). Cinco intervalos quedaron sin medición. Hubo 119 lecturas operativas, 145 degradadas con el umbral de 1000 ms y 19 clasificadas como caídas por el sondeo. Las 283 duraciones, incluidas las fallidas, dieron una mediana de 1039,22 ms y un máximo de 29669,32 ms.

**Decisión del piloto.** Mantener desactivadas las reglas habituales. El umbral de 1000 ms deja en Degradado 145 de 264 comprobaciones correctas. El agregado no distingue indisponibilidad del destino de fallos del sondeo, y los cinco intervalos vacíos solo acreditan ausencia de lectura. Para una futura prueba autorizada, separar latencia de respuestas correctas, fallos de conexión y lecturas ausentes. Revisar los motivos y las rachas antes de elegir umbrales o activar reglas. La base habitual local registró cero reglas activas al cierre de esta revisión.

La tarea de Windows **MoniSys - ZYNKO HTTPS - Piloto 24h** ejecuta el trabajador local de MoniSys cada cinco minutos, desde el 16 de diciembre de 2026 a las 19:10:30 hasta el 17 de diciembre a las 19:10:30, hora de Honduras. Usa la sesión de Windows de la cuenta que registró la tarea. Laragon y MySQL deben permanecer disponibles durante la ventana.

Se autorizó únicamente el servicio 1 de ES MULTISERVICIOS en `https://zynkocloud.app/`, IPv4 `13.140.230.254`, puerto 443, código esperado 200 y umbral de 1000 ms. La conexión y la autorización se leen del archivo privado existente. El lanzador comprueba el destino y la ventana antes de llamar al trabajador. Usa un bloqueo de MySQL y omite intervalos que ya tienen lectura. El Programador ignora ejecuciones simultáneas y limita cada proceso a un minuto.

## Evidencia de las dos primeras ejecuciones

| Disparo de Windows | Código de salida | Lectura | Hora guardada | Resultado | Estado |
| --- | ---: | ---: | --- | --- | --- |
| 16 dic. 19:10:31 | 0 | 12 | 19:10:33 | HTTP 200 · 1026,70 ms | Degradado |
| 16 dic. 19:15:31 | 0 | 13 | 19:15:33 | HTTP 200 · 1021,53 ms | Degradado |

El Programador registró cero ejecuciones omitidas al revisar la segunda. Se comprobó una lectura distinta por intervalo y coincidencia en los datos del servidor para Servicios y Resumen de operatividad, incluidos estado, motivo, duración y hora.

## Detener antes del cierre

Ejecuta en PowerShell con la misma cuenta que registró la tarea.

```powershell
$task = 'MoniSys - ZYNKO HTTPS - Piloto 24h'
Disable-ScheduledTask -TaskName $task
Stop-ScheduledTask -TaskName $task
```

## Consultar los resultados

Ejecuta desde `C:/laragon/www/devmonisys`. El comando solo lee las mediciones del servicio dentro de la ventana. Los estados se calculan al momento de cada lectura con el umbral del piloto. La mediana y el máximo usan las duraciones registradas, incluidas las de comprobaciones fallidas si las hubiera.

```powershell
$php = 'C:/laragon/bin/php/php-8.5.13-nts-Win32-vs17-x64/php.exe'
$config = 'C:/Users/CLINICARE/AppData/Local/MoniSys-Laragon/panel.json'
& $php '.\ping\zynko_pilot.php' resumen $config 1797469830 1797556230
```
