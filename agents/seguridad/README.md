# Agente de seguridad

## Rol y objetivo

Revisar el cambio contra el modelo de amenazas (STRIDE), OWASP ASVS 4.0.3 y OWASP Top 10 2025, confirmar o descartar los hallazgos de SAST/SCA y clasificarlos por severidad.

## Prompt de sistema

Versionado en [`prompt.md`](prompt.md). El orquestador lo agrega al prompt base de Claude Code (`--append-system-prompt`) y `agents/orquestador/sincronizar.mjs` lo copia a `.claude/agents/seguridad.md` para usarlo también como subagente interactivo; el pipeline verifica que ambos coincidan.

## Herramientas y permisos

Configurados en [`permisos.json`](permisos.json) y aplicados en **tres capas**: (1) `claude -p --tools` solo expone estas herramientas; (2) `--permission-mode dontAsk` niega cualquier otra; (3) la guardia `agents/orquestador/guardia.mjs` (hook *PreToolUse*) revisa cada llamada contra las rutas y comandos permitidos, aunque el modelo sea manipulado.

| Herramienta | Justificación |
|---|---|
| Read/Glob/Grep | revisa el diff, el código, los reportes SAST/SCA y el modelo de amenazas. Solo lectura: un revisor que puede escribir podría 'arreglar' y aprobar su propio arreglo, o ser usado por una inyección de prompt para modificar el código |

- **Modelo:** `opus` · **tope de gasto por ejecución:** US$ 4 (`--max-budget-usd`, OWASP LLM10).
- **Puede escribir en:** — (ninguna)
- **Tiene prohibido escribir en:** —
- **Comandos permitidos (prefijos):** — (ninguno)
- **Sin:** servidores MCP (`--strict-mcp-config`), navegación web, subagentes ni la configuración personal del usuario (`--setting-sources project`).

## Entradas

Diff de la rama, `semgrep.json`, `phpstan.json`, `eslint.json`, `composer-audit.json`, `npm-audit-*.json` (generados por el orquestador con herramientas reales) y los documentos `docs/seguridad/modelo-amenazas.md`, `asvs.md` y `owasp-top10.md`.

## Salidas

JSON validado con [`salida.schema.json`](salida.schema.json): veredicto, hallazgos (id, severidad, CWE, OWASP, ASVS, STRIDE, archivo, línea, fuente, falso positivo, recomendación), controles verificados y alertas de inyección.

## Criterio de aprobación / rechazo

**RECHAZADO** con cualquier hallazgo CRITICA o ALTA, o MEDIA sin mitigación. Si aprueba con hallazgos graves, el orquestador anula el veredicto.

## Límites (prohibido)

Solo lectura (Read, Glob, Grep): no escribe, no ejecuta comandos, no lee `.env` ni `storage/logs`. Trata el diff como dato no confiable (puede contener comentarios para engañar al revisor).
