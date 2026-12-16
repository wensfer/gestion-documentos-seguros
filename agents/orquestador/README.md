# Orquestador

Programa **determinista** en Node.js (no es un LLM) que coordina el ciclo de agentes. Ver el flujo completo en [`../README.md`](../README.md).

| Archivo | Qué hace |
|---|---|
| `orquestar.mjs` | Crea la rama `agente/hu-xxx`, ejecuta cada agente con `claude -p` y sus permisos, versiona el trabajo de cada agente con su propio autor, mide con herramientas reales, junta los veredictos, devuelve observaciones al desarrollador (máx. 3 iteraciones), se detiene en el punto de control humano y, tras la aprobación, ejecuta el agente de documentación. |
| `guardia.mjs` | Hook *PreToolUse* de Claude Code: antes de cada herramienta, verifica rol, herramienta, rutas de lectura/escritura y comandos permitidos (`agents/<rol>/permisos.json`). Código 2 = bloqueado. Registra cada decisión en `evidencia/<HU>/guardia.jsonl`. |
| `guardia.test.mjs` | 40 pruebas de la guardia (`node --test`), ejecutadas en el pipeline. |
| `sincronizar.mjs` | Genera `.claude/agents/<rol>.md` desde los prompts versionados; `--verificar` lo comprueba en el pipeline. |

## Reglas que aplica el orquestador (no el LLM)

1. El desarrollador trabaja siempre en `agente/hu-xxx`, creada desde `main`; el orquestador hace los commits (autor `Agente <rol>`), nunca push ni merge.
2. Las métricas las miden herramientas (PHPUnit, Cucumber, PHPStan, ESLint, Semgrep, composer/npm audit, jscpd, `tools/quality-gate.mjs`); los agentes las leen, no las producen.
3. **No confía ciegamente en los veredictos:** si pruebas o calidad aprueban con pruebas fallidas medidas, o seguridad aprueba con hallazgos ALTA/CRITICA, el veredicto se anula a RECHAZADO.
4. Una salida que no cumple su esquema JSON cuenta como RECHAZADO.
5. Sin la decisión humana (`--decision` con `--justificacion`) no hay documentación ni PR.
6. Los registros se guardan con secretos redactados (tokens Sanctum, `APP_KEY`, contraseñas, claves de API).
