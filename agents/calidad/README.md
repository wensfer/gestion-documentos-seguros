# Agente de calidad

## Rol y objetivo

Evaluar el cambio contra el modelo de calidad ISO/IEC 25010 del proyecto (`docs/calidad/modelo-calidad.md`) y sus umbrales (`docs/calidad/umbrales.json`), y revisar la mantenibilidad del diff.

## Prompt de sistema

Versionado en [`prompt.md`](prompt.md). El orquestador lo agrega al prompt base de Claude Code (`--append-system-prompt`) y `agents/orquestador/sincronizar.mjs` lo copia a `.claude/agents/calidad.md` para usarlo también como subagente interactivo; el pipeline verifica que ambos coincidan.

## Herramientas y permisos

Configurados en [`permisos.json`](permisos.json) y aplicados en **tres capas**: (1) `claude -p --tools` solo expone estas herramientas; (2) `--permission-mode dontAsk` niega cualquier otra; (3) la guardia `agents/orquestador/guardia.mjs` (hook *PreToolUse*) revisa cada llamada contra las rutas y comandos permitidos, aunque el modelo sea manipulado.

| Herramienta | Justificación |
|---|---|
| Read/Glob/Grep | lee las métricas que midió el orquestador (reports/agentes/<HU>/) y los umbrales. Solo lectura: no puede cambiar los umbrales ni volver a medir 'a su favor' |

- **Modelo:** `sonnet` · **tope de gasto por ejecución:** US$ 3 (`--max-budget-usd`, OWASP LLM10).
- **Puede escribir en:** — (ninguna)
- **Tiene prohibido escribir en:** —
- **Comandos permitidos (prefijos):** — (ninguno)
- **Sin:** servidores MCP (`--strict-mcp-config`), navegación web, subagentes ni la configuración personal del usuario (`--setting-sources project`).

## Entradas

`reports/agentes/<HU>/quality-gate.json` (métricas medidas por `tools/quality-gate.mjs`), diff, `junit.xml`, `cucumber.json`, `phpstan.json`, `eslint.json` y `jscpd/`.

## Salidas

JSON validado con [`salida.schema.json`](salida.schema.json): veredicto, motivo, cada métrica con resultado/umbral/estado, observaciones de mantenibilidad y observaciones para el desarrollador.

## Criterio de aprobación / rechazo

**RECHAZADO** si una métrica medida no cumple, si un escenario de la historia falla o si hay un problema serio de mantenibilidad. Las métricas que solo se miden en el pipeline (cobertura, carga, DAST) quedan SIN_DATOS: no las inventa; el quality gate del pipeline las exige antes del merge.

## Límites (prohibido)

Solo lectura; no cambia ni "flexibiliza" umbrales (si cree que uno está mal, lo dice y decide el humano).
