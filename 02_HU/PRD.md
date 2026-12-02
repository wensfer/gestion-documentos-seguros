# PRD - Gestión y seguimiento de documentos en empresas aseguradoras

**Versión:** v0.7 - Cierre de hallazgos BDD (aplicación de `04_BDD/solucion_2.md`)
**Estado:** APROBADO (2026-12-02) — definiciones SOL-05 a SOL-15 aprobadas por el estudiante
**Fecha:** 2026-12-02
**Versión anterior:** v0.6 (2026-12-01)

> **Convención de fuentes** (según AGENT_PRD):
> - **Definido:** información confirmada por el estudiante (levantamiento, v0.4 o `arreglo.md`).
> - **PROPUESTA — pendiente de validación:** definición presentada para aprobación antes de incorporarla definitivamente.
> - **DEFINIDO (aprobado 2026-12-01):** requisito nuevo, con justificación.
> - **Por definir:** información aún no disponible.

---
## 1. INTRODUCCIÓN

### 1.1 Propósito
Documento de especificación de requisitos del sistema de gestión y seguimiento de documentos en empresas aseguradoras. El sistema centraliza el registro, control y seguimiento de los documentos de seguros, sus fechas de vigencia y vencimiento, sus responsables y sus renovaciones.

### 1.2 Alcance
**Cubre:**
- Registro y gestión de usuarios con rol (Administrador, Personal de seguros, Responsable/supervisor).
- Registro y gestión de clientes (personas naturales o jurídicas).
- Registro y control de documentos: pólizas, certificados de seguro, documentos del cliente, documentos para renovación y otros tipos configurables relacionados con la póliza.
- Asignación de un responsable (Personal de seguros) a cada documento.
- Control de fechas de vigencia y vencimiento con tres estados calculados automáticamente: **Vigente**, **Próximo a vencer** y **Vencido**.
- Generación de alertas de vencimiento a los 30, 15 y 7 días antes del vencimiento.
- Registro de renovaciones e historial de estados.
- Consultas y reportes para personal autorizado.

**No cubre:**
- Integraciones con sistemas externos en la primera versión.
- Procesamiento documental completo (OCR, firma digital, flujos de aprobación).
- Módulos de pago o cobranza de seguros.
- Acceso directo de los clientes (sus datos son gestionados por personal autorizado).

### 1.3 Audiencia y uso del documento
- **Estudiantes:** definición y validación de requisitos.
- **Usuarios finales:** personal de seguros, administrativos, supervisores.
- **Desarrolladores:** guía de implementación.
- **Analistas:** validación de casos de uso.
- **Testers:** base para el diseño de pruebas.
- **Responsables del proyecto:** seguimiento de alcance y viabilidad.

### 1.4 Referencias
- Levantamiento inicial de información (estudiante).
- `arreglo.md` — observaciones y correcciones al PRD v0.4.
- `04_BDD/solucion.md` — definiciones funcionales SOL-01 a SOL-04 que resuelven los hallazgos BDD (2026-12-01).
- `04_BDD/solucion_2.md` — definiciones SOL-05 a SOL-15 que cierran los hallazgos restantes (2026-12-02).
- ISO/IEC/IEEE 29148 — Requirements engineering.
- ISO/IEC 25010 — Quality requirements.

### 1.5 Definiciones, acrónimos y abreviaturas
- **ADM:** Administrador — gestiona usuarios, clientes, configuración y tiene acceso operativo completo.
- **SEG:** Personal de seguros — registra y da seguimiento a los documentos que tiene asignados.
- **SUPER:** Responsable/supervisor — consulta, sigue y reporta el estado de todos los documentos sin modificarlos.
- **CLI:** Cliente — persona natural o jurídica a la que pertenecen los documentos; no usa el sistema.
- **Responsable del documento:** usuario SEG asignado a un documento; recibe sus alertas.
- **Ciclo de vigencia:** periodo comprendido entre una fecha de vigencia y su fecha de vencimiento. Cada renovación inicia un nuevo ciclo.
- **Alerta pendiente:** alerta en estado *Activa* que pertenece al ciclo de vigencia actual del documento (SOL-02, SOL-03).
- **Corrección de vencimiento:** cambio de la fecha de vencimiento para rectificar un error de registro (FR-015); no es una renovación (RN-12).
- **RBAC:** control de acceso basado en roles.
- **API REST interna:** comunicación entre el frontend (Quasar) y el backend (Laravel) del propio sistema.

### 1.6 Descripción general del documento
Organizado en secciones funcionales y no funcionales, con reglas de negocio, matriz de permisos, requisitos de datos, criterios de aceptación, matriz de trazabilidad y control de cambios.

---
## 2. DESCRIPCIÓN GENERAL

### 2.1 Perspectiva del sistema/producto
Sistema web independiente que centraliza la gestión documental de empresas aseguradoras. Se compone de un frontend (Vue.js + Quasar) que consume una API REST interna del backend (Laravel). No reemplaza ni se integra con otros sistemas en la primera versión.

### 2.2 Funciones principales
- Centralizar la gestión y seguimiento de documentos de seguros.
- Asignar un responsable a cada documento.
- Controlar fechas de vigencia y vencimiento con cálculo automático de estado.
- Generar alertas automáticas de vencimiento (30, 15 y 7 días).
- Registrar renovaciones y mantener el historial de estados.
- Consultar y reportar documentos por estado, responsable y cliente.

### 2.3 Características de los usuarios

| Rol | Responsabilidad | Nivel de conocimiento | Interacción con el sistema |
|-----|----------------|----------------------|---------------------------|
| Administrador (ADM) | Gestiona usuarios, clientes, tipos de documento y responsables | Medio-Alto | Acceso administrativo y operativo completo |
| Personal de seguros (SEG) | Registra y da seguimiento a los documentos asignados | Medio | Registro, consulta, modificación y renovación de sus documentos asignados |
| Responsable/supervisor (SUPER) | Supervisa el estado de todos los documentos | Medio | Consulta, alertas, historial y reportes, sin modificar documentos |
| Cliente (CLI) | Propietario de los documentos y seguros | - | No usa el sistema; sus datos los gestiona personal autorizado |

> Corrección v0.5: se elimina la referencia a "aprobación" del Administrador porque no existe un flujo de aprobación definido.

### 2.4 Restricciones, supuestos y dependencias

#### Restricciones
- **Tiempo de desarrollo:** limitado al periodo académico.
- **Plataforma:** web.
- **Backend:** PHP con Laravel (API REST interna).
- **Frontend:** Vue.js con Quasar Framework.
- **Base de datos:** PostgreSQL.
- **Servidor:** Apache.
- **Presupuesto:** limitado al desarrollo académico.
- **Personal:** estudiante responsable del desarrollo.
- **Institucional:** cumplir con los requerimientos de la materia.
- **Legal:** privacidad y protección de la información de clientes.
- **Seguridad:** acceso restringido por rol (solo personal autorizado).
- **Integraciones:** sin integraciones con sistemas externos en la primera versión.

#### Supuestos
- El sistema se usará dentro del periodo académico definido.
- La información de clientes requiere niveles de acceso diferenciados.
- La única API es la REST interna entre Quasar y Laravel; no se exponen APIs a terceros.
- Las fechas de vigencia y vencimiento las ingresan los usuarios.
- El cliente no utilizará el sistema directamente.

#### Dependencias
- Disponibilidad del estudiante desarrollador.
- Cooperación de los usuarios en el registro inicial de datos.
- Validación por el estudiante de las propuestas marcadas en este documento.

### 2.5 Entorno operativo
- **Cliente:** navegador web moderno con soporte para Vue 3 / Quasar.
- **Servidor:** Apache + PHP (Laravel) + PostgreSQL.
- **Hardware / sistema operativo / red:** por definir al seleccionar el entorno de despliegue académico.
- **Tareas programadas:** el servidor debe permitir ejecutar el programador de tareas de Laravel (necesario para generar alertas diarias, ver RN-06).

---
## 3. REQUERIMIENTOS FUNCIONALES

Formato: **FR-XXX** — descripción clara y verificable del comportamiento. Se mantienen los identificadores de la v0.4.

| ID | Requisito | Actor | Prioridad | Estado |
|----|-----------|-------|-----------|--------|
| FR-001 | El sistema deberá permitir el registro de usuarios con rol definido (ADM, SEG, SUPER) y estado activo/inactivo | Administrador | CRÍTICA | DEFINIDO (actualizado) |
| FR-002 | El sistema deberá permitir el registro de clientes (persona natural o jurídica) asociados a documentos | Administrador | CRÍTICA | DEFINIDO (actualizado) |
| FR-003 | El sistema deberá permitir el registro de documentos con tipo (póliza, certificado, documento del cliente, renovación, configurables), cliente asociado y responsable asignado | Personal de seguros, Administrador | CRÍTICA | DEFINIDO (actualizado) |
| FR-004 | El sistema deberá registrar fechas de vigencia y vencimiento por documento | Personal de seguros, Administrador | CRÍTICA | DEFINIDO |
| FR-005 | El sistema deberá consultar documentos con filtros por tipo, estado, fecha, cliente y responsable | Personal de seguros, Responsable, Administrador | ALTA | DEFINIDO (actualizado) |
| FR-006 | El sistema deberá calcular automáticamente el estado de cada documento (Vigente, Próximo a vencer, Vencido) al registrarlo, consultarlo o renovarlo | Sistema | CRÍTICA | DEFINIDO (actualizado) |
| FR-007 | El sistema deberá identificar los documentos que alcanzan los umbrales de 30, 15 y 7 días antes del vencimiento y los documentos cuya fecha de vencimiento fue superada | Sistema | CRÍTICA | DEFINIDO (actualizado) |
| FR-008 | El sistema deberá generar alertas de vencimiento a los 30, 15 y 7 días para el responsable del documento, sin duplicarlas por umbral y ciclo de vigencia, y mostrarlas al supervisor y al administrador | Sistema | CRÍTICA | DEFINIDO (actualizado) |
| FR-009 | El sistema deberá registrar renovaciones, actualizando las fechas de vigencia y vencimiento y conservando las fechas anteriores | Personal de seguros, Administrador | ALTA | DEFINIDO (actualizado) |
| FR-010 | El sistema deberá consultar el historial completo de estados y renovaciones de cada documento | Personal de seguros, Responsable, Administrador | ALTA | DEFINIDO |
| FR-011 | El sistema deberá generar reportes de documentos (general, vigentes, próximos a vencer, vencidos, renovaciones, por responsable y por cliente) | Responsable, Administrador | BAJA | DEFINIDO (actualizado) |
| FR-012 | El sistema deberá controlar el acceso según el rol del usuario conforme a la matriz RBAC (sección 3.2); los clientes no tienen acceso | Sistema | CRÍTICA | DEFINIDO (actualizado) |

### 3.1 Requisitos nuevos (aprobados en v0.5)

Requisitos derivados de las definiciones de `arreglo.md` que no estaban cubiertos por FR-001 a FR-012. **Aprobados por el estudiante el 2026-12-01.**

| ID | Requisito | Actor | Prioridad | Estado | Justificación |
|----|-----------|-------|-----------|--------|---------------|
| FR-013 | El sistema deberá permitir reasignar el responsable de un documento a otro usuario SEG activo, de forma individual o masiva (todos los documentos de un SEG, SOL-13) | Administrador | ALTA | DEFINIDO (aprobado 2026-12-01; masiva 2026-12-02) | Definición 2 de `arreglo.md`: evitar documentos sin responsable si un trabajador deja la empresa o cambia de funciones |
| FR-014 | El sistema deberá permitir gestionar (crear, editar, desactivar) los tipos de documento | Administrador | ALTA | DEFINIDO (aprobado 2026-12-01) | FR-003 menciona "tipos configurables" pero ningún requisito define quién los configura; la matriz RBAC asigna "Gestionar tipos de documentos" al ADM |
| FR-015 | El sistema deberá permitir modificar los datos de un documento registrado (excepto su historial) | Personal de seguros (documentos asignados), Administrador | ALTA | DEFINIDO (aprobado 2026-12-01) | La matriz RBAC incluye "Modificar documentos"; sin este requisito solo se podrían corregir fechas mediante renovación |
| FR-016 | El sistema deberá permitir editar y activar/desactivar usuarios y clientes | Administrador | ALTA | DEFINIDO (aprobado 2026-12-01) | Los campos propuestos incluyen "Estado (activo/inactivo)" y la reasignación (FR-013) solo admite usuarios activos; la matriz habla de "Gestionar" usuarios y clientes |

### 3.2 Matriz de control de acceso (RBAC)

**Estado: Definido** (estructura y permisos según `arreglo.md`; visibilidad del SEG confirmada por SOL-01).

| Funcionalidad | ADM | SEG | SUPER | Requisito |
|---|:-:|:-:|:-:|---|
| Gestionar usuarios | ✓ | — | — | FR-001, FR-016 |
| Gestionar clientes | ✓ | — | — | FR-002, FR-016 |
| Gestionar tipos de documentos | ✓ | — | — | FR-014 |
| Registrar documentos | ✓ | ✓ | — | FR-003, FR-004 |
| Modificar documentos | ✓ | ✓ (asignados) | — | FR-015 |
| Registrar renovaciones | ✓ | ✓ (asignados) | — | FR-009 |
| Reasignar responsables | ✓ | — | — | FR-013 |
| Consultar documentos | ✓ (todos) | ✓ (asignados) | ✓ (todos) | FR-005 |
| Consultar historial | ✓ (todos) | ✓ (asignados) | ✓ (todos) | FR-010 |
| Consultar alertas | ✓ (todas) | ✓ (propias) | ✓ (todas) | FR-008 |
| Generar reportes | ✓ | — | ✓ | FR-011 |

**Visibilidad del SEG (Definido, SOL-01):** el Personal de seguros solo consulta, gestiona y ve el historial de los documentos que tiene asignados actualmente. Cuando un documento se reasigna, el nuevo responsable puede consultar su historial completo y el responsable anterior deja de tener acceso. ADM y SUPER tienen visibilidad general.

El cliente (CLI) no tiene acceso a ninguna funcionalidad.

### 3.3 Reglas de negocio

#### RN-01 — Estados del documento (Definido)
Un documento tiene exactamente uno de estos estados, según los días restantes hasta su fecha de vencimiento (`días = fecha_vencimiento − fecha_actual`):

| Estado | Condición |
|---|---|
| Vigente | días > 30 |
| Próximo a vencer | 0 ≤ días ≤ 30 |
| Vencido | días < 0 (fecha de vencimiento superada) |

#### RN-02 — Estado calculado, no asignado (Definido)
El estado se calcula automáticamente al registrar, consultar o renovar un documento. No se asigna siempre "Vigente" al registrar: un documento registrado con vencimiento dentro de 20 días queda "Próximo a vencer". El usuario no puede modificar el estado manualmente.

Los cambios de estado producidos por el paso del tiempo, ya sea en la revisión diaria o al consultar, se registran en el historial con autor **"Sistema"**. En una renovación o una modificación, el cambio queda dentro del propio evento, con el usuario que lo hizo. *(SOL-08, Definido)*

#### RN-03 — Alertas separadas de los estados (Definido)
Las alertas se generan a los 30, 15 y 7 días antes del vencimiento (ALERT-30, ALERT-15, ALERT-7). Las alertas no son estados.

#### RN-04 — Sin alertas duplicadas (Definido)
Se genera como máximo una alerta **activa** por documento, umbral y ciclo de vigencia. Una renovación inicia un nuevo ciclo y las alertas vuelven a generarse para las nuevas fechas.

Una **corrección efectiva** de la fecha de vencimiento (FR-015, RN-12) reinicia la programación de alertas y recalcula el estado: las alertas pendientes que ya no corresponden pasan a estado *Invalidada* y se conservan como histórico, y las alertas se generan de nuevo para la fecha corregida. Guardar la misma fecha de vencimiento no reinicia las alertas. *(SOL-03, Definido)*

Al **renovar**, las alertas activas del ciclo que se cierra también pasan a *Invalidada* y se conservan como histórico. Así, una alerta *Activa* siempre pertenece al ciclo vigente. *(SOL-11, Definido)*

#### RN-05 — Destinatarios de las alertas (Definido)
La alerta se dirige al responsable asignado del documento. El supervisor y el administrador pueden visualizar las alertas de todos los documentos.

Al reasignar un documento, sus alertas pendientes pasan al nuevo responsable; las alertas de ciclos anteriores conservan su destinatario y la reasignación queda en el historial. *(SOL-02, Definido)*

El Personal de seguros ve las alertas dirigidas a él de los documentos que tiene asignados actualmente. Tras una reasignación, el responsable anterior deja de ver las alertas del documento. *(SOL-12, Definido)*

#### RN-06 — Revisión periódica y recuperación de umbrales (Definido)
Como las alertas deben generarse aunque nadie consulte el documento, el sistema ejecuta una revisión diaria automática (programador de tareas de Laravel). En cada ejecución, para cada documento con 0 ≤ días ≤ 30 se determina el **umbral más urgente alcanzado** (el menor de 30, 15 y 7 que sea mayor o igual a los días restantes) y se genera su alerta si no existe una alerta activa de ese umbral en el ciclo actual. Así se recuperan las alertas omitidas cuando la tarea no se ejecutó el día exacto, sin generar alertas obsoletas (umbrales menos urgentes ya superados) ni alertas para documentos vencidos. El proceso es idempotente: ejecutarlo varias veces no crea duplicados. *(SOL-04)*

Esta regla alcanza también a los documentos que entran en la ventana de 30 días sin alerta, porque se registraron, corrigieron o renovaron con pocos días restantes: reciben en la siguiente revisión la alerta del umbral más urgente alcanzado. *(SOL-10, Definido)*

#### RN-07 — Responsable del documento (Definido)
Todo documento tiene un responsable. Inicialmente es el usuario SEG que lo registró. Si lo registra un ADM, debe seleccionar un usuario SEG activo como responsable *(inferencia: un ADM no recibe alertas como responsable)*. Solo el ADM puede reasignarlo, y solo a un usuario SEG activo.

#### RN-08 — Cliente sin acceso (Definido)
El cliente no tiene credenciales ni acceso al sistema.

#### RN-09 — Datos consistentes y sin duplicidad (Definido)
- La fecha de vencimiento debe ser posterior a la fecha de vigencia.
- En una renovación, la nueva fecha de vencimiento debe ser posterior a la fecha de vencimiento actual del documento. *(SOL-07)*
- No se permiten dos documentos del mismo tipo, cliente y fechas de vigencia/vencimiento.
- El código de documento es único.
- La cédula de identidad y el correo de los usuarios son únicos; el CI/NIT de los clientes es único.

#### RN-10 — Renovación conserva el historial (Definido)
Una renovación guarda las fechas anteriores y las nuevas, el usuario y la fecha de la operación. El historial no se modifica ni se elimina.

#### RN-11 — Usuarios inactivos (Definido)
Un usuario inactivo no puede iniciar sesión ni ser asignado como responsable. No se puede completar la desactivación ordinaria de un usuario SEG mientras tenga documentos asignados: el administrador debe reasignarlos antes a otro SEG activo. Las alertas pendientes pasan al nuevo responsable (RN-05) y se conserva el historial de las asignaciones anteriores. *(SOL-02, Definido)*

Al desactivar un usuario se cierran sus sesiones abiertas. El Administrador no puede desactivarse a sí mismo, y no se puede desactivar ni quitar el rol ADM al último Administrador activo. Tampoco se puede cambiar el rol de un SEG con documentos asignados sin reasignarlos antes. *(SOL-06, Definido)*

El bloqueo inmediato de acceso como operación excepcional de seguridad (propuesta de SOL-02) queda **fuera de la primera versión**. *(SOL-09)*

#### RN-12 — Corrección de datos frente a renovación (Definido)
La **corrección** (FR-015) rectifica un dato registrado por error: actualiza el documento, registra el evento "Modificación" con el valor anterior y el nuevo, recalcula el estado y, si cambia la fecha de vencimiento, reinicia las alertas (RN-04). No crea un registro de renovación. La **renovación** (FR-009) inicia un nuevo ciclo de vigencia: conserva las fechas anteriores en el registro de renovaciones (RN-10) y las alertas activas del ciclo anterior pasan a *Invalidada* como histórico (SOL-11). *(SOL-03)*

#### RN-13 — Contraseñas y sesión (Definido, SOL-05)
- La contraseña tiene al menos 8 caracteres e incluye letras y números.
- Tras 5 intentos fallidos de inicio de sesión con un mismo correo, el acceso se bloquea durante 15 minutos.
- La sesión expira a las 8 horas.
- No hay recuperación por correo (no hay integraciones externas): el Administrador restablece la contraseña al editar el usuario, y cada usuario puede cambiar la suya. Restablecerla cierra las sesiones abiertas del usuario.
- El mensaje de error de inicio de sesión no revela qué dato es incorrecto ni si el usuario está inactivo.

---
## 4. REQUERIMIENTOS NO FUNCIONALES

Se mantienen los identificadores de la v0.4.

| ID | Requisito | Categoría | Nivel | Observaciones |
|----|-----------|-----------|-------|---------------|
| NFR-002 | El sistema deberá implementar control de acceso por rol (RBAC) tanto en el frontend como en la API REST interna | Security | CRÍTICA | Una operación no permitida debe rechazarse en la API aunque se invoque directamente |
| NFR-004 | El sistema deberá cumplir con normas de privacidad y protección de datos de clientes | Legal/Regulatory | CRÍTICA | Datos de clientes visibles solo para personal autorizado; contraseñas almacenadas cifradas (hash); política de contraseñas y sesión (RN-13) |
| NFR-005 | La interfaz deberá ser accesible para usuarios con conocimientos básicos de tecnología | Usability | IMPORTANTE | Interfaz con componentes de Quasar Framework |
| NFR-006 | Los datos de vigencia y vencimiento deberán ser consistentes y sin duplicidades | Data Integrity | CRÍTICA | Validación en registro, modificación y renovación (RN-09) |
| NFR-007 | El sistema deberá funcionar en los navegadores disponibles en el entorno académico | Compatibility | OPCIONAL | Navegadores compatibles con Vue 3 / Quasar |

> Nota: no existen NFR-001 ni NFR-003 desde la v0.4; se conservan los identificadores existentes sin renumerar.

---
## 5. REQUERIMIENTOS DE INTERFACES EXTERNAS

### 5.1 Interfaces de usuario
- **Tipo:** web, aplicación de página única (SPA) con Vue.js y Quasar Framework.
- **Usuarios:** Administrador, Personal de seguros, Responsable/supervisor.
- **Navegación:** menú lateral según rol, listados con filtros, formularios de registro, panel de alertas.
- **Accesibilidad:** nivel básico con componentes de Quasar.
- **Restricciones:** el menú y las acciones visibles dependen del rol (sección 3.2).

### 5.2 Interfaces de hardware
No aplica.

### 5.3 Interfaces de software
- **API:** API REST interna entre el frontend Quasar y el backend Laravel; intercambio en formato JSON, autenticación por token (Laravel Sanctum). Fechas en formato ISO `AAAA-MM-DD`; los errores incluyen un mensaje en español y un `codigo` estable *(SOL-15)*.
- **Sistemas externos:** ninguno en la primera versión.
- **Base de datos:** PostgreSQL, accedida solo por el backend.

### 5.4 Interfaces de comunicación
- **HTTP/HTTPS:** HTTP en el entorno de desarrollo y HTTPS en producción.
- **TCP/IP:** aplicable a la comunicación cliente-servidor (navegador ↔ Apache/Laravel).
- **Seguridad de comunicaciones:** autenticación de la API y control de acceso por rol.
- **Restricciones de red:** sin comunicaciones con sistemas externos.

---
## 6. OTROS REQUERIMIENTOS

### 6.1 Requisitos legales y regulatorios
- Privacidad y protección de la información de clientes.
- Normativa aplicable al manejo de datos en el entorno académico.

### 6.2 Instalación, despliegue y distribución
- Despliegue en entorno académico/institucional.
- Arquitectura: backend Laravel (API REST) + frontend Vue.js/Quasar, servidor Apache, base de datos PostgreSQL.
- Programador de tareas de Laravel activo para la revisión diaria de vencimientos.
- Distribución limitada a personal autorizado.

### 6.3 Internacionalización y localización
Entorno nacional en español: interfaz y mensajes en español, fechas mostradas como `DD/MM/AAAA` *(SOL-15)*. No se requiere soporte multilingüe.

### 6.4 Requisitos de datos

**Estado: Definido (aprobado 2026-12-01)**, salvo los campos marcados **Por confirmar**. Leyenda: **Obl.** = obligatorio · **Opc.** = opcional · **Auto** = generado automáticamente por el sistema.

#### 6.4.1 Usuarios

| Campo | Tipo de campo | Observación |
|---|---|---|
| ID | Auto | |
| Nombres | Obl. | |
| Apellidos | Obl. | |
| Cédula de identidad | Obl. | Única |
| Correo electrónico | Obl. | Único; se usa para iniciar sesión |
| Contraseña | Obl. | Almacenada cifrada |
| Rol | Obl. | ADM, SEG o SUPER |
| Estado | Obl. | Activo / Inactivo (por defecto Activo) |
| Teléfono | Opc. | |
| Fecha de registro | Auto | |

#### 6.4.2 Clientes

| Campo | Tipo de campo | Observación |
|---|---|---|
| ID | Auto | |
| Tipo de cliente | Obl. | Natural / Jurídico |
| Nombre completo o razón social | Obl. | Según el tipo |
| CI o NIT | Obl. | CI para natural, NIT para jurídico; único |
| Correo electrónico | Opc. | |
| Teléfono | Opc. | |
| Dirección | Opc. | |
| Estado | Obl. | Activo / Inactivo |
| Fecha de registro | Auto | |

#### 6.4.3 Tipos de documento *(asociado a FR-014)*

| Campo | Tipo de campo | Observación |
|---|---|---|
| ID | Auto | |
| Nombre | Obl. | Único. Iniciales: Póliza, Certificado de seguro, Documento del cliente, Documento para renovación |
| Requiere número de póliza | Obl. | Sí / No; define si el campo es obligatorio en el documento |
| Estado | Obl. | Activo / Inactivo |

#### 6.4.4 Documentos

| Campo | Tipo de campo | Observación |
|---|---|---|
| ID | Auto | |
| Código de documento | Obl. | Único |
| Nombre del documento | Obl. | |
| Tipo de documento | Obl. | Tipo activo |
| Cliente asociado | Obl. | Cliente activo |
| Número de póliza | Obl. cuando corresponda | Según el tipo de documento |
| Fecha de inicio de vigencia | Obl. | |
| Fecha de vencimiento | Obl. | Posterior a la vigencia |
| Estado | Auto | Calculado (RN-01, RN-02) |
| Personal responsable | Obl. | Por defecto el SEG que registra (RN-07) |
| Archivo adjunto (PDF) | **Fuera de la v1** | SOL-14 |
| Observaciones | Opc. | |
| Usuario que registró | Auto | |
| Fecha de registro | Auto | |

#### 6.4.5 Renovaciones

| Campo | Tipo de campo | Observación |
|---|---|---|
| ID de renovación | Auto | |
| Documento asociado | Obl. | |
| Fecha de vigencia anterior | Auto | Copiada del documento |
| Fecha de vencimiento anterior | Auto | Copiada del documento |
| Nueva fecha de vigencia | Obl. | |
| Nueva fecha de vencimiento | Obl. | Posterior a la nueva vigencia |
| Usuario que realizó la renovación | Auto | |
| Fecha de renovación | Auto | |
| Observaciones | Opc. | |

#### 6.4.6 Alertas *(inferencia necesaria para RN-04 y RN-05)*

| Campo | Tipo de campo | Observación |
|---|---|---|
| ID | Auto | |
| Documento | Auto | |
| Umbral | Auto | 30, 15 o 7 días |
| Ciclo de vigencia (fecha de vencimiento a la que corresponde) | Auto | Evita duplicados por ciclo |
| Usuario destinatario (responsable) | Auto | Responsable actual mientras la alerta está pendiente; pasa al nuevo responsable al reasignar (RN-05) |
| Fecha de generación | Auto | |
| Estado | Auto | Activa / Invalidada. Se invalida al corregir la fecha de vencimiento o al renovar (RN-04, SOL-11); se conserva como histórico |
| Fecha de actualización | Auto | Última transferencia o invalidación |
| Leída | — | **Fuera de la v1** (SOL-14) |

#### 6.4.7 Historial de estados *(inferencia necesaria para FR-010)*

| Campo | Tipo de campo | Observación |
|---|---|---|
| ID | Auto | |
| Documento | Auto | |
| Evento | Auto | Registro, cambio de estado, renovación, reasignación, modificación |
| Estado anterior / estado nuevo | Auto | |
| Usuario (o "Sistema") | Auto | |
| Fecha y hora | Auto | |
| Detalle | Auto | |

#### 6.4.8 Políticas de datos
- **Retención:** durante el periodo académico y el ciclo de vida del documento.
- **Integridad:** campos obligatorios y validación de fechas (RN-09).
- **Archivado:** historial de estados, renovaciones y reasignaciones.
- **Eliminación:** por definir; se recomienda desactivar (estado inactivo) en lugar de eliminar.

### 6.5 Reportes

**Estado: Definido** (tipos de reporte). **Exportación: fuera de la v1 (SOL-14).**

| Reporte | Información |
|---|---|
| General de documentos | Todos los documentos registrados |
| Documentos vigentes | Documentos con más de 30 días restantes |
| Próximos a vencer | Documentos con 0 a 30 días restantes |
| Documentos vencidos | Documentos con la fecha de vencimiento superada |
| Renovaciones | Historial de renovaciones |
| Por responsable | Documentos asignados a cada usuario SEG |
| Por cliente | Documentos asociados a cada cliente |

- Visualización en pantalla con filtros: incluida en el alcance.
- Exportación a Excel y PDF: **fuera de la primera versión** (SOL-14). Los reportes se pueden imprimir desde el navegador.

---
## 7. VERIFICACIÓN Y VALIDACIÓN

### 7.1 Métodos de verificación
| Requisito | Inspección | Prueba | Demostración | Análisis |
|-----------|------------|--------|--------------|----------|
| FR-001 a FR-012 | ✓ | ✓ | ✓ | ✓ |
| FR-013 a FR-016 | ✓ | ✓ | ✓ | ✓ |
| NFR-002, NFR-006 | ✓ | ✓ | — | ✓ |
| NFR-004, NFR-005, NFR-007 | ✓ | Por definir | ✓ | ✓ |

### 7.2 Criterios de aceptación
Formato: **DADO QUE... CUANDO... ENTONCES...**

- **FR-001:** DADO QUE el administrador ha iniciado sesión, CUANDO registra un usuario con los campos obligatorios y un rol ADM, SEG o SUPER, ENTONCES el usuario queda registrado como activo y puede iniciar sesión con los permisos de su rol.
- **FR-002:** DADO QUE el administrador ha iniciado sesión, CUANDO registra un cliente natural o jurídico con sus campos obligatorios, ENTONCES el cliente queda disponible en búsquedas y reportes, sin acceso al sistema.
- **FR-003:** DADO QUE un usuario SEG ha iniciado sesión, CUANDO registra un documento con tipo, cliente y fechas válidas, ENTONCES el sistema lo almacena, lo asigna al usuario que lo registró como responsable y calcula su estado según la fecha de vencimiento.
- **FR-004:** DADO QUE se registra un documento, CUANDO la fecha de vencimiento es anterior o igual a la de vigencia, ENTONCES el sistema rechaza el registro.
- **FR-005:** DADO QUE existen documentos en distintos estados, CUANDO un usuario autorizado filtra por estado, tipo, fecha, cliente o responsable, ENTONCES el sistema muestra solo los documentos que cumplen los filtros y que su rol puede ver.
- **FR-006:** DADO QUE un documento vence en 31 días, CUANDO se registra o consulta, ENTONCES su estado es "Vigente"; con 30 días o menos (incluido el día del vencimiento) es "Próximo a vencer"; con la fecha superada es "Vencido".
- **FR-007:** DADO QUE el sistema ejecuta la revisión diaria, CUANDO un documento está exactamente a 30, 15 o 7 días de vencer, ENTONCES identifica el umbral alcanzado; y CUANDO su fecha de vencimiento fue superada, ENTONCES su estado pasa a "Vencido". Si la revisión no se ejecutó el día de un umbral, la siguiente ejecución genera una sola vez la alerta del umbral más urgente alcanzado (RN-06).
- **FR-008:** DADO QUE un documento alcanzó un umbral (30, 15 o 7 días), CUANDO se generan las alertas, ENTONCES se crea una única alerta para el responsable en ese umbral y ciclo de vigencia, visible también para el supervisor y el administrador.
- **FR-009:** DADO QUE un documento está "Próximo a vencer" o "Vencido", CUANDO el responsable o el administrador registra una renovación con fechas válidas, ENTONCES se actualizan las fechas, se recalcula el estado, se guardan las fechas anteriores y se inicia un nuevo ciclo de alertas.
- **FR-010:** DADO QUE un documento tuvo cambios de estado y renovaciones, CUANDO un usuario autorizado consulta su historial, ENTONCES ve todos los eventos en orden cronológico sin poder modificarlos.
- **FR-011:** DADO QUE el supervisor ha iniciado sesión, CUANDO genera el reporte "Por responsable", ENTONCES ve los documentos agrupados por usuario SEG con su estado.
- **FR-012:** DADO QUE un usuario SUPER ha iniciado sesión, CUANDO intenta modificar un documento (desde la interfaz o invocando la API), ENTONCES el sistema rechaza la operación; y un cliente no puede iniciar sesión.
- **FR-013:** DADO QUE un documento está asignado a un usuario SEG, CUANDO el administrador lo reasigna a otro usuario SEG activo, ENTONCES el nuevo responsable pasa a recibir sus alertas (incluidas las pendientes del ciclo actual), puede consultar el historial completo del documento y la reasignación queda en el historial.
- **FR-014:** DADO QUE el administrador crea un tipo de documento nuevo, CUANDO un usuario SEG registra un documento, ENTONCES puede seleccionar ese tipo; un tipo inactivo no aparece para nuevos registros.
- **FR-015:** DADO QUE un usuario SEG es responsable de un documento, CUANDO modifica sus datos con valores válidos, ENTONCES el sistema guarda los cambios, recalcula el estado si cambió la fecha y registra la modificación en el historial; si cambió la fecha de vencimiento, invalida las alertas pendientes que ya no corresponden y reinicia la programación de alertas, y si se guarda la misma fecha no reinicia las alertas.
- **FR-016:** DADO QUE el administrador desactiva un usuario SEG, CUANDO ese usuario intenta iniciar sesión, ENTONCES el acceso es denegado y no puede ser asignado como responsable. DADO QUE un usuario SEG tiene documentos asignados, CUANDO el administrador intenta desactivarlo, ENTONCES el sistema no completa la desactivación hasta que sus documentos se reasignen.

---
## 8. APÉNDICES

### A. Glosario
- **ADM / SEG / SUPER / CLI:** ver 1.5.
- **VIG:** fecha de vigencia — inicio del periodo de validez del documento.
- **VEN:** fecha de vencimiento — fecha límite después de la cual el documento está vencido.
- **ESTADO:** clasificación calculada del documento (Vigente / Próximo a vencer / Vencido).
- **ALERT-30 / ALERT-15 / ALERT-7:** alertas generadas a 30, 15 y 7 días del vencimiento. No son estados.
- **Ciclo de vigencia:** ver 1.5.
- **Responsable:** usuario SEG asignado a un documento.
- **CRÍTICA:** requisito obligatorio para la funcionalidad mínima.
- **ALTA:** requisito importante para el MVP.
- **MEDIA:** requisito deseable para siguientes versiones.
- **BAJA:** requisito opcional para futuras mejoras.

### B. Casos de uso y escenarios
1. **Registro de documento:** el Personal de seguros registra un documento con tipo, cliente y fechas; el sistema lo asigna como responsable a quien lo registró y calcula su estado.
2. **Consulta de documentos:** un usuario autorizado filtra por tipo, estado, fechas, cliente o responsable; el sistema muestra solo los documentos que su rol puede ver.
3. **Generación de alertas:** la revisión diaria detecta documentos a 30, 15 o 7 días del vencimiento y genera una alerta única por umbral y ciclo para el responsable; el supervisor y el administrador las visualizan. Los documentos con la fecha superada pasan a "Vencido".
4. **Renovación:** el responsable o el administrador registra nuevas fechas; el sistema guarda las anteriores, recalcula el estado (puede volver a "Vigente") e inicia un nuevo ciclo de alertas.
5. **Reasignación:** el administrador reasigna un documento a otro usuario SEG activo; las alertas pendientes y las siguientes se dirigen al nuevo responsable, que puede consultar el historial completo.
6. **Control de acceso:** solo usuarios activos con rol ADM, SEG o SUPER acceden, y solo a las funciones de su rol; los clientes no tienen acceso.

### C. Matriz de trazabilidad

| Problema | Objetivo | Funcionalidad | Requisito | Criterio de aceptación | Verificación |
|----------|----------|---------------|-----------|------------------------|--------------|
| Acceso no controlado a la información | Restringir el sistema a personal autorizado | Registro de usuarios | FR-001 | 7.2 FR-001 | Prueba de registro e inicio de sesión |
| Información de clientes dispersa | Centralizar los datos de clientes | Registro de clientes | FR-002 | 7.2 FR-002 | Prueba de registro y búsqueda |
| Control documental disperso | Centralizar los documentos | Registro de documentos | FR-003 | 7.2 FR-003 | Prueba de inserción y consulta |
| Fechas no controladas | Controlar vigencia y vencimiento | Registro de fechas | FR-004 | 7.2 FR-004 | Prueba de validación de fechas |
| Dificultad para localizar documentos | Consultar rápidamente | Consulta con filtros | FR-005 | 7.2 FR-005 | Prueba de filtros por rol |
| Estado de documentos desconocido | Conocer el estado actual | Cálculo de estado | FR-006 | 7.2 FR-006 | Prueba con 31, 30, 0 y −1 días |
| Vencimientos no detectados | Detectar vencimientos a tiempo | Identificación de umbrales | FR-007 | 7.2 FR-007 | Prueba con fechas a 30, 15 y 7 días |
| Renovaciones tardías | Avisar con anticipación | Alertas de vencimiento | FR-008 | 7.2 FR-008 | Prueba de no duplicidad por ciclo |
| Renovaciones sin registro | Mantener vigentes los documentos | Renovaciones | FR-009 | 7.2 FR-009 | Prueba de renovación y nuevo ciclo |
| Falta de trazabilidad | Conocer la trayectoria del documento | Historial | FR-010 | 7.2 FR-010 | Inspección del historial |
| Falta de supervisión | Supervisar la situación general | Reportes | FR-011 | 7.2 FR-011 | Demostración de reportes |
| Acceso no controlado a la información | Proteger datos de clientes | Control de acceso RBAC | FR-012 | 7.2 FR-012 | Prueba de permisos en interfaz y API |
| Documentos sin responsable | Garantizar seguimiento continuo | Reasignación | FR-013 | 7.2 FR-013 | Prueba de reasignación |
| Tipos de documento fijos | Adaptar el sistema a nuevos tipos | Gestión de tipos | FR-014 | 7.2 FR-014 | Prueba de alta y desactivación |
| Errores de registro sin corrección | Mantener datos correctos | Modificación de documentos | FR-015 | 7.2 FR-015 | Prueba de modificación e historial |
| Personal que deja la empresa | Mantener usuarios y clientes actualizados | Gestión de usuarios y clientes | FR-016 | 7.2 FR-016 | Prueba de desactivación |

**Trazabilidad:** Problema → Objetivo → Funcionalidad → Requisito → Criterio → Verificación

### D. Diagramas y material de apoyo
- Flujo: Registro → Cálculo de estado → Revisión diaria → Alertas → Renovación → Historial → Reportes.

---
## 9. RIESGOS IDENTIFICADOS

| ID | Riesgo | Probabilidad | Impacto | Mitigación |
|----|--------|--------------|---------|------------|
| R-01 | Confusión entre permisos de roles | Baja | Alta | Matriz RBAC (3.2) validada y aplicada también en la API |
| R-02 | Pérdida de datos por eliminación prematura | Media | Alta | Desactivación en lugar de eliminación; política de eliminación por definir |
| R-03 | Alertas omitidas o duplicadas | Media | Media | Revisión diaria idempotente con recuperación del umbral más urgente (RN-06), control por umbral y ciclo (RN-04); pruebas con casos límite |
| R-04 | Subestimar la complejidad del cálculo de estados | Media | Media | Regla única basada en días restantes (RN-01) |
| R-05 | Programador de tareas no disponible en el servidor | Media | Alta | Verificar el soporte de tareas programadas al definir el entorno |

---
## 10. INFORMACIÓN PENDIENTE

El PRD v0.5 fue **aprobado tal cual** por el estudiante el 2026-12-01: se incorporan FR-013 a FR-016, la matriz RBAC, las reglas de negocio y los campos de la sección 6.4. La base de datos es **PostgreSQL** (cambio de MySQL decidido el 2026-12-01 al definir el modelo de datos).

Todos los puntos que estaban **Por confirmar** quedaron resueltos (v0.7, 2026-12-02):

1. ~~Si el Personal de seguros puede consultar documentos de otros responsables~~ — **Resuelto (SOL-01):** solo sus documentos asignados.
2. ~~El archivo adjunto PDF~~ — **Fuera de la v1 (SOL-14).**
3. ~~La recuperación de alertas omitidas~~ — **Resuelto (SOL-04, RN-06).**
4. ~~La exportación a Excel/PDF~~ — **Fuera de la v1 (SOL-14).**
5. ~~Marcar alertas como leídas~~ — **Fuera de la v1 (SOL-14).**
6. ~~El bloqueo inmediato de acceso~~ — **Fuera de la v1 (SOL-09).**
7. ~~La reasignación masiva~~ — **Incorporada (SOL-13, FR-013).**
8. ~~Política de contraseñas~~ — **Definida (SOL-05, RN-13).**

Siguen por definir, sin efecto en la funcionalidad: el hardware y el servidor de despliegue, y la política de eliminación de datos (hoy se desactiva en lugar de eliminar).

---
## 11. MATRIZ DE TRAZABILIDAD COMPLETA

| Requirement ID | Type | Description | Priority | Status | Traces To Problem |
|----------------|------|-------------|----------|--------|-------------------|
| FR-001 | Functional | Registro de usuarios con rol y estado | CRÍTICA | Definido | Acceso no controlado |
| FR-002 | Functional | Registro de clientes naturales o jurídicos | CRÍTICA | Definido | Información de clientes dispersa |
| FR-003 | Functional | Registro de documentos con tipo, cliente y responsable | CRÍTICA | Definido | Control documental disperso |
| FR-004 | Functional | Registro de fechas de vigencia y vencimiento | CRÍTICA | Definido | Fechas no controladas |
| FR-005 | Functional | Consulta con filtros por tipo, estado, fecha, cliente y responsable | ALTA | Definido | Dificultad para localizar documentos |
| FR-006 | Functional | Cálculo automático de estado | CRÍTICA | Definido | Estado desconocido |
| FR-007 | Functional | Identificación de umbrales 30/15/7 y vencidos | CRÍTICA | Definido | Vencimientos no detectados |
| FR-008 | Functional | Alertas sin duplicidad por umbral y ciclo | CRÍTICA | Definido | Renovaciones tardías |
| FR-009 | Functional | Registro de renovaciones | ALTA | Definido | Renovaciones sin registro |
| FR-010 | Functional | Historial de estados y renovaciones | ALTA | Definido | Falta de trazabilidad |
| FR-011 | Functional | Reportes (general, por estado, renovaciones, responsable, cliente) | BAJA | Definido | Falta de supervisión |
| FR-012 | Functional | Control de acceso RBAC; sin acceso para clientes | CRÍTICA | Definido | Acceso no controlado |
| FR-013 | Functional | Reasignación de responsable | ALTA | Definido | Documentos sin responsable |
| FR-014 | Functional | Gestión de tipos de documento | ALTA | Definido | Tipos de documento fijos |
| FR-015 | Functional | Modificación de documentos | ALTA | Definido | Errores de registro sin corrección |
| FR-016 | Functional | Edición y activación/desactivación de usuarios y clientes | ALTA | Definido | Personal que deja la empresa |
| NFR-002 | Non-functional | RBAC en interfaz y API | CRÍTICA | Definido | - |
| NFR-004 | Non-functional | Privacidad y protección de datos | CRÍTICA | Definido | - |
| NFR-005 | Non-functional | Interfaz accesible con Quasar | IMPORTANTE | Definido | - |
| NFR-006 | Non-functional | Datos de vigencia consistentes y sin duplicidad | CRÍTICA | Definido | - |
| NFR-007 | Non-functional | Compatibilidad con navegadores | OPCIONAL | Definido | - |

---
## 12. CONTROL DE CAMBIOS (v0.4 → v0.5)

| # | Sección | Cambio | Origen |
|---|---------|--------|--------|
| 1 | 1.2, 3.3 RN-01 | Estados redefinidos: Vigente (> 30 días), Próximo a vencer (0–30), Vencido (superada). Se corrige la contradicción "Vigente (30/15/7 días antes)" | `arreglo.md` §1 |
| 2 | 3.3 RN-02, 7.2 FR-003 | El estado se calcula al registrar, consultar o renovar; se elimina "estado inicial siempre Vigente" | `arreglo.md` §1, §5 |
| 3 | 3.3 RN-03, RN-04 | Alertas separadas de los estados; sin duplicados por umbral y ciclo de vigencia | `arreglo.md` §1, §6.1 |
| 4 | 3.3 RN-05, RN-07; FR-003, FR-008 | Responsable asignado a cada documento (por defecto quien lo registra); supervisor y administrador ven todas las alertas | `arreglo.md` §2 |
| 5 | 3.2 | Matriz RBAC completa; ya no hay permisos del ADM pendientes | `arreglo.md` §3 |
| 6 | 2.3 | Se elimina "creación y aprobación" del ADM (no existe flujo de aprobación) | `arreglo.md` §5 |
| 7 | 6.4 | Campos de usuarios, clientes, documentos y renovaciones (aprobados); se añaden tipos de documento, alertas e historial por ser necesarios para las reglas | `arreglo.md` §4 |
| 8 | 6.5, FR-011 | Siete reportes definidos; exportación a Excel/PDF por confirmar | `arreglo.md` §4 |
| 9 | 2.1, 2.4, 5.1, 6.2, NFR-005, NFR-007 | Frontend Bootstrap → Vue.js con Quasar Framework | `arreglo.md` §5, §6.6 |
| 10 | 2.4, 5.3 | "No habrá APIs" → API REST interna Laravel ↔ Quasar, sin integraciones externas | `arreglo.md` §5 |
| 11 | 5.4 | HTTP en desarrollo y HTTPS en producción; TCP/IP aplicable | `arreglo.md` §5 |
| 12 | 3.1 | Nuevos FR-013 a FR-016 con justificación, aprobados | `arreglo.md` §6.8 |
| 13 | 3.3 RN-06, 2.5, 6.2, R-05 | Revisión diaria automática (programador de tareas de Laravel) para generar alertas | Inferencia necesaria |
| 14 | 7.2, Apéndice C, sección 11 | Criterios de aceptación para todos los FR y matriz de trazabilidad completa | `arreglo.md` §5, §6.7 |
| 15 | 10 | Se elimina "No existen vacíos críticos"; se listan los puntos pendientes de validación | `arreglo.md` §5 |
| 16 | NFR-002, NFR-004 | RBAC también en la API; contraseñas cifradas | Inferencia (API REST interna) |
| 17 | 2.4, 2.5, 5.3, 6.2, 10 | Base de datos MySQL → PostgreSQL | Decisión del estudiante (2026-12-01) al definir el modelo ER/BD |

Identificadores FR-001 a FR-012 y NFR existentes: **conservados sin renumerar**.

### 12.1 Control de cambios (v0.5 → v0.6)

Origen: `BDD/solucion.md` (definiciones del estudiante, 2026-12-01), que resuelve los hallazgos H-01, H-02, H-03 y H-07 de `BDD/HALLAZGOS_BDD.md`.

| # | Decisión | Sección | Cambio |
|---|---|---|---|
| 1 | SOL-01 | 3.2, sección 10 | El SEG solo consulta y ve el historial de sus documentos asignados; el nuevo responsable ve el historial completo tras una reasignación |
| 2 | SOL-02 | 1.5, RN-05, RN-11, 6.4.6, 7.2 FR-013/FR-016, Apéndice B | No se desactiva a un SEG con documentos asignados; las alertas pendientes pasan al nuevo responsable; el bloqueo excepcional queda como propuesta |
| 3 | SOL-03 | 1.5, RN-04, RN-12 (nueva), 6.4.6, 7.2 FR-015 | La corrección efectiva del vencimiento invalida las alertas pendientes y reinicia la programación; la misma fecha no reinicia; corrección ≠ renovación |
| 4 | SOL-04 | RN-06, 7.2 FR-007, R-03, sección 10 | Recuperación idempotente del umbral más urgente alcanzado, sin alertas obsoletas |

Identificadores existentes conservados; se añade RN-12.

---

### 12.2 Control de cambios (v0.6 → v0.7)

Origen: `04_BDD/solucion_2.md` (aprobado por el estudiante, 2026-12-02), que cierra los hallazgos H-04 a H-06, H-09, H-10, H-12, H-15 y N-01 a N-05.

| # | Decisión | Sección | Cambio |
|---|---|---|---|
| 1 | SOL-05 | RN-13 (nueva), NFR-004 | Política de contraseñas, bloqueo por intentos fallidos y expiración de sesión |
| 2 | SOL-06 | RN-11 | Ni el propio ADM ni el último ADM se desactivan; un SEG con documentos no cambia de rol |
| 3 | SOL-07 | RN-09 | La renovación exige un vencimiento posterior al actual |
| 4 | SOL-08 | RN-02 | Autor "Sistema" en los cambios de estado por paso del tiempo |
| 5 | SOL-09 | RN-11, 10 | Bloqueo excepcional fuera de la v1 |
| 6 | SOL-10 | RN-06 | Confirmada la alerta para documentos que entran ya dentro de un umbral |
| 7 | SOL-11 | RN-04, RN-12, 6.4.6 | Al renovar, las alertas activas del ciclo cerrado pasan a Invalidada |
| 8 | SOL-12 | RN-05 | El responsable anterior deja de ver las alertas del documento |
| 9 | SOL-13 | FR-013 | Reasignación masiva |
| 10 | SOL-14 | 6.4.4, 6.4.6, 6.5, 10 | PDF adjunto, exportación y alerta leída fuera de la v1 |
| 11 | SOL-15 | 5.3, 6.3 | Español, fechas ISO en la API y DD/MM/AAAA en la interfaz, códigos de error |

Identificadores existentes conservados; se añade RN-13.

---

**PRD v0.7 — ESTADO: APROBADO (2026-12-02)**
Historias de usuario generadas con el agente generador de HU: HU-001 a HU-016 (un archivo `.md` por historia).
