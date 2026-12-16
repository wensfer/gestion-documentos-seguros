# Agente desarrollador

## Rol y objetivo

Implementar una historia de usuario a partir de sus criterios de aceptación y de sus escenarios BDD (que no puede modificar), con código, pasos BDD y pruebas PHPUnit, hasta dejar en verde `php artisan test` y los escenarios de la historia.

## Prompt de sistema

Versionado en [`prompt.md`](prompt.md). El orquestador lo agrega al prompt base de Claude Code (`--append-system-prompt`) y `agents/orquestador/sincronizar.mjs` lo copia a `.claude/agents/desarrollador.md` para usarlo también como subagente interactivo; el pipeline verifica que ambos coincidan.

## Herramientas y permisos

Configurados en [`permisos.json`](permisos.json) y aplicados en **tres capas**: (1) `claude -p --tools` solo expone estas herramientas; (2) `--permission-mode dontAsk` niega cualquier otra; (3) la guardia `agents/orquestador/guardia.mjs` (hook *PreToolUse*) revisa cada llamada contra las rutas y comandos permitidos, aunque el modelo sea manipulado.

| Herramienta | Justificación |
|---|---|
| Read/Glob/Grep | necesita conocer el código, las historias y los escenarios para implementar |
| Edit/Write | implementa código, pruebas y pasos BDD; solo en las rutas de 'escritura' y siempre en una rama propia (agente/hu-xxx) que crea el orquestador, nunca en main |
| Bash | solo para ejecutar pruebas y análisis estático y ver el estado de git; sin red, sin instalar dependencias, sin commit/push (los hace el orquestador) |

- **Modelo:** `opus` · **tope de gasto por ejecución:** US$ 8 (`--max-budget-usd`, OWASP LLM10).
- **Puede escribir en:** `^src/backend/(app|database|routes|config|lang|resources)/`, `^src/frontend/src/`, `^tests/(unit|integration)/`, `^features/step_definitions/`, `^features/support/`
- **Tiene prohibido escribir en:** `\.feature$`, `^docs/`, `^agents/`, `^\.github/`, `^\.claude/`, `^tools/`, `composer\.(json|lock)$`, `package(-lock)?\.json$`
- **Comandos permitidos (prefijos):** `php artisan test`, `php artisan route:list`, `php artisan migrate:fresh --env=testing`, `php -l`, `vendor/bin/phpstan analyse`, `vendor/bin/pint --test`, `npx cucumber-js`, `npx eslint`, `git status`, `git diff`, `git log`
- **Sin:** servidores MCP (`--strict-mcp-config`), navegación web, subagentes ni la configuración personal del usuario (`--setting-sources project`).

## Entradas

Tarea del orquestador (`NN-iterN-desarrollador.tarea.md`): identificador de la HU, ruta del `.feature`, sección de la historia copiada de `docs/historias-usuario.md` entre delimitadores `<<<HISTORIA … HISTORIA>>>` y, desde la iteración 2, las observaciones de los revisores entre `<<<OBSERVACIONES … OBSERVACIONES>>>`.

## Salidas

JSON validado con [`salida.schema.json`](salida.schema.json): resumen, archivos modificados, CA implementados (con su prueba), resultados de PHPUnit/BDD que dice haber obtenido, decisiones para el humano, respuesta a cada observación, alertas de inyección y mensaje de commit. El orquestador versiona los cambios con el autor `Agente desarrollador` en la rama `agente/hu-xxx`.

## Criterio de aprobación / rechazo

No aprueba nada: **entrega**. Su entrega se considera lista para revisión cuando dice tener todo en verde; quien decide son pruebas, seguridad y calidad. Lo que reporta se contrasta con las mediciones del orquestador (no se le cree sin medir).

## Límites (prohibido)

No modifica `.feature`, `docs/`, `agents/`, `.github/`, `tools/` ni dependencias; no hace commit, push, checkout ni merge; no lee `.env` ni secretos; no usa red; no instala paquetes; no desactiva pruebas. Todo esto lo bloquea la guardia además del prompt.
