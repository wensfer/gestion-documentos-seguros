# Bitácora de uso de IA

**Proyecto:** Gestión y seguimiento de documentos en empresas aseguradoras
**Integrante:** Wendy Fernandez
**Período:** 2026-11-20 – 2026-12-16

## 1. Herramientas de IA usadas

| Herramienta | Versión / modelo | Uso |
|---|---|---|
| Claude Code (CLI de Anthropic) | Claude Opus 5.5 (`claude-opus-5-5`) | Aplicación de los agentes, cierre de hallazgos, implementación del backend y del frontend, adecuación del repositorio al Segundo Parcial (2026-12-02) |
| OpenCode (agente de programación de código abierto) | Claude Sonnet | Primeras versiones: PRD hasta la v0.4 con `01 AGENT_PRD.md` |
| Claude Code en modo no interactivo (`claude -p`) | Opus para el agente desarrollador y el de seguridad; Sonnet para pruebas, calidad y documentación (`agents/<rol>/permisos.json`) | Proyecto Final: agentes del ciclo de vida, coordinados por `agents/orquestador/orquestar.mjs` |
| Cucumber.js | 13.3 (no es IA) | Ejecución de los escenarios Gherkin |

## 2. Prompts y agentes por entregable

Los agentes son instrucciones de sistema reutilizables escritas para el proyecto. Están completos en `docs/agentes/`.

| Entregable | Agente / prompt principal | Entrada | Salida |
|---|---|---|---|
| PRD (`docs/PRD.md`) | `docs/agentes/01 AGENT_PRD.md` — agente de ingeniería de requisitos (SRS/PRD) | `docs/agentes/00 LEVANTAMIENTO INICIAL DE INFORMACIÓN.md` | PRD v0.4; luego v0.5 con las correcciones de `02 arreglo.md` |
| Historias de usuario (`docs/historias-usuario.md`) | `docs/agentes/02 agente_historia_usuario.md` — rol de analista funcional, Product Owner y QA | PRD aprobado | HU-001 a HU-016 con criterios de aceptación, estimación y Gherkin inicial |
| Modelo ER y base de datos (`docs/modelo-er/`, `database/schema.sql`) | `docs/agentes/03 agente_modelo_ER_BD.md` + reglas específicas `03 reglas_agente_ER_BD.md` | PRD y HU | Diagrama, diccionario de datos y DDL para PostgreSQL |
| BDD (`features/`, `docs/bdd/`) | `docs/agentes/04 agente_BDD.md` (v2.0) + material `04 Cucumber.pdf` | PRD, HU y modelo de datos | 16 `.feature`, matriz, casos de prueba y **hallazgos** (`HALLAZGOS_BDD.md`) |
| Cierre de hallazgos | Prompts en Claude Code: "tienes todo lo necesario para realizar los módulos", "soluciona lo faltante" | Hallazgos H-xx y N-xx | Decisiones SOL-01 a SOL-15 (notas de sesión, hoy en `docs/agentes/04 solucion.md` y `04 solucion_2.md`), PRD v0.7 |
| Digitalización de documentos (pedido del docente) | Prompt: "el docente me pidió que implemente la subida de documentos… digitalizar los documentos y tenerlo como respaldo" | Pedido del docente | RF-17, RN-14, HU-017, SOL-16, tabla `archivos_documento`, API, pantalla, 7 pruebas PHPUnit y 8 escenarios BDD ejecutables |
| Adecuación al Segundo Parcial | Prompt: "revisa la documentación 05A segundo parcial.pdf" → "avanza con todo" | Enunciado del parcial | Estructura `docs/` `database/` `features/`, RF/RNF, MoSCoW, INVEST, `seed.sql`, `diagrama-er.mmd`, Cucumber.js, trazabilidad, esta bitácora |
| Correcciones de la revisión del Segundo Parcial (2026-12-08) | Prompt: "revisa el documento WENDY mejoras.md y sigue los pasos que se recomienda para mejorar el sistema" | Revisión del docente (`WENDY - mejoras.md`) | Pasos de Cucumber para HU-003, HU-006, HU-008 y HU-009 con fecha fija de prueba (`BDD_RELOJ`); división de HU-011 y HU-012; `docs/RESUMEN_DEFENSA.md`; notas SOL movidas a `docs/agentes/`; medición de RNF-03 (PRD v1.0, `/up` con base de datos y aviso de la revisión diaria) |
| Ideas de mejora de la revisión (2026-12-09) | Prompts: "¿por qué no implementaste las mejoras de correo, panel, búsqueda y vista previa?" → "haz todo" | Sección "Ideas para mejorar tu sistema" de la revisión | PRD v1.1 (RF-18, RN-15, SOL-17), HU-018, HU-019, CA nuevos en HU-005 y HU-017, 12 escenarios BDD y 9 pruebas PHPUnit |
| Proyecto Final (2026-12-15/16) | Prompt: "sigue las instrucciones del documento 05B Proyecto Final.docx.pdf considera cda punto del trabajo y lo que solicita el docente" | Enunciado `05B Proyecto Final.docx.pdf` | Reestructuración `src/` y `tests/`, Docker, SCA (hallazgo SEC-01), PHPStan/ESLint, E2E/k6, accesibilidad (QA-01), pipeline con quality gate, HU-020 a HU-022, sistema de agentes (`agents/`), documentos de arquitectura, seguridad y calidad |
| Ciclo de agentes (HU-020, HU-021, HU-022) | Prompts de sistema versionados en `agents/<rol>/prompt.md` (desarrollador y pruebas v1.1; los demás v1.0); tareas generadas por el orquestador | Historia y `.feature` aprobados | Código, pruebas, veredictos y documentación; registro completo en `evidencia/HU-0xx/` |

## 3. Errores y deficiencias de la IA, y cómo se corrigieron

| # | Error o deficiencia | Cómo se detectó | Corrección |
|---|---|---|---|
| 1 | **El PRD generado tenía reglas incompletas o contradictorias.** Por ejemplo, el estado del documento se asignaba siempre como "Vigente" al registrar, y las alertas de 30/15/7 días se mezclaban con los estados. | Revisión del PRD v0.4 por el estudiante | Correcciones en `docs/agentes/02 arreglo.md`: tres estados calculados y alertas separadas (RN-01 a RN-03, PRD v0.5). |
| 2 | **Las historias dejaron decisiones sin resolver** ("Por confirmar", "Pendiente de definición") y escenarios BDD marcados `@pendiente`: política de contraseñas, renovación con vencimiento anterior, qué pasa con las alertas al renovar o reasignar, entre otros. | El agente BDD los listó en `docs/bdd/HALLAZGOS_BDD.md` (H-01 a H-15, N-01 a N-07). | El estudiante decidió cada punto (SOL-01 a SOL-15) y se actualizaron PRD, HU, modelo y escenarios. |
| 3 | **Duplicación de fuentes:** quedaron copias del PRD y de las HU dentro de `03_ER BD/`, que podían divergir del original. | Hallazgo N-07. | Copias eliminadas; una sola fuente por artefacto. |
| 4 | **Código generado que no compilaba:** el frontend importaba con alias (`stores/`, `boot/`, `components/`) que Quasar app-vite 3 no define. | Falló `npx quasar build`. | Se cambiaron todas las importaciones al alias `@/`. |
| 5 | **Una prueba pasaba en SQLite y fallaba en PostgreSQL:** comparaba con `assertSame` un JSON guardado en `JSONB`, y PostgreSQL reordena las claves. | Ejecutar las pruebas también contra PostgreSQL (`backend_test`), el motor real. | `assertEquals`, que no depende del orden de las claves. |
| 6 | **Entorno de Cucumber mal configurado:** la primera versión levantaba el servidor PHP desde la carpeta equivocada; todas las respuestas eran páginas de error con código 200 y los escenarios fallaban con mensajes engañosos. | Al ejecutar los escenarios de inicio de sesión y probar la API a mano con `curl`. | El servidor se inicia desde `BACKEND/public`, y el entorno se niega a usar la base de desarrollo. |
| 7 | **Entregables que no seguían el formato del parcial:** requisitos `FR-001`/`NFR-002` en vez de `RF-01`/`RNF-01`; prioridad CRÍTICA/ALTA/BAJA en vez de MoSCoW; sin RNF de rendimiento ni de disponibilidad; el `.svg` del ER era una exportación, no un archivo fuente; sin `seed.sql`. | Revisión contra el enunciado `05A Segundo Parcial.pdf`. | PRD v0.8, MoSCoW e INVEST en las HU, `diagrama-er.mmd`, `seed.sql` probado en PostgreSQL. |
| 8 | **La IA recomendó dejar fuera de la v1 el archivo adjunto del documento** (SOL-14), y se aceptó esa recomendación. El sistema quedaba sin respaldo del documento físico, que era una necesidad real. | Revisión del docente (2026-12-02). | Se incorporó la digitalización: RF-17, RN-14, HU-017 y decisión SOL-16, que deja sin efecto esa parte de SOL-14. |
| 9 | **La IA dejó sin hacer las ideas de mejora opcionales de la revisión** sin avisarlo con claridad: solo las mencionó en una línea al final del resumen. | El estudiante preguntó por qué no se habían implementado. | La IA explicó el motivo (eran opcionales y el correo contradecía SOL-05), el estudiante decidió implementarlas todas y se registró SOL-17. |

| 10 | **La configuración de la URL de la API en `quasar.config.js` (`build.env`) no tenía efecto** en Quasar app-vite 3: la SPA compilada seguía llamando a `localhost:8000`. | Las pruebas E2E sobre la SPA compilada fallaban al iniciar sesión. | Se usa `QCLI_API_URL` (único prefijo que Quasar expone en `import.meta.env`), escrito por el Dockerfile; se eliminó el bloque sin efecto. |
| 11 | **La interfaz generada no cumplía WCAG 2.1 AA:** contraste insuficiente, botones de ícono sin nombre accesible y el menú lateral con texto claro sobre fondo claro. | axe-core en las pruebas E2E (hallazgo QA-01). | Paleta y etiquetas accesibles (commit `a58d3a9`); umbrales US-01 y US-02 en el quality gate. |
| 12 | **Dependencias con vulnerabilidades conocidas** (57 avisos de Composer y 13 de npm, una crítica). | `composer audit` y `npm audit` (hallazgo SEC-01). | Actualización (`e2f98da` → `fdeaa58`) y SCA obligatorio en el pipeline. |
| 13 | **Código que usaba `env()` fuera de `config/`** (seeder de demostración): con la configuración en caché devolvería vacío. | PHPStan/Larastan. | Se leyó desde `config('app.demo.*')`. |
| 14 | **El quality gate no leía el resultado de PHPUnit** (la expresión regular suponía un orden fijo de atributos en el XML JUnit) y reportaba "sin datos". | Al ejecutar el gate sobre un `junit.xml` real. | Se lee cada atributo del primer `<testsuite>` por separado. |
| 15 | **El checklist ASVS marcaba como "Cumple" el control 2.1.1** (contraseñas de 12 caracteres) cuando el sistema exige 8. | Revisión del borrador contra el texto del control. | Se cambió a "No cumple" con su justificación y la recomendación de subir a 12. |
| 16 | **El orquestador pasaba a Cucumber una ruta absoluta de Windows** (`D:\…`), los dos puntos se interpretaban como separador y no se generaba el reporte del BDD. El veredicto del agente de pruebas de HU-021 quedó anulado sin culpa del agente. | La regla "sin medición = rechazo" del propio orquestador. | Ruta relativa (`709f7c7`); la ejecución anulada queda visible en la evidencia. |
| 17 | **El orquestador mezclaba la salida de error con los reportes JSON:** PHPStan (MA-02) y SCA (SE-02) quedaban "SIN DATOS" y el gate local los toleraba. | Revisión de `quality-gate.txt` antes de reanudar HU-021. | Los reportes se leen solo de `stdout` (`d26ab85`); en la medición siguiente apareció el hallazgo SEC-03. |
| 18 | **La reanudación del ciclo creaba un bucle:** tras un rechazo repetía la revisión de la misma iteración en vez de devolver el trabajo al desarrollador. | El registro del orquestador en el primer rechazo real (HU-021). | Se detuvo el proceso y se corrigió la transición de etapas (`0120f7e`). |
| 19 | **El orquestador conservaba reportes de mediciones anteriores:** Semgrep no estaba en el PATH y los revisores de HU-021 leyeron como actual un `semgrep.json` de la noche anterior (SE-01 = 0). | En HU-020, sin reporte previo, apareció "Semgrep no disponible"; se compararon las fechas de los archivos. | Los reportes se borran antes de medir y las mediciones se repitieron con Semgrep disponible. |
| 20 | **El BDD pasaba en el equipo de desarrollo y fallaba en GitHub:** el servidor de los escenarios heredaba los límites de subida de cada PHP. Con los de fábrica (2M/8M), un archivo grande recibía 413 en vez de 422 (BDD-017-04). | El pipeline en rojo; se reprodujo en local con esos mismos límites. Se descartó antes otra hipótesis, el límite de inicios de sesión de HU-020. | El servidor del BDD arranca con los límites del Dockerfile (12M/14M). |
| 21 | **Falso positivo de Gitleaks (SE-03):** 27 avisos por una contraseña ficticia de una prueba de HU-020 y sus copias en los registros de los agentes. No era una credencial real. | El pipeline en rojo; se revisó cada aviso con la misma versión de Gitleaks. | Excepción solo para ese texto exacto en `.gitleaks.toml`, autorizada por la estudiante. Se comprobó que otra contraseña se sigue detectando. |
| 22 | **El job de Docker pasaba en `push` y fallaba en `pull_request` con el mismo commit** (`c270b7a`). El pipeline dependía de descargas anónimas de Docker Hub, que tienen un límite por IP, y las máquinas de GitHub comparten IP. | Se compararon las dos ejecuciones: mismo commit, permisos y variables; los fallos ocurrían en un segundo, en los pasos que descargan imágenes. Después falló igual el BDD y GitHub informó `Docker pull failed` al bajar PostgreSQL. El motivo del rechazo (límite por IP) es una deducción. | Las imágenes base y la de PostgreSQL se descargan desde un espejo público, con reintentos, y el pipeline publica el error exacto si falla. El quality gate y los umbrales no se tocaron. |

## 4. Decisiones tomadas en contra de lo que sugirió la IA

> Solo se registran decisiones reales, confirmadas por el estudiante. Las opciones SOL-05 a SOL-15 de la sesión del 2026-12-02 coincidieron con lo recomendado por la IA, así que no se cuentan aquí.

| # | Lo que sugirió la IA | Lo que decidió el estudiante | Justificación |
|---|---|---|---|
| 1 | Motor MySQL en las primeras versiones del PRD (v0.4) | **PostgreSQL** (decidido el 2026-12-01 al definir el modelo de datos; confirmado por el estudiante) | PostgreSQL permite un índice único **parcial** (`WHERE estado = 'ACTIVA'`) que garantiza en la base una sola alerta activa por documento, umbral y ciclo, sin impedir conservar las invalidadas (RN-04); además ofrece `JSONB` para el detalle del historial, `CHECK` con condiciones entre columnas y `INSERT … ON CONFLICT` para que la revisión diaria sea idempotente. |
| 2 | El número de póliza quedaba como obligatorio "cuando corresponda", sin una regla que el sistema pudiera aplicar | Cada tipo de documento indica si exige número de póliza (`requiere_numero_poliza`); de los 4 tipos iniciales, **solo "Póliza"** lo exige (confirmado el 2026-12-01, P-03) | "Cuando corresponda" no se puede validar ni probar. Un indicador por tipo convierte la regla en algo verificable (BDD-003-06, BDD-003-07), y el Administrador puede ajustarlo si se agregan tipos nuevos (RF-14) sin cambiar el código. |
| 3 | El PRD v0.4 generado por la IA asignaba el estado "Vigente" al registrar, mezclaba las alertas de 30/15/7 días con los estados, no definía un responsable por documento y dejaba los permisos del Administrador ambiguos | Correcciones de `docs/agentes/02 arreglo.md`, incorporadas en el PRD v0.5: tres estados **calculados** (Vigente > 30 días, Próximo a vencer 0–30, Vencido), alertas separadas de los estados y sin duplicados por ciclo, un responsable SEG por documento que solo el Administrador reasigna, y permisos por rol (matriz RBAC) | Un estado asignado a mano queda desactualizado con el paso del tiempo; calcularlo desde la fecha de vencimiento lo mantiene siempre correcto. Separar las alertas evita estados intermedios ("30 días", "15 días"…) que complicaban las reglas. Sin un responsable, nadie recibiría las alertas. |

### Proyecto Final: decisiones de la estudiante sobre el trabajo de los agentes

Se registran en el punto de control PC-3 de cada historia (`evidencia/HU-0xx/decisiones-humanas.md`) y se resumen en `evidencia/casos/decision-humana.md`.

| Historia | Lo que decidieron los agentes | Lo que decidió la estudiante | Justificación (en sus palabras) |
|---|---|---|---|
| HU-021 | Los tres revisores aprobaron la iteración 2 con el middleware registrado en `AppServiceProvider` | **Devolverla** y aprobarla en la iteración 3 | "la devolví para que el middleware quede registrado en un solo lugar" |
| HU-022 | Los tres revisores aprobaron la iteración 1 | Aprobarla | "ok la apruebo" (siguiendo la recomendación del asistente) |

## 5. Cómo se controló lo que produjo la IA

- Cada versión del PRD quedó **en estado "propuesta"** hasta que el estudiante la aprobó (control de cambios en `docs/PRD.md` §12).
- El agente BDD trabajó como **revisor** de los artefactos anteriores: sus hallazgos se resolvieron con decisiones explícitas (SOL-xx), no con supuestos de la IA.
- La implementación se verificó con **78 pruebas PHPUnit** en SQLite y PostgreSQL, y los escenarios de inicio de sesión con **Cucumber contra la API real**.
- Los scripts `schema.sql` y `seed.sql` se ejecutaron sobre una base PostgreSQL 18.6 nueva antes de entregarlos.
- **Proyecto Final:** el código de los agentes lo revisan otros agentes con permisos de solo lectura y, además, herramientas deterministas (PHPUnit, Cucumber, PHPStan, ESLint, Semgrep, composer/npm audit, jscpd); el orquestador anula un veredicto que contradiga esas mediciones; la guardia de permisos tiene 40 pruebas automatizadas; ningún agente puede hacer commit, push ni merge, y la integración a `main` exige el pipeline en verde y la aprobación de la estudiante.
