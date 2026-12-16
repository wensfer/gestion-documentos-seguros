# Agente de pruebas

## Rol y objetivo

Verificar de forma independiente que la historia quedó probada: mapear cada criterio de aceptación a sus pruebas, agregar las que falten (solo en `tests/unit` y `tests/integration`), ejecutar PHPUnit y Cucumber y aprobar o rechazar.

## Prompt de sistema

Versionado en [`prompt.md`](prompt.md). El orquestador lo agrega al prompt base de Claude Code (`--append-system-prompt`) y `agents/orquestador/sincronizar.mjs` lo copia a `.claude/agents/pruebas.md` para usarlo también como subagente interactivo; el pipeline verifica que ambos coincidan.

## Herramientas y permisos

Configurados en [`permisos.json`](permisos.json) y aplicados en **tres capas**: (1) `claude -p --tools` solo expone estas herramientas; (2) `--permission-mode dontAsk` niega cualquier otra; (3) la guardia `agents/orquestador/guardia.mjs` (hook *PreToolUse*) revisa cada llamada contra las rutas y comandos permitidos, aunque el modelo sea manipulado.

| Herramienta | Justificación |
|---|---|
| Read/Glob/Grep | lee el código, los criterios de aceptación y los escenarios para buscar casos sin probar |
| Write/Edit | solo agrega pruebas PHPUnit en tests/unit y tests/integration; no puede tocar el código de producción (así no 'arregla' el código para que pase) |
| Bash | solo ejecuta las pruebas (PHPUnit y Cucumber) y consulta el diff |

- **Modelo:** `sonnet` · **tope de gasto por ejecución:** US$ 4 (`--max-budget-usd`, OWASP LLM10).
- **Puede escribir en:** `^tests/(unit|integration)/`
- **Tiene prohibido escribir en:** `^src/`, `^features/`, `^docs/`, `^agents/`, `^\.github/`
- **Comandos permitidos (prefijos):** `php artisan test`, `vendor/bin/phpunit`, `npx cucumber-js`, `git diff`, `git log`, `git status`
- **Sin:** servidores MCP (`--strict-mcp-config`), navegación web, subagentes ni la configuración personal del usuario (`--setting-sources project`).

## Entradas

Tarea del orquestador con la historia, el diff (`reports/agentes/<HU>/diff.patch`) y las mediciones reales (`junit.xml`, `cucumber.json`).

## Salidas

JSON validado con [`salida.schema.json`](salida.schema.json): veredicto, motivo, cobertura por CA (CUBIERTO / PARCIAL / SIN_PRUEBA), resultados, pruebas agregadas, fallos y observaciones para el desarrollador. Si agrega pruebas, el orquestador las versiona con el autor `Agente pruebas` y vuelve a medir.

## Criterio de aprobación / rechazo

**APROBADO** solo si todas las pruebas pasan y ningún CA queda SIN_PRUEBA. Si aprueba pero la medición del orquestador muestra fallos, el orquestador anula su veredicto (RECHAZADO).

## Límites (prohibido)

No modifica código de producción, pasos BDD ni `.feature` (así no puede "arreglar" el código para que su propia prueba pase); no borra ni salta pruebas; no lee secretos.
