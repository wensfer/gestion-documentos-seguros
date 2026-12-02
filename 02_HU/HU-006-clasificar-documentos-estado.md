# HU-006 — Calcular Estado del Documento

## Identificación

| Campo | Valor |
|---|---|
| ID | HU-006 |
| Título | Calcular Estado del Documento |
| Módulo | Control de vigencia |
| Actor principal | Sistema (beneficiarios: SEG, SUPER, ADM) |
| Prioridad | CRÍTICA |
| Estimación | 3 SP |
| Dependencias | HU-004 |
| Estado | Pendiente |
| Requisito origen | FR-006 |

## Historia de usuario

> **Como** Personal de seguros o Supervisor,
> **quiero** que el sistema calcule automáticamente si cada documento está Vigente, Próximo a vencer o Vencido,
> **para** saber de un vistazo cuáles requieren atención sin revisar las fechas una por una.

## Estimación

**3 SP** — Una regla única basada en los días restantes, aplicada al registrar, consultar, modificar y renovar, con registro del cambio en el historial.

## Dependencias

- **HU-004 Registrar Fechas:** el cálculo usa la fecha de vencimiento.
- Es usada por HU-003, HU-005, HU-007, HU-009 y HU-015.

## Precondiciones

- El documento tiene una fecha de vencimiento válida.

## Reglas de negocio

### RN-01 — Regla de cálculo
Con `días = fecha de vencimiento − fecha actual`: *(PRD RN-01)*

| Estado | Condición |
|---|---|
| Vigente | días > 30 |
| Próximo a vencer | 0 ≤ días ≤ 30 |
| Vencido | días < 0 |

### RN-02 — Momentos del cálculo
El estado se calcula al registrar, consultar, modificar o renovar un documento, y en la revisión diaria (HU-007). *(PRD RN-02, RN-06, FR-015)*

### RN-03 — Estado no editable
El usuario no puede asignar ni cambiar el estado manualmente. *(PRD RN-02)*

### RN-04 — Alertas no son estados
Los umbrales de 15 y 7 días generan alertas, pero no estados nuevos. *(PRD RN-03)*

### RN-05 — Historial de cambios de estado
Cada cambio de estado se registra en el historial; si el estado no cambia, no se registra nada. *(PRD 6.4.7)*

## Descripción funcional

1. **Qué hace:** calcula el estado del documento a partir de su fecha de vencimiento y la fecha actual.
2. **Datos que usa:** fecha de vencimiento y fecha actual.
3. **Validaciones:** fecha de vencimiento presente y válida.
4. **Resultado exitoso:** el documento muestra el estado correcto en consultas, alertas y reportes.
5. **Resultado ante error:** si la fecha no es válida, se conserva el estado anterior.
6. **Información que se actualiza:** estado del documento e historial (si cambió).

## Criterios de aceptación

### CA-01 — Vigente
**Dado que** a un documento le quedan 31 días para vencer
**Cuando** el sistema calcula su estado
**Entonces** el estado es "Vigente".

### CA-02 — Próximo a vencer en el límite
**Dado que** a un documento le quedan 30 días
**Cuando** el sistema calcula su estado
**Entonces** el estado es "Próximo a vencer".

### CA-03 — Día del vencimiento
**Dado que** la fecha de vencimiento es hoy (0 días)
**Cuando** el sistema calcula su estado
**Entonces** el estado es "Próximo a vencer".

### CA-04 — Vencido
**Dado que** la fecha de vencimiento fue ayer
**Cuando** el sistema calcula su estado
**Entonces** el estado es "Vencido".

### CA-05 — Cambio registrado en historial
**Dado que** un documento estaba "Vigente" y hoy le quedan 30 días
**Cuando** el sistema recalcula su estado
**Entonces** el estado pasa a "Próximo a vencer" y el historial registra el cambio con estado anterior, nuevo, fecha y autor "Sistema".

### CA-06 — Sin cambio, sin historial
**Dado que** el estado calculado es igual al actual
**Cuando** el sistema recalcula
**Entonces** no se crea ninguna entrada de historial.

### CA-07 — Estado no editable
**Dado que** un usuario edita un documento
**Cuando** revisa el formulario
**Entonces** el estado se muestra, pero no puede modificarse.

## Caso exitoso

**Entrada:** documento con vencimiento dentro de 15 días, estado actual "Vigente"
→ **Validación:** fecha válida
→ **Procesamiento:** 0 ≤ 15 ≤ 30 → "Próximo a vencer"; se registra el cambio
→ **Resultado:** el documento aparece como "Próximo a vencer".

## Casos de error

### Error 1 — Fecha de vencimiento inválida
- **Condición:** fecha ausente o inválida.
- **Acción:** calcular estado.
- **Resultado:** no se calcula.
- **Datos que NO deben modificarse:** estado actual e historial.

## Integridad / no modificación

El cambio de estado y su entrada de historial se guardan juntos; si uno falla, no se guarda ninguno.

## Información pendiente

Ninguna.

## Gherkin / BDD

```gherkin
Feature: Cálculo del estado del documento

  Scenario Outline: Estado según días restantes
    Given a un documento le quedan <dias> días para vencer
    When el sistema calcula su estado
    Then el estado es "<estado>"

    Examples:
      | dias | estado           |
      | 200  | Vigente          |
      | 31   | Vigente          |
      | 30   | Próximo a vencer |
      | 15   | Próximo a vencer |
      | 0    | Próximo a vencer |
      | -1   | Vencido          |
```
