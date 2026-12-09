# Trazabilidad entre artefactos

Conecta los requisitos del PRD (`docs/PRD.md`, v1.1), las historias de usuario (`docs/historias-usuario.md`), las entidades del modelo ER (`docs/modelo-er/`, `database/schema.sql`) y los escenarios BDD (`features/`).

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
| **Total** | | 19 archivos | **163** |

### 3.3 Resultado

- **Requisitos sin historia:** ninguno (RF-01 a RF-18 y RNF-01 a RNF-08).
- **Historias sin escenario:** ninguna. Las historias *Must* y las restantes tienen escenarios de caso feliz y de error o borde; las partes de HU-011 y HU-012 se identifican por etiqueta.
- **Entidades sin requisito:** ninguna. Las tablas técnicas de Laravel (`sessions`, `cache`, `jobs`, `personal_access_tokens`…) no son entidades del negocio y no forman parte del modelo ER (ver `docs/modelo-er/diccionario-datos.md`).
