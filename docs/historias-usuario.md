# Historias de usuario

Sistema de gestión y seguimiento de documentos en empresas aseguradoras · PRD v0.7 (`docs/PRD.md`).

## Convenciones

- **Formato:** *Como [rol], quiero [acción], para [beneficio]*.
- **Identificador:** `HU-001` … `HU-022`; cada historia indica el requisito que cubre (`RF-xx`, `RNF-xx`). Una historia dividida conserva su ID como **épica** y sus partes usan `HU-011.1`, `HU-011.2`… para no romper la trazabilidad con el PRD y los `.feature`.
- **Prioridad MoSCoW:** se deriva de la criticidad asignada en el levantamiento: CRÍTICA → **Must**, ALTA → **Should**, BAJA → **Could**. Lo que queda fuera de la v1 se lista como **Won't**.
- **Estimación:** puntos de historia (SP) en escala Fibonacci (1, 2, 3, 5, 8). Desde la v1.0 ninguna historia supera 5 SP: HU-011 y HU-012, que estaban en 8 SP (el máximo), se dividieron (ver [División de historias grandes](#division)).
- **Criterios de aceptación:** cada historia tiene criterios `CA-xx` verificables y su archivo `.feature` en `features/`.

## Resumen

| ID | Historia | Requisito | MoSCoW | SP | CA | Escenarios BDD |
|---|---|---|---|---|---|---|
| [HU-001](#hu-001) | Como Administrador, quiero registrar al personal de la aseguradora como usuarios con un rol (ADM, SEG o SUPER), para que solo el personal autorizado trabaje en el sistema y cada uno acceda a las funciones de su responsabilidad. | RF-01 · RNF-02 · RNF-04 | **Must** | 3 | 7 | `features/usuarios/HU-001-registrar-usuario.feature` (8) |
| [HU-002](#hu-002) | Como Administrador, quiero registrar a los clientes de la aseguradora, sean personas naturales o jurídicas, para asociarles sus documentos de seguros y encontrarlos después en consultas y reportes. | RF-02 · RNF-04 | **Must** | 3 | 7 | `features/clientes/HU-002-registrar-cliente.feature` (8) |
| [HU-003](#hu-003) | Como Personal de seguros, quiero registrar los documentos de seguros de cada cliente, para tenerlos centralizados, con un responsable y un estado que me permita darles seguimiento. | RF-03 · RNF-06 | **Must** | 5 | 10 | `features/documentos/HU-003-registrar-documento.feature` (12) |
| [HU-004](#hu-004) | Como Personal de seguros, quiero registrar la fecha de inicio de vigencia y la fecha de vencimiento de cada documento, para saber hasta cuándo es válido y que el sistema me avise antes de que venza. | RF-04 · RNF-06 | **Must** | 3 | 6 | `features/documentos/HU-004-registrar-fechas-vigencia-vencimiento.feature` (5) |
| [HU-005](#hu-005) | Como usuario autorizado (Personal de seguros, Supervisor o Administrador), quiero buscar documentos filtrando por tipo, estado, fechas, cliente y responsable, para encontrar rápidamente los documentos que debo revisar o gestionar. | RF-05 · RNF-02 | **Should** | 5 | 9 | `features/consultas/HU-005-consultar-documentos.feature` (13) |
| [HU-006](#hu-006) | Como Personal de seguros o Supervisor, quiero que el sistema calcule automáticamente si cada documento está Vigente, Próximo a vencer o Vencido, para saber de un vistazo cuáles requieren atención sin revisar las fechas una por una. | RF-06 | **Must** | 3 | 7 | `features/control-vigencia/HU-006-clasificar-documentos-estado.feature` (4) |
| [HU-007](#hu-007) | Como Personal de seguros, quiero que el sistema revise cada día qué documentos están a 30, 15 y 7 días de vencer y cuáles ya vencieron, para gestionar las renovaciones a tiempo aunque nadie haya abierto esos documentos. | RF-07 | **Must** | 5 | 11 | `features/control-vigencia/HU-007-identificar-documentos-proximos-vencer.feature` (7) |
| [HU-008](#hu-008) | Como Personal de seguros responsable de un documento, quiero recibir una alerta en el sistema a los 30, 15 y 7 días antes de su vencimiento, para iniciar la renovación con tiempo sin tener que revisar las fechas manualmente. | RF-08 | **Must** | 5 | 10 | `features/alertas/HU-008-generar-alertas-vencimiento.feature` (9) |
| [HU-009](#hu-009) | Como Personal de seguros responsable de un documento, quiero registrar su renovación con las nuevas fechas de vigencia y vencimiento, para que el documento vuelva a estar vigente y quede constancia de las fechas anteriores. | RF-09 · RNF-06 | **Should** | 5 | 7 | `features/documentos/HU-009-actualizar-renovacion.feature` (10) |
| [HU-010](#hu-010) | Como Supervisor o Personal de seguros, quiero ver el historial completo de un documento, para conocer sus cambios de estado, renovaciones y responsables, y respaldar el seguimiento realizado. | RF-10 | **Should** | 3 | 7 | `features/consultas/HU-010-consultar-historial-documentos.feature` (8) |
| [HU-011](#hu-011) | *Épica dividida (v1.0):* Como Supervisor, quiero generar reportes de los documentos por estado, renovaciones, responsable y cliente, para supervisar la situación general. | RF-11 · RNF-04 | — | *(8)* | — | `features/reportes/HU-011-generar-reportes.feature` (9) |
| [HU-011.1](#hu-011-1) | Como Supervisor, quiero ver el reporte general y los reportes por estado (vigentes, próximos a vencer y vencidos), para saber cuántos documentos requieren atención. | RF-11 · RNF-04 | **Could** | 3 | 3 | `@HU-011.1` (6) |
| [HU-011.2](#hu-011-2) | Como Supervisor o Administrador, quiero ver el reporte de renovaciones de un período, para comprobar que los documentos se renuevan a tiempo. | RF-11 | **Could** | 2 | 1 | `@HU-011.2` (2) |
| [HU-011.3](#hu-011-3) | Como Supervisor, quiero ver los documentos agrupados por responsable y por cliente, para repartir la carga de trabajo y atender a cada cliente. | RF-11 | **Could** | 3 | 2 | `@HU-011.3` (3) |
| [HU-012](#hu-012) | *Épica dividida (v1.0):* Como Administrador, quiero que cada usuario inicie sesión y solo pueda usar las funciones permitidas para su rol, para proteger la información de los clientes. | RF-12 · RNF-02 · RNF-04 | — | *(8)* | — | `features/seguridad/HU-012-controlar-acceso-tipo-usuario.feature` (11) |
| [HU-012.1](#hu-012-1) | Como usuario del personal (ADM, SEG o SUPER), quiero iniciar y cerrar sesión con mi correo y una contraseña segura, para que nadie más use el sistema en mi nombre. | RF-12 · RNF-04 · RNF-08 | **Must** | 5 | 5 | `@HU-012.1` (9) |
| [HU-012.2](#hu-012-2) | Como Administrador, quiero que el sistema solo permita a cada rol las funciones de la matriz RBAC, también al llamar a la API directamente, para evitar operaciones no autorizadas. | RF-12 · RNF-02 | **Must** | 3 | 4 | `@HU-012.2` (2) |
| [HU-013](#hu-013) | Como Administrador, quiero reasignar un documento a otro miembro activo del personal de seguros, para que ningún documento quede sin seguimiento cuando un trabajador deja la empresa o cambia de funciones. | RF-13 | **Should** | 3 | 8 | `features/documentos/HU-013-reasignar-responsable-documento.feature` (9) |
| [HU-014](#hu-014) | Como Administrador, quiero crear, editar y desactivar tipos de documento, para adaptar el sistema a los documentos relacionados con la póliza que maneja la aseguradora sin cambiar el software. | RF-14 · RF-03 | **Should** | 3 | 6 | `features/configuracion/HU-014-gestionar-tipos-documento.feature` (8) |
| [HU-015](#hu-015) | Como Personal de seguros responsable de un documento, quiero corregir los datos de un documento registrado, para mantener la información correcta sin tener que registrarlo de nuevo. | RF-15 · RNF-06 | **Should** | 5 | 9 | `features/documentos/HU-015-modificar-documento.feature` (12) |
| [HU-016](#hu-016) | Como Administrador, quiero editar los datos de usuarios y clientes y activarlos o desactivarlos, para mantener la información actualizada e impedir el acceso de personal que ya no trabaja en la empresa sin perder su historial. | RF-16 · RNF-04 | **Should** | 5 | 9 | `features/usuarios/HU-016-editar-desactivar-usuarios-clientes.feature` (14) |
| [HU-017](#hu-017) | Como Personal de seguros responsable de un documento, quiero subir la copia digital (PDF o imagen escaneada) del documento, para tenerlo como respaldo y poder consultarlo o descargarlo sin buscar el original en papel. | RF-17 · RNF-04 · RNF-08 | **Must** | 5 | 9 | `features/documentos/HU-017-digitalizar-documentos.feature` (9) |
| [HU-018](#hu-018) | Como Personal de seguros responsable de un documento, quiero recibir por correo las alertas de 30, 15 y 7 días, para enterarme del vencimiento aunque no entre al sistema. | RF-18 · RNF-04 | **Could** | 3 | 4 | `features/alertas/HU-018-avisar-por-correo.feature` (4) |
| [HU-019](#hu-019) | Como Personal de seguros, quiero ver al entrar cuántos documentos tengo en cada estado y cuáles vencen esta semana, para saber qué atender primero sin buscarlo. | RF-05 | **Should** | 2 | 3 | `features/consultas/HU-019-panel-de-inicio.feature` (3) |
| [HU-020](#hu-020) | Como Administrador, quiero que el sistema registre los inicios de sesión, los bloqueos y los accesos denegados, para detectar intentos de acceso indebido y saber quién hizo qué. | RNF-09 | **Should** | 3 | 5 | `features/seguridad/HU-020-registrar-eventos-seguridad.feature` (5) |
| [HU-021](#hu-021) | Como responsable de seguridad, quiero que cada respuesta de la API lleve cabeceras de seguridad, para reducir el riesgo de XSS, clickjacking y filtración de información. | RNF-10 | **Must** | 2 | 4 | `features/seguridad/HU-021-cabeceras-seguridad.feature` (4) |
| [HU-022](#hu-022) | Como usuario del personal, quiero que al cambiar mi contraseña se cierren mis otras sesiones y poder cerrarlas todas a la vez, para que nadie siga usando una sesión robada. | RNF-11 | **Should** | 2 | 3 | `features/seguridad/HU-022-cerrar-otras-sesiones.feature` (3) |

**Total:** 25 historias estimables (20 enteras más las 5 partes de HU-011 y HU-012), 89 SP. Must: 11 · Should: 10 · Could: 4. HU-020, HU-021 y HU-022 se agregaron en el Proyecto Final (seguridad). HU-017 se agregó en la v0.9 a pedido del docente; HU-011 y HU-012 se dividieron en la v1.0; HU-018 y HU-019 se agregaron en la v1.1 con las ideas de mejora de la revisión (HU-005 y HU-017 ganaron un criterio cada una).

### Won't (fuera de la v1)

| Funcionalidad | Motivo |
|---|---|
| Reconocer el texto de las copias digitales (OCR) o firmarlas digitalmente | Fuera del alcance (PRD 1.2); el sistema conserva la copia, no la interpreta. |
| Exportar reportes a Excel o PDF | Fuera de la v1 (SOL-14); los reportes se ven en pantalla y se imprimen desde el navegador. |
| Marcar alertas como leídas | Fuera de la v1 (SOL-14). |
| Bloqueo excepcional e inmediato de acceso | Fuera de la v1 (SOL-09); se usa la desactivación del usuario. |
| Acceso de los clientes al sistema | Fuera del alcance (PRD 1.2, RN-08). |

## Verificación INVEST

| ID | I — Independiente | N — Negociable | V — Valiosa | E — Estimable | S — Pequeña | T — Testeable |
|---|---|---|---|---|---|---|
| HU-001 | Entregable por separado; depende solo de datos previos (Ninguna (HU base)) | Reglas en el PRD, detalle acordado (SOL) | Beneficio explícito para Administrador | 3 SP | ≤ 8 SP, una sola acción | 7 CA y 8 escenarios |
| HU-002 | Entregable por separado; depende solo de datos previos (HU-001, HU-012) | Reglas en el PRD, detalle acordado (SOL) | Beneficio explícito para Administrador | 3 SP | ≤ 8 SP, una sola acción | 7 CA y 8 escenarios |
| HU-003 | Entregable por separado; depende solo de datos previos (HU-001, HU-002, HU-014, HU-006) | Reglas en el PRD, detalle acordado (SOL) | Beneficio explícito para Personal de seguros | 5 SP | ≤ 8 SP, una sola acción | 10 CA y 12 escenarios |
| HU-004 | Entregable por separado; depende solo de datos previos (HU-003) | Reglas en el PRD, detalle acordado (SOL) | Beneficio explícito para Personal de seguros | 3 SP | ≤ 8 SP, una sola acción | 6 CA y 5 escenarios |
| HU-005 | Entregable por separado; depende solo de datos previos (HU-003, HU-006, HU-012) | Reglas en el PRD, detalle acordado (SOL) | Beneficio explícito para Personal de seguros | 5 SP | ≤ 8 SP, una sola acción | 9 CA y 13 escenarios |
| HU-006 | Entregable por separado; depende solo de datos previos (HU-004) | Reglas en el PRD, detalle acordado (SOL) | Beneficio explícito para Sistema | 3 SP | ≤ 8 SP, una sola acción | 7 CA y 4 escenarios |
| HU-007 | Entregable por separado; depende solo de datos previos (HU-004, HU-006) | Reglas en el PRD, detalle acordado (SOL) | Beneficio explícito para Sistema | 5 SP | ≤ 8 SP, una sola acción | 11 CA y 7 escenarios |
| HU-008 | Entregable por separado; depende solo de datos previos (HU-007, HU-003, HU-012) | Reglas en el PRD, detalle acordado (SOL) | Beneficio explícito para Sistema | 5 SP | ≤ 8 SP, una sola acción | 10 CA y 9 escenarios |
| HU-009 | Entregable por separado; depende solo de datos previos (HU-003, HU-004, HU-006) | Reglas en el PRD, detalle acordado (SOL) | Beneficio explícito para Personal de seguros | 5 SP | ≤ 8 SP, una sola acción | 7 CA y 10 escenarios |
| HU-010 | Entregable por separado; depende solo de datos previos (HU-003, HU-006, HU-009) | Reglas en el PRD, detalle acordado (SOL) | Beneficio explícito para Personal de seguros | 3 SP | ≤ 8 SP, una sola acción | 7 CA y 8 escenarios |
| HU-011.1 | Entregable por separado; depende solo de datos previos (HU-003, HU-006) | Reportes acordados en PRD 6.5 | Beneficio explícito para Supervisor | 3 SP | ≤ 5 SP, una consulta con filtro de estado | 3 CA y 6 escenarios |
| HU-011.2 | Entregable por separado; depende solo de datos previos (HU-009) | Reportes acordados en PRD 6.5 | Beneficio explícito para Supervisor | 2 SP | ≤ 5 SP, una consulta | 1 CA y 2 escenarios |
| HU-011.3 | Entregable por separado; depende solo de datos previos (HU-002, HU-003) | Reportes acordados en PRD 6.5 | Beneficio explícito para Supervisor | 3 SP | ≤ 5 SP, una consulta agrupada | 2 CA y 3 escenarios |
| HU-012.1 | Entregable por separado; depende solo de datos previos (HU-001) | Política acordada (SOL-05) | Beneficio explícito para el personal | 5 SP | ≤ 5 SP, solo autenticación | 5 CA y 9 escenarios |
| HU-012.2 | Entregable por separado; depende solo de datos previos (HU-012.1) | Matriz RBAC del PRD 3.2 | Beneficio explícito para Administrador | 3 SP | ≤ 5 SP, solo autorización | 4 CA y 2 escenarios (más los de permisos de cada HU) |
| HU-013 | Entregable por separado; depende solo de datos previos (HU-001, HU-003, HU-012) | Reglas en el PRD, detalle acordado (SOL) | Beneficio explícito para Administrador | 3 SP | ≤ 8 SP, una sola acción | 8 CA y 9 escenarios |
| HU-014 | Entregable por separado; depende solo de datos previos (HU-012) | Reglas en el PRD, detalle acordado (SOL) | Beneficio explícito para Administrador | 3 SP | ≤ 8 SP, una sola acción | 6 CA y 8 escenarios |
| HU-015 | Entregable por separado; depende solo de datos previos (HU-003, HU-004, HU-006, HU-012) | Reglas en el PRD, detalle acordado (SOL) | Beneficio explícito para Personal de seguros | 5 SP | ≤ 8 SP, una sola acción | 9 CA y 12 escenarios |
| HU-016 | Entregable por separado; depende solo de datos previos (HU-001, HU-002, HU-013) | Reglas en el PRD, detalle acordado (SOL) | Beneficio explícito para Administrador | 5 SP | ≤ 8 SP, una sola acción | 9 CA y 14 escenarios |
| HU-017 | Entregable por separado; depende solo de datos previos (HU-003, HU-010) | Formatos y tamaño acordados (SOL-16) | Beneficio explícito para Personal de seguros | 5 SP | ≤ 8 SP, una sola acción | 9 CA y 9 escenarios |
| HU-018 | Entregable por separado; depende solo de datos previos (HU-008) | Transporte de correo configurable (SOL-17) | Beneficio explícito para Personal de seguros | 3 SP | ≤ 5 SP, un aviso por alerta | 4 CA y 4 escenarios |
| HU-019 | Entregable por separado; depende solo de datos previos (HU-003, HU-006) | Plazo de 7 días acordado | Beneficio explícito para Personal de seguros | 2 SP | ≤ 5 SP, una pantalla de lectura | 3 CA y 3 escenarios |

Las dependencias son de **datos** (por ejemplo, registrar un documento exige que existan un cliente y un tipo), no de implementación: cada historia se puede construir, probar y entregar por separado usando datos de prueba (`database/seed.sql`).

<a id="division"></a>

### División de historias grandes (v1.0)

HU-011 y HU-012 estaban estimadas en 8 SP, el máximo de la escala, y mezclaban trabajos que se pueden entregar por separado. Se dividieron así:

| Épica | Parte | Qué entrega | CA originales | Escenarios BDD | SP |
|---|---|---|---|---|---|
| HU-011 Generar reportes | HU-011.1 Reportes por estado | General, vigentes, próximos a vencer y vencidos (una sola consulta con filtro de estado), sin datos y rango inválido | CA-01, CA-02, CA-06 | BDD-011-01, 02, 06, 07, 08, 09 | 3 |
| | HU-011.2 Reporte de renovaciones | Renovaciones de un período, con fechas anteriores, nuevas y usuario | CA-03 | BDD-011-03, 08 | 2 |
| | HU-011.3 Reportes agrupados | Documentos agrupados por responsable y por cliente | CA-04, CA-05 | BDD-011-04, 05, 08 | 3 |
| HU-012 Controlar acceso | HU-012.1 Iniciar y cerrar sesión | Inicio de sesión, usuario inactivo, cliente sin acceso, sin sesión, cierre, bloqueo, expiración y política de contraseñas | CA-01, CA-02, CA-03, CA-07, CA-08 | BDD-012-01, 02, 03, 04, 07, 08, 09, 10, 11 | 5 |
| | HU-012.2 Autorizar por rol | Matriz RBAC en la API y en el menú; el SEG solo opera sus documentos | CA-04, CA-05, CA-06 | BDD-012-05, 06 (y los escenarios `@permisos` de cada HU) | 3 |

BDD-011-08 (el SEG no genera reportes) aplica a las tres partes de HU-011. Los `.feature` no se dividieron: cada escenario lleva además la etiqueta de su parte (`@HU-011.1`, `@HU-012.2`…), así que `npx cucumber-js --tags @HU-012.1` ejecuta solo esa parte.

---

<a id="hu-001"></a>

## HU-001 — Registrar Usuario

> **Actualizada 2026-12-02 (PRD v0.7):** aplica SOL-05 de `docs/agentes/04 solucion_2.md`.

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-001 |
| Título | Registrar Usuario |
| Módulo | Gestión de usuarios |
| Actor principal | Administrador (ADM) |
| Prioridad (MoSCoW) | **Must** (criticidad CRÍTICA) |
| Estimación | 3 SP |
| Dependencias | Ninguna (HU base) |
| Estado | Pendiente |
| Requisito origen | RF-01 · RNF-02 · RNF-04 |

### Historia de usuario

> **Como** Administrador,
> **quiero** registrar al personal de la aseguradora como usuarios con un rol (ADM, SEG o SUPER),
> **para** que solo el personal autorizado trabaje en el sistema y cada uno acceda a las funciones de su responsabilidad.

### Estimación

**3 SP** — Formulario con diez campos definidos, validaciones de unicidad (cédula y correo) y selección de rol de una lista cerrada. El inicio de sesión y los permisos se tratan en HU-012.

### Dependencias

Ninguna. Es la HU base: sin usuarios no es posible ejecutar ninguna otra HU.

### Precondiciones

- El Administrador ha iniciado sesión.

### Reglas de negocio

#### RN-01 — Rol obligatorio
Todo usuario se registra con uno de los roles ADM, SEG o SUPER. *(PRD RF-01, 1.5)*

#### RN-02 — Datos únicos
La cédula de identidad y el correo electrónico no pueden repetirse entre usuarios. *(PRD RN-09)*

#### RN-03 — Estado inicial
Todo usuario nuevo queda en estado **Activo**. *(PRD 6.4.1)*

#### RN-04 — Contraseña protegida
La contraseña se almacena cifrada y nunca se muestra. Tiene al menos 8 caracteres e incluye letras y números. *(PRD RNF-04, RN-13, SOL-05)*

#### RN-05 — El cliente no es usuario
No se registran clientes como usuarios; el cliente no tiene acceso al sistema. *(PRD RN-08)*

### Descripción funcional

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

### Criterios de aceptación

#### CA-01 — Registro exitoso
**Dado que** el Administrador ha iniciado sesión
**Cuando** registra un usuario con todos los campos obligatorios y el rol SEG
**Entonces** el usuario se guarda con rol SEG, estado Activo y fecha de registro, y aparece en el listado.

#### CA-02 — Campos obligatorios
**Dado que** el Administrador está registrando un usuario
**Cuando** deja vacío un campo obligatorio (por ejemplo, la cédula)
**Entonces** el sistema indica el campo faltante y no guarda el usuario.

#### CA-03 — Cédula duplicada
**Dado que** existe un usuario con la cédula 1234567
**Cuando** el Administrador registra otro usuario con la cédula 1234567
**Entonces** el sistema rechaza el registro e indica que la cédula ya existe.

#### CA-04 — Correo duplicado
**Dado que** existe un usuario con el correo ana@aseguradora.com
**Cuando** el Administrador registra otro usuario con ese correo
**Entonces** el sistema rechaza el registro e indica que el correo ya existe.

#### CA-05 — Teléfono opcional
**Dado que** el Administrador registra un usuario sin teléfono
**Cuando** guarda
**Entonces** el usuario se registra correctamente.

#### CA-06 — Contraseña no visible
**Dado que** un usuario fue registrado
**Cuando** se consulta el listado o el detalle del usuario
**Entonces** la contraseña no se muestra.

#### CA-07 — Solo el Administrador registra usuarios
**Dado que** un usuario SEG o SUPER ha iniciado sesión
**Cuando** intenta registrar un usuario
**Entonces** el sistema deniega la operación.

### Caso exitoso

**Entrada:** Ana Pérez, CI 1234567, ana@aseguradora.com, contraseña, rol SEG
→ **Validación:** obligatorios completos, CI y correo no repetidos, rol válido
→ **Procesamiento:** se guarda el usuario con contraseña cifrada y estado Activo
→ **Resultado:** Ana aparece en el listado y puede iniciar sesión como SEG.

### Casos de error

#### Error 1 — Campo obligatorio vacío
- **Condición:** falta un dato obligatorio.
- **Acción:** guardar.
- **Resultado:** se indica el campo faltante.
- **Datos que NO deben modificarse:** no se crea el usuario.

#### Error 2 — Cédula o correo duplicados
- **Condición:** la cédula o el correo ya existen.
- **Acción:** guardar.
- **Resultado:** registro rechazado.
- **Datos que NO deben modificarse:** el usuario existente queda intacto.

#### Error 3 — Usuario sin permiso
- **Condición:** quien intenta registrar no es ADM.
- **Acción:** registrar usuario.
- **Resultado:** operación denegada.
- **Datos que NO deben modificarse:** el listado de usuarios.

### Integridad / no modificación

Si el registro falla, no se guarda ningún dato parcial del usuario ni se altera otro usuario.

### Información pendiente

- ~~Política de contraseñas~~: **Resuelto** (SOL-05) — mínimo 8 caracteres, con letras y números (PRD RN-13).

### Gherkin / BDD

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

---

<a id="hu-002"></a>

## HU-002 — Registrar Cliente

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-002 |
| Título | Registrar Cliente |
| Módulo | Gestión de clientes |
| Actor principal | Administrador (ADM) |
| Prioridad (MoSCoW) | **Must** (criticidad CRÍTICA) |
| Estimación | 3 SP |
| Dependencias | HU-001, HU-012 |
| Estado | Pendiente |
| Requisito origen | RF-02 · RNF-04 |

### Historia de usuario

> **Como** Administrador,
> **quiero** registrar a los clientes de la aseguradora, sean personas naturales o jurídicas,
> **para** asociarles sus documentos de seguros y encontrarlos después en consultas y reportes.

### Estimación

**3 SP** — Formulario con tipo de cliente que condiciona el nombre y el documento de identificación (CI o NIT), y validación de unicidad.

### Dependencias

- **HU-001 Registrar Usuario:** debe existir un Administrador.
- **HU-012 Controlar Acceso por Rol:** solo el ADM puede registrar clientes.

### Precondiciones

- El Administrador ha iniciado sesión.

### Reglas de negocio

#### RN-01 — Tipo de cliente
Un cliente es **natural** (persona) o **jurídico** (empresa). *(PRD 6.4.2)*

#### RN-02 — Identificación según tipo
El cliente natural se identifica con nombre completo y CI; el jurídico, con razón social y NIT. *(PRD 6.4.2)*

#### RN-03 — CI/NIT único
No puede haber dos clientes con el mismo CI o NIT. *(PRD RN-09)*

#### RN-04 — Cliente sin acceso
Registrar un cliente no le crea credenciales; el cliente no usa el sistema. *(PRD RN-08)*

#### RN-05 — Estado inicial
Todo cliente nuevo queda en estado **Activo**. *(PRD 6.4.2)*

### Descripción funcional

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

### Criterios de aceptación

#### CA-01 — Registro de cliente natural
**Dado que** el Administrador ha iniciado sesión
**Cuando** registra un cliente natural con nombre completo y CI
**Entonces** el cliente se guarda como Activo y aparece en las búsquedas.

#### CA-02 — Registro de cliente jurídico
**Dado que** el Administrador ha iniciado sesión
**Cuando** registra un cliente jurídico con razón social y NIT
**Entonces** el cliente se guarda como Activo.

#### CA-03 — CI/NIT duplicado
**Dado que** existe un cliente con NIT 102030
**Cuando** el Administrador registra otro cliente con NIT 102030
**Entonces** el sistema rechaza el registro e indica la duplicidad.

#### CA-04 — Campos obligatorios
**Dado que** el Administrador está registrando un cliente
**Cuando** no selecciona el tipo de cliente
**Entonces** el sistema indica que es obligatorio y no guarda.

#### CA-05 — Campos opcionales
**Dado que** el Administrador registra un cliente sin correo, teléfono ni dirección
**Cuando** guarda
**Entonces** el cliente se registra correctamente.

#### CA-06 — Sin acceso al sistema
**Dado que** se registró un cliente
**Cuando** se revisa el listado de usuarios
**Entonces** el cliente no figura como usuario.

#### CA-07 — Solo el Administrador registra clientes
**Dado que** un usuario SEG ha iniciado sesión
**Cuando** intenta registrar un cliente
**Entonces** el sistema deniega la operación.

### Caso exitoso

**Entrada:** jurídico, "Transportes Andes S.R.L.", NIT 102030
→ **Validación:** obligatorios completos, NIT no repetido
→ **Procesamiento:** se guarda el cliente como Activo
→ **Resultado:** el cliente puede seleccionarse al registrar documentos.

### Casos de error

#### Error 1 — CI/NIT duplicado
- **Condición:** el CI o NIT ya existe.
- **Acción:** guardar.
- **Resultado:** registro rechazado.
- **Datos que NO deben modificarse:** el cliente existente.

#### Error 2 — Campo obligatorio vacío
- **Condición:** falta tipo, nombre o CI/NIT.
- **Acción:** guardar.
- **Resultado:** se indica el campo faltante.
- **Datos que NO deben modificarse:** no se crea el cliente.

### Integridad / no modificación

Si el registro falla, no se guarda ningún dato parcial del cliente ni se crea ningún usuario.

### Información pendiente

Ninguna.

### Gherkin / BDD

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

---

<a id="hu-003"></a>

## HU-003 — Registrar Documento

> **Actualizada 2026-12-02 (PRD v0.7):** aplica SOL-14 de `docs/agentes/04 solucion_2.md`.

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-003 |
| Título | Registrar Documento |
| Módulo | Gestión de documentos |
| Actor principal | Personal de seguros (SEG); también Administrador (ADM) |
| Prioridad (MoSCoW) | **Must** (criticidad CRÍTICA) |
| Estimación | 5 SP |
| Dependencias | HU-001, HU-002, HU-014, HU-006 |
| Estado | Pendiente |
| Requisito origen | RF-03 · RNF-06 |

### Historia de usuario

> **Como** Personal de seguros,
> **quiero** registrar los documentos de seguros de cada cliente,
> **para** tenerlos centralizados, con un responsable y un estado que me permita darles seguimiento.

### Estimación

**5 SP** — Formulario con selección de cliente y tipo, número de póliza condicional, asignación del responsable, validación de duplicados y cálculo del estado. Las fechas se detallan en HU-004.

### Dependencias

- **HU-001 Registrar Usuario:** el registrador y el responsable son usuarios.
- **HU-002 Registrar Cliente:** todo documento pertenece a un cliente activo.
- **HU-014 Gestionar Tipos de Documento:** el tipo se elige de los tipos activos.
- **HU-006 Calcular Estado del Documento:** el estado se calcula al registrar.

### Precondiciones

- El usuario ha iniciado sesión con rol SEG o ADM.
- Existe al menos un cliente activo y un tipo de documento activo.

### Reglas de negocio

#### RN-01 — Tipos de documento
El tipo se elige entre los tipos activos (iniciales: Póliza, Certificado de seguro, Documento del cliente, Documento para renovación; más los configurados). *(PRD RF-03, 6.4.3)*

#### RN-02 — Número de póliza condicional
El número de póliza es obligatorio si el tipo de documento lo requiere. *(PRD 6.4.3, 6.4.4)*

#### RN-03 — Responsable
Si registra un SEG, el responsable es él mismo. Si registra un ADM, debe elegir un usuario SEG activo como responsable. *(PRD RN-07)*

#### RN-04 — Estado calculado
El estado no se asigna como "Vigente" por defecto: se calcula con la fecha de vencimiento (HU-006). *(PRD RN-02)*

#### RN-05 — Sin duplicidad
El código de documento es único, y no se permiten dos documentos del mismo tipo, cliente y fechas de vigencia/vencimiento. *(PRD RN-09)*

#### RN-06 — Auditoría del registro
Se guardan automáticamente el usuario que registró y la fecha de registro, y se crea el evento "Registro" en el historial. *(PRD 6.4.4, 6.4.7)*

### Descripción funcional

1. **Qué hace:** registra un nuevo documento de un cliente.
2. **Datos que introduce:**

   | Campo | Tipo |
   |---|---|
   | Código de documento | Obligatorio, único |
   | Nombre del documento | Obligatorio |
   | Tipo de documento | Obligatorio (tipo activo) |
   | Cliente asociado | Obligatorio (cliente activo) |
   | Número de póliza | Obligatorio si el tipo lo requiere |
   | Fecha de inicio de vigencia | Obligatorio (HU-004) |
   | Fecha de vencimiento | Obligatorio (HU-004) |
   | Personal responsable | Automático si registra SEG; obligatorio si registra ADM |
   | Copia digital (PDF/imagen) | Se sube después, desde el detalle del documento (HU-017, SOL-16) |
   | Observaciones | Opcional |
   | Estado | Automático (HU-006) |
   | Usuario que registró, fecha de registro | Automáticos |

3. **Validaciones:** obligatorios, código único, tipo y cliente activos, número de póliza según el tipo, fechas válidas (HU-004), no duplicidad, responsable SEG activo.
4. **Resultado exitoso:** el documento queda registrado con su responsable y su estado calculado.
5. **Resultado ante error:** mensaje con el motivo; no se guarda nada.
6. **Información que se actualiza:** documentos del cliente, documentos del responsable e historial.

### Criterios de aceptación

#### CA-01 — Registro por Personal de seguros
**Dado que** el usuario SEG "Ana" ha iniciado sesión
**Cuando** registra una póliza con todos los datos obligatorios y vencimiento dentro de 200 días
**Entonces** el documento se guarda con Ana como responsable y estado "Vigente".

#### CA-02 — Estado calculado al registrar
**Dado que** el usuario SEG registra un documento
**Cuando** la fecha de vencimiento está dentro de 20 días
**Entonces** el documento se guarda con estado "Próximo a vencer".

#### CA-03 — Registro por Administrador
**Dado que** el Administrador registra un documento
**Cuando** selecciona como responsable al usuario SEG activo "Luis"
**Entonces** el documento se guarda con Luis como responsable.

#### CA-04 — Administrador sin responsable
**Dado que** el Administrador registra un documento
**Cuando** no selecciona responsable
**Entonces** el sistema indica que el responsable es obligatorio.

#### CA-05 — Número de póliza requerido
**Dado que** el tipo "Póliza" requiere número de póliza
**Cuando** el usuario registra una póliza sin número
**Entonces** el sistema rechaza el registro.

#### CA-06 — Código duplicado
**Dado que** existe un documento con código DOC-0001
**Cuando** el usuario registra otro con código DOC-0001
**Entonces** el sistema rechaza el registro.

#### CA-07 — Documento duplicado
**Dado que** existe una póliza del cliente "Transportes Andes" con las mismas fechas
**Cuando** el usuario registra otra póliza igual para ese cliente
**Entonces** el sistema rechaza el registro por duplicidad.

#### CA-08 — Cliente o tipo inactivo
**Dado que** un cliente o un tipo de documento está inactivo
**Cuando** el usuario registra un documento
**Entonces** ese cliente o tipo no aparece disponible para seleccionar.

#### CA-09 — Historial inicial
**Dado que** se registró un documento
**Cuando** se consulta su historial
**Entonces** aparece el evento "Registro" con el estado calculado, el usuario y la fecha.

#### CA-10 — Supervisor sin permiso
**Dado que** un usuario SUPER ha iniciado sesión
**Cuando** intenta registrar un documento
**Entonces** el sistema deniega la operación.

### Caso exitoso

**Entrada:** código DOC-0001, "Póliza automotor", tipo Póliza, cliente Transportes Andes, póliza N.º 55-001, vigencia 01/12/2026, vencimiento 30/11/2027, registrado por Ana (SEG)
→ **Validación:** obligatorios, código único, sin duplicado, fechas válidas
→ **Procesamiento:** responsable = Ana; estado calculado = Vigente; evento "Registro" en historial
→ **Resultado:** documento visible en las consultas de Ana, del Supervisor y del Administrador.

### Casos de error

#### Error 1 — Datos obligatorios faltantes
- **Condición:** falta código, nombre, tipo, cliente, fechas o número de póliza requerido.
- **Acción:** guardar.
- **Resultado:** rechazo con el campo indicado.
- **Datos que NO deben modificarse:** no se crea el documento ni el historial.

#### Error 2 — Duplicado
- **Condición:** código repetido, o mismo tipo, cliente y fechas.
- **Acción:** guardar.
- **Resultado:** rechazo por duplicidad.
- **Datos que NO deben modificarse:** el documento existente y su historial.

#### Error 3 — Responsable inválido
- **Condición:** el responsable elegido por el ADM no es SEG o está inactivo.
- **Acción:** guardar.
- **Resultado:** rechazo.
- **Datos que NO deben modificarse:** no se crea el documento.

### Integridad / no modificación

El documento, su estado y el evento "Registro" del historial se guardan juntos. Si algo falla, no se guarda ninguno.

### Información pendiente

- ~~Archivo adjunto PDF~~: fuera de la v1 en SOL-14; **incorporado como HU-017** (digitalización, SOL-16).

### Gherkin / BDD

```gherkin
Feature: Registro de documentos

  Scenario: Personal de seguros registra un documento vigente
    Given el usuario "SEG" "Ana" ha iniciado sesión
    And existe el cliente activo "Transportes Andes"
    When registra una "Póliza" con código "DOC-0001" y vencimiento dentro de 200 días
    Then el documento queda registrado
    And el responsable es "Ana"
    And el estado es "Vigente"

  Scenario: Documento registrado cerca del vencimiento
    Given el usuario "SEG" está registrando un documento
    When la fecha de vencimiento está dentro de 20 días
    Then el documento queda con estado "Próximo a vencer"

  Scenario: Código de documento duplicado
    Given existe un documento con código "DOC-0001"
    When el usuario registra otro documento con código "DOC-0001"
    Then el sistema rechaza el registro
```

---

<a id="hu-004"></a>

## HU-004 — Registrar Fechas de Vigencia y Vencimiento

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-004 |
| Título | Registrar Fechas de Vigencia y Vencimiento |
| Módulo | Gestión de documentos |
| Actor principal | Personal de seguros (SEG); también Administrador (ADM) |
| Prioridad (MoSCoW) | **Must** (criticidad CRÍTICA) |
| Estimación | 3 SP |
| Dependencias | HU-003 |
| Estado | Pendiente |
| Requisito origen | RF-04 · RNF-06 |

### Historia de usuario

> **Como** Personal de seguros,
> **quiero** registrar la fecha de inicio de vigencia y la fecha de vencimiento de cada documento,
> **para** saber hasta cuándo es válido y que el sistema me avise antes de que venza.

### Estimación

**3 SP** — Dos fechas obligatorias con validación de formato y coherencia, reutilizadas en el registro (HU-003), la modificación (HU-015) y la renovación (HU-009).

### Dependencias

- **HU-003 Registrar Documento:** las fechas forman parte del registro del documento.

### Precondiciones

- El usuario ha iniciado sesión con rol SEG o ADM.
- Se está registrando un documento.

### Reglas de negocio

#### RN-01 — Fechas obligatorias
Todo documento tiene fecha de inicio de vigencia y fecha de vencimiento. *(PRD RF-04, 6.4.4)*

#### RN-02 — Fechas ingresadas por el usuario
El sistema no calcula las fechas; las ingresa el usuario. *(PRD 2.4 Supuestos)*

#### RN-03 — Coherencia
La fecha de vencimiento debe ser **posterior** a la de vigencia (no puede ser igual ni anterior). *(PRD RN-09, 7.2 RF-04)*

#### RN-04 — Base del estado y las alertas
La fecha de vencimiento determina el estado (HU-006) y las alertas (HU-007, HU-008). *(PRD RN-01, RN-03)*

### Descripción funcional

1. **Qué hace:** registra el periodo de validez (ciclo de vigencia) de un documento.
2. **Datos que introduce:** fecha de inicio de vigencia y fecha de vencimiento.
3. **Validaciones:** ambas obligatorias, formato de fecha válido, vencimiento posterior a vigencia.
4. **Resultado exitoso:** las fechas quedan en el documento y el estado se calcula con ellas.
5. **Resultado ante error:** mensaje con la fecha incorrecta; no se guarda el documento.
6. **Información que se actualiza:** fechas y estado del documento.

### Criterios de aceptación

#### CA-01 — Fechas válidas
**Dado que** el usuario está registrando un documento
**Cuando** ingresa vigencia 01/12/2026 y vencimiento 30/11/2027
**Entonces** el sistema guarda ambas fechas.

#### CA-02 — Vigencia obligatoria
**Dado que** el usuario está registrando un documento
**Cuando** deja vacía la fecha de vigencia
**Entonces** el sistema indica que es obligatoria y no guarda.

#### CA-03 — Vencimiento obligatorio
**Dado que** el usuario está registrando un documento
**Cuando** deja vacía la fecha de vencimiento
**Entonces** el sistema indica que es obligatoria y no guarda.

#### CA-04 — Vencimiento anterior a vigencia
**Dado que** el usuario está registrando un documento
**Cuando** ingresa vigencia 30/11/2027 y vencimiento 01/12/2026
**Entonces** el sistema rechaza el registro.

#### CA-05 — Vencimiento igual a vigencia
**Dado que** el usuario está registrando un documento
**Cuando** ingresa la misma fecha como vigencia y vencimiento
**Entonces** el sistema rechaza el registro.

#### CA-06 — Documento ya vencido
**Dado que** el usuario registra un documento cuya fecha de vencimiento ya pasó
**Cuando** guarda con fechas coherentes
**Entonces** el documento se registra con estado "Vencido" (HU-006).

### Caso exitoso

**Entrada:** vigencia 01/12/2026, vencimiento 30/11/2027
→ **Validación:** ambas presentes, formato válido, vencimiento > vigencia
→ **Procesamiento:** se guardan las fechas y se calcula el estado
→ **Resultado:** documento con ciclo de vigencia registrado.

### Casos de error

#### Error 1 — Fecha faltante o inválida
- **Condición:** fecha vacía o con formato inválido.
- **Acción:** guardar.
- **Resultado:** rechazo con mensaje.
- **Datos que NO deben modificarse:** no se crea el documento.

#### Error 2 — Fechas incoherentes
- **Condición:** vencimiento igual o anterior a vigencia.
- **Acción:** guardar.
- **Resultado:** rechazo con mensaje.
- **Datos que NO deben modificarse:** no se crea el documento.

### Integridad / no modificación

Si las fechas no son válidas, no se guarda el documento ni se calcula estado, se generan alertas o se crea historial.

### Información pendiente

Ninguna.

### Gherkin / BDD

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

---

<a id="hu-005"></a>

## HU-005 — Consultar Documentos

> **Actualizada 2026-12-01 (PRD v0.6):** aplica SOL-01 de `docs/agentes/04 solucion.md`.

> **Actualizada 2026-12-02 (PRD v0.7):** aplica SOL-08 de `docs/agentes/04 solucion_2.md`.

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-005 |
| Título | Consultar Documentos |
| Módulo | Consultas |
| Actor principal | Personal de seguros (SEG), Supervisor (SUPER), Administrador (ADM) |
| Prioridad (MoSCoW) | **Should** (criticidad ALTA) |
| Estimación | 5 SP |
| Dependencias | HU-003, HU-006, HU-012 |
| Estado | Pendiente |
| Requisito origen | RF-05 · RNF-02 |

### Historia de usuario

> **Como** usuario autorizado (Personal de seguros, Supervisor o Administrador),
> **quiero** buscar documentos filtrando por tipo, estado, fechas, cliente y responsable,
> **para** encontrar rápidamente los documentos que debo revisar o gestionar.

### Estimación

**5 SP** — Listado con cinco filtros combinables, visibilidad distinta según el rol y estado calculado al consultar.

### Dependencias

- **HU-003 Registrar Documento:** debe haber documentos.
- **HU-006 Calcular Estado:** el estado se calcula al consultar y se usa como filtro.
- **HU-012 Controlar Acceso por Rol:** define qué documentos ve cada rol.

### Precondiciones

- El usuario ha iniciado sesión con rol SEG, SUPER o ADM.

### Reglas de negocio

#### RN-01 — Filtros
Se puede filtrar por tipo de documento, estado, rango de fechas de vencimiento, cliente y responsable, combinados o no. *(PRD RF-05)*

#### RN-02 — Visibilidad por rol
- ADM y SUPER ven **todos** los documentos.
- SEG ve **solo sus documentos asignados** actualmente. *(PRD 3.2, SOL-01)*

#### RN-03 — Estado actualizado
El estado de cada documento se calcula al consultarlo. Si cambió por el paso del tiempo, el historial registra el "Cambio de estado" con autor "Sistema", no con el usuario que consulta. *(PRD RN-02, SOL-08)*

#### RN-04 — Solo lectura
Consultar no modifica documentos. *(Inferencia razonable)*

### Descripción funcional

1. **Qué hace:** muestra un listado de documentos según filtros y rol.
2. **Datos que consulta:** filtros opcionales: tipo, estado (Vigente / Próximo a vencer / Vencido), fecha de vencimiento desde–hasta, cliente y responsable.
3. **Validaciones:** rango de fechas coherente (desde ≤ hasta).
4. **Resultado exitoso:** lista con código, nombre, tipo, cliente, responsable, fecha de vencimiento, días restantes y estado *(columnas: inferencia razonable)*, con acceso al detalle.
5. **Sin resultados / error:** mensaje "No se encontraron documentos" o aviso de rango inválido.
6. **Información que se actualiza:** ninguna, salvo el estado calculado (HU-006).

### Criterios de aceptación

#### CA-01 — Filtro por estado
**Dado que** existen documentos Vigentes, Próximos a vencer y Vencidos
**Cuando** el Supervisor filtra por "Próximo a vencer"
**Entonces** ve solo los documentos con ese estado.

#### CA-02 — Filtro por cliente
**Dado que** existen documentos de varios clientes
**Cuando** el Administrador filtra por el cliente "Transportes Andes"
**Entonces** ve solo los documentos de ese cliente.

#### CA-03 — Filtro por responsable
**Dado que** existen documentos asignados a Ana y a Luis
**Cuando** el Supervisor filtra por el responsable "Luis"
**Entonces** ve solo los documentos de Luis.

#### CA-04 — Filtros combinados
**Dado que** existen documentos de varios tipos y estados
**Cuando** el usuario filtra por tipo "Póliza" y estado "Vencido"
**Entonces** ve solo las pólizas vencidas.

#### CA-05 — Visibilidad del Personal de seguros
**Dado que** Ana (SEG) tiene 3 documentos asignados y Luis tiene 5
**Cuando** Ana consulta los documentos sin filtros
**Entonces** ve solo sus 3 documentos.

#### CA-06 — Estado actualizado al consultar
**Dado que** un documento estaba "Vigente" y hoy le quedan 30 días para vencer
**Cuando** el usuario lo consulta
**Entonces** el documento aparece como "Próximo a vencer".

#### CA-07 — Rango inválido
**Dado que** el usuario indica una fecha "desde" posterior a "hasta"
**Cuando** consulta
**Entonces** el sistema indica que el rango no es válido.

#### CA-08 — Sin resultados
**Dado que** ningún documento cumple los filtros
**Cuando** el usuario consulta
**Entonces** el sistema informa que no se encontraron documentos.

#### CA-09 — Búsqueda rápida *(v1.1, sugerencia de la revisión del docente)*
**Dado que** el cliente "Juan Mamani Choque" tiene 4 documentos
**Cuando** el Supervisor escribe "mamani" en el cuadro de búsqueda (en la barra superior o en la consulta)
**Entonces** ve esos 4 documentos. El mismo cuadro busca por código, nombre del documento, número de póliza, o nombre o CI/NIT del cliente, sin distinguir mayúsculas, y el SEG solo encuentra sus documentos asignados (BDD-005-12, BDD-005-13).

### Caso exitoso

**Entrada:** Supervisor filtra tipo "Póliza" + estado "Próximo a vencer"
→ **Validación:** filtros válidos, rol con visibilidad total
→ **Procesamiento:** cálculo de estados y búsqueda
→ **Resultado:** lista de pólizas próximas a vencer de todos los responsables.

### Casos de error

#### Error 1 — Rango de fechas inválido
- **Condición:** desde > hasta.
- **Acción:** consultar.
- **Resultado:** mensaje de rango inválido.
- **Datos que NO deben modificarse:** ninguno.

#### Error 2 — Documento de otro responsable
- **Condición:** un SEG intenta abrir el detalle de un documento que no tiene asignado.
- **Acción:** consultar el detalle.
- **Resultado:** acceso denegado (SOL-01).
- **Datos que NO deben modificarse:** ninguno.

### Integridad / no modificación

La consulta solo lee datos; el único cambio permitido es la actualización del estado calculado (HU-006).

### Información pendiente

- ~~Si el Personal de seguros puede consultar documentos de otros responsables~~: **Resuelto** (SOL-01) — no; solo sus documentos asignados.
- ~~Paginación y orden por defecto~~: **Aplicada la inferencia** — ordenado por fecha de vencimiento ascendente, 25 documentos por página (configurable).

### Gherkin / BDD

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

---

<a id="hu-006"></a>

## HU-006 — Calcular Estado del Documento

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-006 |
| Título | Calcular Estado del Documento |
| Módulo | Control de vigencia |
| Actor principal | Sistema (beneficiarios: SEG, SUPER, ADM) |
| Prioridad (MoSCoW) | **Must** (criticidad CRÍTICA) |
| Estimación | 3 SP |
| Dependencias | HU-004 |
| Estado | Pendiente |
| Requisito origen | RF-06 |

### Historia de usuario

> **Como** Personal de seguros o Supervisor,
> **quiero** que el sistema calcule automáticamente si cada documento está Vigente, Próximo a vencer o Vencido,
> **para** saber de un vistazo cuáles requieren atención sin revisar las fechas una por una.

### Estimación

**3 SP** — Una regla única basada en los días restantes, aplicada al registrar, consultar, modificar y renovar, con registro del cambio en el historial.

### Dependencias

- **HU-004 Registrar Fechas:** el cálculo usa la fecha de vencimiento.
- Es usada por HU-003, HU-005, HU-007, HU-009 y HU-015.

### Precondiciones

- El documento tiene una fecha de vencimiento válida.

### Reglas de negocio

#### RN-01 — Regla de cálculo
Con `días = fecha de vencimiento − fecha actual`: *(PRD RN-01)*

| Estado | Condición |
|---|---|
| Vigente | días > 30 |
| Próximo a vencer | 0 ≤ días ≤ 30 |
| Vencido | días < 0 |

#### RN-02 — Momentos del cálculo
El estado se calcula al registrar, consultar, modificar o renovar un documento, y en la revisión diaria (HU-007). *(PRD RN-02, RN-06, RF-15)*

#### RN-03 — Estado no editable
El usuario no puede asignar ni cambiar el estado manualmente. *(PRD RN-02)*

#### RN-04 — Alertas no son estados
Los umbrales de 15 y 7 días generan alertas, pero no estados nuevos. *(PRD RN-03)*

#### RN-05 — Historial de cambios de estado
Cada cambio de estado se registra en el historial; si el estado no cambia, no se registra nada. *(PRD 6.4.7)*

### Descripción funcional

1. **Qué hace:** calcula el estado del documento a partir de su fecha de vencimiento y la fecha actual.
2. **Datos que usa:** fecha de vencimiento y fecha actual.
3. **Validaciones:** fecha de vencimiento presente y válida.
4. **Resultado exitoso:** el documento muestra el estado correcto en consultas, alertas y reportes.
5. **Resultado ante error:** si la fecha no es válida, se conserva el estado anterior.
6. **Información que se actualiza:** estado del documento e historial (si cambió).

### Criterios de aceptación

#### CA-01 — Vigente
**Dado que** a un documento le quedan 31 días para vencer
**Cuando** el sistema calcula su estado
**Entonces** el estado es "Vigente".

#### CA-02 — Próximo a vencer en el límite
**Dado que** a un documento le quedan 30 días
**Cuando** el sistema calcula su estado
**Entonces** el estado es "Próximo a vencer".

#### CA-03 — Día del vencimiento
**Dado que** la fecha de vencimiento es hoy (0 días)
**Cuando** el sistema calcula su estado
**Entonces** el estado es "Próximo a vencer".

#### CA-04 — Vencido
**Dado que** la fecha de vencimiento fue ayer
**Cuando** el sistema calcula su estado
**Entonces** el estado es "Vencido".

#### CA-05 — Cambio registrado en historial
**Dado que** un documento estaba "Vigente" y hoy le quedan 30 días
**Cuando** el sistema recalcula su estado
**Entonces** el estado pasa a "Próximo a vencer" y el historial registra el cambio con estado anterior, nuevo, fecha y autor "Sistema".

#### CA-06 — Sin cambio, sin historial
**Dado que** el estado calculado es igual al actual
**Cuando** el sistema recalcula
**Entonces** no se crea ninguna entrada de historial.

#### CA-07 — Estado no editable
**Dado que** un usuario edita un documento
**Cuando** revisa el formulario
**Entonces** el estado se muestra, pero no puede modificarse.

### Caso exitoso

**Entrada:** documento con vencimiento dentro de 15 días, estado actual "Vigente"
→ **Validación:** fecha válida
→ **Procesamiento:** 0 ≤ 15 ≤ 30 → "Próximo a vencer"; se registra el cambio
→ **Resultado:** el documento aparece como "Próximo a vencer".

### Casos de error

#### Error 1 — Fecha de vencimiento inválida
- **Condición:** fecha ausente o inválida.
- **Acción:** calcular estado.
- **Resultado:** no se calcula.
- **Datos que NO deben modificarse:** estado actual e historial.

### Integridad / no modificación

El cambio de estado y su entrada de historial se guardan juntos; si uno falla, no se guarda ninguno.

### Información pendiente

Ninguna.

### Gherkin / BDD

```gherkin
Feature: Cálculo del estado del documento

  Scenario Outline: Estado según días restantes
    Given a un documento le quedan <dias> días para vencer
    When el sistema calcula su estado
    Then el estado es "<estado>"

    Examples:
      | dias | estado           |
      | 200  | Vigente          |
      | 31   | Vigente          |
      | 30   | Próximo a vencer |
      | 15   | Próximo a vencer |
      | 0    | Próximo a vencer |
      | -1   | Vencido          |
```

---

<a id="hu-007"></a>

## HU-007 — Identificar Documentos Próximos a Vencer

> **Actualizada 2026-12-01 (PRD v0.6):** aplica SOL-04 de `docs/agentes/04 solucion.md`.

> **Actualizada 2026-12-02 (PRD v0.7):** aplica SOL-10 de `docs/agentes/04 solucion_2.md`.

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-007 |
| Título | Identificar Documentos Próximos a Vencer |
| Módulo | Control de vigencia |
| Actor principal | Sistema (beneficiarios: SEG, SUPER, ADM) |
| Prioridad (MoSCoW) | **Must** (criticidad CRÍTICA) |
| Estimación | 5 SP |
| Dependencias | HU-004, HU-006 |
| Estado | Pendiente |
| Requisito origen | RF-07 |

### Historia de usuario

> **Como** Personal de seguros,
> **quiero** que el sistema revise cada día qué documentos están a 30, 15 y 7 días de vencer y cuáles ya vencieron,
> **para** gestionar las renovaciones a tiempo aunque nadie haya abierto esos documentos.

### Estimación

**5 SP** — Proceso automático diario (programador de tareas de Laravel) que evalúa todos los documentos contra tres umbrales exactos y actualiza estados, con pruebas de casos límite.

### Dependencias

- **HU-004 Registrar Fechas:** se necesita la fecha de vencimiento.
- **HU-006 Calcular Estado:** la revisión recalcula el estado de cada documento.
- Es la entrada de **HU-008 Generar Alertas**.

### Precondiciones

- El programador de tareas del servidor está activo.
- Existen documentos con fecha de vencimiento.

### Reglas de negocio

#### RN-01 — Revisión diaria
El sistema ejecuta una revisión automática una vez al día. *(PRD RN-06)*

#### RN-02 — Umbrales
Los umbrales son exactamente 30, 15 y 7 días antes del vencimiento (ALERT-30, ALERT-15, ALERT-7). *(PRD RF-07, RN-03)*

#### RN-03 — Vencidos
Si la fecha de vencimiento fue superada, el estado pasa a "Vencido". *(PRD RF-07, RN-01)*

#### RN-04 — Umbral por ciclo
Un umbral se identifica una sola vez por documento y ciclo de vigencia. *(PRD RN-04)*

#### RN-05 — Umbrales omitidos (recuperación)
En cada revisión, si a un documento le quedan entre 0 y 30 días, se identifica el **umbral más urgente alcanzado** (el menor de 30, 15 y 7 que sea mayor o igual a los días restantes) cuando todavía no tiene alerta activa en el ciclo actual. Así se recuperan los umbrales omitidos si la revisión no se ejecutó el día exacto, sin identificar umbrales menos urgentes ya superados (obsoletos) ni documentos vencidos. La revisión es idempotente. *(PRD RN-06, SOL-04)*

### Descripción funcional

1. **Qué hace:** cada día recorre los documentos, recalcula su estado e identifica los que alcanzan un umbral.
2. **Datos que usa:** fecha de vencimiento, fecha actual, estado y umbrales ya identificados en el ciclo.
3. **Validaciones:** solo documentos con fecha válida; umbral no identificado antes en el mismo ciclo.
4. **Resultado exitoso:**
   - Documento entre 0 y 30 días → se identifica el umbral más urgente alcanzado sin alerta activa en el ciclo (normalmente el día exacto de 30, 15 o 7) y se envía a HU-008.
   - Documento con fecha superada → estado "Vencido".
5. **Resultado ante error:** un documento con datos inválidos se omite sin detener la revisión de los demás.
6. **Información que se actualiza:** estado e historial (HU-006), umbrales identificados.

### Criterios de aceptación

#### CA-01 — Umbral de 30 días
**Dado que** a un documento le quedan exactamente 30 días
**Cuando** se ejecuta la revisión diaria
**Entonces** se identifica el umbral ALERT-30 y el estado es "Próximo a vencer".

#### CA-02 — Umbral de 15 días
**Dado que** a un documento le quedan exactamente 15 días
**Cuando** se ejecuta la revisión diaria
**Entonces** se identifica el umbral ALERT-15.

#### CA-03 — Umbral de 7 días
**Dado que** a un documento le quedan exactamente 7 días
**Cuando** se ejecuta la revisión diaria
**Entonces** se identifica el umbral ALERT-7.

#### CA-04 — Fuera de umbral
**Dado que** a un documento le quedan 20 días y ya tiene la alerta ALERT-30 de su ciclo actual
**Cuando** se ejecuta la revisión diaria
**Entonces** no se identifica ningún umbral nuevo.

#### CA-05 — Cambio a Vencido
**Dado que** la fecha de vencimiento de un documento fue ayer
**Cuando** se ejecuta la revisión diaria
**Entonces** el estado cambia a "Vencido" y se registra en el historial.

#### CA-06 — Sin repetición en el mismo ciclo
**Dado que** el umbral ALERT-15 ya fue identificado para un documento en su ciclo actual
**Cuando** la revisión se ejecuta de nuevo el mismo día
**Entonces** no se vuelve a identificar.

#### CA-07 — Nuevo ciclo tras renovación
**Dado que** un documento fue renovado (HU-009) y su nuevo vencimiento está a 30 días
**Cuando** se ejecuta la revisión diaria
**Entonces** se identifica ALERT-30 para el nuevo ciclo.

#### CA-08 — Error aislado
**Dado que** un documento tiene datos inválidos
**Cuando** se ejecuta la revisión diaria
**Entonces** ese documento se omite y los demás se procesan normalmente.

#### CA-09 — Recuperación de un umbral omitido
**Dado que** la revisión no se ejecutó el día en que a un documento le quedaban 15 días y hoy le quedan 14
**Cuando** se ejecuta la revisión diaria
**Entonces** se identifica ALERT-15 una sola vez, aunque la revisión se repita.

#### CA-10 — Sin alertas obsoletas
**Dado que** a un documento le quedan 12 días y no tiene ninguna alerta en su ciclo
**Cuando** se ejecuta la revisión diaria
**Entonces** se identifica solo ALERT-15 (umbral más urgente alcanzado) y no ALERT-30.

#### CA-11 — Documento vencido sin alertas pendientes
**Dado que** un documento venció ayer sin que se generara ALERT-7
**Cuando** se ejecuta la revisión diaria
**Entonces** no se genera ninguna alerta y su estado pasa a "Vencido".

### Caso exitoso

**Entrada:** revisión del 01/12/2026; documento con vencimiento 08/12/2026
→ **Validación:** fecha válida; ALERT-7 no identificado en el ciclo
→ **Procesamiento:** estado "Próximo a vencer"; se identifica ALERT-7
→ **Resultado:** HU-008 genera la alerta de 7 días.

### Casos de error

#### Error 1 — Documento con datos inválidos
- **Condición:** fecha de vencimiento ausente o inválida.
- **Acción:** revisión diaria.
- **Resultado:** el documento se omite.
- **Datos que NO deben modificarse:** estado, umbrales e historial de ese documento.

#### Error 2 — Revisión no ejecutada en un día de umbral
- **Condición:** el proceso no corrió el día exacto del umbral.
- **Acción:** siguiente revisión.
- **Resultado:** se identifica el umbral más urgente alcanzado que no tenga alerta activa en el ciclo (RN-05, SOL-04).
- **Datos que NO deben modificarse:** umbrales ya identificados.

### Integridad / no modificación

Para cada documento, el cambio de estado, su historial y el umbral identificado se guardan juntos; un fallo en un documento no revierte ni bloquea los demás.

### Información pendiente

- ~~Recuperación de umbrales omitidos~~: **Resuelto** (SOL-04).
- ~~Hora de ejecución de la revisión diaria~~: **Aplicada la inferencia** — todos los días a la 01:00 (`routes/console.php`); se puede cambiar sin afectar a las reglas.
- ~~Documentos que entran ya dentro de un umbral~~: **Confirmado** (SOL-10) — reciben la alerta del umbral más urgente en la siguiente revisión (CA-04).

### Gherkin / BDD

```gherkin
Feature: Revisión diaria de vencimientos

  Scenario Outline: Identificar umbrales
    Given a un documento le quedan <dias> días para vencer
    When se ejecuta la revisión diaria
    Then se identifica el umbral "<umbral>"

    Examples:
      | dias | umbral   |
      | 30   | ALERT-30 |
      | 15   | ALERT-15 |
      | 7    | ALERT-7  |

  Scenario: Documento vencido
    Given la fecha de vencimiento de un documento fue ayer
    When se ejecuta la revisión diaria
    Then el estado del documento cambia a "Vencido"

  Scenario: Umbral no repetido en el mismo ciclo
    Given el umbral "ALERT-15" ya fue identificado en el ciclo actual
    When se ejecuta la revisión diaria otra vez
    Then no se identifica de nuevo "ALERT-15"
```

---

<a id="hu-008"></a>

## HU-008 — Generar Alertas de Vencimiento

> **Actualizada 2026-12-01 (PRD v0.6):** aplica SOL-02, SOL-03 de `docs/agentes/04 solucion.md`.

> **Actualizada 2026-12-02 (PRD v0.7):** aplica SOL-09, SOL-11, SOL-12 y SOL-14 de `docs/agentes/04 solucion_2.md`.

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-008 |
| Título | Generar Alertas de Vencimiento |
| Módulo | Alertas |
| Actor principal | Sistema (destinatario: responsable SEG; visualizan: SUPER, ADM) |
| Prioridad (MoSCoW) | **Must** (criticidad CRÍTICA) |
| Estimación | 5 SP |
| Dependencias | HU-007, HU-003, HU-012 |
| Estado | Pendiente |
| Requisito origen | RF-08 |

### Historia de usuario

> **Como** Personal de seguros responsable de un documento,
> **quiero** recibir una alerta en el sistema a los 30, 15 y 7 días antes de su vencimiento,
> **para** iniciar la renovación con tiempo sin tener que revisar las fechas manualmente.

### Estimación

**5 SP** — Creación de alertas sin duplicados por umbral y ciclo, panel de alertas con visibilidad diferente por rol.

### Dependencias

- **HU-007 Identificar Próximos a Vencer:** entrega los umbrales alcanzados.
- **HU-003 Registrar Documento:** define el responsable del documento.
- **HU-012 Controlar Acceso por Rol:** define quién ve qué alertas.

### Precondiciones

- HU-007 identificó un umbral para un documento.
- El documento tiene un responsable SEG.

### Reglas de negocio

#### RN-01 — Umbrales
Se genera una alerta a los 30, 15 y 7 días antes del vencimiento. *(PRD RF-08, RN-03)*

#### RN-02 — Sin duplicados
Como máximo una alerta **activa** por documento, umbral y ciclo de vigencia. Si se corrige la fecha de vencimiento, las alertas pendientes que ya no corresponden se invalidan y se conservan como histórico (HU-015). *(PRD RN-04, SOL-03)*

#### RN-03 — Destinatario
La alerta se dirige al responsable del documento en el momento de generarla. Si el documento se reasigna, sus alertas pendientes pasan al nuevo responsable (HU-013). *(PRD RN-05, SOL-02)*

#### RN-04 — Visibilidad
- SEG ve sus propias alertas.
- SUPER y ADM ven las alertas de todos los documentos. *(PRD RN-05, 3.2)*

#### RN-05 — Medio
Las alertas se muestran dentro del sistema; no se envían a sistemas externos. *(PRD 1.2, 2.4)*

#### RN-06 — Clientes
Los clientes no reciben alertas. *(PRD RN-08)*

### Descripción funcional

1. **Qué hace:** crea una alerta cuando un documento alcanza un umbral y la muestra a los usuarios correspondientes.
2. **Datos de la alerta:** documento, cliente, umbral (30/15/7), fecha de vencimiento del ciclo, destinatario, fecha de generación y estado (Activa / Invalidada). *(PRD 6.4.6)*
3. **Validaciones:** no existe ya la alerta de ese umbral en el ciclo; el documento tiene responsable.
4. **Resultado exitoso:** la alerta aparece en el panel del responsable y en la vista general del Supervisor y del Administrador, con los días restantes.
5. **Resultado ante error:** no se crea una alerta duplicada.
6. **Información que se actualiza:** alertas del documento y del responsable.

### Criterios de aceptación

#### CA-01 — Alerta de 30 días
**Dado que** un documento de Ana alcanzó el umbral de 30 días
**Cuando** se generan las alertas
**Entonces** se crea la alerta ALERT-30 dirigida a Ana.

#### CA-02 — Alertas de 15 y 7 días
**Dado que** un documento alcanzó el umbral de 15 (o 7) días
**Cuando** se generan las alertas
**Entonces** se crea la alerta ALERT-15 (o ALERT-7) para su responsable.

#### CA-03 — Sin duplicados
**Dado que** ya existe ALERT-15 para un documento en su ciclo actual
**Cuando** se generan las alertas de nuevo
**Entonces** no se crea otra ALERT-15.

#### CA-04 — Nuevo ciclo tras renovación
**Dado que** un documento con ALERT-30 fue renovado
**Cuando** el nuevo vencimiento alcanza los 30 días
**Entonces** se crea una nueva ALERT-30 para el nuevo ciclo.

#### CA-05 — Responsable reasignado
**Dado que** un documento fue reasignado de Ana a Luis (HU-013)
**Cuando** se genera la siguiente alerta
**Entonces** la alerta se dirige a Luis.

#### CA-06 — Visibilidad del Personal de seguros
**Dado que** existen alertas para Ana y para Luis
**Cuando** Ana consulta sus alertas
**Entonces** ve solo las suyas.

#### CA-07 — Visibilidad del Supervisor y del Administrador
**Dado que** existen alertas para Ana y para Luis
**Cuando** el Supervisor o el Administrador consulta las alertas
**Entonces** ve todas, con el responsable de cada una.

#### CA-08 — Contenido de la alerta
**Dado que** existe una alerta
**Cuando** el usuario la visualiza
**Entonces** ve el documento, el cliente, el umbral, la fecha de vencimiento y los días restantes.

#### CA-09 — Alertas pendientes transferidas al reasignar
**Dado que** un documento de Ana tiene la alerta ALERT-30 pendiente del ciclo actual
**Cuando** el Administrador lo reasigna a Luis
**Entonces** la alerta ALERT-30 pasa a Luis y las alertas de ciclos anteriores conservan su destinatario.

#### CA-10 — Alertas invalidadas por corrección
**Dado que** un documento tiene la alerta ALERT-30 pendiente
**Cuando** su responsable corrige la fecha de vencimiento
**Entonces** ALERT-30 del ciclo anterior queda invalidada, deja de mostrarse como pendiente y se conserva como histórico.

### Caso exitoso

**Entrada:** documento DOC-0001 de Ana alcanza el umbral de 7 días
→ **Validación:** no existe ALERT-7 en el ciclo; responsable Ana activa
→ **Procesamiento:** se crea ALERT-7 dirigida a Ana
→ **Resultado:** Ana la ve en su panel; el Supervisor y el Administrador la ven en la vista general.

### Casos de error

#### Error 1 — Alerta ya existente
- **Condición:** la alerta del umbral ya existe en el ciclo.
- **Acción:** generar alertas.
- **Resultado:** no se crea otra.
- **Datos que NO deben modificarse:** la alerta existente.

#### Error 2 — Responsable inactivo
- **Condición:** no se produce en la operación ordinaria: un SEG con documentos asignados no puede desactivarse (HU-016, SOL-02).
- **Acción:** —
- **Resultado:** no aplica. El bloqueo excepcional de acceso queda fuera de la v1 (SOL-09).
- **Datos que NO deben modificarse:** datos del documento.

### Integridad / no modificación

Generar una alerta no modifica los datos ni las fechas del documento. Si la creación falla, el umbral no se marca como alertado. Una alerta solo cambia de destinatario al reasignar el documento (si está pendiente) y de estado al corregir la fecha de vencimiento o al renovar (invalidación, SOL-03 y SOL-11). El SEG ve solo las alertas dirigidas a él de los documentos que tiene asignados actualmente (SOL-12).

### Información pendiente

- ~~Si las alertas se pueden marcar como leídas~~: **Fuera de la v1** (SOL-14).

### Gherkin / BDD

```gherkin
Feature: Alertas de vencimiento

  Scenario Outline: Generar alerta por umbral
    Given un documento de "Ana" alcanzó el umbral de <dias> días
    When se generan las alertas
    Then se crea la alerta "<alerta>" dirigida a "Ana"

    Examples:
      | dias | alerta   |
      | 30   | ALERT-30 |
      | 15   | ALERT-15 |
      | 7    | ALERT-7  |

  Scenario: No duplicar alertas en el mismo ciclo
    Given ya existe "ALERT-15" para un documento en su ciclo actual
    When se generan las alertas
    Then no se crea otra "ALERT-15"

  Scenario: Supervisor ve todas las alertas
    Given existen alertas para "Ana" y para "Luis"
    When el Supervisor consulta las alertas
    Then ve las alertas de "Ana" y de "Luis"
```

---

<a id="hu-009"></a>

## HU-009 — Registrar Renovación

> **Actualizada 2026-12-02 (PRD v0.7):** aplica SOL-07 y SOL-11 de `docs/agentes/04 solucion_2.md`.

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-009 |
| Título | Registrar Renovación |
| Módulo | Gestión de documentos |
| Actor principal | Personal de seguros (SEG, documentos asignados); también Administrador (ADM) |
| Prioridad (MoSCoW) | **Should** (criticidad ALTA) |
| Estimación | 5 SP |
| Dependencias | HU-003, HU-004, HU-006 |
| Estado | Pendiente |
| Requisito origen | RF-09 · RNF-06 |

### Historia de usuario

> **Como** Personal de seguros responsable de un documento,
> **quiero** registrar su renovación con las nuevas fechas de vigencia y vencimiento,
> **para** que el documento vuelva a estar vigente y quede constancia de las fechas anteriores.

### Estimación

**5 SP** — Registro de renovación con copia de las fechas anteriores, validaciones, recálculo del estado, inicio de un nuevo ciclo de alertas e historial.

### Dependencias

- **HU-003 Registrar Documento:** el documento debe existir.
- **HU-004 Registrar Fechas:** se aplican las mismas validaciones de fechas.
- **HU-006 Calcular Estado:** el estado se recalcula tras la renovación.

### Precondiciones

- El usuario ha iniciado sesión como SEG responsable del documento, o como ADM.

### Reglas de negocio

#### RN-01 — Quién renueva
El SEG solo renueva sus documentos asignados; el ADM puede renovar cualquiera. El SUPER no renueva. *(PRD 3.2)*

#### RN-02 — Fechas anteriores conservadas
La renovación guarda las fechas anteriores, las nuevas, el usuario y la fecha de la operación. *(PRD RN-10, 6.4.5)*

#### RN-03 — Fechas coherentes
La nueva fecha de vencimiento debe ser posterior a la nueva fecha de vigencia y a la fecha de vencimiento actual del documento. *(PRD RN-09, SOL-07)*

#### RN-04 — Recálculo del estado
Tras renovar, el estado se recalcula y puede volver a "Vigente". *(PRD RN-02, Apéndice B.4)*

#### RN-05 — Nuevo ciclo de alertas
La renovación inicia un nuevo ciclo de vigencia; las alertas 30/15/7 vuelven a generarse para las nuevas fechas. Las alertas activas del ciclo que se cierra pasan a "Invalidada" y se conservan como histórico. *(PRD RN-04, SOL-11)*

#### RN-06 — Historial inmutable
Las renovaciones registradas no se modifican ni se eliminan. *(PRD RN-10)*

### Descripción funcional

1. **Qué hace:** registra la renovación de un documento.
2. **Datos que introduce:**

   | Campo | Tipo |
   |---|---|
   | Nueva fecha de vigencia | Obligatorio |
   | Nueva fecha de vencimiento | Obligatorio |
   | Observaciones | Opcional |
   | Fechas anteriores, usuario, fecha de renovación | Automáticos |

3. **Validaciones:** fechas obligatorias, vencimiento posterior a la nueva vigencia y al vencimiento actual (SOL-07), usuario con permiso sobre el documento.
4. **Resultado exitoso:** el documento queda con las nuevas fechas y el estado recalculado; la renovación queda en el historial.
5. **Resultado ante error:** mensaje; el documento conserva sus fechas y estado.
6. **Información que se actualiza:** fechas y estado del documento, registro de renovaciones e historial.

### Criterios de aceptación

#### CA-01 — Renovación de documento próximo a vencer
**Dado que** un documento de Ana está "Próximo a vencer"
**Cuando** Ana registra nuevas fechas con vencimiento dentro de un año
**Entonces** el documento queda con las nuevas fechas y estado "Vigente".

#### CA-02 — Renovación de documento vencido
**Dado que** un documento está "Vencido"
**Cuando** el responsable registra una renovación válida
**Entonces** el estado se recalcula según la nueva fecha de vencimiento.

#### CA-03 — Fechas anteriores conservadas
**Dado que** se renovó un documento con vencimiento anterior 30/11/2026
**Cuando** se consulta su historial de renovaciones
**Entonces** aparecen las fechas anteriores, las nuevas, el usuario y la fecha de la renovación.

#### CA-04 — Nuevo ciclo de alertas
**Dado que** un documento ya tenía las alertas de 30, 15 y 7 días
**Cuando** se renueva
**Entonces** las alertas se generarán de nuevo para el nuevo vencimiento.

#### CA-05 — Fechas incoherentes
**Dado que** el usuario está renovando un documento
**Cuando** ingresa un vencimiento anterior o igual a la vigencia
**Entonces** el sistema rechaza la renovación.

#### CA-06 — Documento de otro responsable
**Dado que** un documento está asignado a Luis
**Cuando** Ana (SEG) intenta renovarlo
**Entonces** el sistema deniega la operación.

#### CA-07 — Supervisor sin permiso
**Dado que** un usuario SUPER ha iniciado sesión
**Cuando** intenta renovar un documento
**Entonces** el sistema deniega la operación.

### Caso exitoso

**Entrada:** DOC-0001 (vence 30/11/2026, "Próximo a vencer"); nuevas fechas 01/12/2026 – 30/11/2027
→ **Validación:** Ana es la responsable, fechas coherentes
→ **Procesamiento:** se guardan las fechas anteriores, se actualizan las nuevas, el estado pasa a "Vigente", se inicia un nuevo ciclo
→ **Resultado:** documento vigente con la renovación en su historial.

### Casos de error

#### Error 1 — Fechas inválidas
- **Condición:** fecha vacía o vencimiento ≤ vigencia.
- **Acción:** guardar renovación.
- **Resultado:** rechazo con mensaje.
- **Datos que NO deben modificarse:** fechas, estado, alertas e historial del documento.

#### Error 2 — Usuario sin permiso
- **Condición:** SEG no responsable, o SUPER.
- **Acción:** renovar.
- **Resultado:** operación denegada.
- **Datos que NO deben modificarse:** el documento.

### Integridad / no modificación

La actualización de fechas, el registro de la renovación, el recálculo del estado y el historial se guardan juntos. Si alguno falla:

- No se modifican las fechas.
- No cambia el estado.
- No se registra la renovación.
- No se reinicia el ciclo de alertas.

### Información pendiente

Ninguna.

### Gherkin / BDD

```gherkin
Feature: Renovación de documentos

  Scenario: Renovar documento próximo a vencer
    Given el documento "DOC-0001" de "Ana" está "Próximo a vencer"
    When "Ana" registra vigencia "01/12/2026" y vencimiento "30/11/2027"
    Then el documento tiene estado "Vigente"
    And la renovación queda registrada con las fechas anteriores

  Scenario: Renovación de documento ajeno
    Given el documento "DOC-0002" está asignado a "Luis"
    When "Ana" intenta renovarlo
    Then el sistema deniega la operación
    And el documento conserva sus fechas
```

---

<a id="hu-010"></a>

## HU-010 — Consultar Historial del Documento

> **Actualizada 2026-12-01 (PRD v0.6):** aplica SOL-01 de `docs/agentes/04 solucion.md`.

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-010 |
| Título | Consultar Historial del Documento |
| Módulo | Consultas |
| Actor principal | Personal de seguros (SEG, asignados), Supervisor (SUPER), Administrador (ADM) |
| Prioridad (MoSCoW) | **Should** (criticidad ALTA) |
| Estimación | 3 SP |
| Dependencias | HU-003, HU-006, HU-009 |
| Estado | Pendiente |
| Requisito origen | RF-10 |

### Historia de usuario

> **Como** Supervisor o Personal de seguros,
> **quiero** ver el historial completo de un documento,
> **para** conocer sus cambios de estado, renovaciones y responsables, y respaldar el seguimiento realizado.

### Estimación

**3 SP** — Vista de solo lectura, ordenada cronológicamente, sobre eventos que generan otras HU.

### Dependencias

- **HU-003 Registrar Documento:** evento "Registro".
- **HU-006 Calcular Estado:** eventos "Cambio de estado".
- **HU-009 Registrar Renovación:** eventos "Renovación".
- Eventos adicionales de HU-013 (reasignación) y HU-015 (modificación).

### Precondiciones

- El usuario ha iniciado sesión con permiso sobre el documento.

### Reglas de negocio

#### RN-01 — Eventos registrados
El historial incluye: registro, cambio de estado, renovación, reasignación y modificación. *(PRD 6.4.7)*

#### RN-02 — Visibilidad
ADM y SUPER ven el historial de todos los documentos; SEG, el de sus documentos asignados actualmente. Tras una reasignación, el nuevo responsable ve el historial **completo** del documento (incluidos los eventos anteriores) y el responsable anterior deja de verlo. *(PRD 3.2, SOL-01)*

#### RN-03 — Historial inmutable
El historial no se puede modificar ni eliminar. *(PRD RN-10)*

### Descripción funcional

1. **Qué hace:** muestra los eventos de un documento en orden cronológico.
2. **Datos de cada evento:** fecha y hora, tipo de evento, estado anterior y nuevo, usuario (o "Sistema") y detalle (fechas anteriores/nuevas, responsable anterior/nuevo, campos modificados).
3. **Validaciones:** documento existente y usuario con permiso.
4. **Resultado exitoso:** lista cronológica de eventos.
5. **Resultado ante error:** acceso denegado o "documento no encontrado".
6. **Información que se actualiza:** ninguna.

### Criterios de aceptación

#### CA-01 — Historial completo
**Dado que** un documento fue registrado, pasó a "Próximo a vencer" y fue renovado
**Cuando** el Supervisor consulta su historial
**Entonces** ve los tres eventos en orden cronológico.

#### CA-02 — Cambio de estado automático
**Dado que** la revisión diaria cambió un documento a "Vencido"
**Cuando** se consulta su historial
**Entonces** el evento muestra estado anterior, estado nuevo, fecha y autor "Sistema".

#### CA-03 — Renovación
**Dado que** un documento fue renovado
**Cuando** se consulta su historial
**Entonces** el evento muestra las fechas anteriores y las nuevas, y el usuario que renovó.

#### CA-04 — Reasignación
**Dado que** un documento fue reasignado de Ana a Luis
**Cuando** se consulta su historial
**Entonces** el evento muestra el responsable anterior, el nuevo y el Administrador que lo reasignó.

#### CA-05 — Solo lectura
**Dado que** un usuario consulta un historial
**Cuando** visualiza los eventos
**Entonces** no tiene opción de editarlos ni eliminarlos.

#### CA-06 — Documento ajeno
**Dado que** un documento está asignado a Luis
**Cuando** Ana (SEG) intenta ver su historial
**Entonces** el sistema deniega el acceso (SOL-01).

#### CA-07 — Historial completo para el nuevo responsable
**Dado que** un documento con eventos de registro y renovación fue reasignado de Ana a Luis
**Cuando** Luis consulta su historial
**Entonces** ve todos los eventos del documento, incluidos los anteriores a la reasignación, y Ana ya no puede consultarlo.

### Caso exitoso

**Entrada:** Supervisor abre el historial de DOC-0001
→ **Validación:** documento existente, rol con visibilidad total
→ **Procesamiento:** obtención de eventos ordenados por fecha
→ **Resultado:** historial completo visible.

### Casos de error

#### Error 1 — Documento inexistente
- **Condición:** el documento no existe.
- **Acción:** consultar historial.
- **Resultado:** "documento no encontrado".
- **Datos que NO deben modificarse:** ninguno.

#### Error 2 — Sin permiso
- **Condición:** SEG consulta un documento no asignado.
- **Acción:** consultar historial.
- **Resultado:** acceso denegado.
- **Datos que NO deben modificarse:** ninguno.

### Integridad / no modificación

La consulta es de solo lectura; el historial no se altera.

### Información pendiente

- ~~Si el Personal de seguros puede consultar el historial de documentos de otros responsables~~: **Resuelto** (SOL-01) — no; solo el de sus documentos asignados.

### Gherkin / BDD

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

---

<a id="hu-011"></a>

## HU-011 — Generar Reportes

> **Actualizada 2026-12-02 (PRD v0.7):** aplica SOL-14 de `docs/agentes/04 solucion_2.md`.

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-011 (épica; se entrega en HU-011.1, HU-011.2 y HU-011.3) |
| Título | Generar Reportes |
| Módulo | Reportes |
| Actor principal | Supervisor (SUPER), Administrador (ADM) |
| Prioridad (MoSCoW) | **Could** (criticidad BAJA) |
| Estimación | 8 SP en total, repartidos en sus partes (3 + 2 + 3) |
| Dependencias | HU-002, HU-003, HU-006, HU-009 |
| Estado | Pendiente |
| Requisito origen | RF-11 · RNF-04 |

### Historia de usuario

> **Como** Supervisor,
> **quiero** generar reportes de los documentos por estado, renovaciones, responsable y cliente,
> **para** supervisar la situación general y decidir dónde actuar antes de que los documentos venzan.

### Estimación

**8 SP** como épica — Siete reportes con filtros y visualización en pantalla. Como 8 SP es el máximo de la escala, se dividió por tipo de reporte (ver las partes al final de esta sección). La exportación a Excel/PDF queda fuera de la v1 (SOL-14).

### Dependencias

- **HU-002 Registrar Cliente:** reporte por cliente.
- **HU-003 Registrar Documento:** fuente de datos y responsable.
- **HU-006 Calcular Estado:** reportes por estado.
- **HU-009 Registrar Renovación:** reporte de renovaciones.

### Precondiciones

- El usuario ha iniciado sesión con rol SUPER o ADM.

### Reglas de negocio

#### RN-01 — Reportes disponibles *(PRD 6.5)*

| Reporte | Información |
|---|---|
| General de documentos | Todos los documentos registrados |
| Documentos vigentes | Más de 30 días restantes |
| Próximos a vencer | 0 a 30 días restantes |
| Documentos vencidos | Fecha de vencimiento superada |
| Renovaciones | Historial de renovaciones |
| Por responsable | Documentos asignados a cada usuario SEG |
| Por cliente | Documentos asociados a cada cliente |

#### RN-02 — Usuarios autorizados
Solo SUPER y ADM generan reportes. *(PRD RF-11, 3.2)*

#### RN-03 — Estados actualizados
Los estados se calculan al generar el reporte. *(PRD RN-02)*

#### RN-04 — Visualización
Los reportes se ven en pantalla con filtros y se pueden imprimir desde el navegador; la exportación a Excel/PDF queda fuera de la v1. *(PRD 6.5, SOL-14)*

### Descripción funcional

1. **Qué hace:** genera el reporte elegido con los datos actuales.
2. **Datos que consulta:** tipo de reporte y filtros opcionales (rango de fechas, tipo de documento, cliente, responsable).
3. **Validaciones:** rango de fechas coherente.
4. **Resultado exitoso:** reporte en pantalla con el detalle de los documentos y el total de registros.
5. **Sin datos / error:** mensaje "no hay documentos para los criterios" o aviso de rango inválido.
6. **Información que se actualiza:** ninguna.

### Criterios de aceptación

#### CA-01 — Reporte general
**Dado que** existen 10 documentos Vigentes, 3 Próximos a vencer y 2 Vencidos
**Cuando** el Supervisor genera el reporte general
**Entonces** ve los 15 documentos con su estado y el total por estado.

#### CA-02 — Reportes por estado
**Dado que** existen documentos en los tres estados
**Cuando** el Supervisor genera el reporte "Próximos a vencer"
**Entonces** ve solo los documentos con 0 a 30 días restantes.

#### CA-03 — Reporte de renovaciones
**Dado que** se registraron renovaciones en noviembre de 2026
**Cuando** el Administrador genera el reporte de renovaciones de ese mes
**Entonces** ve cada renovación con documento, fechas anteriores, nuevas fechas y usuario.

#### CA-04 — Reporte por responsable
**Dado que** Ana tiene 3 documentos y Luis 5
**Cuando** el Supervisor genera el reporte por responsable
**Entonces** ve los documentos agrupados por Ana (3) y Luis (5), con su estado.

#### CA-05 — Reporte por cliente
**Dado que** el cliente "Transportes Andes" tiene 4 documentos
**Cuando** el Supervisor genera el reporte por cliente para ese cliente
**Entonces** ve sus 4 documentos con su estado.

#### CA-06 — Sin datos
**Dado que** ningún documento cumple los filtros
**Cuando** se genera el reporte
**Entonces** el sistema indica que no hay documentos para esos criterios.

#### CA-07 — Personal de seguros sin permiso
**Dado que** un usuario SEG ha iniciado sesión
**Cuando** intenta generar un reporte
**Entonces** el sistema deniega el acceso.

### Caso exitoso

**Entrada:** Supervisor, reporte "Por responsable"
→ **Validación:** rol SUPER
→ **Procesamiento:** cálculo de estados y agrupación por responsable
→ **Resultado:** documentos agrupados por usuario SEG con totales.

### Casos de error

#### Error 1 — Rango de fechas inválido
- **Condición:** desde > hasta.
- **Acción:** generar reporte.
- **Resultado:** mensaje de rango inválido.
- **Datos que NO deben modificarse:** ninguno.

#### Error 2 — Usuario no autorizado
- **Condición:** rol SEG.
- **Acción:** generar reporte.
- **Resultado:** acceso denegado.
- **Datos que NO deben modificarse:** ninguno.

### Integridad / no modificación

Generar un reporte es de solo lectura (salvo el recálculo de estados de HU-006); no modifica documentos, alertas ni historial.

### Información pendiente

- ~~Exportación a Excel y PDF~~: **Fuera de la v1** (SOL-14).

### Gherkin / BDD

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

<a id="hu-011-1"></a>

### HU-011.1 — Reporte general y reportes por estado

| Campo | Valor |
|---|---|
| ID | HU-011.1 (parte de HU-011) |
| Prioridad (MoSCoW) | **Could** |
| Estimación | 3 SP — una consulta de documentos con el estado recalculado y un filtro opcional de estado; los cuatro reportes comparten pantalla |
| Dependencias | HU-003, HU-006 |
| Reglas | RN-01 (general, vigentes, próximos a vencer, vencidos), RN-02, RN-03, RN-04 |
| Criterios de aceptación | CA-01, CA-02, CA-06 y Error 1 (rango inválido) |
| Escenarios BDD | BDD-011-01, BDD-011-02, BDD-011-06, BDD-011-07, BDD-011-08, BDD-011-09 |

> **Como** Supervisor,
> **quiero** ver el reporte general y los reportes por estado (vigentes, próximos a vencer y vencidos),
> **para** saber cuántos documentos requieren atención y cuáles son.

<a id="hu-011-2"></a>

### HU-011.2 — Reporte de renovaciones

| Campo | Valor |
|---|---|
| ID | HU-011.2 (parte de HU-011) |
| Prioridad (MoSCoW) | **Could** |
| Estimación | 2 SP — lectura de la tabla `renovaciones` (inmutable) filtrada por período |
| Dependencias | HU-009 |
| Reglas | RN-01 (renovaciones), RN-02, RN-04 |
| Criterios de aceptación | CA-03 |
| Escenarios BDD | BDD-011-03, BDD-011-08 |

> **Como** Supervisor o Administrador,
> **quiero** ver el reporte de renovaciones de un período,
> **para** comprobar que los documentos se renuevan a tiempo y quién lo hizo.

<a id="hu-011-3"></a>

### HU-011.3 — Reportes por responsable y por cliente

| Campo | Valor |
|---|---|
| ID | HU-011.3 (parte de HU-011) |
| Prioridad (MoSCoW) | **Could** |
| Estimación | 3 SP — misma consulta que HU-011.1, agrupada por responsable o por cliente con totales |
| Dependencias | HU-002, HU-003 |
| Reglas | RN-01 (por responsable, por cliente), RN-02, RN-03, RN-04 |
| Criterios de aceptación | CA-04, CA-05 |
| Escenarios BDD | BDD-011-04, BDD-011-05, BDD-011-08 |

> **Como** Supervisor,
> **quiero** ver los documentos agrupados por responsable y por cliente,
> **para** repartir la carga de trabajo del personal y atender a cada cliente.

---

<a id="hu-012"></a>

## HU-012 — Controlar Acceso por Rol

> **Actualizada 2026-12-01 (PRD v0.6):** aplica SOL-01 de `docs/agentes/04 solucion.md`.

> **Actualizada 2026-12-02 (PRD v0.7):** aplica SOL-05 de `docs/agentes/04 solucion_2.md`.

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-012 (épica; se entrega en HU-012.1 y HU-012.2) |
| Título | Controlar Acceso por Rol |
| Módulo | Seguridad y acceso |
| Actor principal | Sistema (usuarios: ADM, SEG, SUPER) |
| Prioridad (MoSCoW) | **Must** (criticidad CRÍTICA) |
| Estimación | 8 SP en total, repartidos en sus partes (5 + 3) |
| Dependencias | HU-001 |
| Estado | Pendiente |
| Requisito origen | RF-12 · RNF-02 · RNF-04 |

### Historia de usuario

> **Como** Administrador,
> **quiero** que cada usuario inicie sesión y solo pueda usar las funciones permitidas para su rol,
> **para** proteger la información de los clientes y evitar operaciones no autorizadas.

### Estimación

**8 SP** como épica — Inicio y cierre de sesión, protección de la API REST interna y de las pantallas de Quasar, y matriz de permisos que afecta a todos los módulos, incluida la restricción "solo documentos asignados" para SEG. Se dividió en autenticación (HU-012.1) y autorización (HU-012.2); ver las partes al final de esta sección.

### Dependencias

- **HU-001 Registrar Usuario:** los usuarios y roles se crean allí.
- Todas las demás HU aplican los permisos definidos aquí.

### Precondiciones

- Existen usuarios registrados con rol ADM, SEG o SUPER.

### Reglas de negocio

#### RN-01 — Solo personal autorizado
Solo los usuarios **activos** con rol ADM, SEG o SUPER pueden iniciar sesión. *(PRD RF-12, RN-11)*

#### RN-02 — Clientes sin acceso
Los clientes no tienen credenciales ni acceso. *(PRD RN-08)*

#### RN-03 — Matriz de permisos *(PRD 3.2)*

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

#### RN-04 — Control en la API
Los permisos se validan en la API REST interna, no solo ocultando opciones en la interfaz. *(PRD RNF-02)*

#### RN-05 — Contraseñas
Las contraseñas se almacenan cifradas, tienen al menos 8 caracteres e incluyen letras y números. El Administrador las restablece; cada usuario puede cambiar la suya. *(PRD RNF-04, RN-13, SOL-05)*

#### RN-06 — Bloqueo y sesión
Tras 5 intentos fallidos con un mismo correo, el acceso se bloquea 15 minutos. La sesión expira a las 8 horas. Al desactivar un usuario o restablecer su contraseña se cierran sus sesiones abiertas. *(PRD RN-13, SOL-05)*

### Descripción funcional

1. **Qué hace:** autentica a los usuarios y limita lo que pueden ver y hacer.
2. **Datos que introduce:** correo electrónico y contraseña.
3. **Validaciones:** credenciales correctas, usuario activo, permiso del rol para cada operación y, para SEG, que el documento le esté asignado.
4. **Resultado exitoso:** el usuario entra y ve un menú con solo las funciones de su rol.
5. **Resultado ante error:** acceso denegado, sin revelar qué dato es incorrecto; operaciones no permitidas rechazadas.
6. **Información que se actualiza:** sesión del usuario.

### Criterios de aceptación

#### CA-01 — Inicio de sesión correcto
**Dado que** Ana es un usuario SEG activo
**Cuando** inicia sesión con su correo y contraseña
**Entonces** accede al sistema y ve solo las funciones de SEG.

#### CA-02 — Credenciales inválidas
**Dado que** un usuario ingresa una contraseña incorrecta
**Cuando** intenta iniciar sesión
**Entonces** el sistema deniega el acceso con un mensaje genérico.

#### CA-03 — Usuario inactivo
**Dado que** un usuario fue desactivado (HU-016)
**Cuando** intenta iniciar sesión con credenciales correctas
**Entonces** el sistema deniega el acceso.

#### CA-04 — Operación no permitida en la API
**Dado que** un usuario SUPER ha iniciado sesión
**Cuando** invoca directamente la API para modificar un documento
**Entonces** la API rechaza la operación y no se modifica nada.

#### CA-05 — Documento no asignado
**Dado que** un documento está asignado a Luis
**Cuando** Ana (SEG) intenta modificarlo o renovarlo
**Entonces** el sistema rechaza la operación.

#### CA-06 — Menú según rol
**Dado que** el Supervisor ha iniciado sesión
**Cuando** visualiza el menú
**Entonces** ve consultas, alertas, historial y reportes, y no ve registro ni gestión.

#### CA-07 — Sin sesión
**Dado que** una persona no ha iniciado sesión
**Cuando** intenta acceder a una pantalla interna o a la API
**Entonces** se le redirige al inicio de sesión (o la API responde "no autenticado").

#### CA-08 — Cierre de sesión
**Dado que** un usuario ha iniciado sesión
**Cuando** cierra sesión
**Entonces** ya no puede acceder sin volver a autenticarse.

### Caso exitoso

**Entrada:** correo y contraseña del Supervisor
→ **Validación:** credenciales correctas, usuario activo
→ **Procesamiento:** se crea la sesión con los permisos de SUPER
→ **Resultado:** acceso a consultas, alertas, historial y reportes.

### Casos de error

#### Error 1 — Credenciales inválidas o usuario inactivo
- **Condición:** contraseña incorrecta, correo inexistente o usuario inactivo.
- **Acción:** iniciar sesión.
- **Resultado:** acceso denegado.
- **Datos que NO deben modificarse:** ninguno; no se crea sesión.

#### Error 2 — Operación fuera del rol
- **Condición:** el rol no tiene permiso, o el documento no está asignado al SEG.
- **Acción:** ejecutar la operación (interfaz o API).
- **Resultado:** rechazo.
- **Datos que NO deben modificarse:** ningún dato de la operación intentada.

### Integridad / no modificación

Una operación denegada no produce cambios en usuarios, clientes, documentos, alertas ni historial.

### Información pendiente

- ~~Política de contraseñas, bloqueo por intentos fallidos, expiración de sesión y recuperación de contraseña~~: **Resuelto** (SOL-05, RN-05 y RN-06). No hay recuperación por correo: el Administrador restablece la contraseña.
- ~~Consulta de documentos de otros responsables por SEG~~: **Resuelto** (SOL-01) — no se permite.

### Gherkin / BDD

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

<a id="hu-012-1"></a>

### HU-012.1 — Iniciar y cerrar sesión

| Campo | Valor |
|---|---|
| ID | HU-012.1 (parte de HU-012) |
| Prioridad (MoSCoW) | **Must** |
| Estimación | 5 SP — inicio y cierre de sesión con token Sanctum, usuario inactivo, mensaje genérico, bloqueo tras 5 intentos, expiración a las 8 horas y política de contraseñas |
| Dependencias | HU-001 |
| Reglas | RN-01, RN-02, RN-05, RN-06 |
| Criterios de aceptación | CA-01 (acceso), CA-02, CA-03, CA-07, CA-08 |
| Escenarios BDD | BDD-012-01, BDD-012-02, BDD-012-03, BDD-012-04, BDD-012-07, BDD-012-08, BDD-012-09, BDD-012-10, BDD-012-11 |

> **Como** usuario del personal (ADM, SEG o SUPER),
> **quiero** iniciar y cerrar sesión con mi correo y una contraseña segura,
> **para** que nadie más use el sistema en mi nombre.

<a id="hu-012-2"></a>

### HU-012.2 — Autorizar las operaciones según el rol

| Campo | Valor |
|---|---|
| ID | HU-012.2 (parte de HU-012) |
| Prioridad (MoSCoW) | **Must** |
| Estimación | 3 SP — middleware `rol`, `DocumentoPolicy` y menú según el rol; cada HU verifica sus propias filas de la matriz |
| Dependencias | HU-012.1 |
| Reglas | RN-03, RN-04 |
| Criterios de aceptación | CA-01 (menú del rol), CA-04, CA-05, CA-06 |
| Escenarios BDD | BDD-012-05, BDD-012-06; además los escenarios `@permisos` de cada HU (p. ej. BDD-003-12, BDD-009-07, BDD-009-09) |

> **Como** Administrador,
> **quiero** que el sistema solo permita a cada rol las funciones de la matriz RBAC, también al llamar a la API directamente,
> **para** evitar operaciones no autorizadas sobre los documentos y los datos de los clientes.

---

<a id="hu-013"></a>

## HU-013 — Reasignar Responsable de Documento

> **Actualizada 2026-12-01 (PRD v0.6):** aplica SOL-01, SOL-02 de `docs/agentes/04 solucion.md`.

> **Actualizada 2026-12-02 (PRD v0.7):** aplica SOL-12 y SOL-13 de `docs/agentes/04 solucion_2.md`.

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-013 |
| Título | Reasignar Responsable de Documento |
| Módulo | Gestión de documentos |
| Actor principal | Administrador (ADM) |
| Prioridad (MoSCoW) | **Should** (criticidad ALTA) |
| Estimación | 3 SP |
| Dependencias | HU-001, HU-003, HU-012 |
| Estado | Pendiente |
| Requisito origen | RF-13 |

### Historia de usuario

> **Como** Administrador,
> **quiero** reasignar un documento a otro miembro activo del personal de seguros,
> **para** que ningún documento quede sin seguimiento cuando un trabajador deja la empresa o cambia de funciones.

### Estimación

**3 SP** — Selección de un nuevo responsable entre los SEG activos y registro en el historial. Las alertas siguientes se dirigen automáticamente al nuevo responsable.

### Dependencias

- **HU-001 Registrar Usuario:** el nuevo responsable debe ser un usuario SEG.
- **HU-003 Registrar Documento:** el documento y su responsable actual deben existir.
- **HU-012 Controlar Acceso por Rol:** solo el ADM reasigna.

### Precondiciones

- El Administrador ha iniciado sesión.
- Existe el documento y al menos otro usuario SEG activo.

### Reglas de negocio

#### RN-01 — Solo el Administrador
Solo el ADM puede reasignar responsables. *(PRD RN-07, 3.2)*

#### RN-02 — Nuevo responsable válido
El nuevo responsable debe ser un usuario con rol SEG y estado Activo, distinto del actual. *(PRD RN-07, RN-11)*

#### RN-03 — Alertas pendientes y siguientes
Las alertas pendientes del ciclo actual pasan al nuevo responsable, y las generadas después de la reasignación se dirigen a él. Las alertas de ciclos anteriores conservan su destinatario. *(PRD 7.2 RF-13, RN-05, SOL-02)*

#### RN-04 — Historial
La reasignación se registra en el historial con el responsable anterior, el nuevo, el Administrador y la fecha. *(PRD 7.2 RF-13, 6.4.7)*

#### RN-05 — Acceso del nuevo responsable
El nuevo responsable puede consultar el historial completo del documento; el responsable anterior deja de tener acceso a él (HU-010). *(PRD 3.2, SOL-01)*

#### RN-06 — Paso previo a la desactivación
Reasignar todos los documentos de un SEG es condición para desactivarlo (HU-016). *(PRD RN-11, SOL-02)*

#### RN-07 — Reasignación masiva
El Administrador puede reasignar en una sola operación todos los documentos de un SEG a otro SEG activo. La operación se aplica completa o no se aplica; cada documento registra su evento "Reasignación" y transfiere sus alertas pendientes. *(PRD RF-13, SOL-13)*

#### RN-08 — Alertas del responsable anterior
Tras la reasignación, el responsable anterior deja de ver las alertas del documento, incluidas las de ciclos anteriores. *(PRD RN-05, SOL-12)*

### Descripción funcional

1. **Qué hace:** cambia el responsable de un documento.
2. **Datos que introduce:** nuevo responsable (lista de usuarios SEG activos) y, opcionalmente, un motivo *(inferencia razonable)*.
3. **Validaciones:** nuevo responsable SEG, activo y distinto del actual.
4. **Resultado exitoso:** el documento queda asignado al nuevo responsable; este lo ve en sus consultas y recibe sus próximas alertas.
5. **Resultado ante error:** mensaje; el responsable no cambia.
6. **Información que se actualiza:** responsable del documento e historial.

### Criterios de aceptación

#### CA-01 — Reasignación exitosa
**Dado que** DOC-0001 está asignado a Ana
**Cuando** el Administrador lo reasigna a Luis (SEG activo)
**Entonces** el responsable de DOC-0001 pasa a ser Luis.

#### CA-02 — Visibilidad tras reasignar
**Dado que** DOC-0001 fue reasignado de Ana a Luis
**Cuando** Ana y Luis consultan sus documentos
**Entonces** DOC-0001 aparece para Luis y ya no para Ana.

#### CA-03 — Alertas al nuevo responsable
**Dado que** DOC-0001 fue reasignado a Luis
**Cuando** se genera su siguiente alerta
**Entonces** la alerta se dirige a Luis.

#### CA-04 — Responsable inactivo
**Dado que** el usuario Pedro está inactivo
**Cuando** el Administrador intenta reasignarle un documento
**Entonces** Pedro no aparece en la lista de responsables disponibles.

#### CA-05 — Responsable no SEG
**Dado que** el usuario Carla tiene rol SUPER
**Cuando** el Administrador busca responsables
**Entonces** Carla no aparece en la lista.

#### CA-06 — Historial
**Dado que** se reasignó un documento
**Cuando** se consulta su historial
**Entonces** aparece el evento "Reasignación" con responsable anterior, nuevo, Administrador y fecha.

#### CA-07 — Sin permiso
**Dado que** un usuario SEG o SUPER ha iniciado sesión
**Cuando** intenta reasignar un documento
**Entonces** el sistema deniega la operación.

#### CA-08 — Alertas pendientes transferidas
**Dado que** DOC-0001 (de Ana) tiene la alerta ALERT-30 pendiente del ciclo actual
**Cuando** el Administrador lo reasigna a Luis
**Entonces** ALERT-30 pasa a Luis, Ana ya no la ve entre sus alertas y el historial conserva la asignación anterior.

### Caso exitoso

**Entrada:** DOC-0001 (responsable Ana) → nuevo responsable Luis
→ **Validación:** Luis es SEG, activo y distinto de Ana
→ **Procesamiento:** se actualiza el responsable, se transfieren las alertas pendientes y se registra el evento
→ **Resultado:** Luis gestiona DOC-0001 y recibe sus alertas.

### Casos de error

#### Error 1 — Nuevo responsable inválido
- **Condición:** usuario inactivo, sin rol SEG o igual al actual.
- **Acción:** guardar reasignación.
- **Resultado:** rechazo.
- **Datos que NO deben modificarse:** responsable actual e historial.

#### Error 2 — Usuario sin permiso
- **Condición:** quien reasigna no es ADM.
- **Acción:** reasignar.
- **Resultado:** operación denegada.
- **Datos que NO deben modificarse:** el documento.

### Integridad / no modificación

El cambio de responsable, la transferencia de las alertas pendientes y el evento de historial se guardan juntos. Las alertas de ciclos anteriores no cambian de destinatario (SOL-02).

### Información pendiente

- ~~Si las alertas ya generadas y vigentes se transfieren al nuevo responsable~~: **Resuelto** (SOL-02) — sí, las pendientes del ciclo actual.
- ~~Reasignación masiva de todos los documentos de un usuario~~: **Resuelto** (SOL-13) — ver RN-07.
- ~~Alertas antiguas del responsable anterior~~: **Resuelto** (SOL-12) — deja de verlas.

### Gherkin / BDD

```gherkin
Feature: Reasignación de responsable

  Scenario: Reasignar documento a otro usuario activo
    Given el documento "DOC-0001" está asignado a "Ana"
    And "Luis" es un usuario "SEG" activo
    When el Administrador reasigna "DOC-0001" a "Luis"
    Then el responsable de "DOC-0001" es "Luis"
    And el historial registra la reasignación

  Scenario: Usuario inactivo no disponible
    Given "Pedro" es un usuario "SEG" inactivo
    When el Administrador busca responsables para reasignar
    Then "Pedro" no aparece en la lista
```

---

<a id="hu-014"></a>

## HU-014 — Gestionar Tipos de Documento

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-014 |
| Título | Gestionar Tipos de Documento |
| Módulo | Configuración |
| Actor principal | Administrador (ADM) |
| Prioridad (MoSCoW) | **Should** (criticidad ALTA) |
| Estimación | 3 SP |
| Dependencias | HU-012 |
| Estado | Pendiente |
| Requisito origen | RF-14 · RF-03 |

### Historia de usuario

> **Como** Administrador,
> **quiero** crear, editar y desactivar tipos de documento,
> **para** adaptar el sistema a los documentos relacionados con la póliza que maneja la aseguradora sin cambiar el software.

### Estimación

**3 SP** — Mantenimiento simple de un catálogo con tres campos y regla de unicidad.

### Dependencias

- **HU-012 Controlar Acceso por Rol:** solo el ADM gestiona tipos.
- Es requisito de **HU-003 Registrar Documento**.

### Precondiciones

- El Administrador ha iniciado sesión.

### Reglas de negocio

#### RN-01 — Tipos iniciales
El sistema incluye los tipos Póliza, Certificado de seguro, Documento del cliente y Documento para renovación. *(PRD 6.4.3)*

#### RN-02 — Nombre único
No puede haber dos tipos con el mismo nombre. *(PRD 6.4.3)*

#### RN-03 — Número de póliza
Cada tipo indica si sus documentos requieren número de póliza. *(PRD 6.4.3)*

#### RN-04 — Desactivar en lugar de eliminar
Un tipo inactivo no aparece para nuevos registros, pero los documentos existentes lo conservan. *(PRD 7.2 RF-14, 6.4.8)*

### Descripción funcional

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

### Criterios de aceptación

#### CA-01 — Crear tipo
**Dado que** el Administrador ha iniciado sesión
**Cuando** crea el tipo "Endoso" que requiere número de póliza
**Entonces** el tipo queda activo y disponible al registrar documentos.

#### CA-02 — Nombre duplicado
**Dado que** existe el tipo "Póliza"
**Cuando** el Administrador crea otro tipo llamado "Póliza"
**Entonces** el sistema rechaza el registro.

#### CA-03 — Editar tipo
**Dado que** existe el tipo "Endoso"
**Cuando** el Administrador cambia "requiere número de póliza" a No
**Entonces** los nuevos documentos de ese tipo no exigen número de póliza.

#### CA-04 — Desactivar tipo
**Dado que** el tipo "Endoso" tiene documentos registrados
**Cuando** el Administrador lo desactiva
**Entonces** el tipo no aparece para nuevos registros y los documentos existentes conservan el tipo "Endoso".

#### CA-05 — Reactivar tipo
**Dado que** el tipo "Endoso" está inactivo
**Cuando** el Administrador lo activa
**Entonces** vuelve a estar disponible para nuevos registros.

#### CA-06 — Sin permiso
**Dado que** un usuario SEG ha iniciado sesión
**Cuando** intenta crear un tipo de documento
**Entonces** el sistema deniega la operación.

### Caso exitoso

**Entrada:** nombre "Endoso", requiere número de póliza = Sí
→ **Validación:** nombre no repetido
→ **Procesamiento:** se guarda el tipo como Activo
→ **Resultado:** "Endoso" aparece al registrar documentos.

### Casos de error

#### Error 1 — Nombre vacío o duplicado
- **Condición:** nombre vacío o ya existente.
- **Acción:** guardar.
- **Resultado:** rechazo con mensaje.
- **Datos que NO deben modificarse:** catálogo de tipos.

#### Error 2 — Usuario sin permiso
- **Condición:** rol distinto de ADM.
- **Acción:** gestionar tipos.
- **Resultado:** operación denegada.
- **Datos que NO deben modificarse:** catálogo de tipos.

### Integridad / no modificación

Editar o desactivar un tipo no modifica los documentos ya registrados.

### Información pendiente

- ~~Si un cambio en "requiere número de póliza" afecta a documentos existentes~~: **Aplicada la inferencia** — los documentos guardados no cambian; la regla se exige al registrar y en cada modificación posterior.

### Gherkin / BDD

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

---

<a id="hu-015"></a>

## HU-015 — Modificar Documento

> **Actualizada 2026-12-01 (PRD v0.6):** aplica SOL-03 de `docs/agentes/04 solucion.md`.

> **Actualizada 2026-12-02 (PRD v0.7):** aplica SOL-14 de `docs/agentes/04 solucion_2.md`.

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-015 |
| Título | Modificar Documento |
| Módulo | Gestión de documentos |
| Actor principal | Personal de seguros (SEG, documentos asignados); también Administrador (ADM) |
| Prioridad (MoSCoW) | **Should** (criticidad ALTA) |
| Estimación | 5 SP |
| Dependencias | HU-003, HU-004, HU-006, HU-012 |
| Estado | Pendiente |
| Requisito origen | RF-15 · RNF-06 |

### Historia de usuario

> **Como** Personal de seguros responsable de un documento,
> **quiero** corregir los datos de un documento registrado,
> **para** mantener la información correcta sin tener que registrarlo de nuevo.

### Estimación

**5 SP** — Edición con las mismas validaciones del registro, control de permisos por documento asignado, recálculo del estado y registro de los campos modificados en el historial.

### Dependencias

- **HU-003 Registrar Documento:** el documento debe existir; se reutilizan sus validaciones.
- **HU-004 Registrar Fechas:** validaciones de fechas.
- **HU-006 Calcular Estado:** recálculo si cambian las fechas.
- **HU-012 Controlar Acceso por Rol:** SEG solo modifica sus documentos.

### Precondiciones

- El usuario ha iniciado sesión como SEG responsable del documento, o como ADM.

### Reglas de negocio

#### RN-01 — Quién modifica
El SEG modifica solo sus documentos asignados; el ADM, cualquiera. El SUPER no modifica. *(PRD 3.2)*

#### RN-02 — Campos no editables
No se modifican desde aquí: el estado (calculado), el responsable (HU-013), el historial, el usuario y la fecha de registro. *(PRD RN-02, RN-07, RN-10)*

#### RN-03 — Mismas validaciones
Se aplican las validaciones del registro: obligatorios, código único, no duplicidad, número de póliza según tipo y fechas coherentes. *(PRD RN-09)*

#### RN-04 — Recálculo y historial
Si cambian las fechas, el estado se recalcula. Toda modificación se registra en el historial con los campos modificados. *(PRD 7.2 RF-15)*

#### RN-05 — Corrección vs. renovación
Corregir fechas por error de registro se hace aquí; extender la vigencia de un documento se hace con una renovación (HU-009). Una corrección no crea registro de renovación. *(PRD RN-12, SOL-03)*

#### RN-06 — Alertas al corregir el vencimiento
Una corrección efectiva de la fecha de vencimiento invalida las alertas pendientes que ya no corresponden (se conservan como histórico), recalcula el estado y reinicia la programación de alertas para la nueva fecha. Guardar la misma fecha de vencimiento no reinicia las alertas. *(PRD RN-04, SOL-03)*

### Descripción funcional

1. **Qué hace:** permite editar los datos de un documento.
2. **Datos editables:** código, nombre, tipo, cliente, número de póliza, fechas de vigencia y vencimiento, observaciones. Las copias digitales se gestionan en HU-017 (SOL-16).
3. **Validaciones:** las de HU-003 y HU-004, excluyendo el propio documento en la comprobación de duplicados.
4. **Resultado exitoso:** cambios guardados, estado recalculado si corresponde y evento "Modificación" en el historial.
5. **Resultado ante error:** mensaje; el documento queda como estaba.
6. **Información que se actualiza:** datos del documento, estado, historial y, si cambia el vencimiento, alertas.

### Criterios de aceptación

#### CA-01 — Modificación exitosa
**Dado que** Ana es responsable de DOC-0001
**Cuando** corrige el número de póliza
**Entonces** el cambio se guarda y el historial registra el campo modificado, el valor anterior y el nuevo.

#### CA-02 — Corrección de fecha con recálculo
**Dado que** DOC-0001 está "Vigente"
**Cuando** Ana corrige la fecha de vencimiento a una fecha dentro de 10 días
**Entonces** el estado pasa a "Próximo a vencer".

#### CA-03 — Código duplicado
**Dado que** existe DOC-0002
**Cuando** Ana cambia el código de DOC-0001 a DOC-0002
**Entonces** el sistema rechaza la modificación.

#### CA-04 — Fechas incoherentes
**Dado que** Ana edita DOC-0001
**Cuando** pone una fecha de vencimiento anterior a la vigencia
**Entonces** el sistema rechaza la modificación.

#### CA-05 — Estado y responsable no editables
**Dado que** Ana edita DOC-0001
**Cuando** revisa el formulario
**Entonces** el estado y el responsable no se pueden modificar.

#### CA-06 — Documento ajeno
**Dado que** DOC-0002 está asignado a Luis
**Cuando** Ana intenta modificarlo
**Entonces** el sistema deniega la operación.

#### CA-07 — Supervisor sin permiso
**Dado que** un usuario SUPER ha iniciado sesión
**Cuando** intenta modificar un documento
**Entonces** el sistema deniega la operación.

#### CA-08 — La corrección del vencimiento reinicia las alertas
**Dado que** DOC-0002 tiene la alerta ALERT-30 pendiente del ciclo con vencimiento 01/06/2027
**Cuando** Luis corrige la fecha de vencimiento a 05/06/2027
**Entonces** ALERT-30 del ciclo anterior queda invalidada y se conserva, y las alertas se generan de nuevo para el 05/06/2027.

#### CA-09 — Guardar la misma fecha no reinicia las alertas
**Dado que** DOC-0002 tiene la alerta ALERT-30 pendiente
**Cuando** Luis guarda el documento sin cambiar la fecha de vencimiento
**Entonces** la alerta sigue pendiente y no se genera otra.

### Caso exitoso

**Entrada:** Ana corrige el nombre de DOC-0001 a "Póliza automotor flota"
→ **Validación:** Ana es la responsable; datos válidos
→ **Procesamiento:** se guarda el cambio y el evento "Modificación"
→ **Resultado:** documento actualizado con trazabilidad del cambio.

### Casos de error

#### Error 1 — Datos inválidos
- **Condición:** obligatorio vacío, duplicado o fechas incoherentes.
- **Acción:** guardar.
- **Resultado:** rechazo con mensaje.
- **Datos que NO deben modificarse:** todos los datos del documento, su estado e historial.

#### Error 2 — Sin permiso
- **Condición:** SEG no responsable, o SUPER.
- **Acción:** modificar.
- **Resultado:** operación denegada.
- **Datos que NO deben modificarse:** el documento.

### Integridad / no modificación

Los cambios, el recálculo de estado, la invalidación de alertas (si corresponde) y el evento de historial se guardan juntos; si algo falla, el documento queda exactamente como estaba.

### Información pendiente

- ~~Archivo adjunto PDF~~: fuera de la v1 en SOL-14; **incorporado como HU-017** (digitalización, SOL-16).
- ~~Si una corrección de fechas reinicia las alertas del ciclo~~: **Resuelto** (SOL-03) — sí, solo si cambia la fecha de vencimiento.

### Gherkin / BDD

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

---

<a id="hu-016"></a>

## HU-016 — Editar y Desactivar Usuarios y Clientes

> **Actualizada 2026-12-01 (PRD v0.6):** aplica SOL-02 de `docs/agentes/04 solucion.md`.

> **Actualizada 2026-12-02 (PRD v0.7):** aplica SOL-05, SOL-06 y SOL-09 de `docs/agentes/04 solucion_2.md`.

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-016 |
| Título | Editar y Desactivar Usuarios y Clientes |
| Módulo | Gestión de usuarios y clientes |
| Actor principal | Administrador (ADM) |
| Prioridad (MoSCoW) | **Should** (criticidad ALTA) |
| Estimación | 5 SP |
| Dependencias | HU-001, HU-002, HU-013 |
| Estado | Pendiente |
| Requisito origen | RF-16 · RNF-04 |

### Historia de usuario

> **Como** Administrador,
> **quiero** editar los datos de usuarios y clientes y activarlos o desactivarlos,
> **para** mantener la información actualizada e impedir el acceso de personal que ya no trabaja en la empresa sin perder su historial.

### Estimación

**5 SP** — Edición y cambio de estado sobre dos entidades, con validaciones de unicidad y efectos sobre el inicio de sesión, la asignación de responsables y el registro de documentos.

### Dependencias

- **HU-001 Registrar Usuario** y **HU-002 Registrar Cliente:** los registros deben existir.
- **HU-013 Reasignar Responsable:** necesaria para reasignar los documentos de un usuario desactivado.

### Precondiciones

- El Administrador ha iniciado sesión.

### Reglas de negocio

#### RN-01 — Solo el Administrador
Solo el ADM edita y activa/desactiva usuarios y clientes. *(PRD 3.2)*

#### RN-02 — Desactivar en lugar de eliminar
Los usuarios y clientes no se eliminan; se desactivan para conservar el historial. *(PRD 6.4.8)*

#### RN-03 — Usuario inactivo
Un usuario inactivo no puede iniciar sesión ni ser asignado como responsable. **No se completa la desactivación ordinaria de un SEG mientras tenga documentos asignados**: el Administrador debe reasignarlos antes a otro SEG activo (HU-013). Se conserva el historial de las asignaciones anteriores. *(PRD RN-11, SOL-02)*

#### RN-04 — Cliente inactivo
Un cliente inactivo no aparece para registrar nuevos documentos; sus documentos existentes se conservan. *(Inferencia razonable, coherente con RN-11 y 6.4.8)*

#### RN-05 — Unicidad al editar
Al editar se mantienen únicos la cédula y el correo de los usuarios y el CI/NIT de los clientes. *(PRD RN-09)*

#### RN-06 — Contraseña
Al editar un usuario, la contraseña no se muestra; solo puede asignarse una nueva, que cumple la política de RN-13 y cierra las sesiones abiertas del usuario. *(PRD RNF-04, SOL-05)*

#### RN-07 — Siempre hay un Administrador
El Administrador no puede desactivarse a sí mismo, y no se puede desactivar ni quitar el rol ADM al último Administrador activo. Tampoco se cambia el rol de un SEG con documentos asignados sin reasignarlos antes (HU-013). *(PRD RN-11, SOL-06)*

### Descripción funcional

1. **Qué hace:** permite editar los datos y cambiar el estado (Activo/Inactivo) de usuarios y clientes.
2. **Datos editables:** los campos definidos en HU-001 y HU-002 (incluido el rol del usuario), y el estado.
3. **Validaciones:** obligatorios completos y unicidad. Al intentar desactivar un usuario SEG con documentos asignados, el sistema rechaza la desactivación e indica cuántos documentos debe reasignar antes (HU-013).
4. **Resultado exitoso:** datos actualizados; si se desactiva, se aplican las restricciones de RN-03 o RN-04.
5. **Resultado ante error:** mensaje; no se guardan cambios.
6. **Información que se actualiza:** datos y estado del usuario o cliente.

### Criterios de aceptación

#### CA-01 — Editar usuario
**Dado que** existe la usuaria Ana
**Cuando** el Administrador corrige su teléfono
**Entonces** el cambio se guarda.

#### CA-02 — Desactivar usuario
**Dado que** Pedro es un usuario activo
**Cuando** el Administrador lo desactiva
**Entonces** Pedro no puede iniciar sesión y no aparece como responsable disponible.

#### CA-03 — Desactivación bloqueada por documentos asignados
**Dado que** Pedro (SEG) tiene 4 documentos asignados
**Cuando** el Administrador intenta desactivarlo
**Entonces** el sistema no completa la desactivación, Pedro sigue Activo y se indica que tiene 4 documentos que deben reasignarse.

#### CA-04 — Reactivar usuario
**Dado que** Pedro está inactivo
**Cuando** el Administrador lo activa
**Entonces** Pedro puede volver a iniciar sesión.

#### CA-05 — Correo duplicado al editar
**Dado que** existe un usuario con el correo luis@aseguradora.com
**Cuando** el Administrador cambia el correo de Ana a luis@aseguradora.com
**Entonces** el sistema rechaza el cambio.

#### CA-06 — Editar cliente
**Dado que** existe el cliente "Transportes Andes"
**Cuando** el Administrador actualiza su dirección
**Entonces** el cambio se guarda.

#### CA-07 — Desactivar cliente
**Dado que** el cliente "Transportes Andes" tiene documentos
**Cuando** el Administrador lo desactiva
**Entonces** el cliente no aparece para registrar nuevos documentos y sus documentos existentes se conservan.

#### CA-08 — Sin permiso
**Dado que** un usuario SEG o SUPER ha iniciado sesión
**Cuando** intenta editar o desactivar un usuario o cliente
**Entonces** el sistema deniega la operación.

#### CA-09 — Desactivación después de reasignar
**Dado que** el Administrador reasignó los 4 documentos de Pedro a otro SEG activo
**Cuando** desactiva a Pedro
**Entonces** Pedro queda Inactivo y el historial de los documentos conserva su asignación anterior.

### Caso exitoso

**Entrada:** el Administrador reasigna los 4 documentos de Pedro (HU-013) y luego lo desactiva
→ **Validación:** rol ADM; Pedro sin documentos asignados
→ **Procesamiento:** Pedro pasa a Inactivo
→ **Resultado:** Pedro no puede iniciar sesión; sus documentos y alertas pendientes quedan con el nuevo responsable.

### Casos de error

#### Error 1 — Dato duplicado o vacío
- **Condición:** cédula/correo/CI/NIT repetido u obligatorio vacío.
- **Acción:** guardar.
- **Resultado:** rechazo con mensaje.
- **Datos que NO deben modificarse:** el registro editado y los demás registros.

#### Error 2 — Sin permiso
- **Condición:** rol distinto de ADM.
- **Acción:** editar o desactivar.
- **Resultado:** operación denegada.
- **Datos que NO deben modificarse:** usuarios y clientes.

### Integridad / no modificación

Desactivar un usuario o cliente no elimina ni modifica sus documentos, alertas ni historial.

### Información pendiente

- ~~Si el Administrador puede desactivarse a sí mismo o al último ADM activo~~: **Resuelto** (SOL-06) — no. Ver RN-07.
- ~~Si se impide desactivar a un SEG mientras tenga documentos asignados~~: **Resuelto** (SOL-02) — se impide.
- ~~Bloqueo inmediato de acceso como operación excepcional~~: **Fuera de la v1** (SOL-09).

### Gherkin / BDD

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

---

<a id="hu-017"></a>

## HU-017 — Digitalizar Documentos

> **Agregada 2026-12-02 (PRD v0.9):** pedido del docente; aplica SOL-16 de `docs/agentes/04 solucion_2.md`.

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-017 |
| Título | Digitalizar Documentos |
| Módulo | Gestión de documentos |
| Actor principal | Personal de seguros (SEG, documentos asignados); también Administrador (ADM). Consulta: Supervisor (SUPER) |
| Prioridad (MoSCoW) | **Must** (requisito pedido por el docente) |
| Estimación | 5 SP |
| Dependencias | HU-003, HU-010 |
| Estado | Implementada |
| Requisito origen | RF-17 · RNF-04 · RNF-08 |

### Historia de usuario

> **Como** Personal de seguros responsable de un documento,
> **quiero** subir la copia digital (PDF o imagen escaneada) del documento,
> **para** tenerlo como respaldo y poder consultarlo o descargarlo sin buscar el original en papel.

### Estimación

**5 SP** — Subida con validación de formato y tamaño, almacenamiento privado, huella SHA-256, control de duplicados, descarga autenticada y evento en el historial.

### Dependencias

- **HU-003 Registrar Documento:** el documento debe existir.
- **HU-010 Consultar Historial:** cada subida se registra como evento "Digitalización".

### Precondiciones

- El usuario ha iniciado sesión.
- Para subir: es el Administrador o el SEG responsable del documento.

### Reglas de negocio

#### RN-01 — Formatos y tamaño
Se aceptan archivos PDF, JPG o PNG de hasta 10 MB. Un documento puede tener varias copias. *(PRD RN-14)*

#### RN-02 — Quién sube y quién consulta
Suben copias el ADM y el SEG responsable. Las consultan y descargan quienes pueden ver el documento: ADM, SUPER y el SEG responsable. *(PRD 3.2, RN-14)*

#### RN-03 — Conservación
Las copias no se eliminan ni se reemplazan; si hace falta una versión nueva, se sube otra copia. *(PRD RN-14, 6.4.8)*

#### RN-04 — Integridad y duplicados
Se guarda la huella SHA-256 de cada archivo. El mismo archivo no se sube dos veces al mismo documento. *(PRD RN-14)*

#### RN-05 — Acceso protegido
Los archivos no tienen una dirección pública: solo se descargan con sesión iniciada y permiso sobre el documento. *(PRD RNF-04)*

### Descripción funcional

1. **Qué hace:** en el detalle del documento, permite elegir un archivo, agregar una descripción opcional y digitalizarlo; lista las copias con su nombre, tamaño, fecha y usuario, y permite verlas o descargarlas.
2. **Datos que ingresa el usuario:** archivo (obligatorio) y descripción (opcional).
3. **Validaciones:** formato PDF/JPG/PNG, tamaño ≤ 10 MB, permiso sobre el documento, archivo no repetido en el documento.
4. **Resultado exitoso:** la copia queda guardada y asociada al documento, y el historial registra "Digitalización".
5. **Resultado ante error:** mensaje; no se guarda ningún archivo.
6. **Información que se actualiza:** `archivos_documento` y `historial_documentos`.

### Criterios de aceptación

#### CA-01 — Subir una copia en PDF
**Dado que** Ana es responsable del documento DOC-0001
**Cuando** sube el archivo "poliza-firmada.pdf" de 2 MB con la descripción "Póliza firmada"
**Entonces** la copia queda asociada a DOC-0001 con su tamaño, fecha, usuario y huella SHA-256.

#### CA-02 — Evento en el historial
**Dado que** Ana subió una copia de DOC-0001
**Cuando** se consulta el historial del documento
**Entonces** aparece el evento "Digitalización" con el nombre del archivo y el usuario Ana.

#### CA-03 — Imágenes escaneadas
**Dado que** Ana tiene un escaneo en JPG y una foto en PNG
**Cuando** los sube a DOC-0001
**Entonces** ambas copias se guardan.

#### CA-04 — Formato o tamaño no permitido
**Dado que** Ana intenta subir un archivo .docx o un PDF de 12 MB
**Cuando** confirma la subida
**Entonces** el sistema lo rechaza con un mensaje y no guarda nada.

#### CA-05 — Archivo repetido
**Dado que** "poliza-firmada.pdf" ya está digitalizado en DOC-0001
**Cuando** Ana vuelve a subir el mismo archivo, aunque tenga otro nombre
**Entonces** el sistema lo rechaza por duplicado.

#### CA-06 — Sin permiso para subir
**Dado que** Luis (SEG) no es responsable de DOC-0001 y Carla es Supervisora
**Cuando** intentan subir una copia
**Entonces** el sistema deniega la operación.

#### CA-07 — Consultar y descargar
**Dado que** DOC-0001 tiene una copia digital
**Cuando** Carla (SUPER) consulta el documento
**Entonces** ve la lista de copias y puede descargarlas; Luis, que no es responsable, no puede.

#### CA-08 — Las copias no se eliminan
**Dado que** DOC-0001 tiene una copia digital
**Cuando** cualquier usuario intenta eliminarla
**Entonces** el sistema no ofrece la operación y la copia se conserva.

#### CA-09 — Vista previa *(v1.1, sugerencia de la revisión del docente)*
**Dado que** DOC-0001 tiene la copia "poliza-firmada.pdf"
**Cuando** el Supervisor pulsa "Vista previa"
**Entonces** ve el PDF o la imagen dentro de la pantalla del documento, sin descargarlo; quien no puede ver el documento tampoco puede abrir la vista previa (BDD-017-09).

### Caso exitoso

**Entrada:** Ana sube "poliza-firmada.pdf" (2 MB) a DOC-0001
→ **Validación:** Ana es la responsable; PDF ≤ 10 MB; archivo no repetido
→ **Procesamiento:** se guarda en el disco privado, se calcula la huella SHA-256, se registra la copia y el evento "Digitalización"
→ **Resultado:** la copia aparece en el detalle del documento y se puede ver o descargar.

### Casos de error

#### Error 1 — Archivo inválido
- **Condición:** formato distinto de PDF/JPG/PNG, más de 10 MB o sin archivo.
- **Acción:** digitalizar.
- **Resultado:** rechazo con mensaje.
- **Datos que NO deben modificarse:** copias existentes e historial.

#### Error 2 — Duplicado
- **Condición:** la misma huella SHA-256 ya existe en el documento.
- **Acción:** digitalizar.
- **Resultado:** rechazo (`ARCHIVO_DUPLICADO`).
- **Datos que NO deben modificarse:** copias existentes; no queda ningún archivo nuevo en el disco.

#### Error 3 — Sin permiso
- **Condición:** SUPER, o SEG que no es responsable.
- **Acción:** digitalizar (o descargar, en el caso del SEG no responsable).
- **Resultado:** operación denegada.
- **Datos que NO deben modificarse:** copias e historial.

### Integridad / no modificación

Las copias digitales y su huella no se modifican ni se eliminan. Digitalizar no cambia los datos, fechas, estado, responsable ni alertas del documento.

### Información pendiente

- Ninguna. Fuera de la v1: reconocimiento de texto (OCR) y firma digital (PRD 1.2).

### Gherkin / BDD

Escenarios completos en `features/documentos/HU-017-digitalizar-documentos.feature` (BDD-017-01 a BDD-017-09).

---

<a id="hu-018"></a>

## HU-018 — Avisar las alertas por correo

> **Agregada 2026-12-09 (PRD v1.1):** idea de mejora de la revisión del Segundo Parcial; decisión SOL-17.

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-018 |
| Título | Avisar las alertas por correo |
| Módulo | Alertas |
| Actor principal | Sistema (destinatario: Personal de seguros responsable) |
| Prioridad (MoSCoW) | **Could** (el sistema ya alerta en pantalla; el correo es un canal adicional) |
| Estimación | 3 SP |
| Dependencias | HU-008 |
| Estado | Implementada |
| Requisito origen | RF-18 · RNF-04 |

### Historia de usuario

> **Como** Personal de seguros responsable de un documento,
> **quiero** recibir por correo las alertas de 30, 15 y 7 días,
> **para** enterarme del vencimiento aunque no entre al sistema.

### Estimación

**3 SP** — Un correo (plantilla), una columna nueva (`alertas.correo_enviado_at`) y el envío al final de la revisión diaria, con reintento.

### Reglas de negocio

#### RN-01 — Un correo por alerta
Se avisa cada alerta pendiente una sola vez; la fecha del envío queda en `correo_enviado_at`. *(PRD RN-15)*

#### RN-02 — El correo no detiene la revisión
Si el servidor de correo falla, la alerta se genera igual y el aviso se reintenta en la siguiente revisión. *(PRD RN-15)*

#### RN-03 — Destinatarios
Solo el destinatario de la alerta, si está activo; nunca por alertas invalidadas. *(PRD RN-15, RN-05)*

#### RN-04 — Contenido mínimo
Documento, cliente, umbral, fecha de vencimiento, días restantes y enlace al documento; sin adjuntos. *(RNF-04)*

### Criterios de aceptación

#### CA-01 — Aviso de una alerta nueva
**Dado que** DOC-0600 de Ana vence el 16/12/2026 y hoy es 01/12/2026
**Cuando** se ejecuta la revisión diaria
**Entonces** se genera la alerta de 15 días y Ana recibe un correo con el documento, el cliente, la fecha y "15 días restantes".

#### CA-02 — Sin reenvíos
**Dado que** la alerta de DOC-0600 ya se avisó
**Cuando** la revisión se repite el mismo día
**Entonces** no se envía otro correo.

#### CA-03 — Falla del correo
**Dado que** el servidor de correo no responde
**Cuando** se ejecuta la revisión diaria
**Entonces** la alerta se genera, el aviso queda pendiente y se envía en la siguiente revisión.

#### CA-04 — Destinatario inactivo
**Dado que** el responsable de un documento está inactivo
**Cuando** se genera su alerta
**Entonces** no se envía correo.

### Gherkin / BDD

Escenarios en `features/alertas/HU-018-avisar-por-correo.feature` (BDD-018-01 a BDD-018-04). El contenido del correo lo verifica `tests/integration/Api/MejorasRevisionApiTest.php`.

---

<a id="hu-019"></a>

## HU-019 — Panel de inicio

> **Agregada 2026-12-09 (PRD v1.1, RF-05):** idea de mejora de la revisión del Segundo Parcial. Los contadores ya existían; se agrega la lista de la semana.

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-019 |
| Título | Panel de inicio |
| Módulo | Consultas |
| Actor principal | Personal de seguros, Supervisor, Administrador |
| Prioridad (MoSCoW) | **Should** |
| Estimación | 2 SP |
| Dependencias | HU-003, HU-006 |
| Estado | Implementada |
| Requisito origen | RF-05 |

### Historia de usuario

> **Como** Personal de seguros,
> **quiero** ver al entrar cuántos documentos tengo en cada estado y cuáles vencen esta semana,
> **para** saber qué atender primero sin buscarlo.

### Reglas de negocio

#### RN-01 — Mismo alcance que la consulta
El SEG ve sus documentos asignados; el ADM y el SUPER, todos. *(SOL-01)*

#### RN-02 — "Esta semana"
Documentos con 0 a 7 días restantes (hoy incluido), ordenados por fecha de vencimiento; los vencidos no entran en la lista (ya figuran en el contador de vencidos).

### Criterios de aceptación

#### CA-01 — Contadores
**Dado que** Ana tiene 1 documento vigente, 3 próximos a vencer y 1 vencido
**Cuando** abre el panel de inicio
**Entonces** ve los tres contadores con esos valores.

#### CA-02 — Mis documentos de la semana
**Dado que** hoy es 01/12/2026 y Ana tiene documentos que vencen el 01/12, el 08/12 y el 09/12
**Cuando** abre el panel
**Entonces** ve DOC-0700 (01/12) y DOC-0701 (08/12), en ese orden; el del 09/12 (8 días) no aparece.

#### CA-03 — Vista del Supervisor
**Dado que** Luis también tiene un documento que vence el 05/12
**Cuando** el Supervisor abre el panel
**Entonces** ve los documentos de todos, con su responsable.

### Gherkin / BDD

Escenarios en `features/consultas/HU-019-panel-de-inicio.feature` (BDD-019-01 a BDD-019-03).


---

<a id="hu-020"></a>

## HU-020 — Registrar eventos de seguridad

> **Agregada 2026-12-15 (PRD v1.2, Proyecto Final):** sale del modelo de amenazas (STRIDE, repudio) y de OWASP A09. Implementada por el sistema de agentes (`evidencia/HU-020/`).

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-020 |
| Título | Registrar eventos de seguridad |
| Módulo | Seguridad |
| Actor principal | Sistema (consulta: Administrador) |
| Prioridad (MoSCoW) | **Should** |
| Estimación | 3 SP |
| Dependencias | HU-012 |
| Requisito origen | RNF-09 |

### Historia de usuario

> **Como** Administrador,
> **quiero** que el sistema registre los inicios de sesión, los bloqueos y los accesos denegados,
> **para** detectar intentos de acceso indebido y saber quién hizo qué.

### Reglas de negocio

#### RN-01 — Eventos registrados
`LOGIN_EXITOSO`, `LOGIN_FALLIDO`, `LOGIN_BLOQUEADO` y `ACCESO_DENEGADO` (respuesta 403 de la API).

#### RN-02 — Datos de cada evento
Tipo, fecha y hora, usuario (si se conoce), correo intentado (normalizado en minúsculas), IP, método y ruta. **Nunca** la contraseña, el token ni el cuerpo de la petición. *(RNF-04, ASVS 7.1.1)*

#### RN-03 — Solo lectura para el Administrador
Solo el ADM consulta los eventos (más recientes primero, con filtro por tipo). Nadie los modifica ni borra desde la API. *(ASVS 7.3.x)*

### Criterios de aceptación

#### CA-01 — Inicio de sesión exitoso
**Cuando** Ana inicia sesión correctamente **Entonces** se registra `LOGIN_EXITOSO` con su usuario y la IP.

#### CA-02 — Inicio de sesión fallido sin la contraseña
**Cuando** alguien intenta entrar como ana@aseguradora.com con una contraseña incorrecta **Entonces** se registra `LOGIN_FALLIDO` con el correo intentado y el evento no contiene la contraseña.

#### CA-03 — Bloqueo
**Dado que** se fallaron 5 intentos **Cuando** se intenta otra vez **Entonces** se registra `LOGIN_BLOQUEADO`.

#### CA-04 — Acceso denegado
**Cuando** el Personal de seguros llama a una operación solo del ADM **Entonces** se registra `ACCESO_DENEGADO` con su usuario, el método y la ruta.

#### CA-05 — Consulta solo del Administrador
**Cuando** el Supervisor pide los eventos de seguridad **Entonces** la API lo rechaza; el Administrador sí los ve.

### Gherkin / BDD

Escenarios en `features/seguridad/HU-020-registrar-eventos-seguridad.feature` (BDD-020-01 a BDD-020-05).

---

<a id="hu-021"></a>

## HU-021 — Cabeceras de seguridad en la API

> **Agregada 2026-12-15 (PRD v1.2, Proyecto Final):** OWASP A02 (configuración insegura) y análisis dinámico con ZAP. Implementada por el sistema de agentes (`evidencia/HU-021/`).

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-021 |
| Título | Cabeceras de seguridad en la API |
| Módulo | Seguridad |
| Actor principal | Sistema |
| Prioridad (MoSCoW) | **Must** |
| Estimación | 2 SP |
| Dependencias | HU-012, HU-017 |
| Requisito origen | RNF-10 |

### Historia de usuario

> **Como** responsable de seguridad,
> **quiero** que cada respuesta de la API lleve cabeceras de seguridad,
> **para** reducir el riesgo de XSS, clickjacking y filtración de información.

### Reglas de negocio

#### RN-01 — Cabeceras en todas las respuestas de /api
`X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: no-referrer`, `Content-Security-Policy: default-src 'none'; frame-ancestors 'none'` y sin `X-Powered-By`.

#### RN-02 — Datos autenticados no se guardan en caché
Las respuestas autenticadas llevan `Cache-Control: no-store`. *(ASVS 8.2.1)*

#### RN-03 — Excepción de la vista previa
La vista previa de la copia digital (`GET /api/archivos/{id}/vista`, HU-017 BDD-017-09) se muestra dentro de la SPA: permite marcos solo desde el propio sitio y desde la SPA (`frame-ancestors 'self'` y `FRONTEND_URL`), nunca desde otros sitios.

### Criterios de aceptación

#### CA-01 — Cabeceras básicas
**Cuando** se consulta cualquier operación de la API **Entonces** la respuesta trae nosniff, X-Frame-Options DENY, Referrer-Policy y la CSP restrictiva.

#### CA-02 — Sin pistas del servidor
**Entonces** la respuesta no trae `X-Powered-By`.

#### CA-03 — Sin caché de datos autenticados
**Cuando** Ana consulta sus documentos **Entonces** la respuesta trae `Cache-Control: no-store`.

#### CA-04 — La vista previa sigue funcionando
**Cuando** Ana abre la vista previa de una copia digital **Entonces** la respuesta permite mostrarla en la SPA y no en otros sitios.

### Gherkin / BDD

Escenarios en `features/seguridad/HU-021-cabeceras-seguridad.feature` (BDD-021-01 a BDD-021-04).

---

<a id="hu-022"></a>

## HU-022 — Cerrar las demás sesiones

> **Agregada 2026-12-15 (PRD v1.2, Proyecto Final):** ASVS 3.3.3. Implementada por el sistema de agentes (`evidencia/HU-022/`).

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-022 |
| Título | Cerrar las demás sesiones |
| Módulo | Seguridad |
| Actor principal | Personal de seguros, Supervisor, Administrador |
| Prioridad (MoSCoW) | **Should** |
| Estimación | 2 SP |
| Dependencias | HU-012.1 |
| Requisito origen | RNF-11 |

### Historia de usuario

> **Como** usuario del personal,
> **quiero** que al cambiar mi contraseña se cierren mis otras sesiones y poder cerrarlas todas a la vez,
> **para** que nadie siga usando una sesión robada.

### Reglas de negocio

#### RN-01 — Cambio de contraseña
Al cambiar la propia contraseña se revocan todos los demás tokens del usuario; la sesión desde la que se hizo el cambio sigue abierta.

#### RN-02 — Cerrar todas las sesiones
El usuario puede cerrar todas sus sesiones (incluida la actual) con una sola operación.

### Criterios de aceptación

#### CA-01 — Las otras sesiones se cierran
**Dado que** Ana tiene una sesión en la oficina y otra en su casa **Cuando** cambia su contraseña desde la oficina **Entonces** la sesión de su casa ya no sirve y la de la oficina sí.

#### CA-02 — Cerrar todas
**Dado que** Ana tiene dos sesiones **Cuando** cierra todas sus sesiones **Entonces** ninguna de las dos sirve.

#### CA-03 — Solo las propias
**Cuando** Ana cierra todas sus sesiones **Entonces** la sesión de Luis sigue funcionando.

### Gherkin / BDD

Escenarios en `features/seguridad/HU-022-cerrar-otras-sesiones.feature` (BDD-022-01 a BDD-022-03).
