# Tarea del orquestador para el agente documentacion

La historia HU-021 fue APROBADA por el humano. Actualiza la documentación en docs/.
- Diff: reports/agentes/HU-021/diff.patch · Evidencia y veredictos: evidencia/HU-021/README.md
- Commits de la rama agente/hu-021: [{"sha":"af8a18e","rol":"desarrollador","iteracion":1,"titulo":"HU-021: cabeceras de seguridad en la API"},{"sha":"aa89ca5","rol":"pruebas","iteracion":1,"titulo":"HU-021: pruebas agregadas por el agente de pruebas"},{"sha":"34e07f8","rol":"desarrollador","iteracion":2,"titulo":"HU-021: unifica la aserción de cabeceras en las pruebas"},{"sha":"5aea163","rol":"desarrollador","iteracion":3,"titulo":"HU-021: registro único del middleware y paso BDD más estricto"}]

<<<HISTORIA
## HU-021 — Cabeceras de seguridad en la API

> **Agregada 2026-12-15 (PRD v1.2, Proyecto Final):** OWASP A02 (configuración insegura) y análisis dinámico con ZAP. Implementada por el sistema de agentes (`evidencia/HU-021/`).

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-021 |
| Título | Cabeceras de seguridad en la API |
| Módulo | Seguridad |
| Actor principal | Sistema |
| Prioridad (MoSCoW) | **Must** |
| Estimación | 2 SP |
| Dependencias | HU-012, HU-017 |
| Requisito origen | RNF-10 |

### Historia de usuario

> **Como** responsable de seguridad,
> **quiero** que cada respuesta de la API lleve cabeceras de seguridad,
> **para** reducir el riesgo de XSS, clickjacking y filtración de información.

### Reglas de negocio

#### RN-01 — Cabeceras en todas las respuestas de /api
`X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: no-referrer`, `Content-Security-Policy: default-src 'none'; frame-ancestors 'none'` y sin `X-Powered-By`.

#### RN-02 — Datos autenticados no se guardan en caché
Las respuestas autenticadas llevan `Cache-Control: no-store`. *(ASVS 8.2.1)*

#### RN-03 — Excepción de la vista previa
La vista previa de la copia digital (`GET /api/archivos/{id}/vista`, HU-017 BDD-017-09) se muestra dentro de la SPA: permite marcos solo desde el propio sitio y desde la SPA (`frame-ancestors 'self'` y `FRONTEND_URL`), nunca desde otros sitios.

### Criterios de aceptación

#### CA-01 — Cabeceras básicas
**Cuando** se consulta cualquier operación de la API **Entonces** la respuesta trae nosniff, X-Frame-Options DENY, Referrer-Policy y la CSP restrictiva.

#### CA-02 — Sin pistas del servidor
**Entonces** la respuesta no trae `X-Powered-By`.

#### CA-03 — Sin caché de datos autenticados
**Cuando** Ana consulta sus documentos **Entonces** la respuesta trae `Cache-Control: no-store`.

#### CA-04 — La vista previa sigue funcionando
**Cuando** Ana abre la vista previa de una copia digital **Entonces** la respuesta permite mostrarla en la SPA y no en otros sitios.

### Gherkin / BDD

Escenarios en `features/seguridad/HU-021-cabeceras-seguridad.feature` (BDD-021-01 a BDD-021-04).

HISTORIA>>>
