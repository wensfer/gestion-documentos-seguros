# Evidencia del Proyecto Final

| Qué pide el enunciado (3.8) | Dónde está |
|---|---|
| Logs de los agentes en al menos 3 historias completas | [`HU-021/`](HU-021/), [`HU-020/`](HU-020/), [`HU-022/`](HU-022/): cada una con su `README.md` (resumen, veredictos, commits y costo), la tarea que recibió cada agente, el registro completo de cada sesión (`.jsonl`), su salida validada (`.resultado.json`) y el registro de la guardia de permisos (`guardia.jsonl`) |
| Al menos un caso en que un revisor rechazó el trabajo del desarrollador y cómo se resolvió | [`casos/rechazo-revisor.md`](casos/rechazo-revisor.md) (enlaza las observaciones `observaciones-iterN.md` y la iteración siguiente) |
| Al menos un caso en que la estudiante rechazó o corrigió una decisión de un agente, con justificación | [`casos/decision-humana.md`](casos/decision-humana.md) y `HU-0xx/decisiones-humanas.md` |
| Pipeline en verde y al menos uno en rojo por el quality gate | [`pipeline/`](pipeline/README.md) |

## Cómo leer el registro de una historia

1. `HU-0xx/README.md`: tabla de ejecuciones (agente, iteración, veredicto, duración, costo) y commits de la rama `agente/hu-0xx`.
2. `NN-iterN-<agente>.tarea.md`: lo que el orquestador le pidió (la historia va delimitada como dato).
3. `NN-iterN-<agente>.jsonl`: la sesión completa, línea por línea, en el formato `stream-json` de Claude Code (cada herramienta usada y su resultado). Los secretos se reemplazan por `[REDACTADO]` antes de escribir.
4. `NN-iterN-<agente>.resultado.json`: la salida estructurada (validada con `agents/<agente>/salida.schema.json`), costo, turnos y permisos denegados.
5. `guardia.jsonl`: cada herramienta pedida por los agentes y si la guardia la **permitió** o la **bloqueó** (con el motivo).
6. `observaciones-iterN.md`: lo que los revisores devolvieron al desarrollador cuando rechazaron.
7. `decisiones-humanas.md`: la decisión de la estudiante en el punto de control PC-3, con su justificación.

Las mediciones con herramientas de cada iteración (junit, cucumber, phpstan, semgrep, audits, diff) se regeneran en `reports/agentes/HU-0xx/` (no se versionan: son reproducibles con `node agents/orquestador/orquestar.mjs --hu HU-0xx --solo-mediciones`).
