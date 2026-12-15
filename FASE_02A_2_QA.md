# MoniSys · Fase 02A.2 · Recuperación de contraseña

La fase parte del commit local `9850c5d`. El acceso Premium ofrece una solicitud de recuperación y un formulario separado para definir la nueva contraseña. El usuario recibe la misma respuesta para una cuenta existente, inexistente o limitada. La ruta web solo encola la solicitud. La búsqueda de la cuenta y la entrega se hacen en el trabajador CLI.

## Operación

1. Aplicar [la migración 002](internal/db/002_password_recovery.sql) y [la migración 003](internal/db/003_session_revision.sql) una vez a la base correspondiente. La inicialización de QA desde cero aplica 001, 002, 003 y los datos ficticios. Tras aplicar 003, las sesiones creadas antes del cambio requieren iniciar sesión otra vez.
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
