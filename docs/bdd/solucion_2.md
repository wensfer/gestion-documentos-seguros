# Decisiones funcionales SOL-05 a SOL-16

**Fecha:** 2026-12-02
**Origen:** preguntas abiertas de `HALLAZGOS_BDD.md` (sección 4). El estudiante aprobó los valores propuestos en bloque.
**Continúa:** `solucion.md` (SOL-01 a SOL-04), que no se modifica.

| ID | Resuelve | Decisión |
|---|---|---|
| **SOL-05** | H-10 | **Contraseñas y sesión.** La contraseña tiene al menos 8 caracteres e incluye letras y números. Tras 5 intentos fallidos de inicio de sesión con un mismo correo, el acceso queda bloqueado 15 minutos. La sesión (token) expira a las 8 horas. No hay recuperación por correo porque no hay integraciones externas: el Administrador restablece la contraseña al editar el usuario, y cada usuario puede cambiar la suya. Al restablecerla o al desactivar al usuario se cierran sus sesiones abiertas. |
| **SOL-06** | H-09 | El Administrador no puede desactivarse a sí mismo. No se puede desactivar ni quitar el rol ADM al **último Administrador activo**. Tampoco se puede cambiar el rol de un SEG con documentos asignados: primero hay que reasignarlos, igual que para desactivarlo. |
| **SOL-07** | H-06 | En una renovación, la nueva fecha de vencimiento debe ser **posterior a la fecha de vencimiento actual** del documento, además de ser posterior a la nueva vigencia. |
| **SOL-08** | H-05 | Los cambios de estado producidos por el paso del tiempo, ya sea en la revisión diaria o al consultar un documento, se registran con autor **"Sistema"**, no con el usuario que consulta. En una renovación o una modificación, el cambio de estado queda dentro del propio evento, con el usuario que lo hizo. |
| **SOL-09** | N-01 | El **bloqueo excepcional de acceso** queda **fuera de la primera versión**. Solo existe la desactivación ordinaria, con reasignación previa (SOL-02). |
| **SOL-10** | N-02 | **Confirmado:** un documento que entra en la ventana de 30 días sin alerta (porque se registró, corrigió o renovó con pocos días restantes) recibe en la siguiente revisión diaria la alerta del umbral más urgente alcanzado. |
| **SOL-11** | N-03 | **Al renovar**, las alertas activas del ciclo que se cierra pasan a **INVALIDADA**, el mismo estado que usa SOL-03. Se conservan como histórico y no se cambia el modelo de datos. Desde ahora, el estado ACTIVA solo corresponde a alertas del ciclo vigente. |
| **SOL-12** | N-04 | Tras una reasignación, el responsable anterior **deja de ver** las alertas del documento, incluidas las de ciclos anteriores. Esto es coherente con SOL-01: ya no tiene acceso al documento. |
| **SOL-13** | N-05 | Se incorpora la **reasignación masiva**: el Administrador pasa todos los documentos de un SEG a otro SEG activo en una sola operación, que se completa entera o no se aplica. Cada documento registra su propio evento REASIGNACION y transfiere sus alertas pendientes. |
| **SOL-14** | H-04, H-15 | El **archivo adjunto PDF**, la **exportación a Excel/PDF** y la marca de **alerta leída** quedan **fuera de la primera versión**. Los reportes se ven en pantalla y se pueden imprimir desde el navegador. |
| **SOL-15** | H-12 | Mensajes en **español**. La API intercambia fechas en ISO (`AAAA-MM-DD`) y la interfaz las muestra como `DD/MM/AAAA`. Los errores de la API llevan un mensaje legible y un `codigo` estable (por ejemplo, `DOCUMENTOS_ASIGNADOS`). |
| **SOL-16** | Pedido del docente (2026-12-02) | **Digitalización de documentos** (RF-17, RN-14, HU-017). Deja sin efecto la parte de SOL-14 que excluía el archivo adjunto. Cada documento puede tener varias copias digitales **PDF, JPG o PNG de hasta 10 MB**. Suben el ADM y el SEG responsable; consultan y descargan quienes ven el documento (SUPER incluido). Las copias **no se eliminan ni se reemplazan**; cada subida registra el evento "Digitalización" en el historial. Se guarda la huella **SHA-256**: verifica la integridad y rechaza el mismo archivo dos veces en un documento (`ARCHIVO_DUPLICADO`). Los archivos quedan en el disco privado del servidor y solo se descargan con sesión iniciada. La exportación de reportes y las alertas leídas siguen fuera de la v1. |

## Hallazgos que se cierran sin decisión nueva

| Hallazgo | Tratamiento |
|---|---|
| H-11 (unicidad sin mayúsculas) | Ya estaba en el modelo (`uq_users_email_lower`, `uq_tipos_documento_nombre_lower`). La API la valida antes de guardar. |
| H-13 (cliente inactivo) | Se aplica la regla de HU-016 RN-04: un cliente inactivo no se ofrece para nuevos documentos y sus documentos se conservan. |
| H-14 (RBAC en la API) | La API valida cada operación por rol (middleware `rol`) y por documento (`DocumentoPolicy`). Las pruebas `tests/Feature/Api` invocan la API directamente. |
| N-06 (código frente a modelo v0.6) | Capa HTTP implementada: rutas, controladores, validaciones (FormRequests) y Policies. `users.estado` ya no es asignable en bloque (`$fillable`). |
| N-07 (copias en `03_ER BD/`) | Se eliminaron las copias. La única fuente es `docs/` (antes `02_HU/`). |
