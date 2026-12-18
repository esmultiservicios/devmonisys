# MoniSys · Verificación en dos pasos por cuenta

15 de diciembre de 2026 · Base b66aa56 · QA local con aceptación en teléfono físico.

## Laboratorio

[Acceso](http://127.0.0.1:33434/index.php) · [Registro](http://127.0.0.1:33434/registro.php) · [Seguridad](http://127.0.0.1:33434/frontend/seguridad.php)

Apache de Laragon, PHP 8.5.13, Chrome headless y MariaDB QA independiente en 127.0.0.1 puerto 33337. El trabajador de recuperación entrega al buzón SMTP de loopback. Esta instancia tiene sus propios datos ficticios y su propia clave. La instancia de revisión anterior se conserva por separado.

1. Registra una empresa ficticia o usa una cuenta del juego de pruebas de esta instancia.
2. Inicia sesión y abre Mi perfil → Seguridad. El rol user entra directamente en Seguridad desde Mi perfil.
3. Pulsa Configurar aplicación. Escanea el QR o introduce la clave manual y confirma con seis dígitos.
4. Guarda los ocho respaldos antes de salir. Cierra sesión y usa el siguiente código de la aplicación. El de activación ya se consumió.
5. Para regenerar o desactivar, selecciona la operación e introduce contraseña y un segundo factor vigente. También se admite un respaldo sin usar.

## Esquema y configuración

- Aplicar una sola vez `internal/db/004_totp.sql` tras la 003 antes de actualizar el login de una instancia existente. La nueva tabla depende de usuarios y se elimina su fila al eliminar la cuenta. El inicializador QA incluye la 004 en instalaciones nuevas.
- Definir `panel.totp_key` en el JSON externo de MONISYS_CONFIG_FILE. Se requieren 32 bytes aleatorios codificados en Base64. El inicializador los genera para cada instalación nueva. Conservar la clave fuera de la raíz web y del repositorio. Reemplazarla sin recifrar haría ilegibles los secretos existentes.
- OpenSSL AES-256-GCM con nonce aleatorio y cuenta como dato autenticado. La preparación dura diez minutos y conserva el secreto cifrado en la sesión. El QR se genera en el navegador con QRCode de Kazuhiko Arase incluido en qrcode-terminal 0.12.0 y empaquetado en asset/js/qr-local.js con licencia adjunta.
- TOTP SHA-1, seis dígitos, 30 segundos y tolerancia de un intervalo a cada lado. Se guarda el mayor paso aceptado. Cada respaldo usa 80 bits aleatorios y se almacena como SHA-256. La transacción bloquea la cuenta hasta confirmar el consumo.
- Desafío de cinco minutos sin permisos. Cinco fallos por cuenta en una ventana de diez minutos. Activar, regenerar y desactivar incrementa la revisión de sesión y conserva la sesión actual. La recuperación cambia contraseña y revisión sin modificar el factor.

## Evidencia de QA

| Flujo | Resultado observado |
| --- | --- |
| Alta | Código inválido rechazado. Confirmación con TOTP calculado de forma independiente en Node. MariaDB registró un sobre cifrado de 64 caracteres y ocho hashes verificados contra el lote mostrado. Al recargar no se volvieron a mostrar. |
| Contraseña sin segundo factor | obtener_estados.php y llenar_profile.php devolvieron 401. inicio.php y seguridad.php redirigieron a index.php. |
| Verificación | Foco en el campo, inserción de seis dígitos con espacio y entrada a Inicio. Repetir el mismo TOTP en un nuevo desafío se rechazó. |
| Respaldo | Acceso con un respaldo redujo el saldo de ocho a siete. El usado fue rechazado al regenerar. Otro vigente y contraseña generaron ocho nuevos. Se rechazó un código del lote anterior. |
| Recuperación | El trabajador entregó al SMTP local un mensaje adicional. El enlace permitió cambiar la contraseña. Con la nueva contraseña se exigió el desafío y el lote vigente continuó funcionando. |
| Desactivar | Contraseña errónea y respaldo válido conservaron el factor y los siete respaldos. Con contraseña correcta y el mismo respaldo se eliminó la fila. El siguiente login entró directamente. |
| Otra empresa | Cuenta de Sur sin 2FA con acceso directo y consulta de estados HTTP 200 antes y después. |
| Límite | Tras cinco fallos en el desafío, una nueva autenticación con contraseña y respaldo válido recibió el aviso de límite. Se conservaron los ocho respaldos. |
| Interfaz | Cero errores JavaScript y cero solicitudes externas durante la ejecución. Sin desbordamiento horizontal en las dimensiones capturadas. |

Capturas externas en la carpeta de visualizaciones de la sesión, subcarpeta `totp`. Configuración a 1366 × 768 y 390 × 1080. Verificación a 1366 × 768 y 390 × 844. Se ocultó el QR solo al capturar. Se comprobó el renderizado del canvas y se usó la clave manual para calcular TOTP.

## Aceptación en teléfono físico

La persona revisora confirmó que escaneó el QR con un teléfono físico, activó el 2FA e inició sesión con un código de su aplicación autenticadora. Esta aceptación complementa la evidencia de MariaDB QA y Chrome headless registrada arriba.
