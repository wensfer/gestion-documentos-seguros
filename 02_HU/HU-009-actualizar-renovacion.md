# HU-009 — Registrar Renovación

> **Actualizada 2026-12-02 (PRD v0.7):** aplica SOL-07 y SOL-11 de `04_BDD/solucion_2.md`.

## Identificación

| Campo | Valor |
|---|---|
| ID | HU-009 |
| Título | Registrar Renovación |
| Módulo | Gestión de documentos |
| Actor principal | Personal de seguros (SEG, documentos asignados); también Administrador (ADM) |
| Prioridad | ALTA |
| Estimación | 5 SP |
| Dependencias | HU-003, HU-004, HU-006 |
| Estado | Pendiente |
| Requisito origen | FR-009 · NFR-006 |

## Historia de usuario

> **Como** Personal de seguros responsable de un documento,
> **quiero** registrar su renovación con las nuevas fechas de vigencia y vencimiento,
> **para** que el documento vuelva a estar vigente y quede constancia de las fechas anteriores.

## Estimación

**5 SP** — Registro de renovación con copia de las fechas anteriores, validaciones, recálculo del estado, inicio de un nuevo ciclo de alertas e historial.

## Dependencias

- **HU-003 Registrar Documento:** el documento debe existir.
- **HU-004 Registrar Fechas:** se aplican las mismas validaciones de fechas.
- **HU-006 Calcular Estado:** el estado se recalcula tras la renovación.

## Precondiciones

- El usuario ha iniciado sesión como SEG responsable del documento, o como ADM.

## Reglas de negocio

### RN-01 — Quién renueva
El SEG solo renueva sus documentos asignados; el ADM puede renovar cualquiera. El SUPER no renueva. *(PRD 3.2)*

### RN-02 — Fechas anteriores conservadas
La renovación guarda las fechas anteriores, las nuevas, el usuario y la fecha de la operación. *(PRD RN-10, 6.4.5)*

### RN-03 — Fechas coherentes
La nueva fecha de vencimiento debe ser posterior a la nueva fecha de vigencia y a la fecha de vencimiento actual del documento. *(PRD RN-09, SOL-07)*

### RN-04 — Recálculo del estado
Tras renovar, el estado se recalcula y puede volver a "Vigente". *(PRD RN-02, Apéndice B.4)*

### RN-05 — Nuevo ciclo de alertas
La renovación inicia un nuevo ciclo de vigencia; las alertas 30/15/7 vuelven a generarse para las nuevas fechas. Las alertas activas del ciclo que se cierra pasan a "Invalidada" y se conservan como histórico. *(PRD RN-04, SOL-11)*

### RN-06 — Historial inmutable
Las renovaciones registradas no se modifican ni se eliminan. *(PRD RN-10)*

## Descripción funcional

1. **Qué hace:** registra la renovación de un documento.
2. **Datos que introduce:**

   | Campo | Tipo |
   |---|---|
   | Nueva fecha de vigencia | Obligatorio |
   | Nueva fecha de vencimiento | Obligatorio |
   | Observaciones | Opcional |
   | Fechas anteriores, usuario, fecha de renovación | Automáticos |

3. **Validaciones:** fechas obligatorias, vencimiento posterior a la nueva vigencia y al vencimiento actual (SOL-07), usuario con permiso sobre el documento.
4. **Resultado exitoso:** el documento queda con las nuevas fechas y el estado recalculado; la renovación queda en el historial.
5. **Resultado ante error:** mensaje; el documento conserva sus fechas y estado.
6. **Información que se actualiza:** fechas y estado del documento, registro de renovaciones e historial.

## Criterios de aceptación

### CA-01 — Renovación de documento próximo a vencer
**Dado que** un documento de Ana está "Próximo a vencer"
**Cuando** Ana registra nuevas fechas con vencimiento dentro de un año
**Entonces** el documento queda con las nuevas fechas y estado "Vigente".

### CA-02 — Renovación de documento vencido
**Dado que** un documento está "Vencido"
**Cuando** el responsable registra una renovación válida
**Entonces** el estado se recalcula según la nueva fecha de vencimiento.

### CA-03 — Fechas anteriores conservadas
**Dado que** se renovó un documento con vencimiento anterior 30/11/2026
**Cuando** se consulta su historial de renovaciones
**Entonces** aparecen las fechas anteriores, las nuevas, el usuario y la fecha de la renovación.

### CA-04 — Nuevo ciclo de alertas
**Dado que** un documento ya tenía las alertas de 30, 15 y 7 días
**Cuando** se renueva
**Entonces** las alertas se generarán de nuevo para el nuevo vencimiento.

### CA-05 — Fechas incoherentes
**Dado que** el usuario está renovando un documento
**Cuando** ingresa un vencimiento anterior o igual a la vigencia
**Entonces** el sistema rechaza la renovación.

### CA-06 — Documento de otro responsable
**Dado que** un documento está asignado a Luis
**Cuando** Ana (SEG) intenta renovarlo
**Entonces** el sistema deniega la operación.

### CA-07 — Supervisor sin permiso
**Dado que** un usuario SUPER ha iniciado sesión
**Cuando** intenta renovar un documento
**Entonces** el sistema deniega la operación.

## Caso exitoso

**Entrada:** DOC-0001 (vence 30/11/2026, "Próximo a vencer"); nuevas fechas 01/12/2026 – 30/11/2027
→ **Validación:** Ana es la responsable, fechas coherentes
→ **Procesamiento:** se guardan las fechas anteriores, se actualizan las nuevas, el estado pasa a "Vigente", se inicia un nuevo ciclo
→ **Resultado:** documento vigente con la renovación en su historial.

## Casos de error

### Error 1 — Fechas inválidas
- **Condición:** fecha vacía o vencimiento ≤ vigencia.
- **Acción:** guardar renovación.
- **Resultado:** rechazo con mensaje.
- **Datos que NO deben modificarse:** fechas, estado, alertas e historial del documento.

### Error 2 — Usuario sin permiso
- **Condición:** SEG no responsable, o SUPER.
- **Acción:** renovar.
- **Resultado:** operación denegada.
- **Datos que NO deben modificarse:** el documento.

## Integridad / no modificación

La actualización de fechas, el registro de la renovación, el recálculo del estado y el historial se guardan juntos. Si alguno falla:

- No se modifican las fechas.
- No cambia el estado.
- No se registra la renovación.
- No se reinicia el ciclo de alertas.

## Información pendiente

Ninguna.

## Gherkin / BDD

```gherkin
Feature: Renovación de documentos

  Scenario: Renovar documento próximo a vencer
    Given el documento "DOC-0001" de "Ana" está "Próximo a vencer"
    When "Ana" registra vigencia "01/12/2026" y vencimiento "30/11/2027"
    Then el documento tiene estado "Vigente"
    And la renovación queda registrada con las fechas anteriores

  Scenario: Renovación de documento ajeno
    Given el documento "DOC-0002" está asignado a "Luis"
    When "Ana" intenta renovarlo
    Then el sistema deniega la operación
    And el documento conserva sus fechas
```
