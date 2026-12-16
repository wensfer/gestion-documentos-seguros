# Trazabilidad entre artefactos

Conecta los requisitos del PRD (`docs/PRD.md`, v1.2), las historias de usuario (`docs/historias-usuario.md`), las entidades del modelo ER (`docs/modelo-er/`, `database/schema.sql`) y los escenarios BDD (`features/`).

La matriz detallada a nivel de criterio de aceptación y regla de negocio (CA ↔ RN ↔ escenario ↔ caso de prueba) está en `docs/bdd/MATRIZ_TRAZABILIDAD_BDD.md`.

## 1. Requisitos funcionales

| Requisito | Historia de usuario | Entidades involucradas | Escenario BDD |
|---|---|---|---|
| **RF-01** Registro de usuarios con rol | HU-001, HU-012 | `users` | `usuarios/HU-001-registrar-usuario.feature`: "BDD-001-01 Registrar un usuario con cada rol permitido" |
| **RF-02** Registro de clientes | HU-002 | `clientes` | `clientes/HU-002-registrar-cliente.feature`: "BDD-002-01 Registrar un cliente natural" |
| **RF-03** Registro de documentos con tipo, cliente y responsable | HU-003, HU-014 | `documentos`, `tipos_documento`, `clientes`, `users`, `historial_documentos` | `documentos/HU-003-registrar-documento.feature`: "BDD-003-01 El Personal de seguros registra una póliza y queda como responsable" *(ejecutado con Cucumber)* |
| **RF-04** Fechas de vigencia y vencimiento | HU-004 | `documentos` | `documentos/HU-004-registrar-fechas-vigencia-vencimiento.feature`: "BDD-004-01 Aceptar fechas coherentes" |
| **RF-05** Consulta con filtros, búsqueda rápida y panel de inicio | HU-005, HU-019 | `documentos`, `clientes`, `tipos_documento`, `users` | `consultas/HU-005-consultar-documentos.feature`: "BDD-005-01 Filtrar por estado", "BDD-005-12 Buscar con un solo texto" *(ejecutado con Cucumber)*; `consultas/HU-019-panel-de-inicio.feature`: "BDD-019-02 Mis documentos que vencen esta semana" *(ejecutado)* |
| **RF-06** Cálculo automático del estado | HU-006 | `documentos`, `historial_documentos` | `control-vigencia/HU-006-clasificar-documentos-estado.feature`: "BDD-006-01 Clasificar el documento según los días restantes" *(ejecutado con Cucumber)* |
| **RF-07** Identificar umbrales 30/15/7 y vencidos | HU-007 | `documentos`, `alertas` | `control-vigencia/HU-007-identificar-documentos-proximos-vencer.feature`: "BDD-007-01 Identificar un documento en un umbral exacto" |
| **RF-08** Alertas de vencimiento sin duplicados | HU-008 | `alertas`, `documentos`, `users` | `alertas/HU-008-generar-alertas-vencimiento.feature`: "BDD-008-01 Generar la alerta del umbral para el responsable", "BDD-008-03 No duplicar una alerta del mismo ciclo" *(ejecutados con Cucumber)* |
| **RF-09** Renovaciones | HU-009 | `renovaciones`, `documentos`, `alertas`, `historial_documentos` | `documentos/HU-009-actualizar-renovacion.feature`: "BDD-009-01 Renovar un documento próximo a vencer" *(ejecutado con Cucumber)* |
| **RF-10** Historial de estados y renovaciones | HU-010 | `historial_documentos`, `renovaciones`, `users` | `consultas/HU-010-consultar-historial-documentos.feature`: "BDD-010-01 Ver el historial completo en orden cronológico" |
| **RF-11** Reportes | HU-011 (HU-011.1, HU-011.2, HU-011.3) | `documentos`, `renovaciones`, `clientes`, `users` | `reportes/HU-011-generar-reportes.feature`: "BDD-011-01 Reporte general de documentos" |
| **RF-12** Control de acceso por rol (RBAC) | HU-012 (HU-012.1 inicio de sesión, HU-012.2 autorización) | `users` | `seguridad/HU-012-controlar-acceso-tipo-usuario.feature`: "BDD-012-01 Inicio de sesión correcto" *(ejecutado con Cucumber)*, "BDD-012-06 La API rechaza una operación no permitida invocada directamente" |
| **RF-13** Reasignación de responsable (individual y masiva) | HU-013 | `documentos`, `alertas`, `historial_documentos`, `users` | `documentos/HU-013-reasignar-responsable-documento.feature`: "BDD-013-01 Reasignar un documento a otro Personal de seguros activo", "BDD-013-08 Reasignar todos los documentos de un Personal de seguros" |
| **RF-14** Gestión de tipos de documento | HU-014 | `tipos_documento` | `configuracion/HU-014-gestionar-tipos-documento.feature`: "BDD-014-02 Crear un tipo de documento" |
| **RF-15** Modificación de documentos | HU-015 | `documentos`, `historial_documentos`, `alertas` | `documentos/HU-015-modificar-documento.feature`: "BDD-015-01 Corregir el número de póliza", "BDD-015-10 Corregir el vencimiento invalida las alertas pendientes y reinicia la programación" |
| **RF-16** Edición y desactivación de usuarios y clientes | HU-016 | `users`, `clientes` | `usuarios/HU-016-editar-desactivar-usuarios-clientes.feature`: "BDD-016-06 Desactivar un usuario" |
| **RF-17** Digitalización de documentos (copias de respaldo) | HU-017 | `archivos_documento`, `documentos`, `historial_documentos`, `users` | `documentos/HU-017-digitalizar-documentos.feature`: "BDD-017-01 Subir una copia en PDF" *(ejecutado con Cucumber)*, "BDD-017-05 Rechazar el mismo archivo dos veces", "BDD-017-09 Vista previa sin descargar el archivo" *(ejecutado)* |
| **RF-18** Avisos por correo de las alertas | HU-018 | `alertas` (`correo_enviado_at`), `users` | `alertas/HU-018-avisar-por-correo.feature`: "BDD-018-01 La revisión diaria envía el correo de la alerta al responsable", "BDD-018-02 Repetir la revisión el mismo día no reenvía el correo" *(ejecutados con Cucumber)* |

## 2. Requisitos no funcionales

| Requisito | Historia de usuario | Entidades involucradas | Escenario BDD / verificación |
|---|---|---|---|
| **RNF-01** Rendimiento (< 2 s con 10 000 documentos; revisión diaria < 5 min) | HU-005, HU-007 | `documentos` (índices de fecha, estado, responsable y cliente) | `consultas/HU-005-consultar-documentos.feature`: "BDD-005-01 Filtrar por estado" con medición de tiempo; prueba de carga con datos generados |
| **RNF-02** RBAC en interfaz y API | HU-012, HU-005, HU-009, HU-015 | `users` | `seguridad/HU-012-controlar-acceso-tipo-usuario.feature`: "BDD-012-06 La API rechaza una operación no permitida invocada directamente"; `consultas/HU-005-consultar-documentos.feature`: "BDD-005-08 El Personal de seguros solo ve sus documentos asignados" |
| **RNF-03** Disponibilidad y revisión diaria aunque nadie inicie sesión | HU-007, HU-008 | `documentos`, `alertas` | `control-vigencia/HU-007-identificar-documentos-proximos-vencer.feature`: "BDD-007-05 Recuperar un umbral omitido una sola vez" (una ejecución fallida no pierde alertas). Disponibilidad ≥ 99 %: monitoreo con Uptime Kuma sobre `GET /up` y avisos de la revisión diaria y del respaldo (PRD 7.3) |
| **RNF-04** Privacidad y protección de datos | HU-001, HU-002, HU-012, HU-016, HU-017 | `users`, `clientes`, `archivos_documento` | `usuarios/HU-001-registrar-usuario.feature`: "BDD-001-07 La contraseña no se muestra en el listado ni en el detalle"; `clientes/HU-002-registrar-cliente.feature`: "BDD-002-07 Registrar un cliente no crea un usuario"; `documentos/HU-017-digitalizar-documentos.feature`: "BDD-017-07 Consultar y descargar según el rol" |
| **RNF-05** Usabilidad | HU-012, HU-003 | `users` | `seguridad/HU-012-controlar-acceso-tipo-usuario.feature`: "BDD-012-05 Menú según el rol"; mensajes de validación en español en los escenarios negativos (p. ej. "BDD-003-06 Rechazar una póliza sin número de póliza") |
| **RNF-06** Datos de vigencia consistentes y sin duplicados | HU-003, HU-004, HU-009, HU-015 | `documentos`, `renovaciones` | `documentos/HU-003-registrar-documento.feature`: "BDD-003-09 Rechazar un documento del mismo tipo, cliente y fechas"; `documentos/HU-004-registrar-fechas-vigencia-vencimiento.feature`: "BDD-004-02 Rechazar fechas incoherentes" |
| **RNF-07** Compatibilidad con navegadores | HU-005, HU-012 | — (requisito de la interfaz) | Verificación por demostración: los escenarios de interfaz ("BDD-012-05 Menú según el rol", "BDD-011-09 El reporte se consulta en pantalla y se imprime desde el navegador") se recorren en Chrome, Edge y Firefox |
| **RNF-08** Contraseñas, bloqueo y expiración de sesión | HU-012, HU-001 | `users`, `personal_access_tokens` (técnica de Laravel) | `seguridad/HU-012-controlar-acceso-tipo-usuario.feature`: "BDD-012-09 Cinco intentos fallidos bloquean el acceso durante 15 minutos", "BDD-012-10 La sesión expira a las 8 horas", "BDD-012-11 La contraseña cumple la política mínima" |
| **RNF-09** Registro de eventos de seguridad | HU-020 | `eventos_seguridad`, `users` | `seguridad/HU-020-registrar-eventos-seguridad.feature`: BDD-020-01 a 05 |

## 3. Comprobación de consistencia

### 3.1 Cada entidad responde a un requisito

| Entidad | Requisitos que la justifican |
|---|---|
| `users` | RF-01, RF-03 (responsable), RF-08 (destinatario), RF-12, RF-13, RF-16, RF-17 (quién subió), RNF-08 |
| `clientes` | RF-02, RF-03, RF-05, RF-11, RF-16 |
| `tipos_documento` | RF-03, RF-14 |
| `documentos` | RF-03 a RF-07, RF-09, RF-11, RF-13, RF-15 |
| `renovaciones` | RF-09, RF-10, RF-11 |
| `alertas` | RF-07, RF-08, RF-09, RF-13, RF-15, RF-18 |
| `historial_documentos` | RF-06, RF-10, RF-13, RF-15, RF-17 |
| `archivos_documento` | RF-17 |
| `eventos_seguridad` | RNF-09 |

### 3.2 Cada historia tiene escenarios

| HU | MoSCoW | Archivo `.feature` | Escenarios |
|---|---|---|---|
| HU-001 | Must | `usuarios/HU-001-registrar-usuario.feature` | 8 |
| HU-002 | Must | `clientes/HU-002-registrar-cliente.feature` | 8 |
| HU-003 | Must | `documentos/HU-003-registrar-documento.feature` | 12 |
| HU-004 | Must | `documentos/HU-004-registrar-fechas-vigencia-vencimiento.feature` | 5 |
| HU-005 | Should | `consultas/HU-005-consultar-documentos.feature` | 13 |
| HU-006 | Must | `control-vigencia/HU-006-clasificar-documentos-estado.feature` | 4 |
| HU-007 | Must | `control-vigencia/HU-007-identificar-documentos-proximos-vencer.feature` | 7 |
| HU-008 | Must | `alertas/HU-008-generar-alertas-vencimiento.feature` | 9 |
| HU-009 | Should | `documentos/HU-009-actualizar-renovacion.feature` | 10 |
| HU-010 | Should | `consultas/HU-010-consultar-historial-documentos.feature` | 8 |
| HU-011 (011.1 · 011.2 · 011.3) | Could | `reportes/HU-011-generar-reportes.feature` (etiquetas `@HU-011.1`…) | 9 |
| HU-012 (012.1 · 012.2) | Must | `seguridad/HU-012-controlar-acceso-tipo-usuario.feature` (etiquetas `@HU-012.1`…) | 11 |
| HU-013 | Should | `documentos/HU-013-reasignar-responsable-documento.feature` | 9 |
| HU-014 | Should | `configuracion/HU-014-gestionar-tipos-documento.feature` | 8 |
| HU-015 | Should | `documentos/HU-015-modificar-documento.feature` | 12 |
| HU-016 | Should | `usuarios/HU-016-editar-desactivar-usuarios-clientes.feature` | 14 |
| HU-017 | Must | `documentos/HU-017-digitalizar-documentos.feature` | 9 |
| HU-018 | Could | `alertas/HU-018-avisar-por-correo.feature` | 4 |
| HU-019 | Should | `consultas/HU-019-panel-de-inicio.feature` | 3 |
| HU-020 | Should | `seguridad/HU-020-registrar-eventos-seguridad.feature` | 5 |
| HU-021 | Must | `seguridad/HU-021-cabeceras-seguridad.feature` | 4 (+2 ejemplos del esquema) |
| HU-022 | Should | `seguridad/HU-022-cerrar-otras-sesiones.feature` | 3 |
| **Total** | | 22 archivos | **175** |

### 3.3 Resultado

- **Requisitos sin historia:** ninguno (RF-01 a RF-18 y RNF-01 a RNF-11).
- **Historias sin escenario:** ninguna. Las historias *Must* y las restantes tienen escenarios de caso feliz y de error o borde; las partes de HU-011 y HU-012 se identifican por etiqueta.
- **Entidades sin requisito:** ninguna. Las tablas técnicas de Laravel (`sessions`, `cache`, `jobs`, `personal_access_tokens`…) no son entidades del negocio y no forman parte del modelo ER (ver `docs/modelo-er/diccionario-datos.md`).

## 4. Matriz de trazabilidad completa (Proyecto Final)

Une cada requisito con su historia, sus escenarios, sus pruebas automatizadas, los commits que lo implementan y las revisiones de seguridad y calidad. Las historias HU-001 a HU-019 se implementaron antes del ciclo de agentes: su revisión de seguridad y calidad la hacen las herramientas del pipeline (SAST, SCA, PHPStan, jscpd, ESLint) y la estudiante. Las historias HU-020 a HU-022 pasan por el ciclo completo de agentes, con revisor de seguridad y de calidad propios y aprobación humana. **E2E-0n** son los casos de `tests/e2e/flujos-criticos.spec.mjs`; **k6** es `tests/performance/consulta-documentos.k6.js`.

| Requisito | Historia | Escenario BDD | Pruebas | Commit/PR | Revisión seguridad | Revisión calidad | Estado |
|---|---|---|---|---|---|---|---|
| RF-01 | HU-001 | BDD-001-01 a 08 | `tests/integration/Api/UsuariosClientesTiposApiTest.php` | `f62a9fe`, `c10a750` | Herramientas: Semgrep 0, SCA 0 tras SEC-01 (`fdeaa58`); revisión humana | PHPStan sin avisos nuevos, jscpd 1,52 %, ESLint 0 | Integrada |
| RF-02 | HU-002 | BDD-002-01 a 08 | `tests/integration/Api/UsuariosClientesTiposApiTest.php` | `f62a9fe`, `c10a750` | Herramientas: Semgrep 0, SCA 0 tras SEC-01 (`fdeaa58`); revisión humana | PHPStan sin avisos nuevos, jscpd 1,52 %, ESLint 0 | Integrada |
| RF-03 | HU-003 | BDD-003-01 a 12 | `tests/integration/Api/DocumentosApiTest.php`, `tests/unit/DocumentoPolicyTest.php`, E2E-03 | `f62a9fe`, `f2e4061` | Herramientas: Semgrep 0, SCA 0 tras SEC-01 (`fdeaa58`); revisión humana | PHPStan sin avisos nuevos, jscpd 1,52 %, ESLint 0 | Integrada |
| RF-04 | HU-004 | BDD-004-01 a 05 | `tests/integration/Api/DocumentosApiTest.php` | `f62a9fe`, `c10a750` | Herramientas: Semgrep 0, SCA 0 tras SEC-01 (`fdeaa58`); revisión humana | PHPStan sin avisos nuevos, jscpd 1,52 %, ESLint 0 | Integrada |
| RF-05 | HU-005 | BDD-005-01 a 13 | `tests/integration/Api/DocumentosApiTest.php`, `tests/integration/Api/MejorasRevisionApiTest.php`, E2E-07, k6 | `f62a9fe`, `c50d46d` | Herramientas: Semgrep 0, SCA 0 tras SEC-01 (`fdeaa58`); revisión humana | PHPStan sin avisos nuevos, jscpd 1,52 %, ESLint 0 | Integrada |
| RF-06 | HU-006 | BDD-006-01 a 04 | `tests/unit/EstadoDocumentoTest.php`, `tests/integration/RevisionVencimientosTest.php` | `f62a9fe`, `f2e4061` | Herramientas: Semgrep 0, SCA 0 tras SEC-01 (`fdeaa58`); revisión humana | PHPStan sin avisos nuevos, jscpd 1,52 %, ESLint 0 | Integrada |
| RF-07 | HU-007 | BDD-007-01 a 07 | `tests/unit/UmbralAlertaTest.php`, `tests/integration/RevisionVencimientosTest.php` | `f62a9fe` | Herramientas: Semgrep 0, SCA 0 tras SEC-01 (`fdeaa58`); revisión humana | PHPStan sin avisos nuevos, jscpd 1,52 %, ESLint 0 | Integrada |
| RF-08 | HU-008 | BDD-008-01 a 09 | `tests/unit/UmbralAlertaTest.php`, `tests/integration/RevisionVencimientosTest.php`, `tests/integration/Api/AlertasReportesApiTest.php` | `f62a9fe`, `f2e4061` | Herramientas: Semgrep 0, SCA 0 tras SEC-01 (`fdeaa58`); revisión humana | PHPStan sin avisos nuevos, jscpd 1,52 %, ESLint 0 | Integrada |
| RF-09 | HU-009 | BDD-009-01 a 10 | `tests/integration/Api/DocumentosApiTest.php` | `f62a9fe`, `f2e4061` | Herramientas: Semgrep 0, SCA 0 tras SEC-01 (`fdeaa58`); revisión humana | PHPStan sin avisos nuevos, jscpd 1,52 %, ESLint 0 | Integrada |
| RF-10 | HU-010 | BDD-010-01 a 08 | `tests/integration/Api/DocumentosApiTest.php` | `f62a9fe`, `c10a750` | Herramientas: Semgrep 0, SCA 0 tras SEC-01 (`fdeaa58`); revisión humana | PHPStan sin avisos nuevos, jscpd 1,52 %, ESLint 0 | Integrada |
| RF-11 | HU-011 | BDD-011-01 a 09 | `tests/integration/Api/AlertasReportesApiTest.php` | `f62a9fe`, `f2e4061` | Herramientas: Semgrep 0, SCA 0 tras SEC-01 (`fdeaa58`); revisión humana | PHPStan sin avisos nuevos, jscpd 1,52 %, ESLint 0 | Integrada |
| RF-12, RNF-02, RNF-08 | HU-012 | BDD-012-01 a 11 | `tests/integration/Api/AutenticacionApiTest.php`, `tests/unit/UsuarioTest.php`, E2E-01, E2E-02, E2E-04, E2E-05, E2E-06 | `f62a9fe`, `f2e4061` | Herramientas: Semgrep 0, SCA 0 tras SEC-01 (`fdeaa58`); revisión humana | PHPStan sin avisos nuevos, jscpd 1,52 %, ESLint 0 | Integrada |
| RF-13 | HU-013 | BDD-013-01 a 09 | `tests/integration/ReasignacionResponsableTest.php` | `f62a9fe`, `c10a750` | Herramientas: Semgrep 0, SCA 0 tras SEC-01 (`fdeaa58`); revisión humana | PHPStan sin avisos nuevos, jscpd 1,52 %, ESLint 0 | Integrada |
| RF-14 | HU-014 | BDD-014-01 a 08 | `tests/integration/Api/UsuariosClientesTiposApiTest.php`, `tests/integration/AlertaModeloTest.php` | `f62a9fe`, `c10a750` | Herramientas: Semgrep 0, SCA 0 tras SEC-01 (`fdeaa58`); revisión humana | PHPStan sin avisos nuevos, jscpd 1,52 %, ESLint 0 | Integrada |
| RF-15 | HU-015 | BDD-015-01 a 12 | `tests/integration/ModificacionDocumentoTest.php` | `f62a9fe`, `c10a750` | Herramientas: Semgrep 0, SCA 0 tras SEC-01 (`fdeaa58`); revisión humana | PHPStan sin avisos nuevos, jscpd 1,52 %, ESLint 0 | Integrada |
| RF-16 | HU-016 | BDD-016-01 a 14 | `tests/integration/EstadoUsuarioTest.php`, `tests/integration/Api/UsuariosClientesTiposApiTest.php` | `f62a9fe`, `c10a750` | Herramientas: Semgrep 0, SCA 0 tras SEC-01 (`fdeaa58`); revisión humana | PHPStan sin avisos nuevos, jscpd 1,52 %, ESLint 0 | Integrada |
| RF-17 | HU-017 | BDD-017-01 a 09 | `tests/integration/Api/DigitalizacionApiTest.php` | `1e03732`, `c50d46d` | Herramientas: Semgrep 0, SCA 0 tras SEC-01 (`fdeaa58`); revisión humana | PHPStan sin avisos nuevos, jscpd 1,52 %, ESLint 0 | Integrada |
| RF-18 | HU-018 | BDD-018-01 a 04 | `tests/integration/Api/MejorasRevisionApiTest.php` | `c50d46d` | Herramientas: Semgrep 0, SCA 0 tras SEC-01 (`fdeaa58`); revisión humana | PHPStan sin avisos nuevos, jscpd 1,52 %, ESLint 0 | Integrada |
| RF-05 | HU-019 | BDD-019-01 a 03 | `tests/integration/Api/MejorasRevisionApiTest.php`, E2E-01 | `c50d46d`, `7b2ad95` | Herramientas: Semgrep 0, SCA 0 tras SEC-01 (`fdeaa58`); revisión humana | PHPStan sin avisos nuevos, jscpd 1,52 %, ESLint 0 | Integrada |
| RNF-09 | HU-020 | BDD-020-01 a 05 | `tests/integration/Api/EventosSeguridadApiTest.php`, `EventosSeguridadBordesApiTest.php`, `EventosSeguridadDespliegueApiTest.php`; pasos en `features/step_definitions/eventos-seguridad.steps.js` (medición: PHPUnit 147/147, BDD 25/25) | `34dc7ca`, `0776c42`, `3e18540`, `7a8a133`; [PR #15](https://github.com/wensfer/gestion-documentos-seguros/pull/15) | APROBADO (iteración 2). Iteración 1 RECHAZADA por SEC-HU-020-1; corregidos SEC-HU-020-1 y 2. Abiertos sin bloqueo: SEC-HU-020-3 y 4 (BAJA), 5 y 6 (INFORMATIVA) | APROBADO (iteración 2): 7 métricas locales cumplen; 9 se miden en el pipeline | Aprobada por la estudiante (2026-12-16); [PR #15](https://github.com/wensfer/gestion-documentos-seguros/pull/15) |
| RNF-10 | HU-021 | BDD-021-01 a 04 | `tests/integration/Api/CabecerasSeguridadApiTest.php`, `tests/integration/Api/CabecerasSeguridadCasosLimiteApiTest.php`; PHPUnit 134/134, BDD 25/25 (suite) | `af8a18e`, `aa89ca5`, `34e07f8`, `5aea163` (agentes), `92a8178` (registro y nginx); [PR #15](https://github.com/wensfer/gestion-documentos-seguros/pull/15) | APROBADO en la iteración 3 (RECHAZADO en la 1 por SCA previo a la historia). Abiertos: SEC-HU-021-1 (baja), -2 y -3 (informativos); -4 falso positivo. Ver `evidencia/HU-021/` | APROBADO en la iteración 3 (RECHAZADO en la 1 por SE-02). DAST (SE-04) y nginx sin verificar en local | Aprobada por la estudiante (PC-3, 2026-12-16); se integra con el [PR #15](https://github.com/wensfer/gestion-documentos-seguros/pull/15) |
| RNF-11 | HU-022 | BDD-022-01 a 03 | `tests/integration/Api/CerrarSesionesApiTest.php`, `tests/integration/Api/CerrarSesionesBordesApiTest.php` (PHPUnit 132/132 y BDD 23/23 en la medición del orquestador; sin E2E de la pantalla) | `6df9177`, `1578137` (rama `agente/hu-022`); [PR #15](https://github.com/wensfer/gestion-documentos-seguros/pull/15) | APROBADO, sin hallazgos críticos, altos ni medios. Bajos: SEC-HU-022-1 (sin límite de intentos en `PUT /me/password`, preexistente), SEC-HU-022-2 (sin evento de seguridad), SEC-HU-022-3 (carrera con un login simultáneo). Informativo: SEC-HU-022-4 (falso positivo de ESLint) | APROBADO: 7 métricas locales cumplen; las del pipeline, sin datos en la revisión | Aprobada por la estudiante (2026-12-16); se integra con el [PR #15](https://github.com/wensfer/gestion-documentos-seguros/pull/15) |

Columnas que actualiza el agente de documentación al cerrar cada historia del ciclo: *Pruebas*, *Commit/PR*, *Revisión seguridad* (veredicto e ids de hallazgos), *Revisión calidad* y *Estado*.
