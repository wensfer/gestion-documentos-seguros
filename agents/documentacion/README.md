# Agente de documentación

## Rol y objetivo

Después de la aprobación humana, mantener al día la matriz de trazabilidad (`docs/trazabilidad.md`), los ADR (`docs/arquitectura/adr/`) y el contrato OpenAPI (`docs/arquitectura/openapi.yaml`); proponer los cambios del README.

## Prompt de sistema

Versionado en [`prompt.md`](prompt.md). El orquestador lo agrega al prompt base de Claude Code (`--append-system-prompt`) y `agents/orquestador/sincronizar.mjs` lo copia a `.claude/agents/documentacion.md` para usarlo también como subagente interactivo; el pipeline verifica que ambos coincidan.

## Herramientas y permisos

Configurados en [`permisos.json`](permisos.json) y aplicados en **tres capas**: (1) `claude -p --tools` solo expone estas herramientas; (2) `--permission-mode dontAsk` niega cualquier otra; (3) la guardia `agents/orquestador/guardia.mjs` (hook *PreToolUse*) revisa cada llamada contra las rutas y comandos permitidos, aunque el modelo sea manipulado.

| Herramienta | Justificación |
|---|---|
| Read/Glob/Grep | lee el código integrado, las historias y la evidencia para documentar |
| Edit/Write | solo en docs/ (trazabilidad, ADR, README técnico); el README de la raíz lo propone en su salida y lo aplica el humano |

- **Modelo:** `sonnet` · **tope de gasto por ejecución:** US$ 3 (`--max-budget-usd`, OWASP LLM10).
- **Puede escribir en:** `^docs/`
- **Tiene prohibido escribir en:** `^docs/calidad/umbrales\.json$`, `^docs/reflexion\.md$`, `^docs/bitacora-ia\.md$`
- **Comandos permitidos (prefijos):** — (ninguno)
- **Sin:** servidores MCP (`--strict-mcp-config`), navegación web, subagentes ni la configuración personal del usuario (`--setting-sources project`).

## Entradas

Historia aprobada, diff, evidencia y veredictos (`evidencia/<HU>/README.md`) y la lista de commits de la rama.

## Salidas

JSON validado con [`salida.schema.json`](salida.schema.json): resumen, archivos modificados, ADR creados y propuesta de README (que el orquestador guarda en `evidencia/<HU>/propuesta-readme.md` para que el humano la aplique).

## Criterio de aprobación / rechazo

No aprueba ni rechaza: documenta lo que otros aprobaron. Lo que escribe se revisa en el pull request (y el humano lo integra).

## Límites (prohibido)

Escritura **solo en `docs/`**; no toca `docs/calidad/umbrales.json`, `docs/reflexion.md` ni `docs/bitacora-ia.md`; no inventa números de PR ni métricas; no copia secretos.
