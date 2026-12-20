# MONISYS

Trabajar en el repositorio existente. Revisar el estado de Git, el índice y los cambios concurrentes antes de editar. Conservar los avances de otros chats.

## Publicaciones

- El propietario ejecuta Commit, Push a origin, Update from Remote y Deploy HEAD Commit. Codex implementa y valida en Laragon. Consultar [el procedimiento](docs/operacion/PUBLICACION_CONTINUIDAD.md) y [la guía de recuperación](docs/planificacion/CONTINUIDAD.md).
- Mantener el estado de publicación y las credenciales fuera de la raíz web y de Git. Las entradas públicas usan el runtime antes de sesiones y BD. La sonda availability.php lee exclusivamente el estado.
- Conservar la separación entre plan de lectura, migrate autorizado con respaldo y deploy sin DDL. Al cambiar migraciones revisar internal/db/migration_plan.php y el QA de instalación. Nunca publicar sobre la raíz corporativa ni retirar la validación del dominio para sortear un fallo.
- Mantener la comprobación CLI y el bloqueo de cada worker antes de abrir la BD. Al agregar rutas o recursos, revisar la lista de publicación de internal/db/publish.php.
- En QA usar datos ficticios, puertos de loopback y un directorio privado aislado. Probar fallo, reintento, sesión, POST y continuidad. Mantener las reglas reales y el piloto fuera del ensayo.

Guardar informes y evidencias en `docs/qa/`, guías de acceso y publicación en `docs/operacion/` y planes y continuidad en `docs/planificacion/`. Los comandos y los inventarios de Git toman como referencia la raíz del repositorio.
