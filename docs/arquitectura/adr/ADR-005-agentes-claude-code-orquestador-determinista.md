# ADR-005 · Agentes con Claude Code (`claude -p`) y orquestador determinista con guardia de permisos

- **Estado:** Aceptado · **Fecha:** 2026-12 (Proyecto Final) · **Decide:** la estudiante

## Contexto
El Proyecto Final pide agentes de desarrollo, pruebas, seguridad, calidad y documentación con permisos mínimos, prompts versionados, criterios de aprobación, puntos de control humano y el principio de que ningún agente aprueba su propio trabajo.

## Decisión
Cada agente es una ejecución de **Claude Code en modo no interactivo** con su prompt (`agents/<rol>/prompt.md`), sus herramientas (`--tools`), `--permission-mode dontAsk`, salida con JSON Schema y tope de gasto. Un **orquestador en Node.js (no LLM)** decide el flujo, mide con herramientas reales y se detiene para la decisión humana. Un **hook PreToolUse** (`guardia.mjs`) hace cumplir rutas y comandos por rol.

## Alternativas
| Alternativa | Por qué no |
|---|---|
| CrewAI / AutoGen / LangGraph | Habría que programar las herramientas de lectura, edición y ejecución y su control de acceso; más superficie propia |
| Orquestador LLM ("agente jefe") | Podría saltarse pasos o ser manipulado por inyección; el flujo no sería auditable |
| Agentes dentro de GitHub Actions | Correrían con secretos del repositorio y el token de escritura del workflow |
| Subagentes de una sola sesión interactiva | Más difícil de reproducir y de limitar por rol; se ofrecen igual en `.claude/agents/` |

## Consecuencias
- (+) Permisos aplicados por código y probados (40 casos en `guardia.test.mjs`), registro completo en `evidencia/`, revisores independientes de solo lectura.
- (+) Las métricas no las inventa un modelo: las produce el orquestador con PHPUnit, Cucumber, Semgrep, etc.
- (−) Depende de un proveedor externo y tiene costo por ejecución (acotado con `--max-budget-usd`).
