# HISTORIAL DE CAMBIOS BDD

## 2026-12-01 — Aplicación de `BDD/solucion.md` (SOL-01 a SOL-04)

### Fuentes modificadas (autorizado por `solucion.md`)

| Archivo | Cambio |
|---|---|
| `02_HU/PRD.md` | v0.5 → v0.6: 1.4, 1.5 (alerta pendiente, corrección), 3.2 (sin *), RN-04, RN-05, RN-06, RN-11 (+ propuesta de bloqueo), RN-12 (nueva), 6.4.6, 7.2 (FR-007/013/015/016), Apéndice B, R-03, sección 10, sección 12.1 |
| `02_HU/HU-005, 007, 008, 010, 012, 013, 015, 016` | Reglas y criterios actualizados; CA nuevos: HU-007 CA-09…11, HU-008 CA-09/10, HU-010 CA-07, HU-013 CA-08, HU-015 CA-08/09, HU-016 CA-09. Identificadores existentes conservados |
| `ER BD/database.sql` | `alertas`: `+updated_at`, `+estado` (`ACTIVA`/`INVALIDADA`, `CHECK`), unicidad como índice único parcial, `+idx_alertas_documento_id_ciclo`; comentarios y pendientes P-04…P-07, P-11 |
| `ER BD/04 reglas_agente_ER_BD.md` | R-GEN-08, §3.6 (R-ALE-01…04), §5, R-DIA-02, §9 (P-04…P-07, P-09, P-11), §10 (puntos 6 y 8) |
| `ER BD/modelo_entidad_relacion.svg` / `.png` | Entidad `alertas` con `updated_at`, `estado` y UQ parcial; línea `renovacion_id` redirigida; fuente PRD v0.6. PNG regenerado con Chrome sin interfaz a 3160×2528 |
| `ER BD/diccionario_datos.md` | **Creado** (no existía) |
| `ER BD/PRD.md`, `ER BD/02_HU/*` | Copias sincronizadas con `02_HU/` |

No se modificó código fuente (`src/backend/`, `src/frontend/`). Ver N-06 en `HALLAZGOS_BDD.md`.

### Escenarios

- **Modificados:** BDD-005-09 y BDD-010-06 (sin `@sujeto-a-confirmacion`); BDD-007-02 (precondición de alerta existente); BDD-016-07 (aviso → bloqueo de la desactivación).
- **Aprobados (antes `@propuesta @pendiente`):** BDD-007-05 (recuperación); BDD-013-06 (**resultado invertido**: las alertas pendientes se transfieren); BDD-015-10 (invalidación y reinicio).
- **Añadidos:** BDD-007-06, BDD-007-07, BDD-008-08, BDD-008-09, BDD-010-08, BDD-015-11, BDD-015-12, BDD-016-13.
- **Obsoletos:** ninguno.
- Totales: 129 → **137** escenarios; `@pendiente`: 6 → **3** (BDD-009-06, BDD-011-09, BDD-016-12). Criterios de aceptación: 117 → **127**, todos cubiertos.

### Validaciones realizadas

| Validación | Herramienta | Resultado |
|---|---|---|
| Reemplazos en las fuentes (cada texto exactamente una vez; todo o nada) | Script Python auxiliar | 12 archivos, 92 cambios, 0 fallos |
| Estructura Gherkin e IDs | Script Python auxiliar | 16 archivos · 137 escenarios · 137 IDs únicos · 0 errores |
| Consistencia PRD ↔ HU ↔ SQL ↔ diagrama ↔ diccionario ↔ escenarios | Búsqueda de "Por confirmar" resueltos, `@sujeto-a-confirmacion`, columnas de `alertas` y referencias PRD v0.6 | Sin restos de las definiciones anteriores (los únicos restos son textos explicativos de los propios cambios) |
| Ejecución de `database.sql` en PostgreSQL | — | NO EJECUTADO |
| Sintaxis con el parser oficial de Gherkin / ejecución con Cucumber | — | PENDIENTE / NO EJECUTADO |

### Pendientes relevantes

Nuevas inconsistencias N-01 a N-07 en `HALLAZGOS_BDD.md`, en especial N-01 (bloqueo excepcional sin definir) y N-06 (el código del backend no refleja el modelo v0.6).

---


## 2026-12-01 — Generación inicial (agente `04 agente_BDD.md` v2.0)

### Inventario de fuentes (fase 0)

| Documento | Ruta | Estado conocido | Observación |
|---|---|---|---|
| PRD v0.5 | `02_HU/PRD.md` | APROBADO 2026-12-01 | Versión usada |
| PRD (copia) | `ER BD/PRD.md` | No se usó como fuente principal | Se priorizó `02_HU/PRD.md` (versión aprobada que citan las HU y el modelo de datos). `01_PRD/` contiene el agente PRD y el levantamiento inicial |
| HU-001 … HU-016 | `02_HU/` | Cada HU declara "Pendiente" | HU-013 … HU-016 no están versionadas en git |
| Lista de HU | `02_HU/LISTA_HISTORIAS_USUARIO.md` | Eliminada del área de trabajo (git) | Existe una copia en `ER BD/`; no se usó porque los archivos HU individuales son más completos |
| Modelo ER | `ER BD/modelo_entidad_relacion.png` | Referencia PRD v0.5 y HU-001…016 | |
| Script BD | `ER BD/database.sql` | Sin indicación de ejecución | Se usó solo para restricciones y valores límite |
| Observaciones | `02_HU/arreglo.md` | Incorporadas al PRD v0.5 | |
| Artefactos BDD previos | `BDD/` | Ninguno vigente | Los borradores generados antes en esta misma sesión (formato `.feature.md`, siguiendo `03 agente_modelo_ER_BD`) se retiraron de la carpeta al reemplazarse ese agente por `04 agente_BDD.md` |
| Pruebas automatizadas | `src/backend/tests/` (Feature, Unit) | Plantillas de Laravel | No hay configuración de Cucumber ni Behat |

### Artefactos generados

| Artefacto | Estado |
|---|---|
| `features/**/*.feature` (16 archivos, 129 escenarios, 75 filas de ejemplo) | GENERADO |
| `README.md`, `BDD_GHERKIN.md`, `MATRIZ_TRAZABILIDAD_BDD.md`, `HALLAZGOS_BDD.md`, `HISTORIAL_CAMBIOS_BDD.md` | GENERADO |
| `CASOS_PRUEBA_BDD.md` (129 casos) | GENERADO automáticamente desde los `.feature` |

### Escenarios

- Añadidos: BDD-001-01 a BDD-016-12 (129). Ninguno modificado ni obsoleto (primera versión).
- Pendientes de validación (`@propuesta @pendiente`): BDD-007-05, BDD-009-06, BDD-011-09, BDD-013-06, BDD-015-10, BDD-016-12.
- Sujetos a confirmación de una regla vigente: BDD-005-09, BDD-010-06.

### Validaciones realizadas

| Validación | Herramienta | Resultado |
|---|---|---|
| Estructura Gherkin (idioma, palabras clave, Cuando/Entonces, Ejemplos, columnas, marcadores) | Script Python auxiliar (fuera del repositorio) | 16 archivos · 129 escenarios · 0 errores |
| Unicidad y correspondencia de IDs (etiqueta = nombre) | Mismo script | 129 IDs únicos |
| Cobertura de criterios de aceptación | Revisión manual contra las 16 HU | 117 / 117 |
| Sintaxis con el parser oficial de Gherkin | — | PENDIENTE (paquete no instalado; no se instalaron dependencias) |
| Definiciones de pasos | — | PENDIENTE (no existen) |
| Ejecución con Cucumber | — | NO EJECUTADO |

### Fuentes modificadas

Ninguna. Las fuentes se trataron como de solo lectura.

### Pendientes relevantes

1. Respuestas a las preguntas de `HALLAZGOS_BDD.md` (en especial H-01 y H-03).
2. Elegir la herramienta de automatización compatible con Laravel (por ejemplo, Behat, o Cucumber sobre la API REST) e implementar las definiciones de pasos.
3. Validar la sintaxis con el parser oficial (`--dry-run`).

---

## 2026-12-02 — Decisiones SOL-05 a SOL-15 e implementación

**Origen:** `solucion_2.md`. El estudiante aprobó en bloque las propuestas para las preguntas abiertas de `HALLAZGOS_BDD.md`.

### Escenarios

| Cambio | Escenarios |
|---|---|
| Pasan de `@propuesta @pendiente` a vigentes | BDD-009-06 (SOL-07), BDD-011-09 (SOL-14, reformulado: sin exportación), BDD-016-12 (SOL-06, ahora es un esquema con 2 ejemplos) |
| Modificados | BDD-005-11 (autor "Sistema", SOL-08), BDD-008-04 (la alerta del ciclo anterior queda "Invalidada", SOL-11) |
| Añadidos | BDD-009-10, BDD-012-09, BDD-012-10, BDD-012-11, BDD-013-07, BDD-013-08, BDD-013-09, BDD-016-14 |
| `@pendiente` restantes | Ninguno |

Total: 145 escenarios y 145 casos de prueba (`CASOS_PRUEBA_BDD.md`).

### Otros artefactos

- `HALLAZGOS_BDD.md`: todos los hallazgos quedan resueltos y la validación de consistencia no detecta inconsistencias nuevas.
- `MATRIZ_TRAZABILIDAD_BDD.md`: base PRD v0.7; NFR-002 pasa a CUBIERTO; se añaden SOL-05 a SOL-15.
- PRD v0.7, HU afectadas, `03_ER BD/database.sql` y `diccionario_datos.md` (comentario de `alertas.estado`).
- Se eliminaron las copias `03_ER BD/PRD.md`, `03_ER BD/LISTA_HISTORIAS_USUARIO.md` y `03_ER BD/02_HU/` (N-07).

### Verificación automática (PHPUnit, `src/backend/tests/Feature`)

Las pruebas se ejecutan con `php artisan test` en SQLite en memoria y también se ejecutaron en PostgreSQL (base `backend_test`): **78 pruebas, todas pasan**.

| Archivo | Qué verifica |
|---|---|
| `Api/AutenticacionApiTest` | BDD-012-01, 02, 07, 08, 09, 10, 11 · token de un usuario desactivado |
| `Api/UsuariosClientesTiposApiTest` | BDD-001-01, 001-06, 001-08, 002-01, 002-08, 014-04, 014-08, 016-07, 016-09, 016-12, 016-14 |
| `Api/DocumentosApiTest` | BDD-003-01…06, 003-09, 003-12, 005-03, 005-04, 005-07, 005-08, 005-09, 005-11, 009-01, 009-06, 009-07, 009-09, 009-10, 010-08, 012-06, 013-01, 013-06, 013-07, 013-08, 013-09, 015-01, 015-09 |
| `Api/AlertasReportesApiTest` | BDD-008-06, 008-07, 011-01, 011-05, 011-06, 011-08 |
| Pruebas de servicio (`RevisionVencimientos`, `ModificacionDocumento`, `ReasignacionResponsable`, `EstadoUsuario`, `AlertaModelo`) | HU-006, 007, 008, 013, 015 y 016 (vinculadas a los escenarios en cada prueba) |

Siguen pendientes: definiciones de pasos de Cucumber y validación con el parser oficial de Gherkin.

---

## 2026-12-08 — Correcciones de la revisión del Segundo Parcial

**Origen:** revisión del docente (`WENDY - mejoras.md`).

### Pasos de Cucumber para las historias *Must* centrales

Se implementaron los pasos de HU-003, HU-006, HU-008 y HU-009, que se suman a los de HU-012 (inicio de sesión) y HU-017. Resultado contra la API real y PostgreSQL (`backend_test`):

| Historia | Ejecuciones | Pasos | Resultado |
|---|---|---|---|
| HU-003 | 13 | 106 | todas pasan |
| HU-006 | 9 | 42 | todas pasan |
| HU-008 | 12 | 65 | todas pasan |
| HU-009 | 15 | 96 | todas pasan |
| HU-012 (BDD-012-01 a 04) y HU-017 (regresión) | 19 | 95 | todas pasan |

Cambios de soporte:

- **Fecha fija:** `AppServiceProvider` lee `BDD_RELOJ` y fija "hoy" solo si `APP_ENV=testing`; el fixture escribe la fecha. Sin esto, los escenarios de 30/15/7 días dependerían del día de ejecución.
- **`features/support/fixture.php`:** nuevas acciones `hoy`, `tipos`, `alerta`, `revision` (la misma revisión diaria del programador), `ids` y `contar`; `documento` acepta tipo, cliente, fechas y estado, y crea el evento REGISTRO. Ahora termina con código 1 ante cualquier error: antes una excepción terminaba con 0 y el paso pasaba sin haber creado los datos (así se detectó que BDD-008-06/07 creaban dos documentos duplicados).
- **`features/support/world.js`:** usuarios base (Marta Rojas ADM, Ana Pérez y Luis Gómez SEG, Pedro Quispe SEG inactivo, Carla Vargas SUPER) para los `.feature` sin tabla de usuarios; inicio de sesión por nombre o correo.

### División de HU-011 y HU-012

Las dos historias de 8 SP se dividieron (ver `docs/historias-usuario.md#division`). Los `.feature` no cambian de nombre: cada escenario lleva además `@HU-011.1`, `@HU-011.2`, `@HU-011.3`, `@HU-012.1` o `@HU-012.2`.

### Decisiones SOL-01 a SOL-16 (integradas aquí)

Las notas de sesión con la IA que originaron estas decisiones se movieron de `docs/bdd/` a `docs/agentes/` (`04 solucion.md`, `04 solucion_2.md`), junto con los demás prompts. Las decisiones vigentes son:

| ID | Decisión | Fecha |
|---|---|---|
| SOL-01 | El SEG solo consulta, gestiona y ve el historial de los documentos asignados; tras una reasignación, el nuevo responsable ve el historial completo | 2026-12-01 |
| SOL-02 | No se desactiva a un SEG con documentos asignados; las alertas pendientes pasan al nuevo responsable | 2026-12-01 |
| SOL-03 | Corregir el vencimiento invalida las alertas pendientes y recalcula el estado; guardar la misma fecha no cambia nada | 2026-12-01 |
| SOL-04 | La revisión diaria recupera el umbral más urgente omitido, sin duplicar ni generar alertas obsoletas | 2026-12-01 |
| SOL-05 | Contraseña ≥ 8 caracteres con letras y números; bloqueo de 15 min tras 5 intentos; sesión de 8 h | 2026-12-02 |
| SOL-06 | No se desactiva al último ADM ni a uno mismo; no se cambia el rol de un SEG con documentos | 2026-12-02 |
| SOL-07 | El nuevo vencimiento de una renovación debe ser posterior al vencimiento actual | 2026-12-02 |
| SOL-08 | Los cambios de estado por paso del tiempo tienen autor "Sistema" | 2026-12-02 |
| SOL-09 | El bloqueo excepcional de acceso queda fuera de la v1 | 2026-12-02 |
| SOL-10 | Un documento que entra en la ventana de 30 días sin alerta recibe la del umbral más urgente | 2026-12-02 |
| SOL-11 | Al renovar, las alertas activas del ciclo anterior pasan a INVALIDADA | 2026-12-02 |
| SOL-12 | Tras una reasignación, el responsable anterior deja de ver las alertas del documento | 2026-12-02 |
| SOL-13 | Reasignación masiva de todos los documentos de un SEG, en una sola operación | 2026-12-02 |
| SOL-14 | Exportación a Excel/PDF y alertas leídas fuera de la v1 (la parte del archivo adjunto la anula SOL-16) | 2026-12-02 |
| SOL-15 | Mensajes en español; fechas ISO en la API y DD/MM/AAAA en la interfaz; errores con `codigo` estable | 2026-12-02 |
| SOL-16 | Digitalización de documentos: PDF/JPG/PNG hasta 10 MB, sin borrado, SHA-256, evento "Digitalización" | 2026-12-02 |
| SOL-17 | Avisos por correo de las alertas (RF-18, RN-15): correo saliente como única integración externa; un aviso por alerta, reintento si falla, nunca a inactivos. La recuperación de contraseña por correo sigue fuera (SOL-05) | 2026-12-09 |

### RNF-03

PRD v1.0, sección 7.3: la disponibilidad se mide con Uptime Kuma sobre `GET /up` (que ahora comprueba PostgreSQL; prueba `tests/integration/SaludTest.php`) y con avisos de la revisión diaria (`MONITOR_REVISION_URL`) y del respaldo.

---

## 2026-12-09 — Ideas de mejora de la revisión (PRD v1.1)

**Origen:** sección "Ideas para mejorar tu sistema" de `WENDY - mejoras.md`; el estudiante pidió implementarlas todas (SOL-17 para el correo).

| Mejora | Historia | Escenarios nuevos | Código |
|---|---|---|---|
| Búsqueda rápida (también por nombre o CI/NIT del cliente) | HU-005 CA-09 | BDD-005-12 (esquema, 3 ejemplos), BDD-005-13 | `DocumentoController::filtrar`, cuadro en la barra superior (`MainLayout.vue`) |
| Panel de inicio: documentos que vencen en 7 días | HU-019 (nueva) | BDD-019-01 a 03 | `GET /api/resumen` → `vencen_esta_semana`; `InicioPage.vue` |
| Vista previa de la copia digital | HU-017 CA-09 | BDD-017-09 | `GET /api/archivos/{id}/vista` (inline, `nosniff`); diálogo en `ArchivosDocumento.vue` |
| Avisos por correo | HU-018 (nueva) | BDD-018-01 a 04 | `AlertaVencimientoMail`, `RevisionVencimientosService::enviarAvisosPorCorreo`, columna `alertas.correo_enviado_at` |

Totales: 163 escenarios (221 ejecuciones). Ejecutados con Cucumber contra la API: 80, todos pasan (los 12 nuevos y la regresión de HU-003, 006, 008, 009, 012 y 017). PHPUnit: 96 pruebas, todas pasan (9 nuevas en `MejorasRevisionApiTest`).

Cambios de soporte: el entorno BDD usa `MAIL_MAILER=array`; `fixture()` acepta variables de entorno por llamada (BDD-018-03 simula el servidor de correo caído); `existen los documentos:` acepta columnas opcionales (`vigencia`, `tipo`, `cliente`, `estado`).


---

## 2026-12-09 — Pasos de Cucumber para todas las historias

**Origen:** punto 1 de "Pero te falta…" de la revisión (`WENDY - mejoras.md`): solo HU-003, 006, 008, 009, 012 (inicio de sesión) y 017 tenían pasos; los demás `.feature` quedaban *undefined*.

Se implementaron los pasos de las 12 historias que faltaban (142 ejecuciones, 318 pasos distintos). Resultado de `npm run bdd` contra la API real y PostgreSQL (`backend_test`): **221 ejecuciones y 1 236 pasos, todas pasan**.

| Historia | Archivo de pasos |
|---|---|
| HU-001, HU-002, HU-016 | `administracion.steps.js` (nuevo) |
| HU-014 | `tipos.steps.js` (nuevo) |
| HU-004, HU-015 | `modificacion.steps.js` (nuevo) |
| HU-013 | `reasignacion.steps.js` (nuevo) |
| HU-007 | `vigencia.steps.js` (nuevo) |
| HU-011 | `reportes.steps.js` (nuevo) |
| HU-005 (filtros), HU-010 | `consultas.steps.js` |
| HU-012 (menú, permisos en la API, sesión, contraseñas) | `seguridad.steps.js` |

Cambios de soporte:

- **`features/support/fixture.php`:** nuevas acciones `historial` (documento con eventos en fecha y hora dadas, HU-010), `renovacion` (HU-011), `vencimiento` y `clave` (la contraseña tal como se guardó, para comprobar que es un hash); `revision` acepta documentos que fallan (BDD-007-04, igual que `RevisionVencimientosTest`); `usuarios` y `cliente` aceptan CI y CI/NIT. Cuando el escenario no fija la vigencia, `documento` la adelanta hasta no chocar con la unicidad tipo + cliente + fechas de la base.
- **`features/support/ayudantes.js`** (nuevo): edición de usuarios, clientes y documentos e instantáneas para "conserva sus datos".
- **Reloj de prueba:** `BDD_RELOJ` acepta también fecha y hora (`AppServiceProvider`), para el bloqueo de 15 minutos y la expiración de la sesión a las 8 horas.
- **"el sistema deniega el acceso":** en el inicio de sesión sigue siendo un 422 sin token; en las demás operaciones (detalle, historial o reporte no permitido) es un 403.

Cambio en el backend: el 404 de un documento inexistente responde "Documento no encontrado." (HU-010 CA-07); los demás registros siguen con "El registro solicitado no existe.". Las 96 pruebas PHPUnit pasan.

Nota técnica: Cucumber aplica el tipo `{fecha}` a cualquier grupo de una expresión regular con su mismo patrón, así que los pasos escritos como expresión regular capturan las fechas con `[0-9]{2}/[0-9]{2}/[0-9]{4}`.
