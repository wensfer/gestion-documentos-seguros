# Caso en que la estudiante corrigió una decisión de los agentes

## HU-021: los tres revisores aprobaron y la estudiante la devolvió

**Qué decidieron los agentes.** En la iteración 2, pruebas, seguridad y calidad aprobaron la historia. El desarrollador había registrado el middleware `CabecerasSeguridad` en `AppServiceProvider`, mientras los demás middleware se configuran en `bootstrap/app.php`. Lo hizo así porque su guardia no le permite escribir en `bootstrap/`. Calidad lo anotó como observación menor, sin rechazar.

**Qué decidió la estudiante (PC-3, 2026-12-16).** Devolver la historia. Su justificación, en sus palabras:

> "la devolví para que el middleware quede registrado en un solo lugar"

**Qué cambió.**

| Cambio | Quién | Commit |
|---|---|---|
| Registro en `bootstrap/app.php` y cabeceras de nginx en `/api` | Fuera del agente, con ayuda del asistente de IA: son rutas que el agente no puede escribir | `92a8178` |
| Quitar el registro de `AppServiceProvider` y endurecer el paso BDD de `X-Frame-Options` | Agente desarrollador (iteración 3) | `5aea163` |

**Cómo terminó.** Los tres revisores aprobaron la iteración 3 y la estudiante aprobó la historia:

> "la apruebo porque el middleware ya quedó en un solo lugar"

**Evidencia:** [`decisiones-humanas.md`](../HU-021/decisiones-humanas.md), [`README de HU-021`](../HU-021/README.md) y el ADR-007.

**Transparencia:** el asistente de IA presentó las observaciones y recomendó devolverla; la decisión y su motivo son de la estudiante. El detalle técnico que recibió el agente lo redactó el asistente a partir de los revisores, y así consta en el registro.
