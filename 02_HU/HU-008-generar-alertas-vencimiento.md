# HU-008 — Generar Alertas de Vencimiento

> **Actualizada 2026-12-01 (PRD v0.6):** aplica SOL-02, SOL-03 de `BDD/solucion.md`.

> **Actualizada 2026-12-02 (PRD v0.7):** aplica SOL-09, SOL-11, SOL-12 y SOL-14 de `04_BDD/solucion_2.md`.

## Identificación

| Campo | Valor |
|---|---|
| ID | HU-008 |
| Título | Generar Alertas de Vencimiento |
| Módulo | Alertas |
| Actor principal | Sistema (destinatario: responsable SEG; visualizan: SUPER, ADM) |
| Prioridad | CRÍTICA |
| Estimación | 5 SP |
| Dependencias | HU-007, HU-003, HU-012 |
| Estado | Pendiente |
| Requisito origen | FR-008 |

## Historia de usuario

> **Como** Personal de seguros responsable de un documento,
> **quiero** recibir una alerta en el sistema a los 30, 15 y 7 días antes de su vencimiento,
> **para** iniciar la renovación con tiempo sin tener que revisar las fechas manualmente.

## Estimación

**5 SP** — Creación de alertas sin duplicados por umbral y ciclo, panel de alertas con visibilidad diferente por rol.

## Dependencias

- **HU-007 Identificar Próximos a Vencer:** entrega los umbrales alcanzados.
- **HU-003 Registrar Documento:** define el responsable del documento.
- **HU-012 Controlar Acceso por Rol:** define quién ve qué alertas.

## Precondiciones

- HU-007 identificó un umbral para un documento.
- El documento tiene un responsable SEG.

## Reglas de negocio

### RN-01 — Umbrales
Se genera una alerta a los 30, 15 y 7 días antes del vencimiento. *(PRD FR-008, RN-03)*

### RN-02 — Sin duplicados
Como máximo una alerta **activa** por documento, umbral y ciclo de vigencia. Si se corrige la fecha de vencimiento, las alertas pendientes que ya no corresponden se invalidan y se conservan como histórico (HU-015). *(PRD RN-04, SOL-03)*

### RN-03 — Destinatario
La alerta se dirige al responsable del documento en el momento de generarla. Si el documento se reasigna, sus alertas pendientes pasan al nuevo responsable (HU-013). *(PRD RN-05, SOL-02)*

### RN-04 — Visibilidad
- SEG ve sus propias alertas.
- SUPER y ADM ven las alertas de todos los documentos. *(PRD RN-05, 3.2)*

### RN-05 — Medio
Las alertas se muestran dentro del sistema; no se envían a sistemas externos. *(PRD 1.2, 2.4)*

### RN-06 — Clientes
Los clientes no reciben alertas. *(PRD RN-08)*

## Descripción funcional

1. **Qué hace:** crea una alerta cuando un documento alcanza un umbral y la muestra a los usuarios correspondientes.
2. **Datos de la alerta:** documento, cliente, umbral (30/15/7), fecha de vencimiento del ciclo, destinatario, fecha de generación y estado (Activa / Invalidada). *(PRD 6.4.6)*
3. **Validaciones:** no existe ya la alerta de ese umbral en el ciclo; el documento tiene responsable.
4. **Resultado exitoso:** la alerta aparece en el panel del responsable y en la vista general del Supervisor y del Administrador, con los días restantes.
5. **Resultado ante error:** no se crea una alerta duplicada.
6. **Información que se actualiza:** alertas del documento y del responsable.

## Criterios de aceptación

### CA-01 — Alerta de 30 días
**Dado que** un documento de Ana alcanzó el umbral de 30 días
**Cuando** se generan las alertas
**Entonces** se crea la alerta ALERT-30 dirigida a Ana.

### CA-02 — Alertas de 15 y 7 días
**Dado que** un documento alcanzó el umbral de 15 (o 7) días
**Cuando** se generan las alertas
**Entonces** se crea la alerta ALERT-15 (o ALERT-7) para su responsable.

### CA-03 — Sin duplicados
**Dado que** ya existe ALERT-15 para un documento en su ciclo actual
**Cuando** se generan las alertas de nuevo
**Entonces** no se crea otra ALERT-15.

### CA-04 — Nuevo ciclo tras renovación
**Dado que** un documento con ALERT-30 fue renovado
**Cuando** el nuevo vencimiento alcanza los 30 días
**Entonces** se crea una nueva ALERT-30 para el nuevo ciclo.

### CA-05 — Responsable reasignado
**Dado que** un documento fue reasignado de Ana a Luis (HU-013)
**Cuando** se genera la siguiente alerta
**Entonces** la alerta se dirige a Luis.

### CA-06 — Visibilidad del Personal de seguros
**Dado que** existen alertas para Ana y para Luis
**Cuando** Ana consulta sus alertas
**Entonces** ve solo las suyas.

### CA-07 — Visibilidad del Supervisor y del Administrador
**Dado que** existen alertas para Ana y para Luis
**Cuando** el Supervisor o el Administrador consulta las alertas
**Entonces** ve todas, con el responsable de cada una.

### CA-08 — Contenido de la alerta
**Dado que** existe una alerta
**Cuando** el usuario la visualiza
**Entonces** ve el documento, el cliente, el umbral, la fecha de vencimiento y los días restantes.

### CA-09 — Alertas pendientes transferidas al reasignar
**Dado que** un documento de Ana tiene la alerta ALERT-30 pendiente del ciclo actual
**Cuando** el Administrador lo reasigna a Luis
**Entonces** la alerta ALERT-30 pasa a Luis y las alertas de ciclos anteriores conservan su destinatario.

### CA-10 — Alertas invalidadas por corrección
**Dado que** un documento tiene la alerta ALERT-30 pendiente
**Cuando** su responsable corrige la fecha de vencimiento
**Entonces** ALERT-30 del ciclo anterior queda invalidada, deja de mostrarse como pendiente y se conserva como histórico.

## Caso exitoso

**Entrada:** documento DOC-0001 de Ana alcanza el umbral de 7 días
→ **Validación:** no existe ALERT-7 en el ciclo; responsable Ana activa
→ **Procesamiento:** se crea ALERT-7 dirigida a Ana
→ **Resultado:** Ana la ve en su panel; el Supervisor y el Administrador la ven en la vista general.

## Casos de error

### Error 1 — Alerta ya existente
- **Condición:** la alerta del umbral ya existe en el ciclo.
- **Acción:** generar alertas.
- **Resultado:** no se crea otra.
- **Datos que NO deben modificarse:** la alerta existente.

### Error 2 — Responsable inactivo
- **Condición:** no se produce en la operación ordinaria: un SEG con documentos asignados no puede desactivarse (HU-016, SOL-02).
- **Acción:** —
- **Resultado:** no aplica. El bloqueo excepcional de acceso queda fuera de la v1 (SOL-09).
- **Datos que NO deben modificarse:** datos del documento.

## Integridad / no modificación

Generar una alerta no modifica los datos ni las fechas del documento. Si la creación falla, el umbral no se marca como alertado. Una alerta solo cambia de destinatario al reasignar el documento (si está pendiente) y de estado al corregir la fecha de vencimiento o al renovar (invalidación, SOL-03 y SOL-11). El SEG ve solo las alertas dirigidas a él de los documentos que tiene asignados actualmente (SOL-12).

## Información pendiente

- ~~Si las alertas se pueden marcar como leídas~~: **Fuera de la v1** (SOL-14).

## Gherkin / BDD

```gherkin
Feature: Alertas de vencimiento

  Scenario Outline: Generar alerta por umbral
    Given un documento de "Ana" alcanzó el umbral de <dias> días
    When se generan las alertas
    Then se crea la alerta "<alerta>" dirigida a "Ana"

    Examples:
      | dias | alerta   |
      | 30   | ALERT-30 |
      | 15   | ALERT-15 |
      | 7    | ALERT-7  |

  Scenario: No duplicar alertas en el mismo ciclo
    Given ya existe "ALERT-15" para un documento en su ciclo actual
    When se generan las alertas
    Then no se crea otra "ALERT-15"

  Scenario: Supervisor ve todas las alertas
    Given existen alertas para "Ana" y para "Luis"
    When el Supervisor consulta las alertas
    Then ve las alertas de "Ana" y de "Luis"
```
