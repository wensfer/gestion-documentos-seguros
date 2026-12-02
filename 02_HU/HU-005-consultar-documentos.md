# HU-005 — Consultar Documentos

> **Actualizada 2026-12-01 (PRD v0.6):** aplica SOL-01 de `BDD/solucion.md`.

> **Actualizada 2026-12-02 (PRD v0.7):** aplica SOL-08 de `04_BDD/solucion_2.md`.

## Identificación

| Campo | Valor |
|---|---|
| ID | HU-005 |
| Título | Consultar Documentos |
| Módulo | Consultas |
| Actor principal | Personal de seguros (SEG), Supervisor (SUPER), Administrador (ADM) |
| Prioridad | ALTA |
| Estimación | 5 SP |
| Dependencias | HU-003, HU-006, HU-012 |
| Estado | Pendiente |
| Requisito origen | FR-005 · NFR-002 |

## Historia de usuario

> **Como** usuario autorizado (Personal de seguros, Supervisor o Administrador),
> **quiero** buscar documentos filtrando por tipo, estado, fechas, cliente y responsable,
> **para** encontrar rápidamente los documentos que debo revisar o gestionar.

## Estimación

**5 SP** — Listado con cinco filtros combinables, visibilidad distinta según el rol y estado calculado al consultar.

## Dependencias

- **HU-003 Registrar Documento:** debe haber documentos.
- **HU-006 Calcular Estado:** el estado se calcula al consultar y se usa como filtro.
- **HU-012 Controlar Acceso por Rol:** define qué documentos ve cada rol.

## Precondiciones

- El usuario ha iniciado sesión con rol SEG, SUPER o ADM.

## Reglas de negocio

### RN-01 — Filtros
Se puede filtrar por tipo de documento, estado, rango de fechas de vencimiento, cliente y responsable, combinados o no. *(PRD FR-005)*

### RN-02 — Visibilidad por rol
- ADM y SUPER ven **todos** los documentos.
- SEG ve **solo sus documentos asignados** actualmente. *(PRD 3.2, SOL-01)*

### RN-03 — Estado actualizado
El estado de cada documento se calcula al consultarlo. Si cambió por el paso del tiempo, el historial registra el "Cambio de estado" con autor "Sistema", no con el usuario que consulta. *(PRD RN-02, SOL-08)*

### RN-04 — Solo lectura
Consultar no modifica documentos. *(Inferencia razonable)*

## Descripción funcional

1. **Qué hace:** muestra un listado de documentos según filtros y rol.
2. **Datos que consulta:** filtros opcionales: tipo, estado (Vigente / Próximo a vencer / Vencido), fecha de vencimiento desde–hasta, cliente y responsable.
3. **Validaciones:** rango de fechas coherente (desde ≤ hasta).
4. **Resultado exitoso:** lista con código, nombre, tipo, cliente, responsable, fecha de vencimiento, días restantes y estado *(columnas: inferencia razonable)*, con acceso al detalle.
5. **Sin resultados / error:** mensaje "No se encontraron documentos" o aviso de rango inválido.
6. **Información que se actualiza:** ninguna, salvo el estado calculado (HU-006).

## Criterios de aceptación

### CA-01 — Filtro por estado
**Dado que** existen documentos Vigentes, Próximos a vencer y Vencidos
**Cuando** el Supervisor filtra por "Próximo a vencer"
**Entonces** ve solo los documentos con ese estado.

### CA-02 — Filtro por cliente
**Dado que** existen documentos de varios clientes
**Cuando** el Administrador filtra por el cliente "Transportes Andes"
**Entonces** ve solo los documentos de ese cliente.

### CA-03 — Filtro por responsable
**Dado que** existen documentos asignados a Ana y a Luis
**Cuando** el Supervisor filtra por el responsable "Luis"
**Entonces** ve solo los documentos de Luis.

### CA-04 — Filtros combinados
**Dado que** existen documentos de varios tipos y estados
**Cuando** el usuario filtra por tipo "Póliza" y estado "Vencido"
**Entonces** ve solo las pólizas vencidas.

### CA-05 — Visibilidad del Personal de seguros
**Dado que** Ana (SEG) tiene 3 documentos asignados y Luis tiene 5
**Cuando** Ana consulta los documentos sin filtros
**Entonces** ve solo sus 3 documentos.

### CA-06 — Estado actualizado al consultar
**Dado que** un documento estaba "Vigente" y hoy le quedan 30 días para vencer
**Cuando** el usuario lo consulta
**Entonces** el documento aparece como "Próximo a vencer".

### CA-07 — Rango inválido
**Dado que** el usuario indica una fecha "desde" posterior a "hasta"
**Cuando** consulta
**Entonces** el sistema indica que el rango no es válido.

### CA-08 — Sin resultados
**Dado que** ningún documento cumple los filtros
**Cuando** el usuario consulta
**Entonces** el sistema informa que no se encontraron documentos.

## Caso exitoso

**Entrada:** Supervisor filtra tipo "Póliza" + estado "Próximo a vencer"
→ **Validación:** filtros válidos, rol con visibilidad total
→ **Procesamiento:** cálculo de estados y búsqueda
→ **Resultado:** lista de pólizas próximas a vencer de todos los responsables.

## Casos de error

### Error 1 — Rango de fechas inválido
- **Condición:** desde > hasta.
- **Acción:** consultar.
- **Resultado:** mensaje de rango inválido.
- **Datos que NO deben modificarse:** ninguno.

### Error 2 — Documento de otro responsable
- **Condición:** un SEG intenta abrir el detalle de un documento que no tiene asignado.
- **Acción:** consultar el detalle.
- **Resultado:** acceso denegado (SOL-01).
- **Datos que NO deben modificarse:** ninguno.

## Integridad / no modificación

La consulta solo lee datos; el único cambio permitido es la actualización del estado calculado (HU-006).

## Información pendiente

- ~~Si el Personal de seguros puede consultar documentos de otros responsables~~: **Resuelto** (SOL-01) — no; solo sus documentos asignados.
- ~~Paginación y orden por defecto~~: **Aplicada la inferencia** — ordenado por fecha de vencimiento ascendente, 25 documentos por página (configurable).

## Gherkin / BDD

```gherkin
Feature: Consulta de documentos

  Scenario: Supervisor filtra por responsable
    Given existen documentos asignados a "Ana" y a "Luis"
    And el usuario "SUPER" ha iniciado sesión
    When filtra por el responsable "Luis"
    Then ve solo los documentos de "Luis"

  Scenario: Personal de seguros ve solo sus documentos
    Given "Ana" tiene 3 documentos asignados y "Luis" tiene 5
    When "Ana" consulta los documentos sin filtros
    Then ve 3 documentos

  Scenario: Consulta sin resultados
    Given ningún documento cumple los filtros
    When el usuario consulta
    Then el sistema informa que no se encontraron documentos
```
