# HU-002 — Registrar Cliente

## Identificación

| Campo | Valor |
|---|---|
| ID | HU-002 |
| Título | Registrar Cliente |
| Módulo | Gestión de clientes |
| Actor principal | Administrador (ADM) |
| Prioridad | CRÍTICA |
| Estimación | 3 SP |
| Dependencias | HU-001, HU-012 |
| Estado | Pendiente |
| Requisito origen | FR-002 · NFR-004 |

## Historia de usuario

> **Como** Administrador,
> **quiero** registrar a los clientes de la aseguradora, sean personas naturales o jurídicas,
> **para** asociarles sus documentos de seguros y encontrarlos después en consultas y reportes.

## Estimación

**3 SP** — Formulario con tipo de cliente que condiciona el nombre y el documento de identificación (CI o NIT), y validación de unicidad.

## Dependencias

- **HU-001 Registrar Usuario:** debe existir un Administrador.
- **HU-012 Controlar Acceso por Rol:** solo el ADM puede registrar clientes.

## Precondiciones

- El Administrador ha iniciado sesión.

## Reglas de negocio

### RN-01 — Tipo de cliente
Un cliente es **natural** (persona) o **jurídico** (empresa). *(PRD 6.4.2)*

### RN-02 — Identificación según tipo
El cliente natural se identifica con nombre completo y CI; el jurídico, con razón social y NIT. *(PRD 6.4.2)*

### RN-03 — CI/NIT único
No puede haber dos clientes con el mismo CI o NIT. *(PRD RN-09)*

### RN-04 — Cliente sin acceso
Registrar un cliente no le crea credenciales; el cliente no usa el sistema. *(PRD RN-08)*

### RN-05 — Estado inicial
Todo cliente nuevo queda en estado **Activo**. *(PRD 6.4.2)*

## Descripción funcional

1. **Qué hace:** el Administrador da de alta a un cliente.
2. **Datos que introduce:**

   | Campo | Tipo |
   |---|---|
   | Tipo de cliente (natural / jurídico) | Obligatorio |
   | Nombre completo o razón social | Obligatorio |
   | CI o NIT | Obligatorio, único |
   | Correo electrónico | Opcional |
   | Teléfono | Opcional |
   | Dirección | Opcional |
   | Estado | Automático: Activo |
   | ID y fecha de registro | Automáticos |

3. **Validaciones:** obligatorios completos, CI/NIT no repetido, formato de correo válido si se ingresa.
4. **Resultado exitoso:** el cliente queda Activo y disponible para asociarle documentos (HU-003), consultas (HU-005) y reportes (HU-011).
5. **Resultado ante error:** mensaje con el campo inválido; no se guarda nada.
6. **Información que se actualiza:** listado de clientes.

## Criterios de aceptación

### CA-01 — Registro de cliente natural
**Dado que** el Administrador ha iniciado sesión
**Cuando** registra un cliente natural con nombre completo y CI
**Entonces** el cliente se guarda como Activo y aparece en las búsquedas.

### CA-02 — Registro de cliente jurídico
**Dado que** el Administrador ha iniciado sesión
**Cuando** registra un cliente jurídico con razón social y NIT
**Entonces** el cliente se guarda como Activo.

### CA-03 — CI/NIT duplicado
**Dado que** existe un cliente con NIT 102030
**Cuando** el Administrador registra otro cliente con NIT 102030
**Entonces** el sistema rechaza el registro e indica la duplicidad.

### CA-04 — Campos obligatorios
**Dado que** el Administrador está registrando un cliente
**Cuando** no selecciona el tipo de cliente
**Entonces** el sistema indica que es obligatorio y no guarda.

### CA-05 — Campos opcionales
**Dado que** el Administrador registra un cliente sin correo, teléfono ni dirección
**Cuando** guarda
**Entonces** el cliente se registra correctamente.

### CA-06 — Sin acceso al sistema
**Dado que** se registró un cliente
**Cuando** se revisa el listado de usuarios
**Entonces** el cliente no figura como usuario.

### CA-07 — Solo el Administrador registra clientes
**Dado que** un usuario SEG ha iniciado sesión
**Cuando** intenta registrar un cliente
**Entonces** el sistema deniega la operación.

## Caso exitoso

**Entrada:** jurídico, "Transportes Andes S.R.L.", NIT 102030
→ **Validación:** obligatorios completos, NIT no repetido
→ **Procesamiento:** se guarda el cliente como Activo
→ **Resultado:** el cliente puede seleccionarse al registrar documentos.

## Casos de error

### Error 1 — CI/NIT duplicado
- **Condición:** el CI o NIT ya existe.
- **Acción:** guardar.
- **Resultado:** registro rechazado.
- **Datos que NO deben modificarse:** el cliente existente.

### Error 2 — Campo obligatorio vacío
- **Condición:** falta tipo, nombre o CI/NIT.
- **Acción:** guardar.
- **Resultado:** se indica el campo faltante.
- **Datos que NO deben modificarse:** no se crea el cliente.

## Integridad / no modificación

Si el registro falla, no se guarda ningún dato parcial del cliente ni se crea ningún usuario.

## Información pendiente

Ninguna.

## Gherkin / BDD

```gherkin
Feature: Registro de clientes

  Scenario: Registrar cliente jurídico
    Given el Administrador ha iniciado sesión
    When registra un cliente "jurídico" con razón social "Transportes Andes S.R.L." y NIT "102030"
    Then el cliente queda registrado con estado "Activo"

  Scenario: Registrar cliente con NIT duplicado
    Given existe un cliente con NIT "102030"
    When el Administrador registra otro cliente con NIT "102030"
    Then el sistema rechaza el registro
```
