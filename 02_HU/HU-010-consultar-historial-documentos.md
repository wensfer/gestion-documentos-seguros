# HU-010 — Consultar Historial del Documento

> **Actualizada 2026-12-01 (PRD v0.6):** aplica SOL-01 de `BDD/solucion.md`.

## Identificación

| Campo | Valor |
|---|---|
| ID | HU-010 |
| Título | Consultar Historial del Documento |
| Módulo | Consultas |
| Actor principal | Personal de seguros (SEG, asignados), Supervisor (SUPER), Administrador (ADM) |
| Prioridad | ALTA |
| Estimación | 3 SP |
| Dependencias | HU-003, HU-006, HU-009 |
| Estado | Pendiente |
| Requisito origen | FR-010 |

## Historia de usuario

> **Como** Supervisor o Personal de seguros,
> **quiero** ver el historial completo de un documento,
> **para** conocer sus cambios de estado, renovaciones y responsables, y respaldar el seguimiento realizado.

## Estimación

**3 SP** — Vista de solo lectura, ordenada cronológicamente, sobre eventos que generan otras HU.

## Dependencias

- **HU-003 Registrar Documento:** evento "Registro".
- **HU-006 Calcular Estado:** eventos "Cambio de estado".
- **HU-009 Registrar Renovación:** eventos "Renovación".
- Eventos adicionales de HU-013 (reasignación) y HU-015 (modificación).

## Precondiciones

- El usuario ha iniciado sesión con permiso sobre el documento.

## Reglas de negocio

### RN-01 — Eventos registrados
El historial incluye: registro, cambio de estado, renovación, reasignación y modificación. *(PRD 6.4.7)*

### RN-02 — Visibilidad
ADM y SUPER ven el historial de todos los documentos; SEG, el de sus documentos asignados actualmente. Tras una reasignación, el nuevo responsable ve el historial **completo** del documento (incluidos los eventos anteriores) y el responsable anterior deja de verlo. *(PRD 3.2, SOL-01)*

### RN-03 — Historial inmutable
El historial no se puede modificar ni eliminar. *(PRD RN-10)*

## Descripción funcional

1. **Qué hace:** muestra los eventos de un documento en orden cronológico.
2. **Datos de cada evento:** fecha y hora, tipo de evento, estado anterior y nuevo, usuario (o "Sistema") y detalle (fechas anteriores/nuevas, responsable anterior/nuevo, campos modificados).
3. **Validaciones:** documento existente y usuario con permiso.
4. **Resultado exitoso:** lista cronológica de eventos.
5. **Resultado ante error:** acceso denegado o "documento no encontrado".
6. **Información que se actualiza:** ninguna.

## Criterios de aceptación

### CA-01 — Historial completo
**Dado que** un documento fue registrado, pasó a "Próximo a vencer" y fue renovado
**Cuando** el Supervisor consulta su historial
**Entonces** ve los tres eventos en orden cronológico.

### CA-02 — Cambio de estado automático
**Dado que** la revisión diaria cambió un documento a "Vencido"
**Cuando** se consulta su historial
**Entonces** el evento muestra estado anterior, estado nuevo, fecha y autor "Sistema".

### CA-03 — Renovación
**Dado que** un documento fue renovado
**Cuando** se consulta su historial
**Entonces** el evento muestra las fechas anteriores y las nuevas, y el usuario que renovó.

### CA-04 — Reasignación
**Dado que** un documento fue reasignado de Ana a Luis
**Cuando** se consulta su historial
**Entonces** el evento muestra el responsable anterior, el nuevo y el Administrador que lo reasignó.

### CA-05 — Solo lectura
**Dado que** un usuario consulta un historial
**Cuando** visualiza los eventos
**Entonces** no tiene opción de editarlos ni eliminarlos.

### CA-06 — Documento ajeno
**Dado que** un documento está asignado a Luis
**Cuando** Ana (SEG) intenta ver su historial
**Entonces** el sistema deniega el acceso (SOL-01).

### CA-07 — Historial completo para el nuevo responsable
**Dado que** un documento con eventos de registro y renovación fue reasignado de Ana a Luis
**Cuando** Luis consulta su historial
**Entonces** ve todos los eventos del documento, incluidos los anteriores a la reasignación, y Ana ya no puede consultarlo.

## Caso exitoso

**Entrada:** Supervisor abre el historial de DOC-0001
→ **Validación:** documento existente, rol con visibilidad total
→ **Procesamiento:** obtención de eventos ordenados por fecha
→ **Resultado:** historial completo visible.

## Casos de error

### Error 1 — Documento inexistente
- **Condición:** el documento no existe.
- **Acción:** consultar historial.
- **Resultado:** "documento no encontrado".
- **Datos que NO deben modificarse:** ninguno.

### Error 2 — Sin permiso
- **Condición:** SEG consulta un documento no asignado.
- **Acción:** consultar historial.
- **Resultado:** acceso denegado.
- **Datos que NO deben modificarse:** ninguno.

## Integridad / no modificación

La consulta es de solo lectura; el historial no se altera.

## Información pendiente

- ~~Si el Personal de seguros puede consultar el historial de documentos de otros responsables~~: **Resuelto** (SOL-01) — no; solo el de sus documentos asignados.

## Gherkin / BDD

```gherkin
Feature: Historial del documento

  Scenario: Consultar historial completo
    Given un documento fue registrado, pasó a "Próximo a vencer" y fue renovado
    When el Supervisor consulta su historial
    Then ve los eventos "Registro", "Cambio de estado" y "Renovación" en orden cronológico

  Scenario: Historial no editable
    Given el usuario consulta el historial de un documento
    Then no tiene opción de editar ni eliminar eventos
```
