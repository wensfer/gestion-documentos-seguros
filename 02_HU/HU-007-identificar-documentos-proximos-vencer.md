# HU-007 — Identificar Documentos Próximos a Vencer

> **Actualizada 2026-12-01 (PRD v0.6):** aplica SOL-04 de `BDD/solucion.md`.

> **Actualizada 2026-12-02 (PRD v0.7):** aplica SOL-10 de `04_BDD/solucion_2.md`.

## Identificación

| Campo | Valor |
|---|---|
| ID | HU-007 |
| Título | Identificar Documentos Próximos a Vencer |
| Módulo | Control de vigencia |
| Actor principal | Sistema (beneficiarios: SEG, SUPER, ADM) |
| Prioridad | CRÍTICA |
| Estimación | 5 SP |
| Dependencias | HU-004, HU-006 |
| Estado | Pendiente |
| Requisito origen | FR-007 |

## Historia de usuario

> **Como** Personal de seguros,
> **quiero** que el sistema revise cada día qué documentos están a 30, 15 y 7 días de vencer y cuáles ya vencieron,
> **para** gestionar las renovaciones a tiempo aunque nadie haya abierto esos documentos.

## Estimación

**5 SP** — Proceso automático diario (programador de tareas de Laravel) que evalúa todos los documentos contra tres umbrales exactos y actualiza estados, con pruebas de casos límite.

## Dependencias

- **HU-004 Registrar Fechas:** se necesita la fecha de vencimiento.
- **HU-006 Calcular Estado:** la revisión recalcula el estado de cada documento.
- Es la entrada de **HU-008 Generar Alertas**.

## Precondiciones

- El programador de tareas del servidor está activo.
- Existen documentos con fecha de vencimiento.

## Reglas de negocio

### RN-01 — Revisión diaria
El sistema ejecuta una revisión automática una vez al día. *(PRD RN-06)*

### RN-02 — Umbrales
Los umbrales son exactamente 30, 15 y 7 días antes del vencimiento (ALERT-30, ALERT-15, ALERT-7). *(PRD FR-007, RN-03)*

### RN-03 — Vencidos
Si la fecha de vencimiento fue superada, el estado pasa a "Vencido". *(PRD FR-007, RN-01)*

### RN-04 — Umbral por ciclo
Un umbral se identifica una sola vez por documento y ciclo de vigencia. *(PRD RN-04)*

### RN-05 — Umbrales omitidos (recuperación)
En cada revisión, si a un documento le quedan entre 0 y 30 días, se identifica el **umbral más urgente alcanzado** (el menor de 30, 15 y 7 que sea mayor o igual a los días restantes) cuando todavía no tiene alerta activa en el ciclo actual. Así se recuperan los umbrales omitidos si la revisión no se ejecutó el día exacto, sin identificar umbrales menos urgentes ya superados (obsoletos) ni documentos vencidos. La revisión es idempotente. *(PRD RN-06, SOL-04)*

## Descripción funcional

1. **Qué hace:** cada día recorre los documentos, recalcula su estado e identifica los que alcanzan un umbral.
2. **Datos que usa:** fecha de vencimiento, fecha actual, estado y umbrales ya identificados en el ciclo.
3. **Validaciones:** solo documentos con fecha válida; umbral no identificado antes en el mismo ciclo.
4. **Resultado exitoso:**
   - Documento entre 0 y 30 días → se identifica el umbral más urgente alcanzado sin alerta activa en el ciclo (normalmente el día exacto de 30, 15 o 7) y se envía a HU-008.
   - Documento con fecha superada → estado "Vencido".
5. **Resultado ante error:** un documento con datos inválidos se omite sin detener la revisión de los demás.
6. **Información que se actualiza:** estado e historial (HU-006), umbrales identificados.

## Criterios de aceptación

### CA-01 — Umbral de 30 días
**Dado que** a un documento le quedan exactamente 30 días
**Cuando** se ejecuta la revisión diaria
**Entonces** se identifica el umbral ALERT-30 y el estado es "Próximo a vencer".

### CA-02 — Umbral de 15 días
**Dado que** a un documento le quedan exactamente 15 días
**Cuando** se ejecuta la revisión diaria
**Entonces** se identifica el umbral ALERT-15.

### CA-03 — Umbral de 7 días
**Dado que** a un documento le quedan exactamente 7 días
**Cuando** se ejecuta la revisión diaria
**Entonces** se identifica el umbral ALERT-7.

### CA-04 — Fuera de umbral
**Dado que** a un documento le quedan 20 días y ya tiene la alerta ALERT-30 de su ciclo actual
**Cuando** se ejecuta la revisión diaria
**Entonces** no se identifica ningún umbral nuevo.

### CA-05 — Cambio a Vencido
**Dado que** la fecha de vencimiento de un documento fue ayer
**Cuando** se ejecuta la revisión diaria
**Entonces** el estado cambia a "Vencido" y se registra en el historial.

### CA-06 — Sin repetición en el mismo ciclo
**Dado que** el umbral ALERT-15 ya fue identificado para un documento en su ciclo actual
**Cuando** la revisión se ejecuta de nuevo el mismo día
**Entonces** no se vuelve a identificar.

### CA-07 — Nuevo ciclo tras renovación
**Dado que** un documento fue renovado (HU-009) y su nuevo vencimiento está a 30 días
**Cuando** se ejecuta la revisión diaria
**Entonces** se identifica ALERT-30 para el nuevo ciclo.

### CA-08 — Error aislado
**Dado que** un documento tiene datos inválidos
**Cuando** se ejecuta la revisión diaria
**Entonces** ese documento se omite y los demás se procesan normalmente.

### CA-09 — Recuperación de un umbral omitido
**Dado que** la revisión no se ejecutó el día en que a un documento le quedaban 15 días y hoy le quedan 14
**Cuando** se ejecuta la revisión diaria
**Entonces** se identifica ALERT-15 una sola vez, aunque la revisión se repita.

### CA-10 — Sin alertas obsoletas
**Dado que** a un documento le quedan 12 días y no tiene ninguna alerta en su ciclo
**Cuando** se ejecuta la revisión diaria
**Entonces** se identifica solo ALERT-15 (umbral más urgente alcanzado) y no ALERT-30.

### CA-11 — Documento vencido sin alertas pendientes
**Dado que** un documento venció ayer sin que se generara ALERT-7
**Cuando** se ejecuta la revisión diaria
**Entonces** no se genera ninguna alerta y su estado pasa a "Vencido".

## Caso exitoso

**Entrada:** revisión del 01/12/2026; documento con vencimiento 08/12/2026
→ **Validación:** fecha válida; ALERT-7 no identificado en el ciclo
→ **Procesamiento:** estado "Próximo a vencer"; se identifica ALERT-7
→ **Resultado:** HU-008 genera la alerta de 7 días.

## Casos de error

### Error 1 — Documento con datos inválidos
- **Condición:** fecha de vencimiento ausente o inválida.
- **Acción:** revisión diaria.
- **Resultado:** el documento se omite.
- **Datos que NO deben modificarse:** estado, umbrales e historial de ese documento.

### Error 2 — Revisión no ejecutada en un día de umbral
- **Condición:** el proceso no corrió el día exacto del umbral.
- **Acción:** siguiente revisión.
- **Resultado:** se identifica el umbral más urgente alcanzado que no tenga alerta activa en el ciclo (RN-05, SOL-04).
- **Datos que NO deben modificarse:** umbrales ya identificados.

## Integridad / no modificación

Para cada documento, el cambio de estado, su historial y el umbral identificado se guardan juntos; un fallo en un documento no revierte ni bloquea los demás.

## Información pendiente

- ~~Recuperación de umbrales omitidos~~: **Resuelto** (SOL-04).
- ~~Hora de ejecución de la revisión diaria~~: **Aplicada la inferencia** — todos los días a la 01:00 (`routes/console.php`); se puede cambiar sin afectar a las reglas.
- ~~Documentos que entran ya dentro de un umbral~~: **Confirmado** (SOL-10) — reciben la alerta del umbral más urgente en la siguiente revisión (CA-04).

## Gherkin / BDD

```gherkin
Feature: Revisión diaria de vencimientos

  Scenario Outline: Identificar umbrales
    Given a un documento le quedan <dias> días para vencer
    When se ejecuta la revisión diaria
    Then se identifica el umbral "<umbral>"

    Examples:
      | dias | umbral   |
      | 30   | ALERT-30 |
      | 15   | ALERT-15 |
      | 7    | ALERT-7  |

  Scenario: Documento vencido
    Given la fecha de vencimiento de un documento fue ayer
    When se ejecuta la revisión diaria
    Then el estado del documento cambia a "Vencido"

  Scenario: Umbral no repetido en el mismo ciclo
    Given el umbral "ALERT-15" ya fue identificado en el ciclo actual
    When se ejecuta la revisión diaria otra vez
    Then no se identifica de nuevo "ALERT-15"
```
