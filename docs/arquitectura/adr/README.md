# Registro de decisiones de arquitectura (ADR)

| ADR | Decisión | Estado |
|---|---|---|
| [ADR-001](ADR-001-stack-laravel-quasar-postgresql.md) | Stack Laravel + Vue/Quasar + PostgreSQL con API REST interna | Aceptado |
| [ADR-002](ADR-002-estado-calculado-y-revision-diaria.md) | Estado calculado y revisión diaria idempotente de alertas | Aceptado |
| [ADR-003](ADR-003-sanctum-token-bearer.md) | Token Bearer de Sanctum con expiración y revocación | Aceptado |
| [ADR-004](ADR-004-docker-nginx-mismo-origen.md) | Docker Compose con nginx como proxy en el mismo origen | Aceptado |
| [ADR-005](ADR-005-agentes-claude-code-orquestador-determinista.md) | Agentes con Claude Code y orquestador determinista con guardia | Aceptado |
| [ADR-006](ADR-006-ci-github-actions-quality-gate.md) | GitHub Actions con quality gate basado en umbrales versionados | Aceptado |
| [ADR-007](ADR-007-cabeceras-seguridad-middleware-global.md) | Cabeceras de seguridad de la API en un middleware global de Laravel | Aceptado |
| [ADR-008](ADR-008-registro-eventos-seguridad.md) | Registro de eventos de seguridad en base de datos, con IP real tras el proxy, límite por IP y retención | Aceptado |

Formato: contexto, decisión, alternativas consideradas y consecuencias. Un ADR aceptado no se edita: si la decisión cambia, se escribe uno nuevo que lo reemplaza.
