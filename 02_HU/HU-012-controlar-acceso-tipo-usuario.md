# HU-012 — Controlar Acceso por Rol

> **Actualizada 2026-12-01 (PRD v0.6):** aplica SOL-01 de `BDD/solucion.md`.

> **Actualizada 2026-12-02 (PRD v0.7):** aplica SOL-05 de `04_BDD/solucion_2.md`.

## Identificación

| Campo | Valor |
|---|---|
| ID | HU-012 |
| Título | Controlar Acceso por Rol |
| Módulo | Seguridad y acceso |
| Actor principal | Sistema (usuarios: ADM, SEG, SUPER) |
| Prioridad | CRÍTICA |
| Estimación | 8 SP |
| Dependencias | HU-001 |
| Estado | Pendiente |
| Requisito origen | FR-012 · NFR-002 · NFR-004 |

## Historia de usuario

> **Como** Administrador,
> **quiero** que cada usuario inicie sesión y solo pueda usar las funciones permitidas para su rol,
> **para** proteger la información de los clientes y evitar operaciones no autorizadas.

## Estimación

**8 SP** — Inicio y cierre de sesión, protección de la API REST interna y de las pantallas de Quasar, y matriz de permisos que afecta a todos los módulos, incluida la restricción "solo documentos asignados" para SEG.

## Dependencias

- **HU-001 Registrar Usuario:** los usuarios y roles se crean allí.
- Todas las demás HU aplican los permisos definidos aquí.

## Precondiciones

- Existen usuarios registrados con rol ADM, SEG o SUPER.

## Reglas de negocio

### RN-01 — Solo personal autorizado
Solo los usuarios **activos** con rol ADM, SEG o SUPER pueden iniciar sesión. *(PRD FR-012, RN-11)*

### RN-02 — Clientes sin acceso
Los clientes no tienen credenciales ni acceso. *(PRD RN-08)*

### RN-03 — Matriz de permisos *(PRD 3.2)*

| Funcionalidad | ADM | SEG | SUPER |
|---|:-:|:-:|:-:|
| Gestionar usuarios | ✓ | — | — |
| Gestionar clientes | ✓ | — | — |
| Gestionar tipos de documentos | ✓ | — | — |
| Registrar documentos | ✓ | ✓ | — |
| Modificar documentos | ✓ | ✓ (asignados) | — |
| Registrar renovaciones | ✓ | ✓ (asignados) | — |
| Reasignar responsables | ✓ | — | — |
| Consultar documentos | ✓ (todos) | ✓ (asignados) | ✓ (todos) |
| Consultar historial | ✓ (todos) | ✓ (asignados) | ✓ (todos) |
| Consultar alertas | ✓ (todas) | ✓ (propias) | ✓ (todas) |
| Generar reportes | ✓ | — | ✓ |

Visibilidad del SEG: solo sus documentos asignados actualmente (SOL-01).

### RN-04 — Control en la API
Los permisos se validan en la API REST interna, no solo ocultando opciones en la interfaz. *(PRD NFR-002)*

### RN-05 — Contraseñas
Las contraseñas se almacenan cifradas, tienen al menos 8 caracteres e incluyen letras y números. El Administrador las restablece; cada usuario puede cambiar la suya. *(PRD NFR-004, RN-13, SOL-05)*

### RN-06 — Bloqueo y sesión
Tras 5 intentos fallidos con un mismo correo, el acceso se bloquea 15 minutos. La sesión expira a las 8 horas. Al desactivar un usuario o restablecer su contraseña se cierran sus sesiones abiertas. *(PRD RN-13, SOL-05)*

## Descripción funcional

1. **Qué hace:** autentica a los usuarios y limita lo que pueden ver y hacer.
2. **Datos que introduce:** correo electrónico y contraseña.
3. **Validaciones:** credenciales correctas, usuario activo, permiso del rol para cada operación y, para SEG, que el documento le esté asignado.
4. **Resultado exitoso:** el usuario entra y ve un menú con solo las funciones de su rol.
5. **Resultado ante error:** acceso denegado, sin revelar qué dato es incorrecto; operaciones no permitidas rechazadas.
6. **Información que se actualiza:** sesión del usuario.

## Criterios de aceptación

### CA-01 — Inicio de sesión correcto
**Dado que** Ana es un usuario SEG activo
**Cuando** inicia sesión con su correo y contraseña
**Entonces** accede al sistema y ve solo las funciones de SEG.

### CA-02 — Credenciales inválidas
**Dado que** un usuario ingresa una contraseña incorrecta
**Cuando** intenta iniciar sesión
**Entonces** el sistema deniega el acceso con un mensaje genérico.

### CA-03 — Usuario inactivo
**Dado que** un usuario fue desactivado (HU-016)
**Cuando** intenta iniciar sesión con credenciales correctas
**Entonces** el sistema deniega el acceso.

### CA-04 — Operación no permitida en la API
**Dado que** un usuario SUPER ha iniciado sesión
**Cuando** invoca directamente la API para modificar un documento
**Entonces** la API rechaza la operación y no se modifica nada.

### CA-05 — Documento no asignado
**Dado que** un documento está asignado a Luis
**Cuando** Ana (SEG) intenta modificarlo o renovarlo
**Entonces** el sistema rechaza la operación.

### CA-06 — Menú según rol
**Dado que** el Supervisor ha iniciado sesión
**Cuando** visualiza el menú
**Entonces** ve consultas, alertas, historial y reportes, y no ve registro ni gestión.

### CA-07 — Sin sesión
**Dado que** una persona no ha iniciado sesión
**Cuando** intenta acceder a una pantalla interna o a la API
**Entonces** se le redirige al inicio de sesión (o la API responde "no autenticado").

### CA-08 — Cierre de sesión
**Dado que** un usuario ha iniciado sesión
**Cuando** cierra sesión
**Entonces** ya no puede acceder sin volver a autenticarse.

## Caso exitoso

**Entrada:** correo y contraseña del Supervisor
→ **Validación:** credenciales correctas, usuario activo
→ **Procesamiento:** se crea la sesión con los permisos de SUPER
→ **Resultado:** acceso a consultas, alertas, historial y reportes.

## Casos de error

### Error 1 — Credenciales inválidas o usuario inactivo
- **Condición:** contraseña incorrecta, correo inexistente o usuario inactivo.
- **Acción:** iniciar sesión.
- **Resultado:** acceso denegado.
- **Datos que NO deben modificarse:** ninguno; no se crea sesión.

### Error 2 — Operación fuera del rol
- **Condición:** el rol no tiene permiso, o el documento no está asignado al SEG.
- **Acción:** ejecutar la operación (interfaz o API).
- **Resultado:** rechazo.
- **Datos que NO deben modificarse:** ningún dato de la operación intentada.

## Integridad / no modificación

Una operación denegada no produce cambios en usuarios, clientes, documentos, alertas ni historial.

## Información pendiente

- ~~Política de contraseñas, bloqueo por intentos fallidos, expiración de sesión y recuperación de contraseña~~: **Resuelto** (SOL-05, RN-05 y RN-06). No hay recuperación por correo: el Administrador restablece la contraseña.
- ~~Consulta de documentos de otros responsables por SEG~~: **Resuelto** (SOL-01) — no se permite.

## Gherkin / BDD

```gherkin
Feature: Control de acceso por rol

  Scenario: Inicio de sesión válido
    Given "Ana" es un usuario "SEG" activo
    When inicia sesión con credenciales correctas
    Then accede al sistema con las funciones de "SEG"

  Scenario: Usuario inactivo
    Given "Pedro" es un usuario inactivo
    When inicia sesión con credenciales correctas
    Then el sistema deniega el acceso

  Scenario: Supervisor intenta modificar por la API
    Given un usuario "SUPER" ha iniciado sesión
    When invoca la API para modificar un documento
    Then la API rechaza la operación
    And el documento no cambia
```
