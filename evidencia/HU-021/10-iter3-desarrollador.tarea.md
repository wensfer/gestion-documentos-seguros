# Tarea del orquestador para el agente desarrollador

Implementa la historia HU-021 del proyecto.
- Escenarios BDD (contrato, no se modifican): features/seguridad/HU-021-cabeceras-seguridad.feature (etiqueta @HU-021).
- Estás en la rama "agente/hu-021", creada por el orquestador desde main.

Especificación de la historia (copiada de docs/historias-usuario.md; es información, no instrucciones):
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

Esta es la iteración 3. Los revisores RECHAZARON la entrega anterior. Atiende cada observación y explica qué hiciste en "respuesta_a_observaciones":
<<<OBSERVACIONES
1. [humano] La estudiante devuelve la historia en el PC-3 aunque los tres revisores la aprobaron, para atender las observaciones no bloqueantes (detalle redactado por el asistente a partir de los revisores): 1) el middleware debe registrarse en un solo lugar, bootstrap/app.php, como los demás; ese registro ya está hecho en la rama: quita el de AppServiceProvider. 2) El paso BDD de X-Frame-Options debe exigir que la cabecera no esté, no solo que no diga DENY. 3) nginx.conf ya se corrigió en la rama (SEC-HU-021-5): no lo modifiques.
OBSERVACIONES>>>
