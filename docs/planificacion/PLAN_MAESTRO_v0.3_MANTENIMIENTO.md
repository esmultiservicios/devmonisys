# Plan Maestro v0.3 · Anexo de mantenimiento Premium

Este anexo documenta la entrega local sobre 548e7df. El documento maestro original queda pendiente de cotejo cuando esté disponible en el proyecto.

## Puerta de aceptación de WEB01 sobre 74efd41

La primera instalación requiere aislamiento del dominio respecto del sitio corporativo, respaldo probado, comprobación del prefijo real de 001–006, autorización específica del DDL pendiente y configuración externa común. El propietario conserva las cuatro operaciones de publicación. La aceptación sigue pendiente de verificar en WEB01 los permisos, PHP efectivo, SHA, respuesta de mantenimiento y recuperación. [Procedimiento](../operacion/PUBLICACION_CONTINUIDAD.md) · [Evidencia local](../qa/CONFIGURACION_PUBLICACION_QA.md)

## Publicaciones y continuidad

La publicación utiliza una ventana por instancia. El estado privado funciona con la base principal fuera de servicio. El despliegue termina al validar archivos, esquema y respuesta HTTP. La recuperación exige una nueva comprobación satisfactoria.

| Área | Criterio | Implementación |
|---|---|---|
| Experiencia | Propuesta aprobada, español e inglés, claro y oscuro, escritorio y móvil | Logo oficial, etapa, estimación histórica, comprobación manual y automática |
| Operaciones | Finalizar solicitudes admitidas y retener sesiones válidas | Bloqueos compartidos, 503 con Retry-After antes de iniciar sesión, regreso GET |
| Monitoreo | Conservar mediciones y eventos | Continuidad de workers compatibles, exclusión por tarea e intervalos de pausa |
| Recuperación | Conservar el cierre ante fallo | Estado recovery y reintento por el propietario |
| Alcance | Entrega de código independiente | Sin migración adicional, sin activar reglas ni modificar cron |

La aceptación en Laragon se documenta en [QA](../qa/MANTENIMIENTO_QA.md). El propietario verifica los requisitos del alojamiento y ejecuta [la publicación](../operacion/PUBLICACION_CONTINUIDAD.md).
