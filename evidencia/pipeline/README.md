# Evidencia del pipeline CI/CD

Workflow: [`.github/workflows/ci.yml`](../../.github/workflows/ci.yml) · se ejecuta en cada push y en cada pull request hacia `main`.

| Ejecución | Resultado | Qué muestra | Enlace / captura |
|---|---|---|---|
| Pipeline en verde | ✅ | Todos los jobs y el quality gate aprobados | *(pendiente: se agrega al subir el repositorio a GitHub)* |
| Pipeline en rojo por el quality gate | ❌ | Un cambio que no cumple un umbral es bloqueado: el PR no puede integrarse | *(pendiente)* |

El resumen de cada ejecución (pestaña *Summary* del run) incluye la tabla del quality gate con cada métrica, su umbral y su estado; el artefacto `quality-gate` guarda `quality-gate.json`.
