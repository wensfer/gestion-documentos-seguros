# HALLAZGOS BDD

Clasificación (agente BDD, fase 2): **CRÍTICO** (impide definir un comportamiento esencial) · **ALTO** (puede producir resultados incorrectos) · **MEDIO** (limita la cobertura o la precisión) · **BAJO** (mejora documental).

Cada hallazgo separa el **hecho documentado** de la **decisión** que lo resuelve.

**Estado al 2026-12-02: no hay hallazgos abiertos.** Todos se resolvieron con SOL-01 a SOL-04 (`docs/agentes/04 solucion.md`) y SOL-05 a SOL-15 (`docs/agentes/04 solucion_2.md`).

## 1. Decisiones adoptadas

### 1.1 `docs/agentes/04 solucion.md` (2026-12-01)

| Decisión | Resuelve | Definición | Dónde se aplicó |
|---|---|---|---|
| **SOL-01** | H-01 | El SEG solo consulta, gestiona y ve el historial de sus documentos asignados; ADM y SUPER tienen acceso general. Tras una reasignación, el nuevo responsable consulta el historial completo (el anterior pierde el acceso). | PRD 3.2 · HU-005, HU-010, HU-012, HU-013 · BDD-005-09, BDD-010-06, BDD-010-08 |
| **SOL-02** | H-03, H-08 | No se completa la desactivación ordinaria de un SEG con documentos asignados: se reasignan antes. Las alertas pendientes pasan al nuevo responsable; se conserva el historial de asignaciones. | PRD RN-05, RN-11 · HU-008, HU-013, HU-016 · BDD-008-08, BDD-013-06, BDD-016-07, BDD-016-13 |
| **SOL-03** | H-07 | La corrección efectiva del vencimiento recalcula el estado, invalida las alertas pendientes y reinicia la programación. Guardar la misma fecha no reinicia nada. Corrección ≠ renovación. | PRD RN-04, RN-12 · HU-008, HU-015 · BDD-008-09, BDD-015-10…12 |
| **SOL-04** | H-02 | Recuperación idempotente de alertas omitidas: se genera la alerta del umbral más urgente alcanzado, sin duplicados ni alertas obsoletas. | PRD RN-06 · HU-007 · BDD-007-02, BDD-007-05…07 |

### 1.2 `docs/agentes/04 solucion_2.md` (2026-12-02)

| Decisión | Resuelve | Definición resumida | Dónde se aplicó |
|---|---|---|---|
| **SOL-05** | H-10 | Contraseña ≥ 8 con letras y números; 5 intentos fallidos → bloqueo 15 min; sesión de 8 h; el ADM restablece contraseñas. | PRD RN-13, RNF-04 · HU-001, HU-012, HU-016 · BDD-012-09…11 |
| **SOL-06** | H-09 | No se desactiva el propio ADM ni el último ADM activo; no se cambia el rol de un SEG con documentos. | PRD RN-11 · HU-016 · BDD-016-12, BDD-016-14 |
| **SOL-07** | H-06 | El nuevo vencimiento de una renovación debe ser posterior al vencimiento actual. | PRD RN-09 · HU-009 · BDD-009-06 |
| **SOL-08** | H-05 | Los cambios de estado por paso del tiempo (revisión o consulta) tienen autor "Sistema". | PRD RN-02 · HU-005, HU-006 · BDD-005-11, BDD-006-02 |
| **SOL-09** | N-01 | Bloqueo excepcional de acceso: fuera de la v1. | PRD RN-11, sección 10 |
| **SOL-10** | N-02 | Confirmado: un documento que entra ya dentro de un umbral recibe la alerta más urgente en la siguiente revisión. | PRD RN-06 · HU-007 CA-04 |
| **SOL-11** | N-03 | Al renovar, las alertas activas del ciclo cerrado pasan a INVALIDADA. | PRD RN-04, RN-12 · HU-008, HU-009 · `alertas.estado` · BDD-008-04, BDD-009-10 |
| **SOL-12** | N-04 | El responsable anterior deja de ver las alertas del documento reasignado. | PRD RN-05 · HU-008, HU-013 · BDD-013-07 |
| **SOL-13** | N-05 | Reasignación masiva de todos los documentos de un SEG, todo o nada. | PRD RF-13 · HU-013 · BDD-013-08, BDD-013-09 |
| **SOL-14** | H-04, H-15 | PDF adjunto, exportación y alerta leída: fuera de la v1. | PRD 6.4, 6.5, sección 10 · HU-003, HU-011 · BDD-011-09 |
| **SOL-15** | H-12 | Mensajes en español; API con fechas ISO e interfaz DD/MM/AAAA; errores con `codigo`. | PRD 5.3, 6.3 · todos los escenarios negativos |

## 2. Estado de los hallazgos

| ID | Nivel | Tema | Estado | Escenarios |
|---|---|---|---|---|
| H-01 | ALTO | Consulta de documentos e historial ajenos por el SEG | RESUELTO (SOL-01) | BDD-005-09, BDD-010-06, BDD-010-08 |
| H-02 | MEDIO | Recuperación de umbrales omitidos | RESUELTO (SOL-04) | BDD-007-05…07 |
| H-03 | ALTO | Alertas de un responsable desactivado | RESUELTO (SOL-02, SOL-09) | BDD-016-07, BDD-016-13 |
| H-04 | BAJO | Archivo adjunto PDF | RESUELTO: fuera de la v1 (SOL-14) | — |
| H-05 | MEDIO | Autor del cambio de estado detectado al consultar | RESUELTO (SOL-08) | BDD-005-11, BDD-006-02 |
| H-06 | MEDIO | Nuevo vencimiento posterior al anterior | RESUELTO (SOL-07) | BDD-009-06 |
| H-07 | MEDIO | Corregir el vencimiento reinicia las alertas | RESUELTO (SOL-03) | BDD-015-10…12 |
| H-08 | BAJO | Alertas ya generadas al reasignar | RESUELTO (SOL-02) | BDD-008-08, BDD-013-06 |
| H-09 | MEDIO | Desactivación del propio ADM o del último ADM | RESUELTO (SOL-06) | BDD-016-12, BDD-016-14 |
| H-10 | MEDIO | Política de contraseñas, bloqueo, expiración y recuperación | RESUELTO (SOL-05) | BDD-012-09…11 |
| H-11 | BAJO | Unicidad sin distinguir mayúsculas | RESUELTO (modelo + API) | BDD-001-06, BDD-014-04 |
| H-12 | BAJO | Mensajes de error y formato de fechas | RESUELTO (SOL-15) | Todos los negativos |
| H-13 | MEDIO | Cliente inactivo basado en una inferencia | RESUELTO (HU-016 RN-04 aplicada) | BDD-003-10, BDD-016-09 |
| H-14 | MEDIO | RBAC en la API | RESUELTO (middleware `rol` + `DocumentoPolicy` + pruebas de API) | BDD-012-06 |
| H-15 | BAJO | Exportación de reportes y alertas leídas | RESUELTO: fuera de la v1 (SOL-14) | BDD-011-09 |
| N-01 | ALTO | Bloqueo inmediato de acceso | RESUELTO: fuera de la v1 (SOL-09) | — |
| N-02 | MEDIO | Recuperación para documentos que entran ya dentro de un umbral | RESUELTO: confirmado (SOL-10) | BDD-007-02 |
| N-03 | MEDIO | Alertas del ciclo anterior al renovar | RESUELTO (SOL-11) | BDD-008-04, BDD-009-10 |
| N-04 | BAJO | Alertas antiguas de un documento ya no asignado | RESUELTO (SOL-12) | BDD-013-07 |
| N-05 | MEDIO | Reasignación masiva | RESUELTO (SOL-13) | BDD-013-08, BDD-013-09 |
| N-06 | ALTO | Código fuente frente al modelo v0.6 | RESUELTO (capa HTTP implementada, 2026-12-02) | — |
| N-07 | BAJO | Copias de las fuentes en `03_ER BD/` | RESUELTO: copias eliminadas | — |

## 3. Validación de consistencia (2026-12-02)

- **PRD v0.7 ↔ HU:** las HU-003, 005, 006, 008, 009, 011, 012, 013 y 016 incorporan SOL-05 a SOL-15. No quedan "Pendiente de definición" ni "Por confirmar" que bloqueen la implementación.
- **PRD ↔ modelo de datos:** SOL-11 reutiliza `alertas.estado = 'INVALIDADA'`, sin cambios de esquema. Se actualizaron los comentarios de `alertas.estado` en `database/schema.sql` y en el diccionario de datos. SOL-05 no necesita columnas: el bloqueo usa el limitador de Laravel y la sesión usa `personal_access_tokens` de Sanctum.
- **PRD ↔ código:** cada decisión tiene al menos una prueba automática en `src/backend/tests/Feature` (ver `HISTORIAL_CAMBIOS_BDD.md`).
- **Escenarios @pendiente:** ninguno. BDD-009-06 y BDD-016-12 pasan a vigentes. BDD-011-09 queda como escenario de alcance: la exportación no está disponible.

### Inconsistencias nuevas

Ninguna detectada.
