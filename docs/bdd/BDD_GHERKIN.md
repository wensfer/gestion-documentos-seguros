# BDD_GHERKIN — Índice y síntesis de la especificación

## 1. Alcance

Especificación de comportamiento de los requisitos funcionales RF-01 a RF-16 y de los no funcionales verificables RNF-02, RNF-04 y RNF-06 del PRD v0.6 (que incorpora las decisiones SOL-01 a SOL-04 de `docs/agentes/04 solucion.md`), a partir de las historias HU-001 a HU-016.

Quedan fuera de esta especificación:
- RNF-05 (usabilidad) y RNF-07 (compatibilidad de navegadores): se verifican por inspección o demostración (PRD 7.1), no con escenarios de comportamiento.
- Todo lo que el PRD marca como **Por confirmar**: solo aparece como escenario `@propuesta @pendiente`.

## 2. Fuentes

`docs/PRD.md` (v0.6, aprobado) · `docs/historias-usuario.md` · `docs/agentes/04 solucion.md` · `ER BD/docs/modelo-er/diagrama-er.png` · `ER BD/database.sql` · `ER BD/docs/modelo-er/diccionario-datos.md`. El modelo de datos se usa para afinar valores límite y restricciones (unicidad, estados, inmutabilidad); los escenarios no se refieren a tablas ni columnas.

## 3. Actores y módulos

| Actor | Rol en el sistema |
|---|---|
| Administrador (ADM) | Gestiona usuarios, clientes, tipos de documento y responsables; acceso operativo completo |
| Personal de seguros (SEG) | Registra, modifica y renueva **sus** documentos; recibe alertas |
| Supervisor (SUPER) | Consulta documentos, alertas, historial y reportes; no modifica |
| Sistema | Calcula estados, revisa vencimientos a diario y genera alertas |
| Cliente (CLI) | No usa el sistema |

| Módulo (campo de la HU) | Carpeta | HU |
|---|---|---|
| Gestión de usuarios | `features/usuarios` | HU-001 |
| Gestión de usuarios y clientes | `features/usuarios` | HU-016 |
| Gestión de clientes | `features/clientes` | HU-002 |
| Gestión de documentos | `features/documentos` | HU-003, HU-004, HU-009, HU-013, HU-015 |
| Consultas | `features/consultas` | HU-005, HU-010 |
| Control de vigencia | `features/control-vigencia` | HU-006, HU-007 |
| Alertas | `features/alertas` | HU-008 |
| Reportes | `features/reportes` | HU-011 |
| Seguridad y acceso | `features/seguridad` | HU-012 |
| Configuración | `features/configuracion` | HU-014 |

## 4. Reglas de negocio clave (PRD 3.3)

| Regla | Síntesis | Escenarios principales |
|---|---|---|
| RN-01 | Vigente (> 30 días), Próximo a vencer (0–30), Vencido (< 0) | BDD-006-01 (valores límite 31/30/15/7/0/−1) |
| RN-02 | El estado se calcula al registrar, consultar, modificar o renovar; no es editable | BDD-003-05, BDD-005-11, BDD-006-04, BDD-009-01, BDD-015-02 |
| RN-03 | Alertas a 30/15/7 días; las alertas no son estados | BDD-008-01, BDD-006-01 |
| RN-04 | Una alerta activa por documento, umbral y ciclo; la renovación abre un nuevo ciclo; la corrección del vencimiento invalida e inicia de nuevo (SOL-03) | BDD-008-03, BDD-008-04, BDD-008-09, BDD-015-10…12 |
| RN-05 | La alerta va al responsable; las pendientes se transfieren al reasignar (SOL-02); SUPER y ADM ven todas | BDD-008-05…08, BDD-013-06 |
| RN-06 | Revisión diaria automática e idempotente con recuperación del umbral más urgente (SOL-04) | BDD-006-02, BDD-007-01…07 |
| RN-07 | Todo documento tiene un responsable SEG activo; solo el ADM reasigna | BDD-003-01…04, BDD-013-01…04 |
| RN-08 | El cliente no tiene acceso | BDD-002-07, BDD-012-04 |
| RN-09 | Fechas coherentes, sin duplicados y con datos únicos | BDD-001-05/06, BDD-002-06, BDD-003-08/09, BDD-004-02, BDD-009-05, BDD-015-03/04, BDD-016-02/05 |
| RN-10 | La renovación conserva el historial; el historial es inmutable | BDD-009-03/04, BDD-010-05 |
| RN-11 | Un usuario inactivo no inicia sesión ni es responsable; no se desactiva a un SEG con documentos asignados (SOL-02) | BDD-003-04, BDD-012-03, BDD-013-02, BDD-016-06/07/13 |
| RN-12 | Corrección de datos frente a renovación (SOL-03) | BDD-015-10, BDD-009-03 |

## 5. Resumen de escenarios

| Archivo | HU | Escenarios | `@pendiente` |
|---|---|---|---|
| [usuarios/HU-001-registrar-usuario.feature](features/usuarios/HU-001-registrar-usuario.feature) | HU-001 | 8 | 0 |
| [clientes/HU-002-registrar-cliente.feature](features/clientes/HU-002-registrar-cliente.feature) | HU-002 | 8 | 0 |
| [documentos/HU-003-registrar-documento.feature](features/documentos/HU-003-registrar-documento.feature) | HU-003 | 12 | 0 |
| [documentos/HU-004-registrar-fechas-vigencia-vencimiento.feature](features/documentos/HU-004-registrar-fechas-vigencia-vencimiento.feature) | HU-004 | 5 | 0 |
| [consultas/HU-005-consultar-documentos.feature](features/consultas/HU-005-consultar-documentos.feature) | HU-005 | 11 | 0 |
| [control-vigencia/HU-006-clasificar-documentos-estado.feature](features/control-vigencia/HU-006-clasificar-documentos-estado.feature) | HU-006 | 4 | 0 |
| [control-vigencia/HU-007-identificar-documentos-proximos-vencer.feature](features/control-vigencia/HU-007-identificar-documentos-proximos-vencer.feature) | HU-007 | 7 | 0 |
| [alertas/HU-008-generar-alertas-vencimiento.feature](features/alertas/HU-008-generar-alertas-vencimiento.feature) | HU-008 | 9 | 0 |
| [documentos/HU-009-actualizar-renovacion.feature](features/documentos/HU-009-actualizar-renovacion.feature) | HU-009 | 9 | 1 |
| [consultas/HU-010-consultar-historial-documentos.feature](features/consultas/HU-010-consultar-historial-documentos.feature) | HU-010 | 8 | 0 |
| [reportes/HU-011-generar-reportes.feature](features/reportes/HU-011-generar-reportes.feature) | HU-011 | 9 | 1 |
| [seguridad/HU-012-controlar-acceso-tipo-usuario.feature](features/seguridad/HU-012-controlar-acceso-tipo-usuario.feature) | HU-012 | 8 | 0 |
| [documentos/HU-013-reasignar-responsable-documento.feature](features/documentos/HU-013-reasignar-responsable-documento.feature) | HU-013 | 6 | 0 |
| [configuracion/HU-014-gestionar-tipos-documento.feature](features/configuracion/HU-014-gestionar-tipos-documento.feature) | HU-014 | 8 | 0 |
| [documentos/HU-015-modificar-documento.feature](features/documentos/HU-015-modificar-documento.feature) | HU-015 | 12 | 0 |
| [usuarios/HU-016-editar-desactivar-usuarios-clientes.feature](features/usuarios/HU-016-editar-desactivar-usuarios-clientes.feature) | HU-016 | 13 | 1 |
| **Total** | | **137** (75 filas de ejemplo en los esquemas) | **3** |

Distribución por tipo (un escenario puede tener más de un tipo): positivos, negativos, de límite, alternativos, de permisos/seguridad, de idempotencia (BDD-008-03) y de robustez (BDD-007-04). Detalle en `CASOS_PRUEBA_BDD.md`.

## 6. Supuestos

1. Las fechas de los escenarios usan "hoy = 01/12/2026". La implementación debe permitir fijar la fecha del sistema durante las pruebas.
2. "El sistema rechaza / indica…" verifica el resultado de negocio, no un texto exacto: las fuentes no definen un catálogo de mensajes (H-12).
3. Las variantes de mayúsculas en correos y nombres de tipo duplicados (BDD-001-06, BDD-014-04) se derivan de los índices únicos `LOWER(...)` del modelo de datos, no del PRD (H-11).
4. La consulta de documentos e historial ajenos por un SEG está definida por SOL-01 (denegado). Ya no quedan escenarios `@sujeto-a-confirmacion`.
5. La recuperación de alertas (SOL-04) se aplica a cualquier documento que esté dentro de la ventana de 30 días sin alerta activa del umbral más urgente; la confirmación está abierta (N-02).

## 7. Limitaciones

- La sintaxis no se validó con el parser oficial de Gherkin (no está instalado) y no hay definiciones de pasos ni ejecución.
- Los escenarios de interfaz (menú por rol, campos de solo lectura) no tienen pantallas de referencia: se describen por funcionalidad, no por elementos de UI.
- Las verificaciones de "la API rechaza aunque se invoque directamente" (RNF-02) se ilustran en BDD-012-06. Los demás escenarios `@permisos` deberían automatizarse también contra la API (recomendación en `HALLAZGOS_BDD.md`).
