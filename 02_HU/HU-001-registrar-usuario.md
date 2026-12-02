# HU-001 — Registrar Usuario

> **Actualizada 2026-12-02 (PRD v0.7):** aplica SOL-05 de `04_BDD/solucion_2.md`.

## Identificación

| Campo | Valor |
|---|---|
| ID | HU-001 |
| Título | Registrar Usuario |
| Módulo | Gestión de usuarios |
| Actor principal | Administrador (ADM) |
| Prioridad | CRÍTICA |
| Estimación | 3 SP |
| Dependencias | Ninguna (HU base) |
| Estado | Pendiente |
| Requisito origen | FR-001 · NFR-002 · NFR-004 |

## Historia de usuario

> **Como** Administrador,
> **quiero** registrar al personal de la aseguradora como usuarios con un rol (ADM, SEG o SUPER),
> **para** que solo el personal autorizado trabaje en el sistema y cada uno acceda a las funciones de su responsabilidad.

## Estimación

**3 SP** — Formulario con diez campos definidos, validaciones de unicidad (cédula y correo) y selección de rol de una lista cerrada. El inicio de sesión y los permisos se tratan en HU-012.

## Dependencias

Ninguna. Es la HU base: sin usuarios no es posible ejecutar ninguna otra HU.

## Precondiciones

- El Administrador ha iniciado sesión.

## Reglas de negocio

### RN-01 — Rol obligatorio
Todo usuario se registra con uno de los roles ADM, SEG o SUPER. *(PRD FR-001, 1.5)*

### RN-02 — Datos únicos
La cédula de identidad y el correo electrónico no pueden repetirse entre usuarios. *(PRD RN-09)*

### RN-03 — Estado inicial
Todo usuario nuevo queda en estado **Activo**. *(PRD 6.4.1)*

### RN-04 — Contraseña protegida
La contraseña se almacena cifrada y nunca se muestra. Tiene al menos 8 caracteres e incluye letras y números. *(PRD NFR-004, RN-13, SOL-05)*

### RN-05 — El cliente no es usuario
No se registran clientes como usuarios; el cliente no tiene acceso al sistema. *(PRD RN-08)*

## Descripción funcional

1. **Qué hace:** el Administrador da de alta a un usuario del sistema.
2. **Datos que introduce:**

   | Campo | Tipo |
   |---|---|
   | Nombres | Obligatorio |
   | Apellidos | Obligatorio |
   | Cédula de identidad | Obligatorio, única |
   | Correo electrónico | Obligatorio, único (se usa para iniciar sesión) |
   | Contraseña | Obligatorio |
   | Rol (ADM / SEG / SUPER) | Obligatorio |
   | Teléfono | Opcional |
   | Estado | Automático: Activo |
   | ID y fecha de registro | Automáticos |

3. **Validaciones:** obligatorios completos, formato de correo válido, cédula y correo no repetidos, rol válido.
4. **Resultado exitoso:** el usuario queda registrado como Activo y puede iniciar sesión con los permisos de su rol.
5. **Resultado ante error:** mensaje que indica el campo inválido; no se guarda nada.
6. **Información que se actualiza:** listado de usuarios.

## Criterios de aceptación

### CA-01 — Registro exitoso
**Dado que** el Administrador ha iniciado sesión
**Cuando** registra un usuario con todos los campos obligatorios y el rol SEG
**Entonces** el usuario se guarda con rol SEG, estado Activo y fecha de registro, y aparece en el listado.

### CA-02 — Campos obligatorios
**Dado que** el Administrador está registrando un usuario
**Cuando** deja vacío un campo obligatorio (por ejemplo, la cédula)
**Entonces** el sistema indica el campo faltante y no guarda el usuario.

### CA-03 — Cédula duplicada
**Dado que** existe un usuario con la cédula 1234567
**Cuando** el Administrador registra otro usuario con la cédula 1234567
**Entonces** el sistema rechaza el registro e indica que la cédula ya existe.

### CA-04 — Correo duplicado
**Dado que** existe un usuario con el correo ana@aseguradora.com
**Cuando** el Administrador registra otro usuario con ese correo
**Entonces** el sistema rechaza el registro e indica que el correo ya existe.

### CA-05 — Teléfono opcional
**Dado que** el Administrador registra un usuario sin teléfono
**Cuando** guarda
**Entonces** el usuario se registra correctamente.

### CA-06 — Contraseña no visible
**Dado que** un usuario fue registrado
**Cuando** se consulta el listado o el detalle del usuario
**Entonces** la contraseña no se muestra.

### CA-07 — Solo el Administrador registra usuarios
**Dado que** un usuario SEG o SUPER ha iniciado sesión
**Cuando** intenta registrar un usuario
**Entonces** el sistema deniega la operación.

## Caso exitoso

**Entrada:** Ana Pérez, CI 1234567, ana@aseguradora.com, contraseña, rol SEG
→ **Validación:** obligatorios completos, CI y correo no repetidos, rol válido
→ **Procesamiento:** se guarda el usuario con contraseña cifrada y estado Activo
→ **Resultado:** Ana aparece en el listado y puede iniciar sesión como SEG.

## Casos de error

### Error 1 — Campo obligatorio vacío
- **Condición:** falta un dato obligatorio.
- **Acción:** guardar.
- **Resultado:** se indica el campo faltante.
- **Datos que NO deben modificarse:** no se crea el usuario.

### Error 2 — Cédula o correo duplicados
- **Condición:** la cédula o el correo ya existen.
- **Acción:** guardar.
- **Resultado:** registro rechazado.
- **Datos que NO deben modificarse:** el usuario existente queda intacto.

### Error 3 — Usuario sin permiso
- **Condición:** quien intenta registrar no es ADM.
- **Acción:** registrar usuario.
- **Resultado:** operación denegada.
- **Datos que NO deben modificarse:** el listado de usuarios.

## Integridad / no modificación

Si el registro falla, no se guarda ningún dato parcial del usuario ni se altera otro usuario.

## Información pendiente

- ~~Política de contraseñas~~: **Resuelto** (SOL-05) — mínimo 8 caracteres, con letras y números (PRD RN-13).

## Gherkin / BDD

```gherkin
Feature: Registro de usuarios

  Scenario: Registrar usuario válido
    Given el Administrador ha iniciado sesión
    When registra a "Ana Pérez" con CI "1234567", correo "ana@aseguradora.com" y rol "SEG"
    Then el usuario queda registrado con rol "SEG" y estado "Activo"

  Scenario: Registrar usuario con cédula duplicada
    Given existe un usuario con CI "1234567"
    When el Administrador registra otro usuario con CI "1234567"
    Then el sistema rechaza el registro
    And no se crea ningún usuario

  Scenario: Usuario sin permiso
    Given un usuario con rol "SUPER" ha iniciado sesión
    When intenta registrar un usuario
    Then el sistema deniega la operación
```
