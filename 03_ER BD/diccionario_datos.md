# Diccionario de datos

**Sistema:** Gestión y seguimiento de documentos en empresas aseguradoras
**Motor:** PostgreSQL (convenciones Laravel)
**Fuente física:** `ER BD/database.sql` · **Diagrama:** `ER BD/modelo_entidad_relacion.png` / `.svg`
**Requisitos:** PRD v0.6 (aprobado 2026-12-01; incluye SOL-01 a SOL-04 de `BDD/solucion.md`) · HU-001 a HU-016
**Fecha:** 2026-12-01

Convenciones: `TIMESTAMP(0)` = `TIMESTAMP(0) WITHOUT TIME ZONE`. Valores de dominio en MAYÚSCULAS sin tildes; la interfaz muestra la etiqueta legible. Todas las FK son `ON DELETE RESTRICT ON UPDATE NO ACTION`: nada se elimina, se desactiva (PRD 6.4.8). Las tablas propias de Laravel (`sessions`, `password_reset_tokens`, `jobs`, etc.) no se documentan aquí.

## Resumen de tablas

| Tabla | Tipo | Descripción | Requisitos |
|---|---|---|---|
| `users` | Principal | Usuarios del sistema (ADM, SEG, SUPER) | FR-001, FR-012, FR-016 |
| `clientes` | Principal | Personas naturales o jurídicas dueñas de los documentos; sin acceso al sistema | FR-002, FR-016 |
| `tipos_documento` | Catálogo | Tipos de documento administrables | FR-014 |
| `documentos` | Principal | Documentos de seguros con fechas, estado calculado y responsable | FR-003…FR-006, FR-013, FR-015 |
| `renovaciones` | Histórico inmutable | Renovaciones con fechas anteriores y nuevas | FR-009 |
| `alertas` | Histórico (no se elimina; cambia estado y destinatario) | Alertas de vencimiento a 30, 15 y 7 días | FR-007, FR-008 |
| `historial_documentos` | Histórico inmutable | Eventos de cada documento | FR-010 |

---

## 1. `users`

Tabla `users` de Laravel ampliada. Modelo Eloquent: `User`.

| Columna | Tipo | Nulo | Por defecto | Restricciones | Descripción | Origen |
|---|---|---|---|---|---|---|
| `id` | `BIGINT IDENTITY` | No | — | PK | Identificador | PRD 6.4.1 |
| `nombres` | `VARCHAR(100)` | No | — | | Nombres | PRD 6.4.1 |
| `apellidos` | `VARCHAR(100)` | No | — | | Apellidos | PRD 6.4.1 |
| `ci` | `VARCHAR(20)` | No | — | `UNIQUE` (`uq_users_ci`) | Cédula de identidad | RN-09 |
| `email` | `VARCHAR(255)` | No | — | `UNIQUE (LOWER(email))` | Correo; credencial de inicio de sesión | RN-09 |
| `password` | `VARCHAR(255)` | No | — | | Hash de la contraseña; nunca se muestra | NFR-004 |
| `rol` | `VARCHAR(5)` | No | — | `CHECK IN ('ADM','SEG','SUPER')` | Rol del usuario | FR-001 |
| `telefono` | `VARCHAR(20)` | Sí | — | | Teléfono | PRD 6.4.1 |
| `remember_token` | `VARCHAR(100)` | Sí | — | | Token de sesión de Laravel | Laravel |
| `created_at` | `TIMESTAMP(0)` | Sí | — | | Fecha de registro | PRD 6.4.1 |
| `updated_at` | `TIMESTAMP(0)` | Sí | — | | Última modificación | Laravel |
| `estado` | `VARCHAR(8)` | No | `'ACTIVO'` | `CHECK IN ('ACTIVO','INACTIVO')` | Un usuario INACTIVO no inicia sesión ni puede ser responsable. **No se desactiva a un SEG con documentos asignados**: deben reasignarse antes | RN-11, SOL-02 |

Índices: `idx_users_rol_estado (rol, estado)` para listar responsables disponibles (SEG activos).

## 2. `clientes`

Modelo Eloquent: `Cliente`.

| Columna | Tipo | Nulo | Por defecto | Restricciones | Descripción | Origen |
|---|---|---|---|---|---|---|
| `id` | `BIGINT IDENTITY` | No | — | PK | Identificador | PRD 6.4.2 |
| `tipo_cliente` | `VARCHAR(8)` | No | — | `CHECK IN ('NATURAL','JURIDICO')` | Tipo de cliente | PRD 6.4.2 |
| `nombre_razon_social` | `VARCHAR(200)` | No | — | | Nombre completo o razón social | PRD 6.4.2 |
| `ci_nit` | `VARCHAR(20)` | No | — | `UNIQUE` | CI (natural) o NIT (jurídico) | RN-09 |
| `email` | `VARCHAR(255)` | Sí | — | | Correo | PRD 6.4.2 |
| `telefono` | `VARCHAR(20)` | Sí | — | | Teléfono | PRD 6.4.2 |
| `direccion` | `VARCHAR(255)` | Sí | — | | Dirección | PRD 6.4.2 |
| `created_at` | `TIMESTAMP(0)` | Sí | — | | Fecha de registro | PRD 6.4.2 |
| `updated_at` | `TIMESTAMP(0)` | Sí | — | | Última modificación | Laravel |
| `estado` | `VARCHAR(8)` | No | `'ACTIVO'` | `CHECK IN ('ACTIVO','INACTIVO')` | Un cliente INACTIVO no se ofrece para nuevos documentos; sus documentos se conservan | HU-016 RN-04 |

## 3. `tipos_documento`

Catálogo administrado por el ADM. Modelo Eloquent: `TipoDocumento` (`$table = 'tipos_documento'`).

| Columna | Tipo | Nulo | Por defecto | Restricciones | Descripción | Origen |
|---|---|---|---|---|---|---|
| `id` | `BIGINT IDENTITY` | No | — | PK | Identificador | PRD 6.4.3 |
| `nombre` | `VARCHAR(100)` | No | — | `UNIQUE (LOWER(nombre))` | Nombre del tipo | HU-014 RN-02 |
| `requiere_numero_poliza` | `BOOLEAN` | No | `FALSE` | | Si es TRUE, `documentos.numero_poliza` es obligatorio (Laravel) | PRD 6.4.3 |
| `created_at` | `TIMESTAMP(0)` | Sí | — | | Fecha de creación | Laravel |
| `updated_at` | `TIMESTAMP(0)` | Sí | — | | Última modificación | Laravel |
| `estado` | `VARCHAR(8)` | No | `'ACTIVO'` | `CHECK IN ('ACTIVO','INACTIVO')` | Un tipo INACTIVO no aparece para nuevos registros | HU-014 RN-04 |

Datos iniciales: Póliza (TRUE), Certificado de seguro, Documento del cliente y Documento para renovación (FALSE).

## 4. `documentos`

Modelo Eloquent: `Documento`.

| Columna | Tipo | Nulo | Por defecto | Restricciones | Descripción | Origen |
|---|---|---|---|---|---|---|
| `id` | `BIGINT IDENTITY` | No | — | PK | Identificador | PRD 6.4.4 |
| `codigo` | `VARCHAR(50)` | No | — | `UNIQUE` | Código del documento | RN-09 |
| `nombre` | `VARCHAR(200)` | No | — | | Nombre del documento | PRD 6.4.4 |
| `tipo_documento_id` | `BIGINT` | No | — | FK → `tipos_documento.id` | Tipo (activo al registrar) | FR-003 |
| `cliente_id` | `BIGINT` | No | — | FK → `clientes.id` | Cliente (activo al registrar) | FR-003 |
| `numero_poliza` | `VARCHAR(50)` | Sí | — | | Obligatorio si el tipo lo requiere (Laravel) | HU-003 RN-02 |
| `fecha_vigencia` | `DATE` | No | — | | Inicio de vigencia | FR-004 |
| `fecha_vencimiento` | `DATE` | No | — | `CHECK (fecha_vencimiento > fecha_vigencia)` | Vencimiento del ciclo actual. Su corrección efectiva reinicia las alertas | FR-004, RN-04, SOL-03 |
| `observaciones` | `TEXT` | Sí | — | | Observaciones | PRD 6.4.4 |
| `created_at` | `TIMESTAMP(0)` | Sí | — | | Fecha de registro | PRD 6.4.4 |
| `updated_at` | `TIMESTAMP(0)` | Sí | — | | Última modificación | Laravel |
| `estado` | `VARCHAR(16)` | No | **sin DEFAULT** | `CHECK IN ('VIGENTE','PROXIMO_A_VENCER','VENCIDO')` | Calculado: > 30 días VIGENTE, 0–30 PROXIMO_A_VENCER, < 0 VENCIDO. No editable | RN-01, RN-02 |
| `responsable_id` | `BIGINT` | No | — | FK → `users.id` | SEG activo responsable; recibe las alertas. Al reasignar, las alertas pendientes pasan al nuevo responsable | RN-05, RN-07, SOL-02 |
| `registrado_por_id` | `BIGINT` | No | — | FK → `users.id` | Usuario que registró (ADM o SEG); no se modifica | PRD 6.4.4 |

Restricción compuesta: `UNIQUE (tipo_documento_id, cliente_id, fecha_vigencia, fecha_vencimiento)` (RN-09).
Índices: `fecha_vencimiento`, `estado`, `responsable_id`, `cliente_id`, `registrado_por_id`.

## 5. `renovaciones`

Inmutable: sin `updated_at`. Modelo Eloquent: `Renovacion` (`UPDATED_AT = null`).

| Columna | Tipo | Nulo | Por defecto | Restricciones | Descripción | Origen |
|---|---|---|---|---|---|---|
| `id` | `BIGINT IDENTITY` | No | — | PK | Identificador | PRD 6.4.5 |
| `documento_id` | `BIGINT` | No | — | FK → `documentos.id` | Documento renovado | PRD 6.4.5 |
| `fecha_vigencia_anterior` | `DATE` | No | — | | Copiada del documento | RN-10 |
| `fecha_vencimiento_anterior` | `DATE` | No | — | | Copiada del documento | RN-10 |
| `fecha_vigencia_nueva` | `DATE` | No | — | | Nueva vigencia | FR-009 |
| `fecha_vencimiento_nueva` | `DATE` | No | — | `CHECK (fecha_vencimiento_nueva > fecha_vigencia_nueva)` | Nuevo vencimiento; abre un nuevo ciclo de alertas | FR-009, RN-04 |
| `observaciones` | `TEXT` | Sí | — | | Observaciones | PRD 6.4.5 |
| `created_at` | `TIMESTAMP(0)` | No | `CURRENT_TIMESTAMP` | | Fecha de la renovación | PRD 6.4.5 |
| `usuario_id` | `BIGINT` | No | — | FK → `users.id` | Usuario que renovó | PRD 6.4.5 |

Una **corrección** de fechas (FR-015) no crea filas en esta tabla (RN-12, SOL-03).

## 6. `alertas`

No se elimina. Solo cambian `destinatario_id` (transferencia de pendientes al reasignar) y `estado` (invalidación al corregir el vencimiento). Modelo Eloquent: `Alerta`.

| Columna | Tipo | Nulo | Por defecto | Restricciones | Descripción | Origen |
|---|---|---|---|---|---|---|
| `id` | `BIGINT IDENTITY` | No | — | PK | Identificador | PRD 6.4.6 |
| `documento_id` | `BIGINT` | No | — | FK → `documentos.id` | Documento alertado | PRD 6.4.6 |
| `umbral` | `SMALLINT` | No | — | `CHECK IN (30, 15, 7)` | ALERT-30 / ALERT-15 / ALERT-7 | RN-03 |
| `fecha_vencimiento_ciclo` | `DATE` | No | — | | Vencimiento del ciclo al que pertenece la alerta | RN-04 |
| `created_at` | `TIMESTAMP(0)` | No | `CURRENT_TIMESTAMP` | | Fecha de generación | PRD 6.4.6 |
| `updated_at` | `TIMESTAMP(0)` | Sí | — | | Última transferencia o invalidación | SOL-02, SOL-03 |
| `estado` | `VARCHAR(10)` | No | `'ACTIVA'` | `CHECK IN ('ACTIVA','INVALIDADA')` | INVALIDADA: ciclo anulado por una corrección efectiva del vencimiento (SOL-03) o cerrado por una renovación (SOL-11). Nunca vuelve a ACTIVA | RN-04, SOL-03, SOL-11 |
| `destinatario_id` | `BIGINT` | No | — | FK → `users.id` | Responsable actual mientras la alerta está pendiente | RN-05, SOL-02 |

**Alerta pendiente:** `estado = 'ACTIVA'` y `fecha_vencimiento_ciclo = documentos.fecha_vencimiento` (ciclo actual).

Índices:
- `uq_alertas_documento_umbral_ciclo`: **único parcial** `(documento_id, umbral, fecha_vencimiento_ciclo) WHERE estado = 'ACTIVA'`. Garantiza una alerta activa por umbral y ciclo y hace idempotente la revisión diaria (RN-04, RN-06, SOL-04).
- `idx_alertas_documento_id_ciclo (documento_id, fecha_vencimiento_ciclo)`.
- `idx_alertas_destinatario_id_created_at (destinatario_id, created_at)`: alertas propias del SEG.

Reglas de proceso (Laravel):
- **Revisión diaria (RN-06, SOL-04):** si 0 ≤ días ≤ 30, generar la alerta del umbral más urgente alcanzado (el menor de 30/15/7 que sea ≥ días) si no existe activa en el ciclo. No se generan umbrales menos urgentes ya superados ni alertas para vencidos.
- **Reasignación (RN-05, SOL-02):** actualizar `destinatario_id` de las alertas pendientes en la misma transacción que `documentos.responsable_id` y el evento `REASIGNACION`.
- **Corrección del vencimiento (RN-04, RN-12, SOL-03):** si la fecha cambia, poner `INVALIDADA` las alertas pendientes del ciclo anterior en la misma transacción que la modificación. Si la fecha no cambia, no hacer nada.
- **Renovación (RN-04, RN-12, SOL-11):** en la misma transacción que crea el registro de `renovaciones`, poner `INVALIDADA` las alertas `ACTIVA` del ciclo que se cierra.

## 7. `historial_documentos`

Inmutable: sin `updated_at`. Modelo Eloquent: `HistorialDocumento` (`UPDATED_AT = null`).

| Columna | Tipo | Nulo | Por defecto | Restricciones | Descripción | Origen |
|---|---|---|---|---|---|---|
| `id` | `BIGINT IDENTITY` | No | — | PK | Identificador | PRD 6.4.7 |
| `documento_id` | `BIGINT` | No | — | FK → `documentos.id` | Documento | PRD 6.4.7 |
| `evento` | `VARCHAR(15)` | No | — | `CHECK IN ('REGISTRO','CAMBIO_ESTADO','RENOVACION','REASIGNACION','MODIFICACION')` | Tipo de evento | PRD 6.4.7 |
| `estado_anterior` | `VARCHAR(16)` | Sí | — | `CHECK` dominio de estados | Estado antes del evento | PRD 6.4.7 |
| `estado_nuevo` | `VARCHAR(16)` | Sí | — | `CHECK` dominio de estados | Estado después del evento | PRD 6.4.7 |
| `renovacion_id` | `BIGINT` | Sí | — | FK → `renovaciones.id`; obligatorio si `RENOVACION` | Renovación asociada | FR-010 |
| `responsable_anterior_id` | `BIGINT` | Sí | — | FK → `users.id`; obligatorio si `REASIGNACION` | Responsable anterior (historial de asignaciones) | FR-013, SOL-02 |
| `responsable_nuevo_id` | `BIGINT` | Sí | — | FK → `users.id`; obligatorio y distinto del anterior si `REASIGNACION` | Nuevo responsable | FR-013 |
| `detalle` | `JSONB` | Sí | — | | `MODIFICACION`: campos con valor anterior y nuevo, más id de las alertas invalidadas. `REASIGNACION`: id de las alertas transferidas | HU-015 RN-04, SOL-02, SOL-03 |
| `created_at` | `TIMESTAMP(0)` | No | `CURRENT_TIMESTAMP` | | Fecha y hora del evento | PRD 6.4.7 |
| `usuario_id` | `BIGINT` | Sí | — | FK → `users.id`; NULL solo en `CAMBIO_ESTADO` | Autor; NULL = "Sistema" | PRD 6.4.7 |

Restricciones `CHECK` por evento: `REGISTRO` (sin estado anterior), `CAMBIO_ESTADO` (estado distinto), `RENOVACION` (con `renovacion_id`), `REASIGNACION` (responsables distintos), autor obligatorio salvo `CAMBIO_ESTADO`.

Acceso (SOL-01): el SEG solo consulta el historial de documentos que tiene asignados actualmente. Tras una reasignación, el nuevo responsable ve todos los eventos, incluidos los anteriores.

## Relaciones

| Relación | Cardinalidad | FK |
|---|---|---|
| `clientes` → `documentos` | 1 : 0..N | `documentos.cliente_id` |
| `tipos_documento` → `documentos` | 1 : 0..N | `documentos.tipo_documento_id` |
| `users` → `documentos` (responsable / registró) | 1 : 0..N | `responsable_id`, `registrado_por_id` |
| `documentos` → `renovaciones` | 1 : 0..N | `renovaciones.documento_id` |
| `documentos` → `alertas` | 1 : 0..N (máx. 3 **activas** por ciclo) | `alertas.documento_id` |
| `documentos` → `historial_documentos` | 1 : 1..N | `historial_documentos.documento_id` |
| `users` → `renovaciones` / `alertas` / `historial_documentos` | 1 : 0..N | `usuario_id`, `destinatario_id`, `responsable_*_id`, `usuario_id` |
| `renovaciones` → `historial_documentos` | 1 : 0..1 | `historial_documentos.renovacion_id` |
