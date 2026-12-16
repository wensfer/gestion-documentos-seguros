# MATRIZ DE TRAZABILIDAD BDD

**Base:** PRD v0.7 (incluye SOL-01 a SOL-04 de `docs/agentes/04 solucion.md` y SOL-05 a SOL-15 de `docs/agentes/04 solucion_2.md`) · HU-001 a HU-016 actualizadas el 2026-12-02.

La cobertura indicada es **documental**: significa que existe al menos un escenario diseñado. Ningún escenario se ejecuta con Cucumber; desde el 2026-12-02 el comportamiento se verifica con las pruebas PHPUnit de `src/backend/tests/Feature` (servicios y API).

Estados: CUBIERTO · PARCIAL · SIN COBERTURA · PENDIENTE DE VALIDACIÓN · NO APLICA.

## 1. Requisitos → escenarios

| Requisito | HU | Reglas de negocio (PRD) | Escenarios | Estado | Observaciones |
|---|---|---|---|---|---|
| RF-01 | HU-001 | RN-08, RN-09, RN-13 | BDD-001-01…08, BDD-012-11 | CUBIERTO | Política de contraseñas (SOL-05) |
| RF-02 | HU-002 | RN-08, RN-09 | BDD-002-01…08 | CUBIERTO | |
| RF-03 | HU-003 | RN-02, RN-07, RN-09 | BDD-003-01…12 | CUBIERTO | Archivo PDF fuera de la v1 (SOL-14) |
| RF-04 | HU-004 | RN-09 | BDD-004-01…05 | CUBIERTO | |
| RF-05 | HU-005 | RN-02, RBAC 3.2 | BDD-005-01…11 | CUBIERTO | Visibilidad del SEG definida (SOL-01) |
| RF-06 | HU-006 | RN-01, RN-02, RN-03 | BDD-006-01…04; también BDD-003-05, BDD-005-11, BDD-009-01/02, BDD-015-02 | CUBIERTO | Autor "Sistema" al consultar (SOL-08) |
| RF-07 | HU-007 | RN-01, RN-03, RN-04, RN-06 | BDD-007-01…07, BDD-008-03, BDD-008-04 | CUBIERTO | Recuperación (SOL-04); documentos que entran ya dentro de un umbral (SOL-10) |
| RF-08 | HU-008 | RN-03, RN-04, RN-05 | BDD-008-01…09 | CUBIERTO | Transferencia (SOL-02) e invalidación (SOL-03) |
| RF-09 | HU-009 | RN-04, RN-09, RN-10, RN-12 | BDD-009-01…10; BDD-008-04 | CUBIERTO | Vencimiento posterior al anterior (SOL-07); alertas del ciclo cerrado invalidadas (SOL-11) |
| RF-10 | HU-010 | RN-10, RBAC 3.2 | BDD-010-01…08 | CUBIERTO | Historial completo para el nuevo responsable (SOL-01) |
| RF-11 | HU-011 | 6.5 | BDD-011-01…09 | CUBIERTO | Exportación fuera de la v1 (SOL-14) |
| RF-12 | HU-012 | RN-08, RN-11, RN-13, RBAC 3.2 | BDD-012-01…11 y los escenarios `@permisos` de cada HU (sección 3) | CUBIERTO | Bloqueo por intentos y expiración de sesión (SOL-05) |
| RF-13 | HU-013 | RN-05, RN-07, RN-11 | BDD-013-01…09, BDD-008-05, BDD-008-08, BDD-010-08 | CUBIERTO | Reasignación masiva (SOL-13); alertas del responsable anterior (SOL-12) |
| RF-14 | HU-014 | 6.4.3, 6.4.8 | BDD-014-01…08 | CUBIERTO | |
| RF-15 | HU-015 | RN-02, RN-04, RN-07, RN-09, RN-12 | BDD-015-01…12, BDD-008-09 | CUBIERTO | Corrección del vencimiento definida (SOL-03) |
| RF-16 | HU-016 | RN-09, RN-11, 6.4.8 | BDD-016-01…14 | CUBIERTO | Último ADM y cambio de rol (SOL-06); bloqueo excepcional fuera de la v1 (SOL-09) |
| RNF-02 | HU-012 (y todas) | RBAC en la API | BDD-012-06 y escenarios `@permisos` | CUBIERTO | Pruebas de API en `tests/Feature/Api` invocan la API directamente con cada rol (H-14) |
| RNF-04 | HU-001, HU-012, HU-016 | Contraseñas cifradas, privacidad | BDD-001-07, BDD-012-02, BDD-012-09…11, BDD-016-03 | CUBIERTO | |
| RNF-05 | — | Usabilidad | — | NO APLICA | Se verifica por inspección o demostración (PRD 7.1) |
| RNF-06 | HU-003, HU-004 | Datos consistentes y sin duplicados | BDD-003-09, BDD-004-02, BDD-009-05, BDD-015-03/04 | CUBIERTO | |
| RNF-07 | — | Compatibilidad de navegadores | — | NO APLICA | Prueba de compatibilidad, no de comportamiento |

### Cobertura documental

- Requisitos aplicables: 19 (RF-01…RF-16, RNF-02, RNF-04, RNF-06). Excluidos con justificación: RNF-05 y RNF-07.
- Con al menos un escenario válido: 19 → **cobertura de requisitos = 19 / 19 × 100 = 100 %**.
- Con cobertura PARCIAL: 0. RNF-02 pasa a CUBIERTO con las pruebas de API (2026-12-02).
- Criterios de aceptación de las HU: **127 / 127** referenciados por al menos un escenario (sección 2).

## 2. Criterios de aceptación (HU) → escenarios

| HU | CA → escenario | Total |
|---|---|---|
| HU-001 | CA-01→001-01 · CA-02→001-03 · CA-03→001-05 · CA-04→001-06 · CA-05→001-02 · CA-06→001-07 · CA-07→001-08 | 7/7 |
| HU-002 | CA-01→002-01 · CA-02→002-02 · CA-03→002-06 · CA-04→002-04 · CA-05→002-03 · CA-06→002-07 · CA-07→002-08 | 7/7 |
| HU-003 | CA-01→003-01 · CA-02→003-05 · CA-03→003-02 · CA-04→003-03 · CA-05→003-06 · CA-06→003-08 · CA-07→003-09 · CA-08→003-10 · CA-09→003-11 · CA-10→003-12 | 10/10 |
| HU-004 | CA-01→004-01 · CA-02→004-03 · CA-03→004-03 · CA-04→004-02 · CA-05→004-02 · CA-06→004-05 | 6/6 |
| HU-005 | CA-01→005-01 · CA-02→005-02 · CA-03→005-03 · CA-04→005-04 · CA-05→005-08 · CA-06→005-11 · CA-07→005-06 · CA-08→005-07 | 8/8 |
| HU-006 | CA-01…CA-04→006-01 · CA-05→006-02 · CA-06→006-03 · CA-07→006-04 | 7/7 |
| HU-007 | CA-01…CA-03→007-01 · CA-04→007-02 · CA-05→007-03 · CA-06→**008-03** · CA-07→**008-04** · CA-08→007-04 · CA-09→007-05 · CA-10→007-06 · CA-11→007-07 | 11/11 |
| HU-008 | CA-01/CA-02→008-01 · CA-03→008-03 · CA-04→008-04 · CA-05→008-05 · CA-06→008-06 · CA-07→008-07 · CA-08→008-02 · CA-09→008-08 · CA-10→008-09 | 10/10 |
| HU-009 | CA-01→009-01 · CA-02→009-02 · CA-03→009-03 · CA-04→**008-04** · CA-05→009-05 · CA-06→009-07 · CA-07→009-09 | 7/7 |
| HU-010 | CA-01→010-01 · CA-02→010-02 · CA-03→010-03 · CA-04→010-04 · CA-05→010-05 · CA-06→010-06 · CA-07→010-08 | 7/7 |
| HU-011 | CA-01→011-01 · CA-02→011-02 · CA-03→011-03 · CA-04→011-04 · CA-05→011-05 · CA-06→011-06 · CA-07→011-08 | 7/7 |
| HU-012 | CA-01→012-01 · CA-02→012-02 · CA-03→012-03 · CA-04→012-06 · CA-05→**009-07, 015-07** · CA-06→012-05 · CA-07→012-07 · CA-08→012-08 | 8/8 |
| HU-013 | CA-01/CA-02→013-01 · CA-03→**008-05** · CA-04/CA-05→013-02 · CA-06→013-05 · CA-07→013-04 · CA-08→013-06 | 8/8 |
| HU-014 | CA-01→014-02 · CA-02→014-04 · CA-03→014-05 · CA-04→014-06 · CA-05→014-07 · CA-06→014-08 | 6/6 |
| HU-015 | CA-01→015-01 · CA-02→015-02 · CA-03→015-03 · CA-04→015-04 · CA-05→015-06 · CA-06→015-07 · CA-07→015-09 · CA-08→015-10 · CA-09→015-11 | 9/9 |
| HU-016 | CA-01→016-01 · CA-02→016-06 · CA-03→016-07 · CA-04→016-08 · CA-05→016-02 · CA-06→016-04 · CA-07→016-09 · CA-08→016-11 · CA-09→016-13 | 9/9 |
| **Total** | | **127/127** |

Las referencias en **negrita** apuntan a un escenario de otra HU: el comportamiento es el mismo y no se duplica.

## 3. Matriz RBAC (PRD 3.2, v0.7) → escenarios

| Funcionalidad | ADM | SEG | SUPER | Escenarios |
|---|:-:|:-:|:-:|---|
| Gestionar usuarios | ✓ | — | — | 001-01 (ADM), 001-08 (SEG, SUPER), 016-11 |
| Gestionar clientes | ✓ | — | — | 002-01 (ADM), 002-08 (SEG, SUPER), 016-11 |
| Gestionar tipos de documento | ✓ | — | — | 014-02 (ADM), 014-08 (SEG, SUPER) |
| Registrar documentos | ✓ | ✓ | — | 003-02 (ADM), 003-01 (SEG), 003-12 (SUPER) |
| Modificar documentos | ✓ | ✓ asignados | — | 015-08 (ADM), 015-01 / 015-07 (SEG), 015-09 y 012-06 (SUPER) |
| Registrar renovaciones | ✓ | ✓ asignados | — | 009-08 (ADM), 009-01 / 009-07 (SEG), 009-09 (SUPER) |
| Reasignar responsables | ✓ | — | — | 013-01, 013-08 (ADM), 013-04 (SEG, SUPER) |
| Consultar documentos | ✓ todos | ✓ asignados | ✓ todos | 005-10 (ADM, SUPER), 005-08 / 005-09 (SEG) |
| Consultar historial | ✓ todos | ✓ asignados | ✓ todos | 010-01 (SUPER), 010-03 (ADM), 010-06 / 010-08 (SEG) |
| Consultar alertas | ✓ todas | ✓ propias | ✓ todas | 008-07 (ADM, SUPER), 008-06 / 008-08 / 013-07 (SEG) |
| Generar reportes | ✓ | — | ✓ | 011-03 (ADM), 011-01 (SUPER), 011-08 (SEG) |

## 4. Decisiones → artefactos

| Decisión | PRD v0.6 | HU | Modelo de datos | Escenarios |
|---|---|---|---|---|
| SOL-01 Visibilidad del SEG; historial completo para el nuevo responsable | 3.2 | HU-005 RN-02 · HU-010 RN-02, CA-07 · HU-012 RN-03 · HU-013 RN-05 | Sin cambios (regla de API) | 005-08, 005-09, 010-06, 010-08 |
| SOL-02 Sin desactivar SEG con documentos; alertas pendientes al nuevo responsable | RN-05, RN-11, 6.4.6, 7.2 RF-13/016 | HU-008 RN-03, CA-09 · HU-013 RN-03, RN-06, CA-08 · HU-016 RN-03, CA-03, CA-09 | `alertas.destinatario_id` mutable, `updated_at`; `historial_documentos.detalle` | 008-08, 013-06, 016-07, 016-13 |
| SOL-03 Corrección del vencimiento invalida y reinicia alertas | RN-04, RN-12, 6.4.6, 7.2 RF-15 | HU-008 RN-02, CA-10 · HU-015 RN-05, RN-06, CA-08, CA-09 | `alertas.estado` (ACTIVA/INVALIDADA); índice único parcial | 008-09, 015-10, 015-11, 015-12 |
| SOL-04 Recuperación idempotente del umbral más urgente | RN-06, 7.2 RF-07 | HU-007 RN-05, CA-04, CA-09…CA-11 | Índice único parcial + `ON CONFLICT` | 007-02, 007-05, 007-06, 007-07, 008-03 |
| SOL-05 Contraseñas y sesión | RN-13, RNF-04 | HU-001 RN-04 · HU-012 RN-05, RN-06 · HU-016 RN-06 | Sin cambios (limitador de Laravel y `personal_access_tokens`) | 012-09, 012-10, 012-11 |
| SOL-06 Último ADM y cambio de rol | RN-11 | HU-016 RN-07 | Sin cambios | 016-12, 016-14 |
| SOL-07 Renovación posterior al vencimiento actual | RN-09 | HU-009 RN-03 | Sin cambios | 009-06 |
| SOL-08 Autor "Sistema" en cambios por paso del tiempo | RN-02 | HU-005 RN-03 · HU-006 | `historial_documentos.usuario_id` NULL | 005-11, 006-02 |
| SOL-09 Bloqueo excepcional fuera de la v1 | RN-11, 10 | — | Sin cambios | — |
| SOL-10 Alerta para documentos que entran dentro de un umbral | RN-06 | HU-007 CA-04 | Sin cambios | 007-02 |
| SOL-11 Al renovar, alertas del ciclo cerrado → INVALIDADA | RN-04, RN-12 | HU-008 RN-02 · HU-009 RN-05 | Comentario de `alertas.estado` | 008-04, 009-10 |
| SOL-12 El responsable anterior no ve las alertas | RN-05 | HU-008 RN-04 · HU-013 RN-05 | Sin cambios | 013-07 |
| SOL-13 Reasignación masiva | RF-13 | HU-013 RN-07 | Sin cambios | 013-08, 013-09 |
| SOL-14 PDF, exportación y alerta leída fuera de la v1 | 6.4, 6.5, 10 | HU-003, HU-011 RN-04 | Sin cambios | 011-09 |
| SOL-15 Español, fechas ISO/DD-MM-AAAA, códigos de error | 5.3, 6.3 | Todas | Sin cambios | Negativos |

## 5. Escenarios → fuentes (verificación inversa)

| Situación | Escenarios | Tratamiento |
|---|---|---|
| Respaldados por un CA de su HU (o de otra HU con el mismo comportamiento) | 112 escenarios cubren los 127 CA | Aprobables |
| Respaldados por una regla o validación de la HU o del PRD (sin CA específico) | 001-04, 002-05, 003-04, 003-07, 004-04, 005-05, 005-09, 005-10, 009-04, 009-08, 010-07, 011-07, 012-04, 013-03, 014-01, 014-03, 015-05, 015-08, 015-12, 016-03, 016-05, 016-10 | Aprobables: regla documentada (015-12 deriva de RN-04 v0.6 y del índice único parcial) |
| Basados en una inferencia o en un "Por confirmar" | — | Ninguno: 009-06, 011-09 y 016-12 pasan a vigentes con SOL-07, SOL-14 y SOL-06 |
| Sin fuente identificable | — | Ninguno |

## Anexo v0.9 — HU-017 Digitalizar documentos (RF-17, SOL-16)

| Escenario | Criterio | Regla | Caso de prueba | Prueba automatizada |
|---|---|---|---|---|
| BDD-017-01 Subir una copia en PDF | CA-01 | RN-04 | CP-017-01 | `DigitalizacionApiTest::test_el_responsable_sube_un_pdf_que_queda_guardado_y_en_el_historial` · Cucumber |
| BDD-017-02 La digitalización queda en el historial | CA-02 | — | CP-017-02 | ídem · Cucumber |
| BDD-017-03 Formatos aceptados | CA-03 | RN-01 | CP-017-03 | `test_acepta_imagenes_jpg_y_png` · Cucumber |
| BDD-017-04 Rechazar formato o tamaño no permitido | CA-04 | RN-01 | CP-017-04 | `test_rechaza_formatos_no_permitidos_y_archivos_de_mas_de_10_mb` · Cucumber |
| BDD-017-05 Rechazar el mismo archivo dos veces | CA-05 | RN-04 | CP-017-05 | `test_no_se_sube_dos_veces_el_mismo_archivo_al_mismo_documento` · Cucumber |
| BDD-017-06 Quién puede subir copias | CA-06 | RN-02 | CP-017-06 | `test_permisos_para_subir` · Cucumber |
| BDD-017-07 Consultar y descargar según el rol | CA-07 | RN-02, RN-05 | CP-017-07 | `test_consultar_y_descargar_segun_el_rol` · Cucumber |
| BDD-017-08 Las copias no se eliminan | CA-08 | RN-03 | CP-017-08 | `test_los_archivos_no_se_pueden_eliminar` · Cucumber |

## Anexo v1.1 — Ideas de mejora de la revisión (RF-05, RF-17, RF-18; SOL-17)

| Escenario | Criterio | Regla | Caso de prueba | Prueba automatizada |
|---|---|---|---|---|
| BDD-005-12 Buscar con un solo texto | HU-005 CA-09 | RN-01 | CP-005-12 | `MejorasRevisionApiTest::test_la_busqueda_rapida_encuentra_por_nombre_o_ci_nit_del_cliente` · Cucumber |
| BDD-005-13 La búsqueda no muestra documentos de otro responsable | HU-005 CA-09 | RN-02 (SOL-01) | CP-005-13 | `MejorasRevisionApiTest::test_la_busqueda_por_cliente_respeta_los_documentos_asignados` · Cucumber |
| BDD-017-09 Vista previa sin descargar el archivo | HU-017 CA-09 | RN-02 | CP-017-09 | `MejorasRevisionApiTest::test_la_vista_previa_entrega_el_archivo_inline_con_los_permisos_de_la_descarga` · Cucumber |
| BDD-018-01 La revisión diaria envía el correo de la alerta al responsable | HU-018 CA-01 | RN-01, RN-04 (PRD RN-15) | CP-018-01 | `MejorasRevisionApiTest::test_la_revision_diaria_envia_un_correo_al_responsable_por_cada_alerta_nueva` · Cucumber |
| BDD-018-02 Repetir la revisión el mismo día no reenvía el correo | HU-018 CA-02 | RN-01 | CP-018-02 | `MejorasRevisionApiTest::test_no_reenvia_el_correo_si_la_revision_se_repite` · Cucumber |
| BDD-018-03 Sin servidor de correo la alerta se genera igual | HU-018 CA-03 | RN-02 | CP-018-03 | `MejorasRevisionApiTest::test_si_el_correo_falla_la_alerta_se_genera_igual_y_se_reintenta_al_dia_siguiente` · Cucumber |
| BDD-018-04 Un destinatario inactivo no recibe correo | HU-018 CA-04 | RN-03 | CP-018-04 | `MejorasRevisionApiTest::test_no_envia_correo_a_destinatarios_inactivos_ni_por_alertas_invalidadas` · Cucumber |
| BDD-019-01 Contadores del Personal de seguros | HU-019 CA-01 | RN-01 | CP-019-01 | Cucumber |
| BDD-019-02 Mis documentos que vencen esta semana | HU-019 CA-02 | RN-02 | CP-019-02 | `MejorasRevisionApiTest::test_el_panel_lista_los_documentos_que_vencen_en_los_proximos_7_dias` · Cucumber |
| BDD-019-03 El Supervisor ve los de todos, con su responsable | HU-019 CA-03 | RN-01 | CP-019-03 | ídem · Cucumber |

