# REGLAS DEL AGENTE ER/BD — Gestión y seguimiento de documentos en empresas aseguradoras

**Aplica a:** `03 agente_modelo_ER_BD.md`
**Fuentes:** `PRD.md` v0.5 (aprobado 2026-12-01) y `HU-001` a `HU-016`.
**Fecha:** 2026-12-01

Este documento contiene las reglas **específicas del proyecto** que el agente ER/BD debe cumplir al generar `modelo_entidad_relacion.png|svg` y `database.sql`. Las reglas generales (rol, formato de entrega, validaciones) siguen en `03 agente_modelo_ER_BD.md`. Si hay conflicto entre ambos, prevalecen estas reglas porque son más específicas.

Cada regla indica su origen: `PRD x.y`, `RN-xx` (reglas de negocio del PRD), `HU-xxx RN-xx` (reglas de una historia) o **Decisión** (definida por el estudiante).

---

## 0. Decisiones previas

| ID | Decisión | Origen |
|---|---|---|
| D-01 | El motor de base de datos es **PostgreSQL** (PRD 2.4, 5.3, 6.2; cambio 17 del control de cambios). El agente no genera sintaxis MySQL. | Decisión del estudiante (2026-12-01) |
| D-02 | El backend es Laravel; el proyecto ya tiene la migración `users`. Los usuarios del sistema se modelan **sobre la tabla `users`**, no se crea `usuarios`. | Agente 03 §4.4, `BACKEND/database/migrations` |
| D-03 | Las tablas propias de Laravel (`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`) **no** se dibujan en el diagrama ni se redefinen en `database.sql`. | Agente 03 §2 (no inventar entidades) |
| D-04 | El backend ya usa `DB_CONNECTION=pgsql` (`BACKEND/.env`). El agente no modifica código ni configuración. | D-01 |

---

## 1. Reglas generales de diseño

- **R-GEN-01** — Solo se modelan las entidades listadas en la sección 2. Cualquier entidad adicional debe justificarse con un FR, RN o HU concreto. *(Agente 03 §2)*
- **R-GEN-02** — No hay relaciones N:M en los requisitos. No crear tablas intermedias. *(Análisis PRD 6.4)*
- **R-GEN-03** — **No se elimina nada:** usuarios, clientes y tipos de documento se desactivan; documentos, renovaciones, alertas e historial se conservan. Ninguna FK usa `ON DELETE CASCADE` ni `SET NULL`. *(PRD 6.4.8, R-02; HU-014 RN-04; HU-016 RN-02)*
- **R-GEN-04** — Los valores cerrados (roles, estados, tipos de cliente, umbrales, eventos) se implementan como `VARCHAR` + `CHECK`, no como `ENUM` de PostgreSQL ni como tablas catálogo, porque son listas fijas que no administra ningún usuario. La única lista administrable es `tipos_documento` (FR-014). *(PRD 3.2, 6.4)*
- **R-GEN-05** — Los valores de los `CHECK` se escriben en MAYÚSCULAS y sin tildes (`VIGENTE`, `PROXIMO_A_VENCER`, `VENCIDO`); la interfaz muestra la etiqueta legible.
- **R-GEN-06** — Fechas de negocio (vigencia, vencimiento, ciclo) son `DATE`. Fechas de operación (registro, renovación, generación de alerta, evento) son `TIMESTAMP(0) WITHOUT TIME ZONE`, igual que `timestamps()` de Laravel en PostgreSQL.
- **R-GEN-07** — Los campos "Fecha de registro", "Fecha de renovación", "Fecha de generación" y "Fecha y hora" del PRD se representan con `created_at`. No se crean columnas duplicadas como `fecha_registro`. *(PRD 6.4)*
- **R-GEN-08** — Las tablas **inmutables** (`renovaciones`, `historial_documentos`) tienen `created_at` pero **no** `updated_at`; el modelo Eloquent declara `const UPDATED_AT = null;`. *(RN-10; HU-009 RN-06; HU-010 RN-03)*. `alertas` deja de ser inmutable desde el PRD v0.6: solo cambian `destinatario_id` (transferencia de pendientes) y `estado` (invalidación), y lleva `updated_at` (R-ALE-03, R-ALE-04).
- **R-GEN-09** — Las operaciones que las HU exigen guardar "juntas" (registro + historial, renovación + fechas + estado + historial, reasignación + historial, cambio de estado + historial) deben poder ejecutarse en **una transacción**: todas las tablas viven en el mismo esquema y no se usan bases separadas. *(HU-003, 006, 007, 009, 013, 015 — sección Integridad)*
- **R-GEN-10** — No incluir datos de prueba. Sí se incluyen los **4 tipos de documento iniciales** porque son datos de catálogo exigidos por un requisito (ver R-TIP-05).
- **R-GEN-11** — No incluir sentencias destructivas (`DROP`, `TRUNCATE`, `DELETE`).

---

## 2. Entidades permitidas

| # | Tabla | Clase | Modelo Eloquent | Origen |
|---|---|---|---|---|
| 1 | `users` | Principal (existente en Laravel, se amplía) | `User` | FR-001, FR-016, PRD 6.4.1 |
| 2 | `clientes` | Principal | `Cliente` | FR-002, FR-016, PRD 6.4.2 |
| 3 | `tipos_documento` | Catálogo administrable | `TipoDocumento` | FR-014, PRD 6.4.3 |
| 4 | `documentos` | Principal | `Documento` | FR-003, FR-004, FR-006, FR-013, FR-015, PRD 6.4.4 |
| 5 | `renovaciones` | Dependiente (registro histórico) | `Renovacion` | FR-009, PRD 6.4.5 |
| 6 | `alertas` | Dependiente | `Alerta` | FR-007, FR-008, PRD 6.4.6 |
| 7 | `historial_documentos` | Dependiente (auditoría) | `HistorialDocumento` | FR-010, PRD 6.4.7 |

**Entidades prohibidas** (no tienen respaldo en los requisitos):

- `usuarios` (duplicaría `users`) — D-02.
- `roles`, `permisos`, `rol_usuario` — los roles son una lista cerrada (ADM, SEG, SUPER) y la matriz RBAC se aplica en Laravel. *(PRD 3.2; HU-012)*
- `estados_documento` — el estado es calculado, con tres valores fijos. *(RN-01, RN-02)*
- `reportes` — los reportes son consultas, no datos almacenados. *(FR-011; HU-011 RN-04)*
- `archivos`/`adjuntos` — el PDF adjunto está **Por confirmar**. *(PRD 10.2)*
- `polizas` como entidad separada — el número de póliza es un atributo del documento. *(PRD 6.4.4)*
- Tablas de pagos, cobranza, firma digital, OCR o integraciones externas. *(PRD 1.2 "No cubre")*
- Cualquier credencial o relación de clientes con `users`. *(RN-08; HU-001 RN-05; HU-002 RN-04)*

---

## 3. Reglas por entidad

Columnas en el orden del agente 03: `id`, campos propios, `created_at`, `updated_at`, `estado`, usuario responsable.

### 3.1 `users` *(se amplía la tabla de Laravel)*

| Columna | Tipo PostgreSQL | Nulo | Restricción | Origen |
|---|---|---|---|---|
| `id` | `BIGINT GENERATED BY DEFAULT AS IDENTITY` | No | PK | PRD 6.4.1 |
| `nombres` | `VARCHAR(100)` | No | | PRD 6.4.1 |
| `apellidos` | `VARCHAR(100)` | No | | PRD 6.4.1 |
| `ci` | `VARCHAR(20)` | No | `UNIQUE` | RN-09; HU-001 RN-02 |
| `email` | `VARCHAR(255)` | No | `UNIQUE` (índice sobre `LOWER(email)`) | RN-09; HU-001 RN-02 |
| `password` | `VARCHAR(255)` | No | Hash, nunca texto plano | NFR-004; HU-001 RN-04 |
| `rol` | `VARCHAR(5)` | No | `CHECK (rol IN ('ADM','SEG','SUPER'))` | FR-001; HU-001 RN-01 |
| `telefono` | `VARCHAR(20)` | Sí | | PRD 6.4.1 |
| `remember_token` | `VARCHAR(100)` | Sí | Se conserva de Laravel | Laravel |
| `created_at` | `TIMESTAMP(0)` | Sí | Fecha de registro | PRD 6.4.1 |
| `updated_at` | `TIMESTAMP(0)` | Sí | | Laravel |
| `estado` | `VARCHAR(8)` | No | `DEFAULT 'ACTIVO'`, `CHECK (estado IN ('ACTIVO','INACTIVO'))` | FR-016; HU-001 RN-03; RN-11 |

- **R-USR-01** — La columna `name` de Laravel se **reemplaza** por `nombres` y `apellidos`. El agente lo señala en un comentario SQL para que la migración y `User::$fillable` se ajusten.
- **R-USR-02** — `email_verified_at` no tiene respaldo en el PRD; se omite. Debe indicarse en un comentario.
- **R-USR-03** — `users` **no** lleva columna de usuario responsable: el PRD no exige registrar qué ADM creó a cada usuario.
- **R-USR-04** — Un usuario `INACTIVO` no puede iniciar sesión ni ser responsable (RN-11). Se aplica en Laravel; el SQL lo documenta con `COMMENT ON COLUMN users.estado`.

### 3.2 `clientes`

| Columna | Tipo | Nulo | Restricción | Origen |
|---|---|---|---|---|
| `id` | `BIGINT GENERATED BY DEFAULT AS IDENTITY` | No | PK | PRD 6.4.2 |
| `tipo_cliente` | `VARCHAR(8)` | No | `CHECK (tipo_cliente IN ('NATURAL','JURIDICO'))` | HU-002 RN-01 |
| `nombre_razon_social` | `VARCHAR(200)` | No | | HU-002 RN-02 |
| `ci_nit` | `VARCHAR(20)` | No | `UNIQUE` | RN-09; HU-002 RN-03 |
| `email` | `VARCHAR(255)` | Sí | | PRD 6.4.2 |
| `telefono` | `VARCHAR(20)` | Sí | | PRD 6.4.2 |
| `direccion` | `VARCHAR(255)` | Sí | | PRD 6.4.2 |
| `created_at` / `updated_at` | `TIMESTAMP(0)` | Sí | | PRD 6.4.2 |
| `estado` | `VARCHAR(8)` | No | `DEFAULT 'ACTIVO'`, `CHECK (estado IN ('ACTIVO','INACTIVO'))` | HU-002 RN-05; HU-016 RN-04 |

- **R-CLI-01** — Un único campo `ci_nit` cubre CI (natural) y NIT (jurídico); su significado lo define `tipo_cliente`. La unicidad es global sobre `ci_nit`. *(HU-002 RN-02, RN-03)*
- **R-CLI-02** — `clientes` no se relaciona con `users` ni tiene credenciales. *(RN-08)*
- **R-CLI-03** — No lleva columna de usuario responsable (no lo exige el PRD).
- **R-CLI-04** — Un cliente `INACTIVO` no se ofrece para nuevos documentos, pero sus documentos se conservan. Por eso la FK desde `documentos` es `RESTRICT`. *(HU-016 RN-04)*

### 3.3 `tipos_documento`

| Columna | Tipo | Nulo | Restricción | Origen |
|---|---|---|---|---|
| `id` | `BIGINT GENERATED BY DEFAULT AS IDENTITY` | No | PK | PRD 6.4.3 |
| `nombre` | `VARCHAR(100)` | No | `UNIQUE` (índice sobre `LOWER(nombre)`) | HU-014 RN-02 |
| `requiere_numero_poliza` | `BOOLEAN` | No | `DEFAULT FALSE` | HU-014 RN-03 |
| `created_at` / `updated_at` | `TIMESTAMP(0)` | Sí | | Convención |
| `estado` | `VARCHAR(8)` | No | `DEFAULT 'ACTIVO'`, `CHECK (estado IN ('ACTIVO','INACTIVO'))` | HU-014 RN-04 |

- **R-TIP-01** — Nombre de tabla en plural español `tipos_documento`; el modelo declara `protected $table = 'tipos_documento';` y la FK es `tipo_documento_id`.
- **R-TIP-02** — Un tipo `INACTIVO` no aparece para nuevos registros, pero los documentos existentes lo conservan → FK `RESTRICT`. *(HU-014 RN-04)*
- **R-TIP-03** — Editar o desactivar un tipo no modifica documentos existentes. *(HU-014 Integridad)*
- **R-TIP-04** — No lleva columna de usuario responsable (no lo exige el PRD).
- **R-TIP-05** — `database.sql` incluye un `INSERT` de los 4 tipos iniciales: Póliza, Certificado de seguro, Documento del cliente, Documento para renovación. *(PRD 6.4.3; HU-014 RN-01)*. `requiere_numero_poliza`: **Póliza = TRUE**; los otros tres, `FALSE` (confirmado por el estudiante el 2026-12-01).

### 3.4 `documentos`

| Columna | Tipo | Nulo | Restricción | Origen |
|---|---|---|---|---|
| `id` | `BIGINT GENERATED BY DEFAULT AS IDENTITY` | No | PK | PRD 6.4.4 |
| `codigo` | `VARCHAR(50)` | No | `UNIQUE` | RN-09; HU-003 RN-05 |
| `nombre` | `VARCHAR(200)` | No | | PRD 6.4.4 |
| `tipo_documento_id` | `BIGINT` | No | FK → `tipos_documento(id)` | FR-003 |
| `cliente_id` | `BIGINT` | No | FK → `clientes(id)` | FR-003 |
| `numero_poliza` | `VARCHAR(50)` | Sí | Obligatorio según el tipo (ver R-DOC-03) | HU-003 RN-02 |
| `fecha_vigencia` | `DATE` | No | | FR-004; HU-004 RN-01 |
| `fecha_vencimiento` | `DATE` | No | `CHECK (fecha_vencimiento > fecha_vigencia)` | RN-09; HU-004 RN-03 |
| `observaciones` | `TEXT` | Sí | | PRD 6.4.4 |
| `created_at` / `updated_at` | `TIMESTAMP(0)` | Sí | Fecha de registro | PRD 6.4.4 |
| `estado` | `VARCHAR(16)` | No | `CHECK (estado IN ('VIGENTE','PROXIMO_A_VENCER','VENCIDO'))`, **sin** `DEFAULT` | RN-01, RN-02 |
| `responsable_id` | `BIGINT` | No | FK → `users(id)` | RN-07; HU-003 RN-03 |
| `registrado_por_id` | `BIGINT` | No | FK → `users(id)` | PRD 6.4.4; HU-003 RN-06 |

Restricción adicional:
`UNIQUE (tipo_documento_id, cliente_id, fecha_vigencia, fecha_vencimiento)` *(RN-09; HU-003 RN-05)*

- **R-DOC-01** — `estado` **se almacena** (no es solo calculado al vuelo) porque: la revisión diaria lo actualiza (HU-007), el historial registra "estado anterior / nuevo" (HU-006 RN-05) y se filtra por estado en consultas y reportes (FR-005, FR-011).
- **R-DOC-02** — `estado` **no** tiene valor por defecto `VIGENTE`: Laravel lo calcula antes de insertar (RN-02; corrección explícita de `arreglo.md`). No se usa columna generada porque `CURRENT_DATE` no es inmutable en PostgreSQL.
- **R-DOC-03** — La obligatoriedad de `numero_poliza` depende de `tipos_documento.requiere_numero_poliza`. Como un `CHECK` no puede consultar otra tabla, se valida en Laravel (FormRequest) y se documenta con `COMMENT ON COLUMN`. No usar triggers para esto.
- **R-DOC-04** — `responsable_id` debe ser un usuario con `rol = 'SEG'` y `estado = 'ACTIVO'` al asignarse (RN-07, RN-11; HU-013 RN-02). Se valida en Laravel; se documenta con `COMMENT ON COLUMN`.
- **R-DOC-05** — `registrado_por_id` es la columna "usuario responsable del registro" (`id_usuario` del agente 03). Puede ser ADM o SEG. Nunca cambia (HU-015 RN-02).
- **R-DOC-06** — `responsable_id` y `registrado_por_id` son **dos relaciones distintas** con `users` y deben verse como dos líneas en el diagrama.
- **R-DOC-07** — El tipo y el cliente deben estar `ACTIVO` al registrar (PRD 6.4.4); se valida en Laravel.
- **R-DOC-08** — No se incluye columna para PDF adjunto (Por confirmar). Si se confirma, se añadirá `archivo_path VARCHAR(255) NULL` en una migración posterior.
- **R-DOC-09** — El cambio de responsable (HU-013) es una actualización de `responsable_id` + un evento en `historial_documentos`; no se crea tabla de asignaciones.

### 3.5 `renovaciones`

| Columna | Tipo | Nulo | Restricción | Origen |
|---|---|---|---|---|
| `id` | `BIGINT GENERATED BY DEFAULT AS IDENTITY` | No | PK | PRD 6.4.5 |
| `documento_id` | `BIGINT` | No | FK → `documentos(id)` | PRD 6.4.5 |
| `fecha_vigencia_anterior` | `DATE` | No | | RN-10; HU-009 RN-02 |
| `fecha_vencimiento_anterior` | `DATE` | No | | RN-10; HU-009 RN-02 |
| `fecha_vigencia_nueva` | `DATE` | No | | FR-009 |
| `fecha_vencimiento_nueva` | `DATE` | No | `CHECK (fecha_vencimiento_nueva > fecha_vigencia_nueva)` | HU-009 RN-03 |
| `observaciones` | `TEXT` | Sí | | PRD 6.4.5 |
| `created_at` | `TIMESTAMP(0)` | No | `DEFAULT CURRENT_TIMESTAMP` — fecha de renovación | PRD 6.4.5 |
| `usuario_id` | `BIGINT` | No | FK → `users(id)` — quien renovó | PRD 6.4.5 |

- **R-REN-01** — Sin `updated_at` ni `estado`: la renovación es inmutable. *(R-GEN-08; HU-009 RN-06)*
- **R-REN-02** — Las fechas anteriores se copian del documento en la misma transacción en que se actualizan sus fechas. *(HU-009 Integridad)*
- **R-REN-03** — Cardinalidad `documentos 1 — 0..N renovaciones`.

### 3.6 `alertas`

| Columna | Tipo | Nulo | Restricción | Origen |
|---|---|---|---|---|
| `id` | `BIGINT GENERATED BY DEFAULT AS IDENTITY` | No | PK | PRD 6.4.6 |
| `documento_id` | `BIGINT` | No | FK → `documentos(id)` | PRD 6.4.6 |
| `umbral` | `SMALLINT` | No | `CHECK (umbral IN (30, 15, 7))` | RN-03; HU-008 RN-01 |
| `fecha_vencimiento_ciclo` | `DATE` | No | Fecha de vencimiento del ciclo alertado | PRD 6.4.6; RN-04 |
| `created_at` | `TIMESTAMP(0)` | No | `DEFAULT CURRENT_TIMESTAMP` — fecha de generación | PRD 6.4.6 |
| `updated_at` | `TIMESTAMP(0)` | Sí | Última transferencia o invalidación | PRD 6.4.6 (v0.6); SOL-02, SOL-03 |
| `estado` | `VARCHAR(10)` | No | `CHECK (estado IN ('ACTIVA','INVALIDADA'))`, `DEFAULT 'ACTIVA'` | PRD RN-04 (v0.6); SOL-03 |
| `destinatario_id` | `BIGINT` | No | FK → `users(id)` — responsable actual mientras la alerta está pendiente | RN-05; HU-008 RN-03; SOL-02 |

Restricción adicional:
`UNIQUE (documento_id, umbral, fecha_vencimiento_ciclo) WHERE estado = 'ACTIVA'` (índice único parcial) *(RN-04; HU-008 RN-02; SOL-03)*

- **R-ALE-01** — El índice único parcial es la garantía en base de datos de "una alerta **activa** por documento, umbral y ciclo". El proceso diario usa `INSERT ... ON CONFLICT (documento_id, umbral, fecha_vencimiento_ciclo) WHERE estado = 'ACTIVA' DO NOTHING`, lo que lo hace idempotente (RN-06, SOL-04). Las alertas `INVALIDADA` no bloquean la regeneración si una corrección vuelve a una fecha ya usada.
- **R-ALE-02** — Al renovar (nueva fecha de vencimiento) cambia `fecha_vencimiento_ciclo` y las alertas pueden volver a generarse sin violar la unicidad. *(RN-04; HU-009 RN-05)*. Si una modificación corrige la fecha de vencimiento, además, las alertas `ACTIVA` del ciclo anterior pasan a `INVALIDADA` en la misma transacción (PRD RN-04 v0.6, HU-015 RN-06, SOL-03). Guardar la misma fecha no cambia nada.
- **R-ALE-03** — `destinatario_id` se fija al generar la alerta. Al reasignar el documento, las alertas `ACTIVA` del ciclo actual (pendientes) pasan al nuevo responsable en la misma transacción que la reasignación; las de ciclos anteriores conservan su destinatario. Los id de las alertas transferidas se registran en `historial_documentos.detalle` del evento `REASIGNACION`. *(PRD RN-05 v0.6; HU-013 RN-03; SOL-02)*
- **R-ALE-04** — `estado` (`ACTIVA` / `INVALIDADA`) y `updated_at` se añaden por SOL-02 y SOL-03. Una alerta nunca se elimina ni se reactiva. No se incluye `leida` ni `leida_at` (Por confirmar, PRD 10.5).
- **R-ALE-05** — Las alertas no son estados; `umbral` nunca se escribe en `documentos.estado`. *(RN-03; HU-006 RN-04)*
- **R-ALE-06** — Los clientes no reciben alertas: `destinatario_id` solo referencia `users`. *(HU-008 RN-06)*

### 3.7 `historial_documentos`

| Columna | Tipo | Nulo | Restricción | Origen |
|---|---|---|---|---|
| `id` | `BIGINT GENERATED BY DEFAULT AS IDENTITY` | No | PK | PRD 6.4.7 |
| `documento_id` | `BIGINT` | No | FK → `documentos(id)` | PRD 6.4.7 |
| `evento` | `VARCHAR(15)` | No | `CHECK (evento IN ('REGISTRO','CAMBIO_ESTADO','RENOVACION','REASIGNACION','MODIFICACION'))` | PRD 6.4.7; HU-010 RN-01 |
| `estado_anterior` | `VARCHAR(16)` | Sí | Mismo `CHECK` que `documentos.estado` | PRD 6.4.7 |
| `estado_nuevo` | `VARCHAR(16)` | Sí | Mismo `CHECK` que `documentos.estado` | PRD 6.4.7 |
| `renovacion_id` | `BIGINT` | Sí | FK → `renovaciones(id)`; obligatorio si `evento = 'RENOVACION'` | HU-010 |
| `responsable_anterior_id` | `BIGINT` | Sí | FK → `users(id)`; obligatorio si `evento = 'REASIGNACION'` | HU-013 RN-04 |
| `responsable_nuevo_id` | `BIGINT` | Sí | FK → `users(id)`; obligatorio si `evento = 'REASIGNACION'` | HU-013 RN-04 |
| `detalle` | `JSONB` | Sí | Campos modificados con valor anterior y nuevo | HU-015 RN-04 |
| `created_at` | `TIMESTAMP(0)` | No | `DEFAULT CURRENT_TIMESTAMP` — fecha y hora del evento | PRD 6.4.7 |
| `usuario_id` | `BIGINT` | Sí | FK → `users(id)`; `NULL` = "Sistema" | PRD 6.4.7 |

Restricciones `CHECK` adicionales:

- `evento <> 'REASIGNACION' OR (responsable_anterior_id IS NOT NULL AND responsable_nuevo_id IS NOT NULL AND responsable_anterior_id <> responsable_nuevo_id)` *(HU-013 RN-02, RN-04)*
- `evento <> 'RENOVACION' OR renovacion_id IS NOT NULL`
- `evento <> 'CAMBIO_ESTADO' OR (estado_nuevo IS NOT NULL AND estado_anterior IS DISTINCT FROM estado_nuevo)` *(HU-006 RN-05: si el estado no cambia, no se registra)*
- `evento <> 'REGISTRO' OR (estado_anterior IS NULL AND estado_nuevo IS NOT NULL)`

Reglas:

- **R-HIS-01** — `usuario_id` es `NULL` solo cuando el evento lo produce el proceso automático (revisión diaria). Para `REGISTRO`, `RENOVACION`, `REASIGNACION` y `MODIFICACION` es obligatorio: `CHECK (evento = 'CAMBIO_ESTADO' OR usuario_id IS NOT NULL)`.
- **R-HIS-02** — `JSONB` en `detalle` está justificado: los campos modificados varían en cada evento `MODIFICACION` (HU-015 RN-04). No se usa `JSONB` en ninguna otra columna.
- **R-HIS-03** — Inmutable: sin `updated_at` ni `estado`. *(RN-10; HU-010 RN-03)*
- **R-HIS-04** — El orden cronológico de la consulta (FR-010) se apoya en el índice `(documento_id, created_at)`.

---

## 4. Relaciones y cardinalidades

| Relación | Cardinalidad | FK | `ON DELETE` | Origen |
|---|---|---|---|---|
| `tipos_documento` → `documentos` | 1 : 0..N | `documentos.tipo_documento_id` | `RESTRICT` | FR-003, HU-014 RN-04 |
| `clientes` → `documentos` | 1 : 0..N | `documentos.cliente_id` | `RESTRICT` | FR-002, HU-016 RN-04 |
| `users` (responsable) → `documentos` | 1 : 0..N | `documentos.responsable_id` | `RESTRICT` | RN-07 |
| `users` (registró) → `documentos` | 1 : 0..N | `documentos.registrado_por_id` | `RESTRICT` | PRD 6.4.4 |
| `documentos` → `renovaciones` | 1 : 0..N | `renovaciones.documento_id` | `RESTRICT` | FR-009 |
| `users` → `renovaciones` | 1 : 0..N | `renovaciones.usuario_id` | `RESTRICT` | PRD 6.4.5 |
| `documentos` → `alertas` | 1 : 0..N (máx. 3 por ciclo) | `alertas.documento_id` | `RESTRICT` | FR-008, RN-04 |
| `users` → `alertas` | 1 : 0..N | `alertas.destinatario_id` | `RESTRICT` | RN-05 |
| `documentos` → `historial_documentos` | 1 : 1..N (siempre existe `REGISTRO`) | `historial_documentos.documento_id` | `RESTRICT` | FR-010, HU-003 RN-06 |
| `users` → `historial_documentos` | 0..1 : 0..N | `historial_documentos.usuario_id` | `RESTRICT` | PRD 6.4.7 |
| `users` → `historial_documentos` (resp. anterior / nuevo) | 0..1 : 0..N | `responsable_anterior_id`, `responsable_nuevo_id` | `RESTRICT` | HU-013 RN-04 |
| `renovaciones` → `historial_documentos` | 1 : 0..1 | `historial_documentos.renovacion_id` | `RESTRICT` | HU-010 |

- **R-REL-01** — Todas las FK usan `ON UPDATE NO ACTION` (los `id` no se modifican) y `ON DELETE RESTRICT` (R-GEN-03).
- **R-REL-02** — Las FK se declaran con nombre explícito: `fk_{tabla}_{columna}`. Las PK usan el nombre que genera Laravel: `{tabla}_pkey`.
- **R-REL-03** — No existen relaciones 1:1 obligatorias ni N:M.

---

## 5. Reglas de negocio: dónde se garantizan

El agente debe aplicar en la base de datos todo lo que PostgreSQL puede garantizar por sí mismo, y documentar con `COMMENT ON` lo que queda en Laravel.

| Regla | Base de datos | Laravel | Origen |
|---|---|---|---|
| Vencimiento posterior a vigencia | `CHECK` en `documentos` y `renovaciones` | FormRequest (mensaje al usuario) | RN-09 |
| Código de documento único | `UNIQUE` | Validación `unique` | RN-09 |
| Sin documentos duplicados (tipo, cliente, fechas) | `UNIQUE` compuesto | Validación | RN-09 |
| CI y correo de usuario únicos; CI/NIT de cliente único | `UNIQUE` | Validación | RN-09 |
| Nombre de tipo único | `UNIQUE` sobre `LOWER(nombre)` | Validación | HU-014 RN-02 |
| Roles, estados, tipo de cliente, umbrales, eventos | `CHECK` | Enum de PHP opcional | PRD 3.2, 6.4 |
| Una alerta activa por documento, umbral y ciclo | `UNIQUE` parcial (`WHERE estado = 'ACTIVA'`) | `ON CONFLICT ... DO NOTHING`; recuperación del umbral más urgente | RN-04, RN-06 |
| Transferir alertas pendientes al reasignar; invalidarlas al corregir el vencimiento | `CHECK` de `estado` | Servicio en la misma transacción | RN-04, RN-05 (SOL-02, SOL-03) |
| No desactivar un SEG con documentos asignados | — | Servicio / FormRequest | RN-11 (SOL-02) |
| Estado calculado (31 / 30 / 0 / −1 días) | `CHECK` de dominio | Cálculo en servicio + revisión diaria | RN-01, RN-02 |
| Número de póliza según tipo | — | FormRequest | HU-003 RN-02 |
| Responsable = SEG activo | — | Servicio / FormRequest | RN-07, RN-11 |
| Tipo y cliente activos al registrar | — | FormRequest | PRD 6.4.4 |
| Historial y renovaciones no editables | Sin `updated_at`; sin rutas de edición | Modelo sin `update`/`delete` | RN-10 |
| Operaciones atómicas | Transacción | `DB::transaction()` | HU Integridad |
| Permisos por rol (RBAC) | — | Policies / middleware en la API | FR-012, NFR-002 |
| Contraseña cifrada | `VARCHAR(255)` | `Hash::make` / cast `hashed` | NFR-004 |

- **R-NEG-01** — No se implementan triggers ni procedimientos almacenados: la lógica de negocio queda en Laravel (servicios, FormRequests, Policies y el programador de tareas), y la base de datos garantiza dominio, unicidad e integridad referencial.

---

## 6. Índices

Además de los índices de PK y `UNIQUE`:

| Índice | Motivo | Origen |
|---|---|---|
| `documentos (fecha_vencimiento)` | Revisión diaria de umbrales y filtros por fecha | FR-005, FR-007 |
| `documentos (estado)` | Filtros y reportes por estado | FR-005, FR-011 |
| `documentos (responsable_id)` | Visibilidad SEG, reporte por responsable | FR-005, FR-011, HU-005 RN-02 |
| `documentos (cliente_id)` | Filtro y reporte por cliente | FR-005, FR-011 |
| `documentos (tipo_documento_id)` | Filtro por tipo | FR-005 |
| `documentos (registrado_por_id)` | Integridad de FK | Convención |
| `renovaciones (documento_id)` | Historial y reporte de renovaciones | FR-010, FR-011 |
| `alertas (destinatario_id, created_at)` | Alertas propias del SEG | FR-008, HU-008 RN-04 |
| `historial_documentos (documento_id, created_at)` | Historial en orden cronológico | FR-010 |
| `users (rol, estado)` | Selección de SEG activos para asignar/reasignar | RN-07, FR-013 |
| `UNIQUE users (LOWER(email))` | Inicio de sesión sin distinguir mayúsculas | HU-001 RN-02 |

- **R-IDX-01** — Nombres: `idx_{tabla}_{columnas}` y `uq_{tabla}_{columnas}`.
- **R-IDX-02** — Cada FK debe tener un índice (PostgreSQL no los crea automáticamente).

---

## 7. Reglas Laravel / Eloquent

- **R-LAR-01** — Las FK hacia `users` usan nombres descriptivos (`responsable_id`, `registrado_por_id`, `usuario_id`, `destinatario_id`, `responsable_anterior_id`, `responsable_nuevo_id`), no `user_id`. Cada relación declara la clave: `belongsTo(User::class, 'responsable_id')`.
- **R-LAR-02** — `Renovacion`, `Alerta` y `HistorialDocumento` declaran `const UPDATED_AT = null;`.
- **R-LAR-03** — `TipoDocumento` declara `protected $table = 'tipos_documento';`; `HistorialDocumento` declara `protected $table = 'historial_documentos';`; `Renovacion` declara `protected $table = 'renovaciones';` (el pluralizador inglés de Laravel no genera estos nombres).
- **R-LAR-04** — Relaciones a declarar:
  - `User`: `hasMany(Documento, 'responsable_id')`, `hasMany(Documento, 'registrado_por_id')`, `hasMany(Alerta, 'destinatario_id')`.
  - `Cliente`, `TipoDocumento`: `hasMany(Documento)`.
  - `Documento`: `belongsTo` tipo, cliente, responsable, registradoPor; `hasMany` renovaciones, alertas, historial.
  - `Renovacion`, `Alerta`, `HistorialDocumento`: `belongsTo(Documento)` y `belongsTo(User, '<fk>')`.
- **R-LAR-05** — `historial_documentos.detalle` se castea a `array`.
- **R-LAR-06** — El script debe poder traducirse 1:1 a migraciones: `id()`, `foreignId(...)->constrained(...)->restrictOnDelete()`, `timestamps()` o `timestamp('created_at')->useCurrent()` en las tablas inmutables.
- **R-LAR-07** — Si se usa Laravel Sanctum para autenticar la API REST interna, su tabla `personal_access_tokens` es del framework y sigue la regla D-03.

---

## 8. Reglas del diagrama ER

- **R-DIA-01** — Incluir exactamente las 7 tablas de la sección 2, con los mismos nombres de tabla y columna que `database.sql`.
- **R-DIA-02** — Diferenciar visualmente: tablas principales (`users`, `clientes`, `documentos`), catálogo (`tipos_documento`) y tablas de registro histórico (`renovaciones`, `alertas`, `historial_documentos`; las dos primeras y el historial no se eliminan, y solo `alertas` admite cambios de estado y destinatario). Incluir leyenda.
- **R-DIA-03** — Marcar `PK`, `FK` y `UQ`; indicar las restricciones `UNIQUE` compuestas en `documentos` y `alertas`.
- **R-DIA-04** — Dibujar `documentos` en el centro; las múltiples relaciones con `users` deben llevar etiqueta de rol (`responsable`, `registró`, `renovó`, `destinatario`, `actor`, `resp. anterior`, `resp. nuevo`).
- **R-DIA-05** — Cardinalidades en notación pata de gallo (crow's foot), según la tabla de la sección 4.
- **R-DIA-06** — Mostrar los dominios `CHECK` relevantes junto a la columna (por ejemplo `estado: VIGENTE | PROXIMO_A_VENCER | VENCIDO`).
- **R-DIA-07** — No dibujar tablas del framework (D-03) ni entidades prohibidas (sección 2).

---

## 9. Supuestos y pendientes que afectan al modelo

El agente debe listar estos puntos en un bloque de comentarios al inicio de `database.sql`.

| # | Pendiente | Tratamiento en el modelo | Origen |
|---|---|---|---|
| P-01 | Archivo adjunto PDF | No se modela (R-DOC-08) | PRD 10.2; HU-003, HU-015 |
| P-02 | Marcar alertas como leídas | No se modela (R-ALE-04) | PRD 10.5; HU-008 |
| P-03 | `requiere_numero_poliza` de los tipos iniciales distintos de Póliza | **Confirmado** `FALSE` (R-TIP-05) | Estudiante, 2026-12-01 |
| P-04 | Corrección de vencimiento reinicia alertas | **Resuelto (SOL-03):** se invalidan las pendientes (`estado`) y se regeneran; índice único parcial (R-ALE-01, R-ALE-02) | HU-015, PRD RN-04 |
| P-05 | Alertas ya generadas tras una reasignación | **Resuelto (SOL-02):** las pendientes se transfieren (R-ALE-03) | HU-013, PRD RN-05 |
| P-06 | SEG consulta documentos ajenos | **Resuelto (SOL-01):** no; sin impacto en el esquema (regla de API) | PRD 3.2 |
| P-07 | Recuperación de umbrales omitidos | **Resuelto (SOL-04):** sin columnas nuevas; idempotencia por el índice único parcial | PRD RN-06 |
| P-08 | Exportación de reportes | Sin impacto en el esquema | PRD 10.4 |
| P-09 | Política de contraseñas, último ADM activo, desactivar SEG con documentos | Sin impacto en el esquema (reglas de Laravel). Desactivar SEG con documentos: **Resuelto (SOL-02)**, se impide | HU-001, HU-012, HU-016 |
| P-11 | Bloqueo excepcional de acceso con seguimiento del supervisor | Propuesta pendiente (PRD RN-11): no se modela hasta definirla | SOL-02 |
| P-10 | Política de eliminación | Se aplica "desactivar, no eliminar" (R-GEN-03) | PRD 6.4.8 |

---

## 10. Lista de verificación específica del proyecto

Además de las 10 validaciones del agente 03, comprobar:

1. Hay 7 tablas y ninguna de las entidades prohibidas.
2. `users` es la tabla de Laravel ampliada; no existe `usuarios`.
3. `documentos.estado` tiene `CHECK` con 3 valores y **no** tiene `DEFAULT`.
4. Existe `CHECK (fecha_vencimiento > fecha_vigencia)` en `documentos` y su equivalente en `renovaciones`.
5. Existen `UNIQUE (codigo)` y `UNIQUE (tipo_documento_id, cliente_id, fecha_vigencia, fecha_vencimiento)` en `documentos`.
6. Existe el índice único parcial `(documento_id, umbral, fecha_vencimiento_ciclo) WHERE estado = 'ACTIVA'` en `alertas`, con `CHECK (umbral IN (30,15,7))` y `CHECK (estado IN ('ACTIVA','INVALIDADA'))`.
7. `documentos` tiene dos FK distintas a `users` (`responsable_id`, `registrado_por_id`), ambas `NOT NULL`.
8. `renovaciones` e `historial_documentos` no tienen `updated_at`; `alertas` sí lo tiene (R-ALE-04).
9. Ninguna FK tiene `CASCADE` ni `SET NULL`.
10. `historial_documentos.evento` admite exactamente los 5 eventos de PRD 6.4.7.
11. Se insertan los 4 tipos de documento iniciales y nada más.
12. Todo lo que no garantiza la base de datos (sección 5) aparece en un `COMMENT ON`.
13. El orden del script permite ejecutarlo sin errores: `users` → `clientes` → `tipos_documento` → `documentos` → `renovaciones` → `alertas` → `historial_documentos` → índices → comentarios → datos de catálogo.
14. No se afirma que el script se ejecutó en PostgreSQL si no se hizo.
