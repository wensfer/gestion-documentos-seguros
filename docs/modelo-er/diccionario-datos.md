# Diccionario de datos

**Sistema:** Gestión y seguimiento de documentos en empresas aseguradoras
**Motor:** PostgreSQL 18 (probado en 18.6; requiere 12 o superior) · convenciones de Laravel
**Fuente física:** `database/schema.sql` · **Datos de prueba:** `database/seed.sql`
**Diagrama:** `docs/modelo-er/diagrama-er.png` (imagen) · `docs/modelo-er/diagrama-er.mmd` (fuente Mermaid, notación Crow's Foot) · `diagrama-er.svg`
**Requisitos:** PRD v0.9 (`docs/PRD.md`) · HU-001 a HU-017 (`docs/historias-usuario.md`)
**Fecha:** 2026-12-02

Convenciones: `TIMESTAMP(0)` = `TIMESTAMP(0) WITHOUT TIME ZONE`. Valores de dominio en MAYÚSCULAS sin tildes; la interfaz muestra la etiqueta legible. Todas las FK son `ON DELETE RESTRICT ON UPDATE NO ACTION`: nada se elimina, se desactiva (PRD 6.4.8). Las tablas propias de Laravel (`sessions`, `password_reset_tokens`, `jobs`, etc.) no se documentan aquí.

## Resumen de tablas

| Tabla | Tipo | Descripción | Requisitos |
|---|---|---|---|
| `users` | Principal | Usuarios del sistema (ADM, SEG, SUPER) | RF-01, RF-12, RF-16 |
| `clientes` | Principal | Personas naturales o jurídicas dueñas de los documentos; sin acceso al sistema | RF-02, RF-16 |
| `tipos_documento` | Catálogo | Tipos de documento administrables | RF-14 |
| `documentos` | Principal | Documentos de seguros con fechas, estado calculado y responsable | RF-03…RF-06, RF-13, RF-15 |
| `renovaciones` | Histórico inmutable | Renovaciones con fechas anteriores y nuevas | RF-09 |
| `alertas` | Histórico (no se elimina; cambia estado y destinatario) | Alertas de vencimiento a 30, 15 y 7 días | RF-07, RF-08 |
| `historial_documentos` | Histórico inmutable | Eventos de cada documento | RF-10 |
| `archivos_documento` | Histórico inmutable | Copias digitales (PDF, JPG, PNG) que respaldan cada documento | RF-17 |
| `eventos_seguridad` | Registro (solo inserción; depurado por retención) | Inicios de sesión, bloqueos y accesos denegados | RNF-09 |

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
| `password` | `VARCHAR(255)` | No | — | | Hash de la contraseña; nunca se muestra | RNF-04 |
| `rol` | `VARCHAR(5)` | No | — | `CHECK IN ('ADM','SEG','SUPER')` | Rol del usuario | RF-01 |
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
| `tipo_documento_id` | `BIGINT` | No | — | FK → `tipos_documento.id` | Tipo (activo al registrar) | RF-03 |
| `cliente_id` | `BIGINT` | No | — | FK → `clientes.id` | Cliente (activo al registrar) | RF-03 |
| `numero_poliza` | `VARCHAR(50)` | Sí | — | | Obligatorio si el tipo lo requiere (Laravel) | HU-003 RN-02 |
| `fecha_vigencia` | `DATE` | No | — | | Inicio de vigencia | RF-04 |
| `fecha_vencimiento` | `DATE` | No | — | `CHECK (fecha_vencimiento > fecha_vigencia)` | Vencimiento del ciclo actual. Su corrección efectiva reinicia las alertas | RF-04, RN-04, SOL-03 |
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
| `fecha_vigencia_nueva` | `DATE` | No | — | | Nueva vigencia | RF-09 |
| `fecha_vencimiento_nueva` | `DATE` | No | — | `CHECK (fecha_vencimiento_nueva > fecha_vigencia_nueva)` | Nuevo vencimiento; abre un nuevo ciclo de alertas | RF-09, RN-04 |
| `observaciones` | `TEXT` | Sí | — | | Observaciones | PRD 6.4.5 |
| `created_at` | `TIMESTAMP(0)` | No | `CURRENT_TIMESTAMP` | | Fecha de la renovación | PRD 6.4.5 |
| `usuario_id` | `BIGINT` | No | — | FK → `users.id` | Usuario que renovó | PRD 6.4.5 |

Una **corrección** de fechas (RF-15) no crea filas en esta tabla (RN-12, SOL-03).

## 6. `alertas`

No se elimina. Solo cambian `destinatario_id` (transferencia de pendientes al reasignar), `estado` (invalidación al corregir el vencimiento) y `correo_enviado_at` (una sola vez, al avisar por correo). Modelo Eloquent: `Alerta`.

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
| `correo_enviado_at` | `TIMESTAMP(0)` | Sí | — | | Fecha y hora del aviso por correo al destinatario. NULL = todavía no se avisó; la revisión diaria envía los pendientes y reintenta los fallidos | RF-18, RN-15, SOL-17 |

**Alerta pendiente:** `estado = 'ACTIVA'` y `fecha_vencimiento_ciclo = documentos.fecha_vencimiento` (ciclo actual).

Índices:
- `uq_alertas_documento_umbral_ciclo`: **único parcial** `(documento_id, umbral, fecha_vencimiento_ciclo) WHERE estado = 'ACTIVA'`. Garantiza una alerta activa por umbral y ciclo y hace idempotente la revisión diaria (RN-04, RN-06, SOL-04).
- `idx_alertas_documento_id_ciclo (documento_id, fecha_vencimiento_ciclo)`.
- `idx_alertas_destinatario_id_created_at (destinatario_id, created_at)`: alertas propias del SEG.

Reglas de proceso (Laravel):
- **Revisión diaria (RN-06, SOL-04):** si 0 ≤ días ≤ 30, generar la alerta del umbral más urgente alcanzado (el menor de 30/15/7 que sea ≥ días) si no existe activa en el ciclo. No se generan umbrales menos urgentes ya superados ni alertas para vencidos.
- **Aviso por correo (RF-18, RN-15, SOL-17):** al final de la revisión diaria, enviar el correo de cada alerta pendiente con `correo_enviado_at` NULL cuyo destinatario esté activo, y guardar la fecha del envío. Un fallo del correo no detiene la revisión.
- **Reasignación (RN-05, SOL-02):** actualizar `destinatario_id` de las alertas pendientes en la misma transacción que `documentos.responsable_id` y el evento `REASIGNACION`.
- **Corrección del vencimiento (RN-04, RN-12, SOL-03):** si la fecha cambia, poner `INVALIDADA` las alertas pendientes del ciclo anterior en la misma transacción que la modificación. Si la fecha no cambia, no hacer nada.
- **Renovación (RN-04, RN-12, SOL-11):** en la misma transacción que crea el registro de `renovaciones`, poner `INVALIDADA` las alertas `ACTIVA` del ciclo que se cierra.

## 7. `historial_documentos`

Inmutable: sin `updated_at`. Modelo Eloquent: `HistorialDocumento` (`UPDATED_AT = null`).

| Columna | Tipo | Nulo | Por defecto | Restricciones | Descripción | Origen |
|---|---|---|---|---|---|---|
| `id` | `BIGINT IDENTITY` | No | — | PK | Identificador | PRD 6.4.7 |
| `documento_id` | `BIGINT` | No | — | FK → `documentos.id` | Documento | PRD 6.4.7 |
| `evento` | `VARCHAR(15)` | No | — | `CHECK IN ('REGISTRO','CAMBIO_ESTADO','RENOVACION','REASIGNACION','MODIFICACION','DIGITALIZACION')` | Tipo de evento | PRD 6.4.7 |
| `estado_anterior` | `VARCHAR(16)` | Sí | — | `CHECK` dominio de estados | Estado antes del evento | PRD 6.4.7 |
| `estado_nuevo` | `VARCHAR(16)` | Sí | — | `CHECK` dominio de estados | Estado después del evento | PRD 6.4.7 |
| `renovacion_id` | `BIGINT` | Sí | — | FK → `renovaciones.id`; obligatorio si `RENOVACION` | Renovación asociada | RF-10 |
| `responsable_anterior_id` | `BIGINT` | Sí | — | FK → `users.id`; obligatorio si `REASIGNACION` | Responsable anterior (historial de asignaciones) | RF-13, SOL-02 |
| `responsable_nuevo_id` | `BIGINT` | Sí | — | FK → `users.id`; obligatorio y distinto del anterior si `REASIGNACION` | Nuevo responsable | RF-13 |
| `detalle` | `JSONB` | Sí | — | | `MODIFICACION`: campos con valor anterior y nuevo, más id de las alertas invalidadas. `REASIGNACION`: id de las alertas transferidas | HU-015 RN-04, SOL-02, SOL-03 |
| `created_at` | `TIMESTAMP(0)` | No | `CURRENT_TIMESTAMP` | | Fecha y hora del evento | PRD 6.4.7 |
| `usuario_id` | `BIGINT` | Sí | — | FK → `users.id`; NULL solo en `CAMBIO_ESTADO` | Autor; NULL = "Sistema" | PRD 6.4.7 |

Restricciones `CHECK` por evento: `REGISTRO` (sin estado anterior), `CAMBIO_ESTADO` (estado distinto), `RENOVACION` (con `renovacion_id`), `REASIGNACION` (responsables distintos), autor obligatorio salvo `CAMBIO_ESTADO`.

Acceso (SOL-01): el SEG solo consulta el historial de documentos que tiene asignados actualmente. Tras una reasignación, el nuevo responsable ve todos los eventos, incluidos los anteriores.

## 8. `archivos_documento`

Copias digitales de respaldo (RF-17, RN-14, SOL-16). Inmutable: sin `updated_at`; no se modifica ni se elimina. Modelo Eloquent: `ArchivoDocumento`. El archivo se guarda en el disco privado `documentos` de Laravel (`storage/app/private/documentos`), fuera del directorio público; esta tabla guarda sus metadatos.

| Columna | Tipo | Nulo | Por defecto | Restricciones | Descripción | Origen |
|---|---|---|---|---|---|---|
| `id` | `BIGINT IDENTITY` | No | — | PK | Identificador | PRD 6.4.9 |
| `documento_id` | `BIGINT` | No | — | FK → `documentos.id` | Documento al que respalda | PRD 6.4.9 |
| `nombre_original` | `VARCHAR(255)` | No | — | | Nombre del archivo tal como se subió | PRD 6.4.9 |
| `ruta` | `VARCHAR(500)` | No | — | `UNIQUE` (`uq_archivos_documento_ruta`) | Ruta interna `{documento_id}/{uuid}.{ext}`; nunca se expone en la API | RN-14 |
| `tipo_mime` | `VARCHAR(100)` | No | — | `CHECK IN ('application/pdf','image/jpeg','image/png')` | Formato del archivo | RN-14 |
| `tamano_bytes` | `BIGINT` | No | — | `CHECK (tamano_bytes > 0 AND tamano_bytes <= 10485760)` | Tamaño; máximo 10 MB | RN-14 |
| `hash_sha256` | `CHAR(64)` | No | — | `UNIQUE (documento_id, hash_sha256)` | Huella del contenido: integridad del respaldo y control de duplicados | RN-14 |
| `descripcion` | `VARCHAR(255)` | Sí | — | | Descripción opcional ("Póliza firmada") | PRD 6.4.9 |
| `created_at` | `TIMESTAMP(0)` | No | `CURRENT_TIMESTAMP` | | Fecha de digitalización | PRD 6.4.9 |
| `usuario_id` | `BIGINT` | No | — | FK → `users.id` | ADM o SEG responsable que subió el archivo | RN-14 |

Índices: `uq_archivos_documento_documento_hash (documento_id, hash_sha256)` también lista las copias de un documento; `idx_archivos_documento_usuario_id (usuario_id)` para la FK.

## 9. `eventos_seguridad`

Eventos de seguridad (RNF-09, HU-020). Solo inserción: sin `updated_at`; la API no los modifica ni los borra. La tarea diaria `model:prune` depura los que superan la retención (365 días por defecto, mínimo 30). Modelo Eloquent: `EventoSeguridad`. Se crea con la migración `2026_12_16_000001`; todavía no está en `schema.sql` ni en el diagrama ER.

| Columna | Tipo | Nulo | Por defecto | Restricciones | Descripción | Origen |
|---|---|---|---|---|---|---|
| `id` | `BIGINT` | No | autoincremental | PK | Identificador | HU-020 |
| `tipo` | `VARCHAR(20)` | No | — | `CHECK IN ('LOGIN_EXITOSO','LOGIN_FALLIDO','LOGIN_BLOQUEADO','ACCESO_DENEGADO')` (`ck_eventos_seguridad_tipo`) | Tipo de evento | RN-01 de HU-020 |
| `usuario_id` | `BIGINT` | Sí | — | FK → `users.id` | Nulo si el correo intentado no es de ningún usuario | RN-02 de HU-020 |
| `correo` | `VARCHAR(255)` | Sí | — | | Correo intentado, en minúsculas | RN-02 de HU-020 |
| `ip` | `VARCHAR(45)` | Sí | — | | IP del cliente | RN-02 de HU-020 |
| `metodo` | `VARCHAR(10)` | No | — | | Método HTTP | RN-02 de HU-020 |
| `ruta` | `VARCHAR(255)` | No | — | | Ruta sin parámetros de consulta | RN-02 de HU-020 |
| `created_at` | `TIMESTAMP(0)` | No | `CURRENT_TIMESTAMP` | | Fecha y hora del evento | RN-02 de HU-020 |

Índices: `idx_eventos_seguridad_created_at`, `idx_eventos_seguridad_tipo_created_at (tipo, created_at)` e `idx_eventos_seguridad_usuario_id`.

## Relaciones

| Relación | Cardinalidad | FK |
|---|---|---|
| `clientes` → `documentos` | 1 : 0..N | `documentos.cliente_id` |
| `tipos_documento` → `documentos` | 1 : 0..N | `documentos.tipo_documento_id` |
| `users` → `documentos` (responsable / registró) | 1 : 0..N | `responsable_id`, `registrado_por_id` |
| `documentos` → `renovaciones` | 1 : 0..N | `renovaciones.documento_id` |
| `documentos` → `alertas` | 1 : 0..N (máx. 3 **activas** por ciclo) | `alertas.documento_id` |
| `documentos` → `historial_documentos` | 1 : 1..N | `historial_documentos.documento_id` |
| `documentos` → `archivos_documento` | 1 : 0..N | `archivos_documento.documento_id` |
| `users` → `archivos_documento` (subió) | 1 : 0..N | `archivos_documento.usuario_id` |
| `users` → `renovaciones` / `alertas` / `historial_documentos` | 1 : 0..N | `usuario_id`, `destinatario_id`, `responsable_*_id`, `usuario_id` |
| `renovaciones` → `historial_documentos` | 1 : 0..1 | `historial_documentos.renovacion_id` |
| `users` → `eventos_seguridad` | 1 : 0..N | `eventos_seguridad.usuario_id` (opcional) |

## Tablas técnicas de Laravel (no forman parte del modelo de negocio)

`schema.sql` crea solo las 7 tablas del negocio. Laravel crea con sus migraciones `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations` y `personal_access_tokens` (tokens de sesión de Sanctum, RNF-08). No guardan datos del negocio y no aparecen en el diagrama.

## Justificación de la normalización

El modelo está en **tercera forma normal (3FN)**, con cuatro decisiones de desnormalización controlada que se justifican abajo.

### Primera forma normal (1FN)

- Cada columna guarda un solo valor atómico: no hay listas ni grupos repetidos. Por ejemplo, las alertas de 30, 15 y 7 días son filas de `alertas`, no tres columnas en `documentos`; las renovaciones son filas de `renovaciones`, no columnas "fecha_renovacion_1, 2…".
- Cada tabla tiene clave primaria (`id`, identidad).
- **Excepción justificada:** `historial_documentos.detalle` es `JSONB`. Guarda el antes y el después de los campos que cambiaron en una modificación (y los id de alertas afectadas). Es un registro de auditoría: los campos que cambian varían en cada evento, nunca se filtra ni se actualiza por su contenido y se muestra completo. Normalizarlo exigiría una tabla `historial_campos` con valores de tipos distintos en una sola columna de texto, sin ganar integridad.

### Segunda forma normal (2FN)

Todas las claves primarias son simples (`id`), así que no puede haber dependencias parciales. Las claves candidatas compuestas (`uq_documentos_tipo_cliente_fechas`) no tienen atributos que dependan solo de una parte: el nombre, el responsable o las observaciones dependen del documento completo, no solo del cliente o del tipo.

### Tercera forma normal (3FN)

No hay dependencias transitivas entre atributos no clave:

| Posible dependencia transitiva | Cómo se evita |
|---|---|
| Datos del cliente dentro de `documentos` (nombre, CI/NIT) | Solo se guarda `cliente_id`; los datos están en `clientes`. |
| Datos del tipo (nombre, "requiere número de póliza") en `documentos` | Solo `tipo_documento_id`; el catálogo está en `tipos_documento`. |
| Nombre del responsable o de quien registró | Solo `responsable_id` y `registrado_por_id` → `users`. |
| Rol del usuario en tablas operativas | El rol solo está en `users.rol`. |

### Desnormalizaciones controladas

| Columna | Por qué parece redundante | Por qué se conserva |
|---|---|---|
| `documentos.estado` | Se deriva de `fecha_vencimiento` y de la fecha actual (RN-01). | La fecha actual no es un dato de la tabla, así que el estado cambia sin que cambie ninguna columna. Guardarlo permite (1) filtrar e indexar por estado (`idx_documentos_estado`, RF-05, RNF-01) y (2) detectar el cambio para registrar el evento `CAMBIO_ESTADO` en el historial (RF-10, SOL-08). Lo recalcula siempre el sistema; el usuario nunca lo edita (RN-02). |
| `archivos_documento.tipo_mime`, `tamano_bytes`, `nombre_original` | Se podrían leer del propio archivo. | El archivo está fuera de la base; guardarlos permite listar, validar con `CHECK` y mostrar las copias sin abrir cada archivo. Se fijan al subir y no cambian. |
| `renovaciones.fecha_vigencia_anterior` / `fecha_vencimiento_anterior` | Las fechas anteriores ya estuvieron en `documentos`. | Son una **foto histórica**: `documentos` solo guarda las fechas actuales y las anteriores se perderían al renovar (RN-10). No son una copia de un valor vigente. |
| `alertas.fecha_vencimiento_ciclo` | Coincide con `documentos.fecha_vencimiento` mientras el ciclo está abierto. | Identifica el ciclo de vigencia al que pertenece la alerta. Al renovar o corregir la fecha, las alertas antiguas conservan su ciclo y se distinguen de las nuevas (RN-04, SOL-03, SOL-11). |
| `alertas.destinatario_id` | Coincide con `documentos.responsable_id` en las alertas pendientes. | Las alertas de ciclos anteriores conservan a quien se enviaron aunque el documento cambie de responsable (RN-05, SOL-02, SOL-12). |

## Índices y su justificación

| Índice | Consulta o regla que lo necesita |
|---|---|
| `uq_users_email_lower`, `uq_tipos_documento_nombre_lower` | Unicidad sin distinguir mayúsculas (RN-09); búsqueda de usuario al iniciar sesión. |
| `idx_users_rol_estado` | Lista de responsables disponibles (SEG activos) al registrar o reasignar. |
| `idx_documentos_fecha_vencimiento` | Revisión diaria y consulta por rango de vencimiento (RF-05, RF-07, RNF-01). |
| `idx_documentos_estado` | Filtro por estado y reportes de vigentes, próximos y vencidos (RF-05, RF-11). |
| `idx_documentos_responsable_id` | El SEG solo ve sus documentos (SOL-01); reporte por responsable; reasignación masiva. |
| `idx_documentos_cliente_id`, `idx_documentos_registrado_por_id` | Filtro y reporte por cliente; FK sin índice automático en PostgreSQL. |
| `uq_documentos_tipo_cliente_fechas` | Evita documentos duplicados (RN-09) y cubre las búsquedas por `tipo_documento_id`. |
| `uq_archivos_documento_documento_hash` | El mismo archivo no se sube dos veces al mismo documento (RN-14); lista las copias de un documento. |
| `uq_alertas_documento_umbral_ciclo` (parcial, `estado = 'ACTIVA'`) | Una alerta activa por documento, umbral y ciclo (RN-04); hace idempotente la revisión diaria (SOL-04). |
| `idx_alertas_documento_id_ciclo`, `idx_alertas_destinatario_id_created_at` | Alertas pendientes de un documento al reasignar o renovar; panel de alertas del usuario (RF-08). |
| `idx_renovaciones_*`, `idx_historial_documentos_*` | Historial y renovaciones de un documento en orden cronológico (RF-09, RF-10); FK sin índice automático. |
