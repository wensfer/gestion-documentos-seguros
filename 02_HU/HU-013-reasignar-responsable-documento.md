# HU-013 — Reasignar Responsable de Documento

> **Actualizada 2026-12-01 (PRD v0.6):** aplica SOL-01, SOL-02 de `BDD/solucion.md`.

> **Actualizada 2026-12-02 (PRD v0.7):** aplica SOL-12 y SOL-13 de `04_BDD/solucion_2.md`.

## Identificación

| Campo | Valor |
|---|---|
| ID | HU-013 |
| Título | Reasignar Responsable de Documento |
| Módulo | Gestión de documentos |
| Actor principal | Administrador (ADM) |
| Prioridad | ALTA |
| Estimación | 3 SP |
| Dependencias | HU-001, HU-003, HU-012 |
| Estado | Pendiente |
| Requisito origen | FR-013 |

## Historia de usuario

> **Como** Administrador,
> **quiero** reasignar un documento a otro miembro activo del personal de seguros,
> **para** que ningún documento quede sin seguimiento cuando un trabajador deja la empresa o cambia de funciones.

## Estimación

**3 SP** — Selección de un nuevo responsable entre los SEG activos y registro en el historial. Las alertas siguientes se dirigen automáticamente al nuevo responsable.

## Dependencias

- **HU-001 Registrar Usuario:** el nuevo responsable debe ser un usuario SEG.
- **HU-003 Registrar Documento:** el documento y su responsable actual deben existir.
- **HU-012 Controlar Acceso por Rol:** solo el ADM reasigna.

## Precondiciones

- El Administrador ha iniciado sesión.
- Existe el documento y al menos otro usuario SEG activo.

## Reglas de negocio

### RN-01 — Solo el Administrador
Solo el ADM puede reasignar responsables. *(PRD RN-07, 3.2)*

### RN-02 — Nuevo responsable válido
El nuevo responsable debe ser un usuario con rol SEG y estado Activo, distinto del actual. *(PRD RN-07, RN-11)*

### RN-03 — Alertas pendientes y siguientes
Las alertas pendientes del ciclo actual pasan al nuevo responsable, y las generadas después de la reasignación se dirigen a él. Las alertas de ciclos anteriores conservan su destinatario. *(PRD 7.2 FR-013, RN-05, SOL-02)*

### RN-04 — Historial
La reasignación se registra en el historial con el responsable anterior, el nuevo, el Administrador y la fecha. *(PRD 7.2 FR-013, 6.4.7)*

### RN-05 — Acceso del nuevo responsable
El nuevo responsable puede consultar el historial completo del documento; el responsable anterior deja de tener acceso a él (HU-010). *(PRD 3.2, SOL-01)*

### RN-06 — Paso previo a la desactivación
Reasignar todos los documentos de un SEG es condición para desactivarlo (HU-016). *(PRD RN-11, SOL-02)*

### RN-07 — Reasignación masiva
El Administrador puede reasignar en una sola operación todos los documentos de un SEG a otro SEG activo. La operación se aplica completa o no se aplica; cada documento registra su evento "Reasignación" y transfiere sus alertas pendientes. *(PRD FR-013, SOL-13)*

### RN-08 — Alertas del responsable anterior
Tras la reasignación, el responsable anterior deja de ver las alertas del documento, incluidas las de ciclos anteriores. *(PRD RN-05, SOL-12)*

## Descripción funcional

1. **Qué hace:** cambia el responsable de un documento.
2. **Datos que introduce:** nuevo responsable (lista de usuarios SEG activos) y, opcionalmente, un motivo *(inferencia razonable)*.
3. **Validaciones:** nuevo responsable SEG, activo y distinto del actual.
4. **Resultado exitoso:** el documento queda asignado al nuevo responsable; este lo ve en sus consultas y recibe sus próximas alertas.
5. **Resultado ante error:** mensaje; el responsable no cambia.
6. **Información que se actualiza:** responsable del documento e historial.

## Criterios de aceptación

### CA-01 — Reasignación exitosa
**Dado que** DOC-0001 está asignado a Ana
**Cuando** el Administrador lo reasigna a Luis (SEG activo)
**Entonces** el responsable de DOC-0001 pasa a ser Luis.

### CA-02 — Visibilidad tras reasignar
**Dado que** DOC-0001 fue reasignado de Ana a Luis
**Cuando** Ana y Luis consultan sus documentos
**Entonces** DOC-0001 aparece para Luis y ya no para Ana.

### CA-03 — Alertas al nuevo responsable
**Dado que** DOC-0001 fue reasignado a Luis
**Cuando** se genera su siguiente alerta
**Entonces** la alerta se dirige a Luis.

### CA-04 — Responsable inactivo
**Dado que** el usuario Pedro está inactivo
**Cuando** el Administrador intenta reasignarle un documento
**Entonces** Pedro no aparece en la lista de responsables disponibles.

### CA-05 — Responsable no SEG
**Dado que** el usuario Carla tiene rol SUPER
**Cuando** el Administrador busca responsables
**Entonces** Carla no aparece en la lista.

### CA-06 — Historial
**Dado que** se reasignó un documento
**Cuando** se consulta su historial
**Entonces** aparece el evento "Reasignación" con responsable anterior, nuevo, Administrador y fecha.

### CA-07 — Sin permiso
**Dado que** un usuario SEG o SUPER ha iniciado sesión
**Cuando** intenta reasignar un documento
**Entonces** el sistema deniega la operación.

### CA-08 — Alertas pendientes transferidas
**Dado que** DOC-0001 (de Ana) tiene la alerta ALERT-30 pendiente del ciclo actual
**Cuando** el Administrador lo reasigna a Luis
**Entonces** ALERT-30 pasa a Luis, Ana ya no la ve entre sus alertas y el historial conserva la asignación anterior.

## Caso exitoso

**Entrada:** DOC-0001 (responsable Ana) → nuevo responsable Luis
→ **Validación:** Luis es SEG, activo y distinto de Ana
→ **Procesamiento:** se actualiza el responsable, se transfieren las alertas pendientes y se registra el evento
→ **Resultado:** Luis gestiona DOC-0001 y recibe sus alertas.

## Casos de error

### Error 1 — Nuevo responsable inválido
- **Condición:** usuario inactivo, sin rol SEG o igual al actual.
- **Acción:** guardar reasignación.
- **Resultado:** rechazo.
- **Datos que NO deben modificarse:** responsable actual e historial.

### Error 2 — Usuario sin permiso
- **Condición:** quien reasigna no es ADM.
- **Acción:** reasignar.
- **Resultado:** operación denegada.
- **Datos que NO deben modificarse:** el documento.

## Integridad / no modificación

El cambio de responsable, la transferencia de las alertas pendientes y el evento de historial se guardan juntos. Las alertas de ciclos anteriores no cambian de destinatario (SOL-02).

## Información pendiente

- ~~Si las alertas ya generadas y vigentes se transfieren al nuevo responsable~~: **Resuelto** (SOL-02) — sí, las pendientes del ciclo actual.
- ~~Reasignación masiva de todos los documentos de un usuario~~: **Resuelto** (SOL-13) — ver RN-07.
- ~~Alertas antiguas del responsable anterior~~: **Resuelto** (SOL-12) — deja de verlas.

## Gherkin / BDD

```gherkin
Feature: Reasignación de responsable

  Scenario: Reasignar documento a otro usuario activo
    Given el documento "DOC-0001" está asignado a "Ana"
    And "Luis" es un usuario "SEG" activo
    When el Administrador reasigna "DOC-0001" a "Luis"
    Then el responsable de "DOC-0001" es "Luis"
    And el historial registra la reasignación

  Scenario: Usuario inactivo no disponible
    Given "Pedro" es un usuario "SEG" inactivo
    When el Administrador busca responsables para reasignar
    Then "Pedro" no aparece en la lista
```
