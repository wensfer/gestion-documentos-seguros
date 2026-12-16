# Modelo de calidad (ISO/IEC 25010:2023)

Para cada característica del modelo de producto se define una **métrica**, la **herramienta** que la mide, el **umbral** de aceptación y el **resultado**. Los umbrales están en [`umbrales.json`](umbrales.json): los aplica `tools/quality-gate.mjs` en el pipeline (bloquea la integración si uno no se cumple) y los usa el agente de calidad. Cambiarlos es una decisión humana (punto de control PC-2).

## Métricas por característica

| Característica (subcaracterística) | ID | Métrica | Herramienta | Umbral | Resultado local (16/12/2026) | En el pipeline |
|---|---|---|---|---|---|---|
| **Adecuación funcional** (completitud, corrección) | AF-01 | Escenarios BDD que pasan | Cucumber.js (`features/`) | 100 % | 234/234 (100 %) | job `bdd` |
| | AF-02 | Pruebas PHPUnit que pasan | PHPUnit (`tests/unit`, `tests/integration`) | 100 % | 167/167 (100 %) | job `pruebas-backend` |
| **Fiabilidad** (madurez, tolerancia a fallos) | FI-01 | Cobertura de líneas de `app/` | PHPUnit + pcov (Clover) | ≥ 70 % | Se mide solo en CI (pcov no instalado en el equipo local) | job `pruebas-backend` |
| | FI-02 | Pruebas E2E de flujos críticos que pasan | Playwright (`tests/e2e`) | 100 % | 11/11 (Chrome) | job `docker-dast` |
| **Eficiencia de desempeño** (comportamiento temporal) | EF-01 | p95 de `GET /api/documentos` con 20 usuarios virtuales | k6 (`tests/performance`) | < 500 ms | Se mide en CI (k6 no instalado localmente) | job `docker-dast` |
| | EF-02 | Tasa de errores bajo carga | k6 | < 1 % | Se mide en CI | job `docker-dast` |
| **Capacidad de interacción / usabilidad** (accesibilidad) | US-01 | Violaciones WCAG 2.1 AA graves o críticas | axe-core (Playwright) | 0 | 0 en 10 páginas (tras el hallazgo QA-01) | job `docker-dast` |
| | US-02 | Puntaje de accesibilidad | Lighthouse (`/login`) | ≥ 90 | 100 | job `docker-dast` |
| **Seguridad** (confidencialidad, integridad, autenticidad, responsabilidad) | SE-01 | Hallazgos SAST de severidad ERROR | Semgrep (`p/owasp-top-ten`, `p/php`, `p/javascript`, `p/secrets`) | 0 | 0 | job `sast-calidad` |
| | SE-02 | Dependencias con vulnerabilidad alta/crítica | composer audit, npm audit, Trivy | 0 | 0 (SEC-01: 55 + 13 antes de corregir; SEC-03: 7 altas antes de actualizar Symfony) | job `sca-secretos` |
| | SE-03 | Secretos en el repositorio y su historial | Gitleaks (`fetch-depth: 0`) | 0 | 0 (Gitleaks 8.21.2, historial completo; una excepción por un texto ficticio de prueba en `.gitleaks.toml`) | job `sca-secretos` |
| | SE-04 | Alertas DAST de riesgo alto | OWASP ZAP baseline | 0 | Se mide en CI (necesita la aplicación en Docker) | job `docker-dast` |
| **Mantenibilidad** (modularidad, analizabilidad, modificabilidad) | MA-01 | Duplicación de código | jscpd | < 3 % | 1,52 % | job `sast-calidad` |
| | MA-02 | Avisos nuevos de PHPStan nivel 5 (fuera de la línea base) | PHPStan/Larastan | 0 | 0 (línea base de 126 avisos heredados) | job `sast-calidad` |
| | MA-03 | Errores de ESLint | ESLint (Vue + security) | 0 | 0 errores, 7 avisos | job `sast-calidad` |
| | — | Deuda técnica, *code smells* | SonarCloud (opcional, si existe `SONAR_TOKEN`) | Quality gate de Sonar "Sonar way" | Informativo | job `sast-calidad` |
| **Compatibilidad** (coexistencia, interoperabilidad) | — | Contrato de la API documentado y consumido por la SPA | OpenAPI 3 (`docs/arquitectura/openapi.yaml`) + E2E | Las rutas usadas por la SPA están en el contrato | Cumple (revisión manual) | — |
| **Flexibilidad / portabilidad** (adaptabilidad, instalabilidad) | — | La aplicación se construye y arranca desde cero en contenedores | Docker Compose + healthcheck `/up` | Construye y queda *healthy* | Se verifica en CI (Docker no instalado localmente) | job `docker-dast` |
| **Protección (safety)** | — | No aplica: el sistema no controla equipos ni pone en riesgo a personas | — | — | — | — |

Nota 1: medido en la rama que integra HU-020, HU-021 y HU-022 (las tres historias del ciclo de agentes).

## Pirámide de pruebas

```mermaid
flowchart TB
    P["Carga · k6 · 1 escenario (20 VU, 70 s)"]
    E["E2E · Playwright · 11 pruebas (7 flujos + 4 de accesibilidad)"]
    B["BDD · Cucumber · escenarios Gherkin de cada HU contra la API real y PostgreSQL"]
    I["Integración · PHPUnit · 138 pruebas HTTP con base de datos"]
    U["Unitarias · PHPUnit · 29 pruebas sin base de datos"]
    P --- E --- B --- I --- U
```

| Nivel | Qué prueba | Dónde | Cuándo corre |
|---|---|---|---|
| Unitarias | Reglas puras: estados del documento, umbrales de alerta, `DocumentoPolicy`, middleware de rol, excepciones de negocio | `tests/unit/` | Cada push (job `pruebas-backend`) y en el ciclo de agentes |
| Integración | Endpoints HTTP completos con base de datos (autenticación, permisos, validación, reglas) | `tests/integration/` | Cada push |
| BDD | Los criterios de aceptación de cada historia, escritos en Gherkin en español y ejecutados contra un servidor real con `backend_test` | `features/` | Cada push (job `bdd`) |
| E2E | Flujos críticos desde el navegador (login, registro, consulta, alertas, permisos por rol) + accesibilidad | `tests/e2e/` | Cada push, sobre la imagen Docker |
| Carga | Consulta de documentos con filtros bajo 20 usuarios concurrentes | `tests/performance/` | Cada push, sobre la imagen Docker |

## Hallazgo de calidad corregido: QA-01 (accesibilidad)

axe-core encontró violaciones WCAG 2.1 AA de contraste (textos `grey-7`, pestañas inactivas, colores `secondary`/`positive`), botones de ícono sin nombre accesible y la discrepancia entre etiqueta visible y nombre accesible del menú de usuario (`label-content-name-mismatch`). Se corrigió en el commit `a58d3a9`; desde entonces US-01 = 0 en 10 páginas y US-02 = 100. Detalle en [`../seguridad/hallazgos.md`](../seguridad/hallazgos.md).
