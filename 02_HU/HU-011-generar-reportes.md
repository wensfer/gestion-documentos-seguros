# HU-011 — Generar Reportes

> **Actualizada 2026-12-02 (PRD v0.7):** aplica SOL-14 de `04_BDD/solucion_2.md`.

## Identificación

| Campo | Valor |
|---|---|
| ID | HU-011 |
| Título | Generar Reportes |
| Módulo | Reportes |
| Actor principal | Supervisor (SUPER), Administrador (ADM) |
| Prioridad | BAJA |
| Estimación | 8 SP |
| Dependencias | HU-002, HU-003, HU-006, HU-009 |
| Estado | Pendiente |
| Requisito origen | FR-011 · NFR-004 |

## Historia de usuario

> **Como** Supervisor,
> **quiero** generar reportes de los documentos por estado, renovaciones, responsable y cliente,
> **para** supervisar la situación general y decidir dónde actuar antes de que los documentos venzan.

## Estimación

**8 SP** — Siete reportes con filtros y visualización en pantalla. La exportación a Excel/PDF queda fuera de la v1 (SOL-14).

## Dependencias

- **HU-002 Registrar Cliente:** reporte por cliente.
- **HU-003 Registrar Documento:** fuente de datos y responsable.
- **HU-006 Calcular Estado:** reportes por estado.
- **HU-009 Registrar Renovación:** reporte de renovaciones.

## Precondiciones

- El usuario ha iniciado sesión con rol SUPER o ADM.

## Reglas de negocio

### RN-01 — Reportes disponibles *(PRD 6.5)*

| Reporte | Información |
|---|---|
| General de documentos | Todos los documentos registrados |
| Documentos vigentes | Más de 30 días restantes |
| Próximos a vencer | 0 a 30 días restantes |
| Documentos vencidos | Fecha de vencimiento superada |
| Renovaciones | Historial de renovaciones |
| Por responsable | Documentos asignados a cada usuario SEG |
| Por cliente | Documentos asociados a cada cliente |

### RN-02 — Usuarios autorizados
Solo SUPER y ADM generan reportes. *(PRD FR-011, 3.2)*

### RN-03 — Estados actualizados
Los estados se calculan al generar el reporte. *(PRD RN-02)*

### RN-04 — Visualización
Los reportes se ven en pantalla con filtros y se pueden imprimir desde el navegador; la exportación a Excel/PDF queda fuera de la v1. *(PRD 6.5, SOL-14)*

## Descripción funcional

1. **Qué hace:** genera el reporte elegido con los datos actuales.
2. **Datos que consulta:** tipo de reporte y filtros opcionales (rango de fechas, tipo de documento, cliente, responsable).
3. **Validaciones:** rango de fechas coherente.
4. **Resultado exitoso:** reporte en pantalla con el detalle de los documentos y el total de registros.
5. **Sin datos / error:** mensaje "no hay documentos para los criterios" o aviso de rango inválido.
6. **Información que se actualiza:** ninguna.

## Criterios de aceptación

### CA-01 — Reporte general
**Dado que** existen 10 documentos Vigentes, 3 Próximos a vencer y 2 Vencidos
**Cuando** el Supervisor genera el reporte general
**Entonces** ve los 15 documentos con su estado y el total por estado.

### CA-02 — Reportes por estado
**Dado que** existen documentos en los tres estados
**Cuando** el Supervisor genera el reporte "Próximos a vencer"
**Entonces** ve solo los documentos con 0 a 30 días restantes.

### CA-03 — Reporte de renovaciones
**Dado que** se registraron renovaciones en noviembre de 2026
**Cuando** el Administrador genera el reporte de renovaciones de ese mes
**Entonces** ve cada renovación con documento, fechas anteriores, nuevas fechas y usuario.

### CA-04 — Reporte por responsable
**Dado que** Ana tiene 3 documentos y Luis 5
**Cuando** el Supervisor genera el reporte por responsable
**Entonces** ve los documentos agrupados por Ana (3) y Luis (5), con su estado.

### CA-05 — Reporte por cliente
**Dado que** el cliente "Transportes Andes" tiene 4 documentos
**Cuando** el Supervisor genera el reporte por cliente para ese cliente
**Entonces** ve sus 4 documentos con su estado.

### CA-06 — Sin datos
**Dado que** ningún documento cumple los filtros
**Cuando** se genera el reporte
**Entonces** el sistema indica que no hay documentos para esos criterios.

### CA-07 — Personal de seguros sin permiso
**Dado que** un usuario SEG ha iniciado sesión
**Cuando** intenta generar un reporte
**Entonces** el sistema deniega el acceso.

## Caso exitoso

**Entrada:** Supervisor, reporte "Por responsable"
→ **Validación:** rol SUPER
→ **Procesamiento:** cálculo de estados y agrupación por responsable
→ **Resultado:** documentos agrupados por usuario SEG con totales.

## Casos de error

### Error 1 — Rango de fechas inválido
- **Condición:** desde > hasta.
- **Acción:** generar reporte.
- **Resultado:** mensaje de rango inválido.
- **Datos que NO deben modificarse:** ninguno.

### Error 2 — Usuario no autorizado
- **Condición:** rol SEG.
- **Acción:** generar reporte.
- **Resultado:** acceso denegado.
- **Datos que NO deben modificarse:** ninguno.

## Integridad / no modificación

Generar un reporte es de solo lectura (salvo el recálculo de estados de HU-006); no modifica documentos, alertas ni historial.

## Información pendiente

- ~~Exportación a Excel y PDF~~: **Fuera de la v1** (SOL-14).

## Gherkin / BDD

```gherkin
Feature: Reportes

  Scenario: Reporte por responsable
    Given "Ana" tiene 3 documentos y "Luis" tiene 5
    When el Supervisor genera el reporte "Por responsable"
    Then ve 3 documentos de "Ana" y 5 de "Luis"

  Scenario: Reporte de próximos a vencer
    Given existen documentos "Vigente", "Próximo a vencer" y "Vencido"
    When el Supervisor genera el reporte "Próximos a vencer"
    Then ve solo los documentos con estado "Próximo a vencer"

  Scenario: Personal de seguros sin acceso
    Given un usuario "SEG" ha iniciado sesión
    When intenta generar un reporte
    Then el sistema deniega el acceso
```
