# HU-015 — Modificar Documento

> **Actualizada 2026-12-01 (PRD v0.6):** aplica SOL-03 de `BDD/solucion.md`.

> **Actualizada 2026-12-02 (PRD v0.7):** aplica SOL-14 de `04_BDD/solucion_2.md`.

## Identificación

| Campo | Valor |
|---|---|
| ID | HU-015 |
| Título | Modificar Documento |
| Módulo | Gestión de documentos |
| Actor principal | Personal de seguros (SEG, documentos asignados); también Administrador (ADM) |
| Prioridad | ALTA |
| Estimación | 5 SP |
| Dependencias | HU-003, HU-004, HU-006, HU-012 |
| Estado | Pendiente |
| Requisito origen | FR-015 · NFR-006 |

## Historia de usuario

> **Como** Personal de seguros responsable de un documento,
> **quiero** corregir los datos de un documento registrado,
> **para** mantener la información correcta sin tener que registrarlo de nuevo.

## Estimación

**5 SP** — Edición con las mismas validaciones del registro, control de permisos por documento asignado, recálculo del estado y registro de los campos modificados en el historial.

## Dependencias

- **HU-003 Registrar Documento:** el documento debe existir; se reutilizan sus validaciones.
- **HU-004 Registrar Fechas:** validaciones de fechas.
- **HU-006 Calcular Estado:** recálculo si cambian las fechas.
- **HU-012 Controlar Acceso por Rol:** SEG solo modifica sus documentos.

## Precondiciones

- El usuario ha iniciado sesión como SEG responsable del documento, o como ADM.

## Reglas de negocio

### RN-01 — Quién modifica
El SEG modifica solo sus documentos asignados; el ADM, cualquiera. El SUPER no modifica. *(PRD 3.2)*

### RN-02 — Campos no editables
No se modifican desde aquí: el estado (calculado), el responsable (HU-013), el historial, el usuario y la fecha de registro. *(PRD RN-02, RN-07, RN-10)*

### RN-03 — Mismas validaciones
Se aplican las validaciones del registro: obligatorios, código único, no duplicidad, número de póliza según tipo y fechas coherentes. *(PRD RN-09)*

### RN-04 — Recálculo y historial
Si cambian las fechas, el estado se recalcula. Toda modificación se registra en el historial con los campos modificados. *(PRD 7.2 FR-015)*

### RN-05 — Corrección vs. renovación
Corregir fechas por error de registro se hace aquí; extender la vigencia de un documento se hace con una renovación (HU-009). Una corrección no crea registro de renovación. *(PRD RN-12, SOL-03)*

### RN-06 — Alertas al corregir el vencimiento
Una corrección efectiva de la fecha de vencimiento invalida las alertas pendientes que ya no corresponden (se conservan como histórico), recalcula el estado y reinicia la programación de alertas para la nueva fecha. Guardar la misma fecha de vencimiento no reinicia las alertas. *(PRD RN-04, SOL-03)*

## Descripción funcional

1. **Qué hace:** permite editar los datos de un documento.
2. **Datos editables:** código, nombre, tipo, cliente, número de póliza, fechas de vigencia y vencimiento, observaciones. El archivo PDF queda fuera de la v1 (SOL-14).
3. **Validaciones:** las de HU-003 y HU-004, excluyendo el propio documento en la comprobación de duplicados.
4. **Resultado exitoso:** cambios guardados, estado recalculado si corresponde y evento "Modificación" en el historial.
5. **Resultado ante error:** mensaje; el documento queda como estaba.
6. **Información que se actualiza:** datos del documento, estado, historial y, si cambia el vencimiento, alertas.

## Criterios de aceptación

### CA-01 — Modificación exitosa
**Dado que** Ana es responsable de DOC-0001
**Cuando** corrige el número de póliza
**Entonces** el cambio se guarda y el historial registra el campo modificado, el valor anterior y el nuevo.

### CA-02 — Corrección de fecha con recálculo
**Dado que** DOC-0001 está "Vigente"
**Cuando** Ana corrige la fecha de vencimiento a una fecha dentro de 10 días
**Entonces** el estado pasa a "Próximo a vencer".

### CA-03 — Código duplicado
**Dado que** existe DOC-0002
**Cuando** Ana cambia el código de DOC-0001 a DOC-0002
**Entonces** el sistema rechaza la modificación.

### CA-04 — Fechas incoherentes
**Dado que** Ana edita DOC-0001
**Cuando** pone una fecha de vencimiento anterior a la vigencia
**Entonces** el sistema rechaza la modificación.

### CA-05 — Estado y responsable no editables
**Dado que** Ana edita DOC-0001
**Cuando** revisa el formulario
**Entonces** el estado y el responsable no se pueden modificar.

### CA-06 — Documento ajeno
**Dado que** DOC-0002 está asignado a Luis
**Cuando** Ana intenta modificarlo
**Entonces** el sistema deniega la operación.

### CA-07 — Supervisor sin permiso
**Dado que** un usuario SUPER ha iniciado sesión
**Cuando** intenta modificar un documento
**Entonces** el sistema deniega la operación.

### CA-08 — La corrección del vencimiento reinicia las alertas
**Dado que** DOC-0002 tiene la alerta ALERT-30 pendiente del ciclo con vencimiento 01/06/2027
**Cuando** Luis corrige la fecha de vencimiento a 05/06/2027
**Entonces** ALERT-30 del ciclo anterior queda invalidada y se conserva, y las alertas se generan de nuevo para el 05/06/2027.

### CA-09 — Guardar la misma fecha no reinicia las alertas
**Dado que** DOC-0002 tiene la alerta ALERT-30 pendiente
**Cuando** Luis guarda el documento sin cambiar la fecha de vencimiento
**Entonces** la alerta sigue pendiente y no se genera otra.

## Caso exitoso

**Entrada:** Ana corrige el nombre de DOC-0001 a "Póliza automotor flota"
→ **Validación:** Ana es la responsable; datos válidos
→ **Procesamiento:** se guarda el cambio y el evento "Modificación"
→ **Resultado:** documento actualizado con trazabilidad del cambio.

## Casos de error

### Error 1 — Datos inválidos
- **Condición:** obligatorio vacío, duplicado o fechas incoherentes.
- **Acción:** guardar.
- **Resultado:** rechazo con mensaje.
- **Datos que NO deben modificarse:** todos los datos del documento, su estado e historial.

### Error 2 — Sin permiso
- **Condición:** SEG no responsable, o SUPER.
- **Acción:** modificar.
- **Resultado:** operación denegada.
- **Datos que NO deben modificarse:** el documento.

## Integridad / no modificación

Los cambios, el recálculo de estado, la invalidación de alertas (si corresponde) y el evento de historial se guardan juntos; si algo falla, el documento queda exactamente como estaba.

## Información pendiente

- ~~Archivo adjunto PDF~~: **Fuera de la v1** (SOL-14).
- ~~Si una corrección de fechas reinicia las alertas del ciclo~~: **Resuelto** (SOL-03) — sí, solo si cambia la fecha de vencimiento.

## Gherkin / BDD

```gherkin
Feature: Modificación de documentos

  Scenario: Responsable corrige un dato
    Given "Ana" es responsable de "DOC-0001"
    When corrige el número de póliza
    Then el cambio se guarda
    And el historial registra el valor anterior y el nuevo

  Scenario: Corrección de vencimiento recalcula el estado
    Given "DOC-0001" está "Vigente"
    When "Ana" cambia la fecha de vencimiento a una fecha dentro de 10 días
    Then el estado de "DOC-0001" es "Próximo a vencer"

  Scenario: Documento de otro responsable
    Given "DOC-0002" está asignado a "Luis"
    When "Ana" intenta modificarlo
    Then el sistema deniega la operación
```
