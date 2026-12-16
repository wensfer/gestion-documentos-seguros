# Sistema de agentes que controla el ciclo de vida del software

Este directorio define e implementa los agentes de IA que llevan una historia de usuario desde su especificación hasta la integración en `main`: **desarrollo, pruebas, seguridad, calidad y documentación**. La estudiante actúa como arquitecta y supervisora: define los roles, sus límites y sus criterios, y **aprueba las decisiones críticas**.

> **Principio central:** ningún agente aprueba su propio trabajo. El que genera código (desarrollador) no es el que lo revisa (pruebas, seguridad, calidad), los revisores no pueden escribir el código que evalúan, y el merge a `main` lo decide un humano después de que el pipeline pasa el *quality gate*.

## Agentes

| Agente | Responsabilidad | Permisos (aplicados por la guardia) | Modelo |
|---|---|---|---|
| [desarrollador](desarrollador/) | Implementa la HU desde sus CA y escenarios BDD | Lee el repo; escribe en `src/`, `tests/`, `features/step_definitions` y `features/support`; ejecuta pruebas. **Rama propia `agente/hu-xxx`, nunca `main`**; no commit/push | opus |
| [pruebas](pruebas/) | Mapea CA → pruebas, agrega las que faltan, ejecuta y decide | Lee; escribe **solo** en `tests/unit` y `tests/integration`; ejecuta pruebas | sonnet |
| [seguridad](seguridad/) | Revisa el diff y los reportes SAST/SCA contra STRIDE, ASVS y OWASP Top 10; clasifica hallazgos | **Solo lectura** | opus |
| [calidad](calidad/) | Evalúa métricas contra los umbrales ISO/IEC 25010 y la mantenibilidad del diff | **Solo lectura** | sonnet |
| [documentacion](documentacion/) | Mantiene trazabilidad, ADR y OpenAPI; propone el README | Escribe **solo en `docs/`** | sonnet |
| [orquestador](orquestador/) | Coordina el flujo, mide con herramientas, aplica las reglas y se detiene en los puntos de control | Programa **determinista** (no es un LLM): crea la rama, versiona, ejecuta herramientas | — |

Cada carpeta contiene: `README.md` (rol, objetivo, herramientas y permisos justificados, entradas/salidas, criterio, límites), `prompt.md` (prompt de sistema versionado), `permisos.json` (lo que hace cumplir la guardia) y `salida.schema.json` (formato obligatorio de su respuesta).

## Flujo del ciclo de una historia

```mermaid
flowchart TD
    H0([PC-1 Humana: escribe/aprueba la HU,<br/>sus CA y el .feature]) --> O1[Orquestador: crea la rama agente/hu-xxx desde main]
    O1 --> D[Agente desarrollador<br/>implementa código, pasos BDD y pruebas]
    D --> C1[Orquestador: commit 'Agente desarrollador']
    C1 --> M[Orquestador mide con herramientas<br/>PHPUnit · Cucumber · PHPStan · ESLint · Semgrep · composer/npm audit · jscpd · quality-gate]
    M --> P[Agente de pruebas<br/>CA → pruebas; agrega las que faltan]
    P --> S[Agente de seguridad<br/>STRIDE · ASVS · OWASP Top 10 · SAST/SCA]
    S --> Q[Agente de calidad<br/>ISO/IEC 25010 · umbrales]
    Q --> V{¿Los tres<br/>APROBARON?<br/>orquestador contrasta<br/>con las mediciones}
    V -- No, iteración < 3 --> R[Observaciones de los revisores] --> D
    V -- No, 3 iteraciones --> H1
    V -- Sí --> H1([PC-3 Humana: revisa diff + evidencia<br/>aprueba o rechaza con justificación])
    H1 -- Rechaza --> R
    H1 -- Aprueba --> DOC[Agente de documentación<br/>trazabilidad · ADR · OpenAPI]
    DOC --> PR[Humana: push de la rama y pull request]
    PR --> CI[Pipeline CI/CD: pruebas, BDD, cobertura, SAST, SCA,<br/>secretos, Docker, E2E, k6, ZAP → quality gate]
    CI -- Rojo --> R
    CI -- Verde --> H2([PC-4 Humana: merge a main<br/>rama protegida])
```

## Puntos de control humano

| Punto | Dónde | Qué decide la estudiante | Cómo queda registrado |
|---|---|---|---|
| **PC-1** Especificación | Antes del ciclo | Qué historia se implementa, sus CA y sus escenarios `.feature`. Los agentes no pueden cambiar los `.feature` (son el contrato) | Commit de la HU y del `.feature` (autor humano) |
| **PC-2** Configuración de los agentes | Antes del ciclo | Prompts, permisos, modelos, topes de gasto y umbrales de calidad (`docs/calidad/umbrales.json`). Ningún agente puede modificarlos | Commits en `agents/` y `docs/calidad/` (autor humano); el pipeline verifica que `.claude/agents` coincida |
| **PC-3** Revisión de la historia | Cuando los tres revisores aprueban, o tras 3 iteraciones sin acuerdo | Aprobar o rechazar con justificación; puede corregir una clasificación de un agente (por ejemplo un falso positivo de seguridad) | `evidencia/<HU>/decisiones-humanas.md` y `estado.json` (`--decision`, `--justificacion`) |
| **PC-4** Integración | Pull request a `main` | Merge solo si el pipeline está verde (rama protegida) y la revisión del diff convence | Historial del PR en GitHub |

## Plataforma elegida y justificación

**Claude Code en modo no interactivo (`claude -p`) controlado por un orquestador propio en Node.js**, con hooks de Claude Code como mecanismo de control de permisos. Las mismas definiciones se exponen como **subagentes de Claude Code** (`.claude/agents/`) para usarlas en una sesión interactiva.

| Criterio | Por qué esta opción |
|---|---|
| Control real de permisos | Claude Code permite limitar herramientas por ejecución (`--tools`, `--permission-mode dontAsk`) y, sobre todo, **interceptar cada llamada con un hook *PreToolUse***: la guardia bloquea rutas y comandos aunque el modelo sea manipulado. En CrewAI/AutoGen/LangGraph los permisos dependen de las herramientas que uno programe; aquí se reutiliza un agente de código maduro y se le **quitan** capacidades. |
| Salidas verificables | `--json-schema` obliga a cada agente a responder con un JSON válido para su esquema; el orquestador no interpreta texto libre. |
| Orquestación determinista | El flujo (orden, reintentos, quién aprueba) está en código revisable y probado, no en un LLM "jefe" que podría saltarse un paso o ser inyectado. Es más simple de explicar y de auditar que un grafo LangGraph. |
| Trazabilidad | `--output-format stream-json` deja el registro completo de cada sesión (herramientas, resultados, costo) en `evidencia/`. |
| Costo y límites | `--max-budget-usd` por agente (OWASP LLM10) y modelos distintos según la tarea (opus para desarrollar y revisar seguridad; sonnet para el resto). |
| Integración con el pipeline | Los agentes trabajan sobre ramas y el merge pasa por GitHub Actions con quality gate: la IA nunca integra a `main`. |

Alternativas descartadas: **GitHub Actions con LLM** (los agentes correrían con los secretos del repositorio y con permisos de escritura del token del workflow: mayor superficie de ataque), **n8n** (orientado a integraciones, no a edición de código), **CrewAI/LangGraph** (habría que reimplementar las herramientas de lectura/edición/ejecución y su control de acceso).

## Cómo ejecutarlo

Requisitos: Claude Code (`claude`) autenticado, PHP 8.2 + Composer, Node 20+, PostgreSQL con la base de pruebas `backend_test` (la usa el BDD).

```bash
# 1. (PC-1) La historia y su .feature ya están en main.
# 2. Ciclo automático hasta el punto de control humano:
node agents/orquestador/orquestar.mjs --hu HU-021
# 3. (PC-3) Revisar evidencia/HU-021/README.md y git diff main..agente/hu-021, y decidir:
node agents/orquestador/orquestar.mjs --hu HU-021 --decision aprobar --justificacion "..."
#    (o --decision rechazar --justificacion "qué debe cambiar": vuelve al desarrollador)
# 4. Documentación (automática tras aprobar) y luego, a mano:
git push -u origin agente/hu-021   # abrir el PR; el pipeline decide con el quality gate (PC-4)

# Mantener sincronizadas las definiciones de subagentes y probar la guardia:
node agents/orquestador/sincronizar.mjs
node --test agents/orquestador/guardia.test.mjs
```

## Seguridad de los agentes

Las mitigaciones frente al **OWASP Top 10 para aplicaciones LLM** (inyección de prompts directa e indirecta, exposición de información sensible, agencia excesiva y confianza ciega en las salidas) están en [`docs/seguridad/owasp-llm-top10.md`](../docs/seguridad/owasp-llm-top10.md). Resumen: datos del repositorio delimitados y tratados como no confiables, revisores de solo lectura, guardia determinista con 40 pruebas automatizadas, secretos fuera del alcance de los agentes y redactados en los registros, salidas con esquema JSON contrastadas con mediciones reales, y humano en los puntos de decisión.

## Evidencia

`evidencia/<HU>/` guarda, por cada ejecución: la tarea recibida, el registro completo de la sesión (`.jsonl`, con secretos redactados), la salida validada (`.resultado.json`), el registro de la guardia (`guardia.jsonl`), las observaciones de cada rechazo y las decisiones humanas. Ver [`evidencia/README.md`](../evidencia/README.md).
