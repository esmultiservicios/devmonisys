# MoniSys · Fase 02A.1

Base local `a2170d8`. El acceso usa los logos oficiales y conserva el POST a `backend/login.php`, la respuesta de autenticación y el destino `frontend/inicio.php`. La navegación presenta los enlaces del menú existente según el rol de sesión. El nombre de empresa se carga mediante la ruta de perfil existente y se conserva el cierre de sesión por POST.

## Verificación afectada

Apache 2.4.54 temporal en loopback, PHP 8.5.13, Chrome headless con perfil independiente y MariaDB 11.4.14 en la instancia sintética `monisys_qa`. El recorrido usó las cuentas ficticias de administrador de Empresa QA Norte y usuario de Empresa QA Sur.

| Caso | Resultado |
| --- | --- |
| Login y teclado | El foco inicial quedó en correo. Tab avanzó a contraseña y al control de visibilidad. Enter mostró y ocultó la contraseña. Una respuesta demorada permitió comprobar el estado de envío y el bloqueo de un segundo envío. |
| Credenciales incorrectas y válidas | Un intento inválido mostró un mensaje en el formulario y devolvió el foco a contraseña. Ambas cuentas ficticias iniciaron sesión y mostraron su empresa activa. |
| Menú según rol | El administrador accedió a Hosts y vio los equipos de su empresa. El perfil de usuario solo mostró Inicio y recibió HTTP 403 al solicitar Hosts directamente. |
| Temas y tamaños | El login pasó en ambos temas a 1440 × 900, 820 × 1024 y 390 × 844, sin desbordamiento horizontal. El tema se mantuvo al navegar. Se verificaron la barra colapsable de escritorio y el menú móvil con cierre por Escape y devolución del foco. |
| Cierre de sesión | El botón de ambas cuentas volvió al login. Una solicitud posterior al endpoint de estados devolvió HTTP 401. |
| Recursos y sintaxis | Chrome no registró solicitudes a orígenes externos ni excepciones JavaScript en el recorrido final. PHP 8.5.13 y Node comprobaron la sintaxis de los archivos modificados. |

## Capturas

Las capturas PNG se generaron fuera del repositorio, en `C:/Users/CLINICARE/.codex/visualizations/2026/12/14/01a27286-9a8f-7ae2-8f53-c460b2411f4c/premium-02a1`.

1. `01-login-escritorio-claro.png`
2. `02-login-error.png`
3. `03-login-movil-oscuro.png`
4. `04-login-tablet-oscuro.png`
5. `05-menu-tablet-oscuro.png`
6. `06-hosts-escritorio-claro.png`
7. `07-hosts-movil-oscuro.png`

El formulario de registro existente sigue disponible. Quedó fuera de la prueba de envío para evitar altas y correo. Recuperación, 2FA, NOC y mantenimiento quedan fuera de esta fase. Se conservaron el esquema, las rutas de autorización y la matriz anterior de 173 solicitudes.
