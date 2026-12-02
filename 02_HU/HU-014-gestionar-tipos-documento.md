# HU-014 — Gestionar Tipos de Documento

## Identificación

| Campo | Valor |
|---|---|
| ID | HU-014 |
| Título | Gestionar Tipos de Documento |
| Módulo | Configuración |
| Actor principal | Administrador (ADM) |
| Prioridad | ALTA |
| Estimación | 3 SP |
| Dependencias | HU-012 |
| Estado | Pendiente |
| Requisito origen | FR-014 · FR-003 |

## Historia de usuario

> **Como** Administrador,
> **quiero** crear, editar y desactivar tipos de documento,
> **para** adaptar el sistema a los documentos relacionados con la póliza que maneja la aseguradora sin cambiar el software.

## Estimación

**3 SP** — Mantenimiento simple de un catálogo con tres campos y regla de unicidad.

## Dependencias

- **HU-012 Controlar Acceso por Rol:** solo el ADM gestiona tipos.
- Es requisito de **HU-003 Registrar Documento**.

## Precondiciones

- El Administrador ha iniciado sesión.

## Reglas de negocio

### RN-01 — Tipos iniciales
El sistema incluye los tipos Póliza, Certificado de seguro, Documento del cliente y Documento para renovación. *(PRD 6.4.3)*

### RN-02 — Nombre único
No puede haber dos tipos con el mismo nombre. *(PRD 6.4.3)*

### RN-03 — Número de póliza
Cada tipo indica si sus documentos requieren número de póliza. *(PRD 6.4.3)*

### RN-04 — Desactivar en lugar de eliminar
Un tipo inactivo no aparece para nuevos registros, pero los documentos existentes lo conservan. *(PRD 7.2 FR-014, 6.4.8)*

## Descripción funcional

1. **Qué hace:** permite crear, editar y activar/desactivar tipos de documento.
2. **Datos que introduce:**

   | Campo | Tipo |
   |---|---|
   | Nombre | Obligatorio, único |
   | Requiere número de póliza (Sí/No) | Obligatorio |
   | Estado (Activo/Inactivo) | Obligatorio; Activo al crear |
   | ID | Automático |

3. **Validaciones:** nombre obligatorio y no repetido.
4. **Resultado exitoso:** el tipo queda disponible (o no, si está inactivo) al registrar documentos.
5. **Resultado ante error:** mensaje; no se guardan cambios.
6. **Información que se actualiza:** catálogo de tipos de documento.

## Criterios de aceptación

### CA-01 — Crear tipo
**Dado que** el Administrador ha iniciado sesión
**Cuando** crea el tipo "Endoso" que requiere número de póliza
**Entonces** el tipo queda activo y disponible al registrar documentos.

### CA-02 — Nombre duplicado
**Dado que** existe el tipo "Póliza"
**Cuando** el Administrador crea otro tipo llamado "Póliza"
**Entonces** el sistema rechaza el registro.

### CA-03 — Editar tipo
**Dado que** existe el tipo "Endoso"
**Cuando** el Administrador cambia "requiere número de póliza" a No
**Entonces** los nuevos documentos de ese tipo no exigen número de póliza.

### CA-04 — Desactivar tipo
**Dado que** el tipo "Endoso" tiene documentos registrados
**Cuando** el Administrador lo desactiva
**Entonces** el tipo no aparece para nuevos registros y los documentos existentes conservan el tipo "Endoso".

### CA-05 — Reactivar tipo
**Dado que** el tipo "Endoso" está inactivo
**Cuando** el Administrador lo activa
**Entonces** vuelve a estar disponible para nuevos registros.

### CA-06 — Sin permiso
**Dado que** un usuario SEG ha iniciado sesión
**Cuando** intenta crear un tipo de documento
**Entonces** el sistema deniega la operación.

## Caso exitoso

**Entrada:** nombre "Endoso", requiere número de póliza = Sí
→ **Validación:** nombre no repetido
→ **Procesamiento:** se guarda el tipo como Activo
→ **Resultado:** "Endoso" aparece al registrar documentos.

## Casos de error

### Error 1 — Nombre vacío o duplicado
- **Condición:** nombre vacío o ya existente.
- **Acción:** guardar.
- **Resultado:** rechazo con mensaje.
- **Datos que NO deben modificarse:** catálogo de tipos.

### Error 2 — Usuario sin permiso
- **Condición:** rol distinto de ADM.
- **Acción:** gestionar tipos.
- **Resultado:** operación denegada.
- **Datos que NO deben modificarse:** catálogo de tipos.

## Integridad / no modificación

Editar o desactivar un tipo no modifica los documentos ya registrados.

## Información pendiente

- ~~Si un cambio en "requiere número de póliza" afecta a documentos existentes~~: **Aplicada la inferencia** — los documentos guardados no cambian; la regla se exige al registrar y en cada modificación posterior.

## Gherkin / BDD

```gherkin
Feature: Gestión de tipos de documento

  Scenario: Crear un tipo nuevo
    Given el Administrador ha iniciado sesión
    When crea el tipo "Endoso" que requiere número de póliza
    Then el tipo "Endoso" está activo y disponible para registrar documentos

  Scenario: Desactivar un tipo con documentos
    Given el tipo "Endoso" tiene documentos registrados
    When el Administrador lo desactiva
    Then "Endoso" no aparece para nuevos registros
    And los documentos existentes conservan el tipo "Endoso"
```
