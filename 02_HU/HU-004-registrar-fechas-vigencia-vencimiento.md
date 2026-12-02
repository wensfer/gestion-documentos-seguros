# HU-004 — Registrar Fechas de Vigencia y Vencimiento

## Identificación

| Campo | Valor |
|---|---|
| ID | HU-004 |
| Título | Registrar Fechas de Vigencia y Vencimiento |
| Módulo | Gestión de documentos |
| Actor principal | Personal de seguros (SEG); también Administrador (ADM) |
| Prioridad | CRÍTICA |
| Estimación | 3 SP |
| Dependencias | HU-003 |
| Estado | Pendiente |
| Requisito origen | FR-004 · NFR-006 |

## Historia de usuario

> **Como** Personal de seguros,
> **quiero** registrar la fecha de inicio de vigencia y la fecha de vencimiento de cada documento,
> **para** saber hasta cuándo es válido y que el sistema me avise antes de que venza.

## Estimación

**3 SP** — Dos fechas obligatorias con validación de formato y coherencia, reutilizadas en el registro (HU-003), la modificación (HU-015) y la renovación (HU-009).

## Dependencias

- **HU-003 Registrar Documento:** las fechas forman parte del registro del documento.

## Precondiciones

- El usuario ha iniciado sesión con rol SEG o ADM.
- Se está registrando un documento.

## Reglas de negocio

### RN-01 — Fechas obligatorias
Todo documento tiene fecha de inicio de vigencia y fecha de vencimiento. *(PRD FR-004, 6.4.4)*

### RN-02 — Fechas ingresadas por el usuario
El sistema no calcula las fechas; las ingresa el usuario. *(PRD 2.4 Supuestos)*

### RN-03 — Coherencia
La fecha de vencimiento debe ser **posterior** a la de vigencia (no puede ser igual ni anterior). *(PRD RN-09, 7.2 FR-004)*

### RN-04 — Base del estado y las alertas
La fecha de vencimiento determina el estado (HU-006) y las alertas (HU-007, HU-008). *(PRD RN-01, RN-03)*

## Descripción funcional

1. **Qué hace:** registra el periodo de validez (ciclo de vigencia) de un documento.
2. **Datos que introduce:** fecha de inicio de vigencia y fecha de vencimiento.
3. **Validaciones:** ambas obligatorias, formato de fecha válido, vencimiento posterior a vigencia.
4. **Resultado exitoso:** las fechas quedan en el documento y el estado se calcula con ellas.
5. **Resultado ante error:** mensaje con la fecha incorrecta; no se guarda el documento.
6. **Información que se actualiza:** fechas y estado del documento.

## Criterios de aceptación

### CA-01 — Fechas válidas
**Dado que** el usuario está registrando un documento
**Cuando** ingresa vigencia 01/12/2026 y vencimiento 30/11/2027
**Entonces** el sistema guarda ambas fechas.

### CA-02 — Vigencia obligatoria
**Dado que** el usuario está registrando un documento
**Cuando** deja vacía la fecha de vigencia
**Entonces** el sistema indica que es obligatoria y no guarda.

### CA-03 — Vencimiento obligatorio
**Dado que** el usuario está registrando un documento
**Cuando** deja vacía la fecha de vencimiento
**Entonces** el sistema indica que es obligatoria y no guarda.

### CA-04 — Vencimiento anterior a vigencia
**Dado que** el usuario está registrando un documento
**Cuando** ingresa vigencia 30/11/2027 y vencimiento 01/12/2026
**Entonces** el sistema rechaza el registro.

### CA-05 — Vencimiento igual a vigencia
**Dado que** el usuario está registrando un documento
**Cuando** ingresa la misma fecha como vigencia y vencimiento
**Entonces** el sistema rechaza el registro.

### CA-06 — Documento ya vencido
**Dado que** el usuario registra un documento cuya fecha de vencimiento ya pasó
**Cuando** guarda con fechas coherentes
**Entonces** el documento se registra con estado "Vencido" (HU-006).

## Caso exitoso

**Entrada:** vigencia 01/12/2026, vencimiento 30/11/2027
→ **Validación:** ambas presentes, formato válido, vencimiento > vigencia
→ **Procesamiento:** se guardan las fechas y se calcula el estado
→ **Resultado:** documento con ciclo de vigencia registrado.

## Casos de error

### Error 1 — Fecha faltante o inválida
- **Condición:** fecha vacía o con formato inválido.
- **Acción:** guardar.
- **Resultado:** rechazo con mensaje.
- **Datos que NO deben modificarse:** no se crea el documento.

### Error 2 — Fechas incoherentes
- **Condición:** vencimiento igual o anterior a vigencia.
- **Acción:** guardar.
- **Resultado:** rechazo con mensaje.
- **Datos que NO deben modificarse:** no se crea el documento.

## Integridad / no modificación

Si las fechas no son válidas, no se guarda el documento ni se calcula estado, se generan alertas o se crea historial.

## Información pendiente

Ninguna.

## Gherkin / BDD

```gherkin
Feature: Fechas de vigencia y vencimiento

  Scenario: Fechas válidas
    Given el usuario está registrando un documento
    When ingresa vigencia "01/12/2026" y vencimiento "30/11/2027"
    Then el sistema guarda ambas fechas

  Scenario Outline: Fechas incoherentes
    Given el usuario está registrando un documento
    When ingresa vigencia "<vigencia>" y vencimiento "<vencimiento>"
    Then el sistema rechaza el registro

    Examples:
      | vigencia   | vencimiento |
      | 30/11/2027 | 01/12/2026  |
      | 01/12/2026 | 01/12/2026  |
```
