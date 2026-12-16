# PRD - Gestión y seguimiento de documentos en empresas aseguradoras

**Versión:** v1.1 - Avisos por correo, panel de inicio, búsqueda rápida y vista previa (sugerencias de la revisión del Segundo Parcial)
**Estado:** APROBADO (2026-12-09) — definiciones SOL-05 a SOL-17 aprobadas por el estudiante; v1.0 agrega cómo se verifica RNF-03 (7.3); v1.1 agrega RF-18 y amplía RF-05 y RF-17 (12.6)
**Fecha:** 2026-12-09
**Versión anterior:** v1.0 (2026-12-08)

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
- **Digitalización de documentos:** copia digital (PDF, JPG o PNG) de cada documento como respaldo, consultable y descargable (RF-17).
- Consultas y reportes para personal autorizado, con búsqueda rápida y un panel de inicio con lo que vence en la semana.
- **Avisos por correo** de las alertas de vencimiento al responsable (RF-18).

**No cubre:**
- Integraciones con sistemas externos, salvo el envío de correo saliente (SMTP) de los avisos de vencimiento (RF-18, SOL-17).
- Procesamiento documental completo (OCR, firma digital, flujos de aprobación). El sistema guarda la copia digital, pero no lee ni interpreta su contenido.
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
- `docs/agentes/04 solucion.md` — definiciones funcionales SOL-01 a SOL-04 que resuelven los hallazgos BDD (2026-12-01).
- `docs/agentes/04 solucion_2.md` — definiciones SOL-05 a SOL-15 que cierran los hallazgos restantes (2026-12-02).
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
- **Corrección de vencimiento:** cambio de la fecha de vencimiento para rectificar un error de registro (RF-15); no es una renovación (RN-12).
- **RBAC:** control de acceso basado en roles.
- **API REST interna:** comunicación entre el frontend (Quasar) y el backend (Laravel) del propio sistema.

### 1.6 Objetivos del producto y métricas de éxito

| ID | Objetivo | Métrica de éxito | Meta | Cómo se mide |
|----|----------|------------------|------|--------------|
| OBJ-01 | Centralizar los documentos de seguros en un solo sistema | % de documentos activos de la cartera registrados en el sistema | 100 % a los 2 meses de uso | Conteo de documentos frente al inventario de la empresa |
| OBJ-02 | Evitar que un documento venza sin que nadie lo note | % de documentos que vencen sin haber generado ninguna alerta previa | 0 % (salvo los registrados ya vencidos) | Reporte de vencidos (RF-11) cruzado con `alertas` |
| OBJ-03 | Renovar a tiempo | % de documentos renovados antes de su fecha de vencimiento | ≥ 90 % | Reporte de renovaciones: `renovaciones.created_at` < `fecha_vencimiento_anterior` |
| OBJ-04 | Localizar un documento rápidamente | Tiempo para encontrar un documento con los filtros | ≤ 30 s (antes: búsqueda manual en carpetas) | Prueba con usuarios durante la validación |
| OBJ-05 | Dar trazabilidad completa | % de cambios de estado, renovaciones, reasignaciones y modificaciones con evento en el historial | 100 % | Pruebas automatizadas (RF-10) |
| OBJ-06 | Proteger los datos de los clientes | Accesos indebidos detectados (un rol que ve u opera fuera de la matriz RBAC) | 0 | Pruebas de permisos en la API (RNF-02) |
| OBJ-07 | Tener respaldo digital de los documentos | % de documentos vigentes con al menos una copia digital | ≥ 95 % a los 3 meses de uso | Conteo de `documentos` con filas en `archivos_documento` |

### 1.7 Descripción general del documento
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
- **Integraciones:** sin integraciones con sistemas externos, salvo el servidor de correo saliente (SMTP) de la aseguradora para los avisos de vencimiento (SOL-17). El sistema solo envía correos; no los recibe.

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

Formato: **RF-XX** — descripción clara y verificable del comportamiento. En la v0.8 los identificadores `FR-0XX` pasaron a `RF-XX` sin cambiar su número ni su contenido (FR-001 = RF-01).

| ID | Requisito | Actor | Prioridad | Estado |
|----|-----------|-------|-----------|--------|
| RF-01 | El sistema deberá permitir el registro de usuarios con rol definido (ADM, SEG, SUPER) y estado activo/inactivo | Administrador | CRÍTICA | DEFINIDO (actualizado) |
| RF-02 | El sistema deberá permitir el registro de clientes (persona natural o jurídica) asociados a documentos | Administrador | CRÍTICA | DEFINIDO (actualizado) |
| RF-03 | El sistema deberá permitir el registro de documentos con tipo (póliza, certificado, documento del cliente, renovación, configurables), cliente asociado y responsable asignado | Personal de seguros, Administrador | CRÍTICA | DEFINIDO (actualizado) |
| RF-04 | El sistema deberá registrar fechas de vigencia y vencimiento por documento | Personal de seguros, Administrador | CRÍTICA | DEFINIDO |
| RF-05 | El sistema deberá consultar documentos con filtros por tipo, estado, fecha, cliente y responsable, con una búsqueda rápida en un solo cuadro (código, nombre, número de póliza, o nombre o CI/NIT del cliente) y un panel de inicio con los contadores por estado y los documentos que vencen en los próximos 7 días | Personal de seguros, Responsable, Administrador | ALTA | DEFINIDO (actualizado v1.1) |
| RF-06 | El sistema deberá calcular automáticamente el estado de cada documento (Vigente, Próximo a vencer, Vencido) al registrarlo, consultarlo o renovarlo | Sistema | CRÍTICA | DEFINIDO (actualizado) |
| RF-07 | El sistema deberá identificar los documentos que alcanzan los umbrales de 30, 15 y 7 días antes del vencimiento y los documentos cuya fecha de vencimiento fue superada | Sistema | CRÍTICA | DEFINIDO (actualizado) |
| RF-08 | El sistema deberá generar alertas de vencimiento a los 30, 15 y 7 días para el responsable del documento, sin duplicarlas por umbral y ciclo de vigencia, y mostrarlas al supervisor y al administrador | Sistema | CRÍTICA | DEFINIDO (actualizado) |
| RF-09 | El sistema deberá registrar renovaciones, actualizando las fechas de vigencia y vencimiento y conservando las fechas anteriores | Personal de seguros, Administrador | ALTA | DEFINIDO (actualizado) |
| RF-10 | El sistema deberá consultar el historial completo de estados y renovaciones de cada documento | Personal de seguros, Responsable, Administrador | ALTA | DEFINIDO |
| RF-11 | El sistema deberá generar reportes de documentos (general, vigentes, próximos a vencer, vencidos, renovaciones, por responsable y por cliente) | Responsable, Administrador | BAJA | DEFINIDO (actualizado) |
| RF-12 | El sistema deberá controlar el acceso según el rol del usuario conforme a la matriz RBAC (sección 3.2); los clientes no tienen acceso | Sistema | CRÍTICA | DEFINIDO (actualizado) |

### 3.1 Requisitos nuevos (aprobados en v0.5)

Requisitos derivados de las definiciones de `arreglo.md` que no estaban cubiertos por RF-01 a RF-12. **Aprobados por el estudiante el 2026-12-01.**

| ID | Requisito | Actor | Prioridad | Estado | Justificación |
|----|-----------|-------|-----------|--------|---------------|
| RF-13 | El sistema deberá permitir reasignar el responsable de un documento a otro usuario SEG activo, de forma individual o masiva (todos los documentos de un SEG, SOL-13) | Administrador | ALTA | DEFINIDO (aprobado 2026-12-01; masiva 2026-12-02) | Definición 2 de `arreglo.md`: evitar documentos sin responsable si un trabajador deja la empresa o cambia de funciones |
| RF-14 | El sistema deberá permitir gestionar (crear, editar, desactivar) los tipos de documento | Administrador | ALTA | DEFINIDO (aprobado 2026-12-01) | RF-03 menciona "tipos configurables" pero ningún requisito define quién los configura; la matriz RBAC asigna "Gestionar tipos de documentos" al ADM |
| RF-15 | El sistema deberá permitir modificar los datos de un documento registrado (excepto su historial) | Personal de seguros (documentos asignados), Administrador | ALTA | DEFINIDO (aprobado 2026-12-01) | La matriz RBAC incluye "Modificar documentos"; sin este requisito solo se podrían corregir fechas mediante renovación |
| RF-16 | El sistema deberá permitir editar y activar/desactivar usuarios y clientes | Administrador | ALTA | DEFINIDO (aprobado 2026-12-01) | Los campos propuestos incluyen "Estado (activo/inactivo)" y la reasignación (RF-13) solo admite usuarios activos; la matriz habla de "Gestionar" usuarios y clientes |
| RF-17 | El sistema deberá permitir digitalizar los documentos: subir una o varias copias digitales (PDF, JPG o PNG, hasta 10 MB cada una) de cada documento como respaldo, y consultarlas (con vista previa en la misma pantalla, v1.1) y descargarlas según el rol | Personal de seguros (documentos asignados), Administrador; consulta: Supervisor | ALTA | DEFINIDO (pedido por el docente, 2026-12-02; SOL-16) | El sistema solo controlaba datos y fechas; el docente pidió conservar también el documento digitalizado como respaldo. Reemplaza la exclusión del "archivo adjunto PDF" de SOL-14 |
| RF-18 | El sistema deberá avisar por correo electrónico al responsable cada alerta de vencimiento (30, 15 y 7 días) que se genere, una sola vez por alerta | Sistema (destinatario: Personal de seguros responsable) | MEDIA | DEFINIDO (sugerido en la revisión del docente, 2026-12-08; SOL-17) | Las alertas solo se veían dentro del sistema: si el responsable no entraba, no se enteraba. El correo llega aunque no inicie sesión |

### 3.2 Matriz de control de acceso (RBAC)

**Estado: Definido** (estructura y permisos según `arreglo.md`; visibilidad del SEG confirmada por SOL-01).

| Funcionalidad | ADM | SEG | SUPER | Requisito |
|---|:-:|:-:|:-:|---|
| Gestionar usuarios | ✓ | — | — | RF-01, RF-16 |
| Gestionar clientes | ✓ | — | — | RF-02, RF-16 |
| Gestionar tipos de documentos | ✓ | — | — | RF-14 |
| Registrar documentos | ✓ | ✓ | — | RF-03, RF-04 |
| Modificar documentos | ✓ | ✓ (asignados) | — | RF-15 |
| Registrar renovaciones | ✓ | ✓ (asignados) | — | RF-09 |
| Reasignar responsables | ✓ | — | — | RF-13 |
| Digitalizar documentos (subir copias) | ✓ | ✓ (asignados) | — | RF-17 |
| Ver y descargar copias digitales | ✓ (todos) | ✓ (asignados) | ✓ (todos) | RF-17 |
| Consultar documentos | ✓ (todos) | ✓ (asignados) | ✓ (todos) | RF-05 |
| Consultar historial | ✓ (todos) | ✓ (asignados) | ✓ (todos) | RF-10 |
| Consultar alertas | ✓ (todas) | ✓ (propias) | ✓ (todas) | RF-08 |
| Generar reportes | ✓ | — | ✓ | RF-11 |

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

Una **corrección efectiva** de la fecha de vencimiento (RF-15, RN-12) reinicia la programación de alertas y recalcula el estado: las alertas pendientes que ya no corresponden pasan a estado *Invalidada* y se conservan como histórico, y las alertas se generan de nuevo para la fecha corregida. Guardar la misma fecha de vencimiento no reinicia las alertas. *(SOL-03, Definido)*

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
La **corrección** (RF-15) rectifica un dato registrado por error: actualiza el documento, registra el evento "Modificación" con el valor anterior y el nuevo, recalcula el estado y, si cambia la fecha de vencimiento, reinicia las alertas (RN-04). No crea un registro de renovación. La **renovación** (RF-09) inicia un nuevo ciclo de vigencia: conserva las fechas anteriores en el registro de renovaciones (RN-10) y las alertas activas del ciclo anterior pasan a *Invalidada* como histórico (SOL-11). *(SOL-03)*

#### RN-14 — Copias digitales de respaldo (Definido, SOL-16)
- Formatos: PDF, JPG o PNG; tamaño máximo 10 MB por archivo; un documento puede tener varias copias.
- Suben copias el Administrador y el SEG responsable; consultan y descargan quienes pueden ver el documento.
- Las copias **no se eliminan ni se reemplazan**: forman parte del historial del documento. Cada subida registra el evento "Digitalización".
- Se guarda la huella SHA-256 de cada archivo: verifica la integridad del respaldo e impide subir dos veces el mismo archivo al mismo documento.
- Los archivos se guardan fuera del directorio público y solo se descargan con sesión iniciada.
- La vista previa (v1.1) muestra la copia dentro de la pantalla del documento con los mismos permisos que la descarga.

#### RN-15 — Avisos por correo (Definido, SOL-17)
- La revisión diaria, después de generar las alertas, envía un correo por cada alerta **pendiente** (activa y del ciclo actual) que todavía no se avisó, al correo del destinatario.
- Cada alerta se avisa **una sola vez**: se guarda la fecha del envío (`alertas.correo_enviado_at`). Repetir la revisión no reenvía.
- Si el envío falla, la alerta se genera igual, la revisión continúa y el aviso se reintenta en la siguiente revisión.
- No se envía correo a usuarios inactivos ni por alertas invalidadas.
- El correo lleva lo mismo que la alerta en el sistema (documento, cliente, umbral, vencimiento, días restantes) y un enlace al documento; no adjunta copias digitales (RNF-04).
- No hay recuperación de contraseña por correo: esa parte de SOL-05 se mantiene.

#### RN-13 — Contraseñas y sesión (Definido, SOL-05)
- La contraseña tiene al menos 8 caracteres e incluye letras y números.
- Tras 5 intentos fallidos de inicio de sesión con un mismo correo, el acceso se bloquea durante 15 minutos.
- La sesión expira a las 8 horas.
- No hay recuperación por correo (no hay integraciones externas): el Administrador restablece la contraseña al editar el usuario, y cada usuario puede cambiar la suya. Restablecerla cierra las sesiones abiertas del usuario.
- El mensaje de error de inicio de sesión no revela qué dato es incorrecto ni si el usuario está inactivo.

---
## 4. REQUERIMIENTOS NO FUNCIONALES

Formato: **RNF-XX** (antes `NFR-00X`; NFR-002 = RNF-02).

| ID | Requisito | Categoría | Nivel | Observaciones |
|----|-----------|-----------|-------|---------------|
| RNF-01 | Las consultas de documentos con filtros, el detalle y el historial deberán responder en menos de 2 segundos con hasta 10 000 documentos y 20 usuarios simultáneos; la revisión diaria deberá terminar en menos de 5 minutos | Performance | IMPORTANTE | Índices sobre `fecha_vencimiento`, `estado`, `responsable_id` y `cliente_id` (`database/schema.sql`); paginación de 25 registros |
| RNF-02 | El sistema deberá implementar control de acceso por rol (RBAC) tanto en el frontend como en la API REST interna | Security | CRÍTICA | Una operación no permitida debe rechazarse en la API aunque se invoque directamente |
| RNF-03 | El sistema deberá estar disponible en horario laboral (lunes a sábado, 08:00–20:00) con una disponibilidad mensual ≥ 99 %; la revisión diaria de vencimientos se ejecutará todos los días aunque nadie inicie sesión, y la base de datos tendrá una copia de seguridad diaria | Availability | IMPORTANTE | Tarea programada a la 01:00 (RN-06); si una ejecución falla, la siguiente recupera el umbral más urgente (SOL-04). **Se mide con Uptime Kuma** sobre `GET /up` cada minuto, más un aviso de la revisión diaria y del respaldo (ver 7.3) |
| RNF-04 | El sistema deberá cumplir con normas de privacidad y protección de datos de clientes | Legal/Regulatory | CRÍTICA | Datos de clientes visibles solo para personal autorizado; contraseñas almacenadas cifradas (hash); política de contraseñas y sesión (RN-13) |
| RNF-05 | La interfaz deberá ser accesible para usuarios con conocimientos básicos de tecnología | Usability | IMPORTANTE | Interfaz con componentes de Quasar Framework |
| RNF-06 | Los datos de vigencia y vencimiento deberán ser consistentes y sin duplicidades | Data Integrity | CRÍTICA | Validación en registro, modificación y renovación (RN-09) |
| RNF-07 | El sistema deberá funcionar en los navegadores disponibles en el entorno académico | Compatibility | OPCIONAL | Navegadores compatibles con Vue 3 / Quasar |
| RNF-08 | Las sesiones y contraseñas deberán cumplir la política de seguridad: contraseñas de 8 caracteres o más con letras y números, guardadas con hash; bloqueo de 15 minutos tras 5 intentos fallidos; sesión que expira a las 8 horas | Security | CRÍTICA | Detalle en RN-13 (SOL-05) |
| RNF-09 | El sistema deberá registrar los eventos de seguridad (inicios de sesión exitosos y fallidos, bloqueos por intentos y accesos denegados) con fecha, usuario o correo intentado, IP y ruta, sin guardar contraseñas ni tokens; solo el Administrador los consulta | Security | ALTA | Proyecto Final: OWASP A09, ASVS V7.1–V7.2. HU-020 |
| RNF-10 | Toda respuesta de la API deberá incluir cabeceras de seguridad (nosniff, protección contra clickjacking, política de referer, CSP restrictiva y no-store en datos autenticados) y no revelar la tecnología del servidor | Security | ALTA | Proyecto Final: OWASP A02, ASVS V14.4, hallazgos DAST. HU-021 |
| RNF-11 | Al cambiar la contraseña, el sistema deberá cerrar las demás sesiones abiertas del usuario; el usuario podrá cerrar todas sus sesiones a la vez | Security | ALTA | Proyecto Final: ASVS V3.3.3 (L2), V2.1.x. HU-022 |

> Nota v0.8: RNF-01 (rendimiento) y RNF-03 (disponibilidad) ocupan los números que estaban libres desde la v0.4; RNF-08 formaliza como requisito la política de RN-13. Cobertura por categoría: seguridad (RNF-02, RNF-04, RNF-08), rendimiento (RNF-01), disponibilidad (RNF-03), usabilidad (RNF-05), integridad (RNF-06), compatibilidad (RNF-07).

---
## 5. REQUERIMIENTOS DE INTERFACES EXTERNAS

### 5.1 Interfaces de usuario
- **Tipo:** web, aplicación de página única (SPA) con Vue.js y Quasar Framework.
- **Usuarios:** Administrador, Personal de seguros, Responsable/supervisor.
- **Navegación:** menú lateral según rol, búsqueda rápida en la barra superior, panel de inicio (contadores por estado y documentos que vencen esta semana), listados con filtros, formularios de registro, panel de alertas y vista previa de las copias digitales.
- **Accesibilidad:** nivel básico con componentes de Quasar.
- **Restricciones:** el menú y las acciones visibles dependen del rol (sección 3.2).

### 5.2 Interfaces de hardware
No aplica.

### 5.3 Interfaces de software
- **API:** API REST interna entre el frontend Quasar y el backend Laravel; intercambio en formato JSON, autenticación por token (Laravel Sanctum). Fechas en formato ISO `AAAA-MM-DD`; los errores incluyen un mensaje en español y un `codigo` estable *(SOL-15)*.
- **Sistemas externos:** solo el servidor de correo saliente (SMTP) para los avisos de RF-18; se configura con `MAIL_*` en el `.env` del backend.
- **Base de datos:** PostgreSQL, accedida solo por el backend.

### 5.4 Interfaces de comunicación
- **HTTP/HTTPS:** HTTP en el entorno de desarrollo y HTTPS en producción.
- **TCP/IP:** aplicable a la comunicación cliente-servidor (navegador ↔ Apache/Laravel).
- **Seguridad de comunicaciones:** autenticación de la API y control de acceso por rol.
- **Restricciones de red:** la única comunicación externa es el envío de correo (SMTP, preferentemente con TLS) desde el servidor del backend.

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

#### 6.4.3 Tipos de documento *(asociado a RF-14)*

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
| Copias digitales | Opc. | Una o varias, en `archivos_documento` (6.4.9, RF-17) |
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
| Fecha del aviso por correo | Auto | Vacía hasta que se envía el correo; se escribe una sola vez (RF-18, RN-15) |
| Leída | — | **Fuera de la v1** (SOL-14) |

#### 6.4.7 Historial de estados *(inferencia necesaria para RF-10)*

| Campo | Tipo de campo | Observación |
|---|---|---|
| ID | Auto | |
| Documento | Auto | |
| Evento | Auto | Registro, cambio de estado, renovación, reasignación, modificación, digitalización |
| Estado anterior / estado nuevo | Auto | |
| Usuario (o "Sistema") | Auto | |
| Fecha y hora | Auto | |
| Detalle | Auto | |

#### 6.4.9 Archivos de documento *(RF-17, SOL-16)*

| Campo | Tipo de campo | Observación |
|---|---|---|
| ID | Auto | |
| Documento | Obl. | Documento al que respalda |
| Nombre original | Auto | Nombre del archivo subido |
| Tipo | Auto | PDF, JPG o PNG |
| Tamaño | Auto | Máximo 10 MB |
| Huella SHA-256 | Auto | Integridad y control de duplicados |
| Descripción | Opc. | Ej.: "Póliza firmada por el cliente" |
| Usuario que lo subió | Auto | |
| Fecha y hora | Auto | |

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
| RF-01 a RF-12 | ✓ | ✓ | ✓ | ✓ |
| RF-13 a RF-18 | ✓ | ✓ | ✓ | ✓ |
| RNF-02, RNF-06, RNF-08 | ✓ | ✓ | — | ✓ |
| RNF-01 | ✓ | Prueba de carga en el servidor | — | ✓ |
| RNF-03 | ✓ | Monitoreo continuo con Uptime Kuma (7.3) | ✓ | ✓ |
| RNF-04, RNF-05, RNF-07 | ✓ | Por definir | ✓ | ✓ |

### 7.2 Criterios de aceptación
Formato: **DADO QUE... CUANDO... ENTONCES...**

- **RF-01:** DADO QUE el administrador ha iniciado sesión, CUANDO registra un usuario con los campos obligatorios y un rol ADM, SEG o SUPER, ENTONCES el usuario queda registrado como activo y puede iniciar sesión con los permisos de su rol.
- **RF-02:** DADO QUE el administrador ha iniciado sesión, CUANDO registra un cliente natural o jurídico con sus campos obligatorios, ENTONCES el cliente queda disponible en búsquedas y reportes, sin acceso al sistema.
- **RF-03:** DADO QUE un usuario SEG ha iniciado sesión, CUANDO registra un documento con tipo, cliente y fechas válidas, ENTONCES el sistema lo almacena, lo asigna al usuario que lo registró como responsable y calcula su estado según la fecha de vencimiento.
- **RF-04:** DADO QUE se registra un documento, CUANDO la fecha de vencimiento es anterior o igual a la de vigencia, ENTONCES el sistema rechaza el registro.
- **RF-05:** DADO QUE existen documentos en distintos estados, CUANDO un usuario autorizado filtra por estado, tipo, fecha, cliente o responsable, ENTONCES el sistema muestra solo los documentos que cumplen los filtros y que su rol puede ver.
- **RF-06:** DADO QUE un documento vence en 31 días, CUANDO se registra o consulta, ENTONCES su estado es "Vigente"; con 30 días o menos (incluido el día del vencimiento) es "Próximo a vencer"; con la fecha superada es "Vencido".
- **RF-07:** DADO QUE el sistema ejecuta la revisión diaria, CUANDO un documento está exactamente a 30, 15 o 7 días de vencer, ENTONCES identifica el umbral alcanzado; y CUANDO su fecha de vencimiento fue superada, ENTONCES su estado pasa a "Vencido". Si la revisión no se ejecutó el día de un umbral, la siguiente ejecución genera una sola vez la alerta del umbral más urgente alcanzado (RN-06).
- **RF-08:** DADO QUE un documento alcanzó un umbral (30, 15 o 7 días), CUANDO se generan las alertas, ENTONCES se crea una única alerta para el responsable en ese umbral y ciclo de vigencia, visible también para el supervisor y el administrador.
- **RF-09:** DADO QUE un documento está "Próximo a vencer" o "Vencido", CUANDO el responsable o el administrador registra una renovación con fechas válidas, ENTONCES se actualizan las fechas, se recalcula el estado, se guardan las fechas anteriores y se inicia un nuevo ciclo de alertas.
- **RF-10:** DADO QUE un documento tuvo cambios de estado y renovaciones, CUANDO un usuario autorizado consulta su historial, ENTONCES ve todos los eventos en orden cronológico sin poder modificarlos.
- **RF-11:** DADO QUE el supervisor ha iniciado sesión, CUANDO genera el reporte "Por responsable", ENTONCES ve los documentos agrupados por usuario SEG con su estado.
- **RF-12:** DADO QUE un usuario SUPER ha iniciado sesión, CUANDO intenta modificar un documento (desde la interfaz o invocando la API), ENTONCES el sistema rechaza la operación; y un cliente no puede iniciar sesión.
- **RF-13:** DADO QUE un documento está asignado a un usuario SEG, CUANDO el administrador lo reasigna a otro usuario SEG activo, ENTONCES el nuevo responsable pasa a recibir sus alertas (incluidas las pendientes del ciclo actual), puede consultar el historial completo del documento y la reasignación queda en el historial.
- **RF-14:** DADO QUE el administrador crea un tipo de documento nuevo, CUANDO un usuario SEG registra un documento, ENTONCES puede seleccionar ese tipo; un tipo inactivo no aparece para nuevos registros.
- **RF-15:** DADO QUE un usuario SEG es responsable de un documento, CUANDO modifica sus datos con valores válidos, ENTONCES el sistema guarda los cambios, recalcula el estado si cambió la fecha y registra la modificación en el historial; si cambió la fecha de vencimiento, invalida las alertas pendientes que ya no corresponden y reinicia la programación de alertas, y si se guarda la misma fecha no reinicia las alertas.
- **RF-16:** DADO QUE el administrador desactiva un usuario SEG, CUANDO ese usuario intenta iniciar sesión, ENTONCES el acceso es denegado y no puede ser asignado como responsable. DADO QUE un usuario SEG tiene documentos asignados, CUANDO el administrador intenta desactivarlo, ENTONCES el sistema no completa la desactivación hasta que sus documentos se reasignen.
- **RF-17:** DADO QUE un SEG es responsable de un documento, CUANDO sube un PDF de 2 MB, ENTONCES la copia queda asociada al documento con su huella SHA-256, el historial registra "Digitalización" y el Supervisor puede descargarla. DADO QUE se sube un archivo de otro formato o de más de 10 MB, ENTONCES se rechaza. DADO QUE el archivo ya fue subido al mismo documento, ENTONCES se rechaza como duplicado. DADO QUE un usuario puede ver el documento, CUANDO abre la vista previa de una copia, ENTONCES la ve en la misma pantalla sin descargarla.
- **RF-18:** DADO QUE un documento de Ana vence en 15 días, CUANDO se ejecuta la revisión diaria, ENTONCES se genera la alerta de 15 días y Ana recibe un correo con el documento, el cliente, la fecha y los días restantes; si la revisión se repite el mismo día, no recibe un segundo correo; si el servidor de correo falla, la alerta se genera igual y el correo se envía en la siguiente revisión.

### 7.3 Cómo se mide RNF-03 (disponibilidad)

RNF-03 tiene tres partes y cada una se mide por separado. La herramienta es **Uptime Kuma**: un monitor de código abierto y gratuito que se instala en un equipo distinto del servidor del sistema (si se instala en el mismo, no detecta cuando el servidor se apaga).

| Parte de RNF-03 | Qué se mide | Monitor en Uptime Kuma | Meta |
|---|---|---|---|
| Disponibilidad en horario laboral | Que la API responda `200` en `GET /up` (endpoint de salud de Laravel). `/up` también consulta PostgreSQL (`AppServiceProvider`): si la base no responde, devuelve `500` y cuenta como caída | Monitor **HTTP(s)** cada 60 s, con tiempo de espera de 10 s; ventana de mantenimiento fuera de lunes a sábado 08:00–20:00 para que solo cuente el horario laboral | ≥ 99 % al mes |
| Revisión diaria aunque nadie inicie sesión | Que `documentos:revisar-vencimientos` termine bien cada día | Monitor **Push** (latido): el programador de Laravel avisa a la URL del monitor al terminar con éxito (`pingOnSuccessIf` en `routes/console.php`, variable `MONITOR_REVISION_URL`). Si no llega el aviso en 25 horas, el monitor alerta | 100 % de los días |
| Copia de seguridad diaria | Que el respaldo de la base (`pg_dump`) y de la carpeta de copias digitales termine bien | Otro monitor **Push**: el script de respaldo llama a su URL solo si `pg_dump` terminó sin error | 100 % de los días |

**Cálculo de la disponibilidad mensual:**

```
disponibilidad = minutos con respuesta 200 en horario laboral / minutos de horario laboral del mes × 100
```

Un mes tiene unos 26 días hábiles de lunes a sábado × 12 horas = **312 horas (18 720 minutos)**. El 99 % permite como máximo **187 minutos (unas 3 horas)** de caída al mes en horario laboral. Uptime Kuma muestra el porcentaje y la lista de caídas; a fin de mes se anota el valor en el informe de operación. Si baja del 99 %, se revisa la causa de cada caída registrada.

**Por qué así:** el monitor está fuera del servidor y mide lo que ve el usuario (la API responde y la base contesta), no solo que el proceso esté encendido. Los dos monitores Push convierten "algo que no pasó" (la revisión o el respaldo no corrieron) en una alerta visible, que de otro modo nadie notaría hasta que falte una alerta de vencimiento.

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
| Acceso no controlado a la información | Restringir el sistema a personal autorizado | Registro de usuarios | RF-01 | 7.2 RF-01 | Prueba de registro e inicio de sesión |
| Información de clientes dispersa | Centralizar los datos de clientes | Registro de clientes | RF-02 | 7.2 RF-02 | Prueba de registro y búsqueda |
| Control documental disperso | Centralizar los documentos | Registro de documentos | RF-03 | 7.2 RF-03 | Prueba de inserción y consulta |
| Fechas no controladas | Controlar vigencia y vencimiento | Registro de fechas | RF-04 | 7.2 RF-04 | Prueba de validación de fechas |
| Dificultad para localizar documentos | Consultar rápidamente | Consulta con filtros | RF-05 | 7.2 RF-05 | Prueba de filtros por rol |
| Estado de documentos desconocido | Conocer el estado actual | Cálculo de estado | RF-06 | 7.2 RF-06 | Prueba con 31, 30, 0 y −1 días |
| Vencimientos no detectados | Detectar vencimientos a tiempo | Identificación de umbrales | RF-07 | 7.2 RF-07 | Prueba con fechas a 30, 15 y 7 días |
| Renovaciones tardías | Avisar con anticipación | Alertas de vencimiento | RF-08 | 7.2 RF-08 | Prueba de no duplicidad por ciclo |
| Renovaciones sin registro | Mantener vigentes los documentos | Renovaciones | RF-09 | 7.2 RF-09 | Prueba de renovación y nuevo ciclo |
| Falta de trazabilidad | Conocer la trayectoria del documento | Historial | RF-10 | 7.2 RF-10 | Inspección del historial |
| Falta de supervisión | Supervisar la situación general | Reportes | RF-11 | 7.2 RF-11 | Demostración de reportes |
| Acceso no controlado a la información | Proteger datos de clientes | Control de acceso RBAC | RF-12 | 7.2 RF-12 | Prueba de permisos en interfaz y API |
| Documentos sin responsable | Garantizar seguimiento continuo | Reasignación | RF-13 | 7.2 RF-13 | Prueba de reasignación |
| Tipos de documento fijos | Adaptar el sistema a nuevos tipos | Gestión de tipos | RF-14 | 7.2 RF-14 | Prueba de alta y desactivación |
| Errores de registro sin corrección | Mantener datos correctos | Modificación de documentos | RF-15 | 7.2 RF-15 | Prueba de modificación e historial |
| Personal que deja la empresa | Mantener usuarios y clientes actualizados | Gestión de usuarios y clientes | RF-16 | 7.2 RF-16 | Prueba de desactivación |
| Documentos físicos sin respaldo | Conservar una copia digital de cada documento | Digitalización | RF-17 | 7.2 RF-17 | Prueba de subida, descarga e integridad |
| Alertas que nadie ve si no entra al sistema | Avisar al responsable aunque no inicie sesión | Avisos por correo | RF-18 | 7.2 RF-18 | Prueba de envío único y de reintento |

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
| R-06 | Errores o supuestos no validados introducidos por las herramientas de IA usadas en la especificación | Media | Alta | Revisión de cada artefacto por el estudiante, hallazgos BDD y bitácora (`docs/bitacora-ia.md`) |
| R-07 | Pérdida o alteración de las copias digitales (falla del disco, borrado accidental) | Baja | Alta | Archivos fuera del directorio público y sin opción de borrado (RN-14); huella SHA-256 para detectar alteraciones; copia de seguridad diaria de la carpeta de archivos junto con la base de datos (RNF-03) |

---
## 10. INFORMACIÓN PENDIENTE

El PRD v0.5 fue **aprobado tal cual** por el estudiante el 2026-12-01: se incorporan RF-13 a RF-16, la matriz RBAC, las reglas de negocio y los campos de la sección 6.4. La base de datos es **PostgreSQL** (cambio de MySQL decidido el 2026-12-01 al definir el modelo de datos).

Todos los puntos que estaban **Por confirmar** quedaron resueltos (v0.7, 2026-12-02):

1. ~~Si el Personal de seguros puede consultar documentos de otros responsables~~ — **Resuelto (SOL-01):** solo sus documentos asignados.
2. ~~El archivo adjunto PDF~~ — Fuera de la v1 en SOL-14; **incorporado en la v0.9** como digitalización de documentos a pedido del docente (SOL-16, RF-17).
3. ~~La recuperación de alertas omitidas~~ — **Resuelto (SOL-04, RN-06).**
4. ~~La exportación a Excel/PDF~~ — **Fuera de la v1 (SOL-14).**
5. ~~Marcar alertas como leídas~~ — **Fuera de la v1 (SOL-14).**
6. ~~El bloqueo inmediato de acceso~~ — **Fuera de la v1 (SOL-09).**
7. ~~La reasignación masiva~~ — **Incorporada (SOL-13, RF-13).**
8. ~~Política de contraseñas~~ — **Definida (SOL-05, RN-13).**

Siguen por definir, sin efecto en la funcionalidad: el hardware y el servidor de despliegue, y la política de eliminación de datos (hoy se desactiva en lugar de eliminar).

---
## 11. MATRIZ DE TRAZABILIDAD COMPLETA

| Requirement ID | Type | Description | Priority | Status | Traces To Problem |
|----------------|------|-------------|----------|--------|-------------------|
| RF-01 | Functional | Registro de usuarios con rol y estado | CRÍTICA | Definido | Acceso no controlado |
| RF-02 | Functional | Registro de clientes naturales o jurídicos | CRÍTICA | Definido | Información de clientes dispersa |
| RF-03 | Functional | Registro de documentos con tipo, cliente y responsable | CRÍTICA | Definido | Control documental disperso |
| RF-04 | Functional | Registro de fechas de vigencia y vencimiento | CRÍTICA | Definido | Fechas no controladas |
| RF-05 | Functional | Consulta con filtros por tipo, estado, fecha, cliente y responsable | ALTA | Definido | Dificultad para localizar documentos |
| RF-06 | Functional | Cálculo automático de estado | CRÍTICA | Definido | Estado desconocido |
| RF-07 | Functional | Identificación de umbrales 30/15/7 y vencidos | CRÍTICA | Definido | Vencimientos no detectados |
| RF-08 | Functional | Alertas sin duplicidad por umbral y ciclo | CRÍTICA | Definido | Renovaciones tardías |
| RF-09 | Functional | Registro de renovaciones | ALTA | Definido | Renovaciones sin registro |
| RF-10 | Functional | Historial de estados y renovaciones | ALTA | Definido | Falta de trazabilidad |
| RF-11 | Functional | Reportes (general, por estado, renovaciones, responsable, cliente) | BAJA | Definido | Falta de supervisión |
| RF-12 | Functional | Control de acceso RBAC; sin acceso para clientes | CRÍTICA | Definido | Acceso no controlado |
| RF-13 | Functional | Reasignación de responsable | ALTA | Definido | Documentos sin responsable |
| RF-14 | Functional | Gestión de tipos de documento | ALTA | Definido | Tipos de documento fijos |
| RF-15 | Functional | Modificación de documentos | ALTA | Definido | Errores de registro sin corrección |
| RF-16 | Functional | Edición y activación/desactivación de usuarios y clientes | ALTA | Definido | Personal que deja la empresa |
| RF-17 | Functional | Digitalización de documentos (copias de respaldo) | ALTA | Definido (v0.9) | Documentos físicos sin respaldo |
| RF-18 | Functional | Avisos por correo de las alertas de vencimiento | MEDIA | Definido (v1.1) | Alertas que nadie ve si no entra al sistema |
| RNF-01 | Non-functional | Rendimiento de consultas y revisión diaria | IMPORTANTE | Definido (v0.8) | - |
| RNF-02 | Non-functional | RBAC en interfaz y API | CRÍTICA | Definido | - |
| RNF-03 | Non-functional | Disponibilidad en horario laboral y revisión diaria | IMPORTANTE | Definido (v0.8) | - |
| RNF-04 | Non-functional | Privacidad y protección de datos | CRÍTICA | Definido | - |
| RNF-05 | Non-functional | Interfaz accesible con Quasar | IMPORTANTE | Definido | - |
| RNF-06 | Non-functional | Datos de vigencia consistentes y sin duplicidad | CRÍTICA | Definido | - |
| RNF-07 | Non-functional | Compatibilidad con navegadores | OPCIONAL | Definido | - |
| RNF-08 | Non-functional | Contraseñas, bloqueo y expiración de sesión | CRÍTICA | Definido (v0.8) | - |

---
## 12. CONTROL DE CAMBIOS (v0.4 → v0.5)

| # | Sección | Cambio | Origen |
|---|---------|--------|--------|
| 1 | 1.2, 3.3 RN-01 | Estados redefinidos: Vigente (> 30 días), Próximo a vencer (0–30), Vencido (superada). Se corrige la contradicción "Vigente (30/15/7 días antes)" | `arreglo.md` §1 |
| 2 | 3.3 RN-02, 7.2 RF-03 | El estado se calcula al registrar, consultar o renovar; se elimina "estado inicial siempre Vigente" | `arreglo.md` §1, §5 |
| 3 | 3.3 RN-03, RN-04 | Alertas separadas de los estados; sin duplicados por umbral y ciclo de vigencia | `arreglo.md` §1, §6.1 |
| 4 | 3.3 RN-05, RN-07; RF-03, RF-08 | Responsable asignado a cada documento (por defecto quien lo registra); supervisor y administrador ven todas las alertas | `arreglo.md` §2 |
| 5 | 3.2 | Matriz RBAC completa; ya no hay permisos del ADM pendientes | `arreglo.md` §3 |
| 6 | 2.3 | Se elimina "creación y aprobación" del ADM (no existe flujo de aprobación) | `arreglo.md` §5 |
| 7 | 6.4 | Campos de usuarios, clientes, documentos y renovaciones (aprobados); se añaden tipos de documento, alertas e historial por ser necesarios para las reglas | `arreglo.md` §4 |
| 8 | 6.5, RF-11 | Siete reportes definidos; exportación a Excel/PDF por confirmar | `arreglo.md` §4 |
| 9 | 2.1, 2.4, 5.1, 6.2, RNF-05, RNF-07 | Frontend Bootstrap → Vue.js con Quasar Framework | `arreglo.md` §5, §6.6 |
| 10 | 2.4, 5.3 | "No habrá APIs" → API REST interna Laravel ↔ Quasar, sin integraciones externas | `arreglo.md` §5 |
| 11 | 5.4 | HTTP en desarrollo y HTTPS en producción; TCP/IP aplicable | `arreglo.md` §5 |
| 12 | 3.1 | Nuevos RF-13 a RF-16 con justificación, aprobados | `arreglo.md` §6.8 |
| 13 | 3.3 RN-06, 2.5, 6.2, R-05 | Revisión diaria automática (programador de tareas de Laravel) para generar alertas | Inferencia necesaria |
| 14 | 7.2, Apéndice C, sección 11 | Criterios de aceptación para todos los FR y matriz de trazabilidad completa | `arreglo.md` §5, §6.7 |
| 15 | 10 | Se elimina "No existen vacíos críticos"; se listan los puntos pendientes de validación | `arreglo.md` §5 |
| 16 | RNF-02, RNF-04 | RBAC también en la API; contraseñas cifradas | Inferencia (API REST interna) |
| 17 | 2.4, 2.5, 5.3, 6.2, 10 | Base de datos MySQL → PostgreSQL | Decisión del estudiante (2026-12-01) al definir el modelo ER/BD |

Identificadores RF-01 a RF-12 y NFR existentes: **conservados sin renumerar**.

### 12.1 Control de cambios (v0.5 → v0.6)

Origen: `docs/agentes/04 solucion.md` (definiciones del estudiante, 2026-12-01), que resuelve los hallazgos H-01, H-02, H-03 y H-07 de `BDD/HALLAZGOS_BDD.md`.

| # | Decisión | Sección | Cambio |
|---|---|---|---|
| 1 | SOL-01 | 3.2, sección 10 | El SEG solo consulta y ve el historial de sus documentos asignados; el nuevo responsable ve el historial completo tras una reasignación |
| 2 | SOL-02 | 1.5, RN-05, RN-11, 6.4.6, 7.2 RF-13/RF-16, Apéndice B | No se desactiva a un SEG con documentos asignados; las alertas pendientes pasan al nuevo responsable; el bloqueo excepcional queda como propuesta |
| 3 | SOL-03 | 1.5, RN-04, RN-12 (nueva), 6.4.6, 7.2 RF-15 | La corrección efectiva del vencimiento invalida las alertas pendientes y reinicia la programación; la misma fecha no reinicia; corrección ≠ renovación |
| 4 | SOL-04 | RN-06, 7.2 RF-07, R-03, sección 10 | Recuperación idempotente del umbral más urgente alcanzado, sin alertas obsoletas |

Identificadores existentes conservados; se añade RN-12.

---

### 12.2 Control de cambios (v0.6 → v0.7)

Origen: `docs/agentes/04 solucion_2.md` (aprobado por el estudiante, 2026-12-02), que cierra los hallazgos H-04 a H-06, H-09, H-10, H-12, H-15 y N-01 a N-05.

| # | Decisión | Sección | Cambio |
|---|---|---|---|
| 1 | SOL-05 | RN-13 (nueva), RNF-04 | Política de contraseñas, bloqueo por intentos fallidos y expiración de sesión |
| 2 | SOL-06 | RN-11 | Ni el propio ADM ni el último ADM se desactivan; un SEG con documentos no cambia de rol |
| 3 | SOL-07 | RN-09 | La renovación exige un vencimiento posterior al actual |
| 4 | SOL-08 | RN-02 | Autor "Sistema" en los cambios de estado por paso del tiempo |
| 5 | SOL-09 | RN-11, 10 | Bloqueo excepcional fuera de la v1 |
| 6 | SOL-10 | RN-06 | Confirmada la alerta para documentos que entran ya dentro de un umbral |
| 7 | SOL-11 | RN-04, RN-12, 6.4.6 | Al renovar, las alertas activas del ciclo cerrado pasan a Invalidada |
| 8 | SOL-12 | RN-05 | El responsable anterior deja de ver las alertas del documento |
| 9 | SOL-13 | RF-13 | Reasignación masiva |
| 10 | SOL-14 | 6.4.4, 6.4.6, 6.5, 10 | PDF adjunto, exportación y alerta leída fuera de la v1 |
| 11 | SOL-15 | 5.3, 6.3 | Español, fechas ISO en la API y DD/MM/AAAA en la interfaz, códigos de error |

Identificadores existentes conservados; se añade RN-13.

### 12.3 Control de cambios (v0.7 → v0.8)

Origen: requisitos del documento *05A Segundo Parcial* (estructura del repositorio y formato de los entregables).

| # | Cambio | Sección |
|---|---|---|
| 1 | Identificadores `FR-0XX` → `RF-XX` y `NFR-00X` → `RNF-0X` en todos los artefactos (mismo número y contenido) | 3, 4 y todo el repositorio |
| 2 | Objetivos del producto con métricas de éxito medibles | 1.6 (nueva) |
| 3 | RNF-01 rendimiento, RNF-03 disponibilidad y RNF-08 seguridad de sesión | 4 |
| 4 | Riesgo R-06 por el uso de IA | 9 |
| 5 | Historias consolidadas en `docs/historias-usuario.md` con prioridad MoSCoW e INVEST | — |

---

### 12.4 Control de cambios (v0.8 → v0.9)

Origen: pedido del docente en la revisión del 2026-12-02: además de las alertas, el sistema debe permitir digitalizar los documentos y conservarlos como respaldo. Decisión registrada como SOL-16 (`docs/agentes/04 solucion_2.md`).

| # | Cambio | Sección |
|---|---|---|
| 1 | Nuevo requisito RF-17 Digitalización de documentos | 1.2, 3.1 |
| 2 | Nueva regla RN-14 Copias digitales de respaldo (formatos, tamaño, permisos, conservación, integridad) | 3.3 |
| 3 | Permisos de subir y descargar en la matriz RBAC | 3.2 |
| 4 | Datos de los archivos (6.4.9); el campo "Archivo adjunto (PDF)" de 6.4.4 deja de estar fuera de la v1 | 6.4 |
| 5 | Nuevo evento "Digitalización" en el historial | 6.4.7 |
| 6 | Objetivo OBJ-07 con métrica de respaldo digital | 1.6 |

### 12.5 Control de cambios (v0.9 → v1.0)

Origen: revisión del Segundo Parcial (2026-12-08). No cambia ningún requisito; agrega cómo se verifica RNF-03.

| # | Cambio | Sección |
|---|---|---|
| 1 | RNF-03: herramienta (Uptime Kuma), monitores, meta y fórmula de la disponibilidad mensual | 4, 7.1, 7.3 |
| 2 | `GET /up` comprueba también PostgreSQL; la revisión diaria avisa al monitor al terminar (`MONITOR_REVISION_URL`) | 7.3 |
| 3 | Las notas de decisiones SOL-01 a SOL-16 se movieron de `docs/bdd/` a `docs/agentes/` (ver `docs/bdd/HISTORIAL_CAMBIOS_BDD.md`) | 12.1 a 12.4 |
| 4 | HU-011 y HU-012 (8 SP) se dividieron en partes de 2 a 5 SP en `docs/historias-usuario.md`; los requisitos RF-11 y RF-12 no cambian | — |

### 12.6 Control de cambios (v1.0 → v1.1)

Origen: "Ideas para mejorar tu sistema" de la revisión del Segundo Parcial (2026-12-08). El estudiante pidió implementarlas todas (2026-12-09), incluido el correo, aunque contradice "sin integraciones externas": se registra como SOL-17.

| # | Cambio | Sección |
|---|---|---|
| 1 | Nuevo RF-18 y RN-15: avisos por correo de las alertas (SOL-17). Se admite el correo saliente como única integración externa | 1.2, 2.4, 3, 3.3, 5.3, 5.4 |
| 2 | RF-05: búsqueda rápida (también por nombre o CI/NIT del cliente) y panel de inicio con los documentos que vencen en 7 días | 3, 5.1 |
| 3 | RF-17: vista previa de la copia digital en la misma pantalla | 3, RN-14 |
| 4 | Nueva columna `alertas.correo_enviado_at` | 6.4, `database/schema.sql` |

**PRD v1.1 — ESTADO: APROBADO (2026-12-09)**

**PRD v1.0 — ESTADO: APROBADO (2026-12-08)**
Historias de usuario: HU-001 a HU-017 en `docs/historias-usuario.md` (HU-011 y HU-012 divididas). Trazabilidad: `docs/trazabilidad.md`.


### 12.7 Control de cambios (v1.1 → v1.2) — Proyecto Final

| Cambio | Motivo |
|---|---|
| RNF-09 Registro de eventos de seguridad (HU-020) | Modelado de amenazas (STRIDE: repudio) y OWASP A09: el sistema no registraba inicios de sesión fallidos ni accesos denegados. |
| RNF-10 Cabeceras de seguridad de la API (HU-021) | OWASP A02 y análisis dinámico (ZAP): las respuestas de la API no traían cabeceras de seguridad. |
| RNF-11 Cerrar las demás sesiones al cambiar la contraseña (HU-022) | ASVS 3.3.3: un token robado seguía sirviendo después de que la víctima cambiaba su contraseña. |

Las tres historias se implementaron con el sistema de agentes del Proyecto Final (`agents/`, evidencia en `evidencia/`).
