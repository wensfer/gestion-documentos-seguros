Se establecen las siguientes definiciones funcionales para resolver los hallazgos identificados:

1. El personal de seguros únicamente podrá consultar, gestionar y visualizar el historial de los documentos que tenga asignados. El administrador y el supervisor tendrán acceso general de acuerdo con sus permisos. Cuando un documento sea reasignado, el nuevo responsable podrá consultar su historial completo.

2. No se permitirá completar la desactivación ordinaria de un usuario SEG mientras tenga documentos asignados. El administrador deberá reasignarlos previamente a otro SEG activo. Las alertas pendientes deberán quedar asociadas al nuevo responsable. Se conservará el historial de las asignaciones anteriores. Considerar el bloqueo inmediato de acceso como una operación excepcional de seguridad, con seguimiento temporal a cargo del supervisor.

3. La corrección efectiva de la fecha de vencimiento reiniciará la programación de alertas y recalculará automáticamente el estado del documento. Se conservarán las alertas históricas y se invalidarán las alertas pendientes que ya no correspondan. Guardar la misma fecha no deberá reiniciar las alertas. Diferenciar la corrección de datos de una renovación.

4. El sistema deberá recuperar las alertas omitidas cuando la tarea programada no se haya ejecutado en el día correspondiente. Se generará la alerta del umbral más urgente alcanzado que corresponda, evitando duplicidades y notificaciones obsoletas. El proceso deberá ser idempotente.

Actualizar las reglas de negocio, el PRD, las historias de usuario afectadas, el modelo entidad-relación, el diccionario de datos y los escenarios BDD correspondientes.

Mantener los identificadores existentes y garantizar la trazabilidad entre todos los documentos.

Actualizar HALLAZGOS_BDD.md con las decisiones adoptadas y realizar nuevamente una validación de consistencia.

Presentar un resumen de los cambios y de cualquier nueva inconsistencia detectada antes de modificar el código fuente.