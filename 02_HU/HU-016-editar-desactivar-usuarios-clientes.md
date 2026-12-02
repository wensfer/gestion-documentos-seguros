# HU-016 — Editar y Desactivar Usuarios y Clientes

> **Actualizada 2026-12-01 (PRD v0.6):** aplica SOL-02 de `BDD/solucion.md`.

> **Actualizada 2026-12-02 (PRD v0.7):** aplica SOL-05, SOL-06 y SOL-09 de `04_BDD/solucion_2.md`.

## Identificación

| Campo | Valor |
|---|---|
| ID | HU-016 |
| Título | Editar y Desactivar Usuarios y Clientes |
| Módulo | Gestión de usuarios y clientes |
| Actor principal | Administrador (ADM) |
| Prioridad | ALTA |
| Estimación | 5 SP |
| Dependencias | HU-001, HU-002, HU-013 |
| Estado | Pendiente |
| Requisito origen | FR-016 · NFR-004 |

## Historia de usuario

> **Como** Administrador,
> **quiero** editar los datos de usuarios y clientes y activarlos o desactivarlos,
> **para** mantener la información actualizada e impedir el acceso de personal que ya no trabaja en la empresa sin perder su historial.

## Estimación

**5 SP** — Edición y cambio de estado sobre dos entidades, con validaciones de unicidad y efectos sobre el inicio de sesión, la asignación de responsables y el registro de documentos.

## Dependencias

- **HU-001 Registrar Usuario** y **HU-002 Registrar Cliente:** los registros deben existir.
- **HU-013 Reasignar Responsable:** necesaria para reasignar los documentos de un usuario desactivado.

## Precondiciones

- El Administrador ha iniciado sesión.

## Reglas de negocio

### RN-01 — Solo el Administrador
Solo el ADM edita y activa/desactiva usuarios y clientes. *(PRD 3.2)*

### RN-02 — Desactivar en lugar de eliminar
Los usuarios y clientes no se eliminan; se desactivan para conservar el historial. *(PRD 6.4.8)*

### RN-03 — Usuario inactivo
Un usuario inactivo no puede iniciar sesión ni ser asignado como responsable. **No se completa la desactivación ordinaria de un SEG mientras tenga documentos asignados**: el Administrador debe reasignarlos antes a otro SEG activo (HU-013). Se conserva el historial de las asignaciones anteriores. *(PRD RN-11, SOL-02)*

### RN-04 — Cliente inactivo
Un cliente inactivo no aparece para registrar nuevos documentos; sus documentos existentes se conservan. *(Inferencia razonable, coherente con RN-11 y 6.4.8)*

### RN-05 — Unicidad al editar
Al editar se mantienen únicos la cédula y el correo de los usuarios y el CI/NIT de los clientes. *(PRD RN-09)*

### RN-06 — Contraseña
Al editar un usuario, la contraseña no se muestra; solo puede asignarse una nueva, que cumple la política de RN-13 y cierra las sesiones abiertas del usuario. *(PRD NFR-004, SOL-05)*

### RN-07 — Siempre hay un Administrador
El Administrador no puede desactivarse a sí mismo, y no se puede desactivar ni quitar el rol ADM al último Administrador activo. Tampoco se cambia el rol de un SEG con documentos asignados sin reasignarlos antes (HU-013). *(PRD RN-11, SOL-06)*

## Descripción funcional

1. **Qué hace:** permite editar los datos y cambiar el estado (Activo/Inactivo) de usuarios y clientes.
2. **Datos editables:** los campos definidos en HU-001 y HU-002 (incluido el rol del usuario), y el estado.
3. **Validaciones:** obligatorios completos y unicidad. Al intentar desactivar un usuario SEG con documentos asignados, el sistema rechaza la desactivación e indica cuántos documentos debe reasignar antes (HU-013).
4. **Resultado exitoso:** datos actualizados; si se desactiva, se aplican las restricciones de RN-03 o RN-04.
5. **Resultado ante error:** mensaje; no se guardan cambios.
6. **Información que se actualiza:** datos y estado del usuario o cliente.

## Criterios de aceptación

### CA-01 — Editar usuario
**Dado que** existe la usuaria Ana
**Cuando** el Administrador corrige su teléfono
**Entonces** el cambio se guarda.

### CA-02 — Desactivar usuario
**Dado que** Pedro es un usuario activo
**Cuando** el Administrador lo desactiva
**Entonces** Pedro no puede iniciar sesión y no aparece como responsable disponible.

### CA-03 — Desactivación bloqueada por documentos asignados
**Dado que** Pedro (SEG) tiene 4 documentos asignados
**Cuando** el Administrador intenta desactivarlo
**Entonces** el sistema no completa la desactivación, Pedro sigue Activo y se indica que tiene 4 documentos que deben reasignarse.

### CA-04 — Reactivar usuario
**Dado que** Pedro está inactivo
**Cuando** el Administrador lo activa
**Entonces** Pedro puede volver a iniciar sesión.

### CA-05 — Correo duplicado al editar
**Dado que** existe un usuario con el correo luis@aseguradora.com
**Cuando** el Administrador cambia el correo de Ana a luis@aseguradora.com
**Entonces** el sistema rechaza el cambio.

### CA-06 — Editar cliente
**Dado que** existe el cliente "Transportes Andes"
**Cuando** el Administrador actualiza su dirección
**Entonces** el cambio se guarda.

### CA-07 — Desactivar cliente
**Dado que** el cliente "Transportes Andes" tiene documentos
**Cuando** el Administrador lo desactiva
**Entonces** el cliente no aparece para registrar nuevos documentos y sus documentos existentes se conservan.

### CA-08 — Sin permiso
**Dado que** un usuario SEG o SUPER ha iniciado sesión
**Cuando** intenta editar o desactivar un usuario o cliente
**Entonces** el sistema deniega la operación.

### CA-09 — Desactivación después de reasignar
**Dado que** el Administrador reasignó los 4 documentos de Pedro a otro SEG activo
**Cuando** desactiva a Pedro
**Entonces** Pedro queda Inactivo y el historial de los documentos conserva su asignación anterior.

## Caso exitoso

**Entrada:** el Administrador reasigna los 4 documentos de Pedro (HU-013) y luego lo desactiva
→ **Validación:** rol ADM; Pedro sin documentos asignados
→ **Procesamiento:** Pedro pasa a Inactivo
→ **Resultado:** Pedro no puede iniciar sesión; sus documentos y alertas pendientes quedan con el nuevo responsable.

## Casos de error

### Error 1 — Dato duplicado o vacío
- **Condición:** cédula/correo/CI/NIT repetido u obligatorio vacío.
- **Acción:** guardar.
- **Resultado:** rechazo con mensaje.
- **Datos que NO deben modificarse:** el registro editado y los demás registros.

### Error 2 — Sin permiso
- **Condición:** rol distinto de ADM.
- **Acción:** editar o desactivar.
- **Resultado:** operación denegada.
- **Datos que NO deben modificarse:** usuarios y clientes.

## Integridad / no modificación

Desactivar un usuario o cliente no elimina ni modifica sus documentos, alertas ni historial.

## Información pendiente

- ~~Si el Administrador puede desactivarse a sí mismo o al último ADM activo~~: **Resuelto** (SOL-06) — no. Ver RN-07.
- ~~Si se impide desactivar a un SEG mientras tenga documentos asignados~~: **Resuelto** (SOL-02) — se impide.
- ~~Bloqueo inmediato de acceso como operación excepcional~~: **Fuera de la v1** (SOL-09).

## Gherkin / BDD

```gherkin
Feature: Edición y desactivación de usuarios y clientes

  Scenario: No desactivar un usuario con documentos asignados
    Given "Pedro" es un usuario "SEG" activo con 4 documentos asignados
    When el Administrador intenta desactivarlo
    Then el sistema no completa la desactivación
    And indica que tiene 4 documentos por reasignar

  Scenario: Desactivar un cliente
    Given el cliente "Transportes Andes" tiene documentos
    When el Administrador lo desactiva
    Then el cliente no aparece para registrar nuevos documentos
    And sus documentos existentes se conservan
```
