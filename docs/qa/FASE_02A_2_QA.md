# MoniSys · Fase 02A.2 · Recuperación de contraseña

## Revisión visual del registro y la recuperación

El desbordamiento venía del contenido compartido limitado a 420 px, siete campos en columna y el espaciado vertical del login. El HTML ya tenía un solo panel de marca, pero su rótulo repetía la identidad del logo. Registro y recuperación usan ahora el panel compartido en proporción 60/40 en escritorio, un encabezado compacto y una sola composición de marca. Los campos se agrupan como en la propuesta y pasan a una columna en móvil. La altura se adapta al contenido y conserva el scroll vertical.

| Comprobación | Resultado |
| --- | --- |
| Registro a 1366 × 650 | El formulario y su botón entraron en la altura visible. El borde inferior del botón quedó a 616 px en claro y a 619 px en oscuro. La página midió 650 px en ambos. |
| Registro y recuperación a 390 px | Un formulario activo, campos en una columna, encabezado arriba y sin desbordamiento horizontal, en claro y oscuro. En escritorio el foco quedó en el primer campo. Se verificó el regreso al login y el cambio de visibilidad en ambos campos de contraseña. |
| Alta en MariaDB QA | Se registró una empresa con el mismo nombre que otra y distinto RTN. La cuenta activa con rol administrador quedó vinculada al RTN recién creado. El envío repetido conservó una sola empresa y una sola cuenta. El login y el perfil confirmaron el vínculo en la aplicación. |
| Recuperación en QA | El buzón SMTP local recibió el enlace de la cuenta nueva. La contraseña anterior dejó de funcionar y la nueva permitió entrar. Se retiraron la empresa y la cuenta del ensayo. |

Las capturas de los dos temas y tamaños están fuera del proyecto, en el directorio de artefactos `access-refine`.

### Regresión de cierre del 15 de diciembre de 2026

Se ejecutaron las tres regresiones en Laragon con PHP 8.5.13, Chrome headless, un buzón SMTP de loopback y una instancia MariaDB 11.4.14 creada para esta prueba en `127.0.0.1:33327`. Se usaron únicamente cuentas ficticias de esa instancia. Los datos del laboratorio de revisión quedaron intactos.

| Regresión | Resultado |
| --- | --- |
| Entrega automática | Una solicitud desde Chrome generó exactamente un correo en el buzón local. El programador ejecutó el trabajador sin invocación manual. Tras ciclos adicionales, la cola seguía vacía y el conteo permaneció en uno. |
| Revocación selectiva | Dos sesiones independientes de la cuenta de prueba devolvieron HTTP 200 antes del restablecimiento y HTTP 401 después. La sesión de la otra cuenta siguió respondiendo HTTP 200. La contraseña nueva permitió iniciar otra sesión. |
| Límite por IP | Once solicitudes con correos distintos desde `127.0.0.1` recibieron la misma respuesta. La undécima usó una cuenta existente y no generó correo. Se verificaron once intentos en el contador de IP y ninguna entrada para el correo de la última solicitud. |

Las tres pruebas pasaron sin cambios de código durante la regresión. Se detuvieron los servicios temporales al terminar.

### Crear un acceso de revisión

1. Abrir [Registro QA](http://127.0.0.1:33424/registro.php). Usar solo una empresa ficticia, un RTN numérico de prueba que no exista y un correo ficticio bajo `example.test`. Completar contacto, teléfono y una contraseña de al menos ocho caracteres.
2. Pulsar **Crear empresa y acceso** una vez y esperar la confirmación. El alta deja activa la cuenta de administrador con una vigencia de prueba de siete días. El correo de bienvenida no requiere confirmación ni activación.
3. Entrar por [Login QA](http://127.0.0.1:33424/index.php) con ese correo y contraseña. Comprobar el nombre de la empresa en la barra superior.
4. Para revisar [Recuperación QA](http://127.0.0.1:33424/recuperar.php), presentar el correo de esa cuenta. Usar los comandos del programador al final de este informe con el JSON externo que imprime el lanzador y abrir el mensaje local `.eml` en el directorio que anuncia esa misma consola. El enlace vence en 30 minutos.

Si el sitio temporal está detenido, ejecutar `pwsh -File "C:/Users/CLINICARE/.codex/visualizations/2026/12/14/01a27286-9a8f-7ae2-8f53-c460b2411f4c/access-refine/iniciar-qa.ps1"` y mantener esa consola abierta. La consola indica la ruta de configuración y el buzón propios de cada ejecución. El sitio solo escucha en loopback.

La fase parte del commit local `9850c5d`. El acceso Premium ofrece una solicitud de recuperación y un formulario separado para definir la nueva contraseña. El usuario recibe la misma respuesta para una cuenta existente, inexistente o limitada. La ruta web solo encola la solicitud. La búsqueda de la cuenta y la entrega se hacen en el trabajador CLI.

## Operación

1. Aplicar [la migración 002](../../internal/db/002_password_recovery.sql) y [la migración 003](../../internal/db/003_session_revision.sql) una vez a la base correspondiente. La inicialización de QA desde cero aplica 001, 002, 003 y los datos ficticios. Tras aplicar 003, las sesiones creadas antes del cambio requieren iniciar sesión otra vez.
2. Configurar `panel.recovery.base_url` con la URL HTTPS canónica en el JSON externo de MoniSys. El trabajador usa el método SMTP de Microsoft 365 ya disponible y valida TLS. Microsoft Graph sigue pendiente. El método `qa_smtp` solo admite el MariaDB sintético `monisys_qa` y un buzón SMTP en loopback. El enlace nunca se forma a partir del encabezado Host de la solicitud.
3. Ejecutar `php internal/recovery-worker.php` por CLI con el mismo `MONISYS_CONFIG_FILE`. Cada ejecución procesa hasta 25 solicitudes. Para uso continuo, programar su ejecución periódica con la cuenta de servicio autorizada. El trabajo de esta fase no instala ni activa ese servicio.

Hay hasta 3 solicitudes por correo y 10 por IP por ventana fija de 15 minutos. El token aleatorio de 256 bits llega como fragmento de URL y el navegador lo retira de la barra de direcciones al cargarlo. MariaDB guarda únicamente su SHA-256. El enlace vence en 30 minutos. La misma transacción actualiza la contraseña, invalida los enlaces de la cuenta e incrementa su revisión de sesión. El control compartido compara esa revisión en cada ruta protegida. Si falla la entrega, se invalida ese enlace y se registra un mensaje genérico. El usuario puede volver a solicitarlo dentro de los límites.

## Evidencia QA

Apache temporal, PHP 8.5.13, Chrome headless, MariaDB 11.4.14 y buzón SMTP exclusivo de loopback. Se aplicó la migración incremental a `monisys_qa`.

| Caso | Resultado |
| --- | --- |
| Cuenta existente e inexistente | Mismo mensaje en la interfaz. La cola solo generó correo para la cuenta existente al procesarse. |
| Enlace vencido | Se adelantó el vencimiento solo en la fila sintética. El formulario lo rechazó y SQL confirmó el hash de contraseña intacto. |
| Enlace válido y reutilización | Permitió cambiar la contraseña. Repetir el enlace devolvió el error de enlace usado, vencido o inválido. |
| Autenticación posterior | La contraseña anterior de la cuenta objetivo falló y la nueva funcionó. El hash de la segunda empresa se mantuvo idéntico. Su contraseña anterior siguió funcionando y la nueva de la primera empresa fue rechazada. |
| Límite por correo | La cuarta solicitud al mismo correo conservó la respuesta neutra y no agregó trabajo adicional. El código también impone un límite por IP. |
| Custodia | Se comprobó un hash de token de 32 bytes en MariaDB. Las capturas se hicieron con el fragmento retirado. Se restauró el hash original de la cuenta ficticia y se limpiaron las filas temporales de recuperación de esa instancia. |

Las capturas del recorrido inicial se guardaron fuera del repositorio en el directorio de artefactos `recovery-02a2`. El buzón de prueba se mantuvo en loopback.

## Cierre visual y operativo en Laragon QA

El login, registro, solicitud y nueva contraseña comparten el mismo panel Premium. El registro y la solicitud tienen su propia ruta y reemplazan el contenido del panel. Al navegar o regresar, se muestra el encabezado y se enfoca el primer campo desde el inicio de la página.

| Caso nuevo | Resultado |
| --- | --- |
| Navegación y temas | Chrome headless verificó a 1440 × 900 y 390 × 844, en claro y oscuro, una sola vista visible, regreso al login, tema persistido, encabezado visible, foco inicial y posición de desplazamiento cero. |
| Registro ficticio | El primer envío creó una empresa y su cuenta vinculada. Tras repetirlo, MariaDB conservó una única empresa con ese RTN y una única cuenta enlazada. Se retiraron las filas del ensayo. |
| Entrega programada | El programador inició el trabajador CLI cada dos segundos. Una solicitud generó un solo correo de recuperación en el buzón SMTP local. Se observó la cola vacía y la misma cantidad de mensajes tras ciclos adicionales. |
| Revocación selectiva | Dos sesiones de la cuenta Norte respondían 200 antes del cambio y 401 después. Una sesión de la cuenta Sur respondió 200 antes y después. La contraseña nueva permitió abrir otra sesión en Norte. |
| Límite por IP | Se enviaron once solicitudes desde loopback. Las respuestas fueron idénticas. La última usó una cuenta existente y quedó bloqueada antes del límite por correo, sin generar un correo adicional. |

Las capturas nuevas se guardaron en el directorio privado de artefactos `recovery-close`. Se restauraron la contraseña y la revisión sintéticas y se detuvieron el programador, Apache temporal, SMTP y MariaDB al finalizar.

### Activar y detener el programador QA

Con MariaDB y el buzón local disponibles, usar el mismo JSON externo que carga Apache QA. La sección `panel.database` debe apuntar a `monisys_qa` en loopback y puerto dedicado. La sección `panel.mail` debe seleccionar `qa_smtp` y establecer `qa_smtp.host` en `127.0.0.1` y `qa_smtp.port` en el puerto del buzón. `panel.recovery.base_url` debe coincidir con el origen HTTP QA de loopback.

```powershell
./internal/db/RecoveryWorkerQa.ps1 -Action Start -Config 'C:/ruta/externa/recovery-config.json'
./internal/db/RecoveryWorkerQa.ps1 -Action Stop -Config 'C:/ruta/externa/recovery-config.json'
```

El programador inicia en segundo plano, impide dos lectores para el mismo archivo y se detiene al terminar el ciclo en curso. El archivo de estado y el log quedan junto al JSON externo. No instala un servicio de Windows.
