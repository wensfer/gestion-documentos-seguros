# ADR-006 · CI/CD en GitHub Actions con quality gate propio basado en umbrales versionados

- **Estado:** Aceptado · **Fecha:** 2026-12 (Proyecto Final) · **Decide:** la estudiante

## Contexto
El pipeline debe correr en cada push o PR: dependencias, pruebas unitarias/integración/BDD, cobertura con umbral, SAST, SCA, secretos, calidad, imagen Docker y DAST, con un quality gate que bloquee la integración. El repositorio público está en GitHub; el del curso en GitLab.

## Decisión
**GitHub Actions** (`.github/workflows/ci.yml`) con jobs paralelos y un job final `quality-gate` que ejecuta `tools/quality-gate.mjs` sobre los reportes de todos los jobs, comparándolos con `docs/calidad/umbrales.json` (modelo ISO/IEC 25010). La rama `main` se protege exigiendo ese check. SonarCloud es opcional (si existe `SONAR_TOKEN`); jscpd, PHPStan y ESLint cubren la calidad sin depender de él.

## Alternativas
| Alternativa | Por qué no |
|---|---|
| GitLab CI | Viable, pero el repositorio de trabajo y la protección de ramas están en GitHub; los minutos de runners compartidos son limitados |
| Quality gate solo de SonarCloud | No cubre BDD, E2E, k6, ZAP ni accesibilidad |
| Un solo job secuencial | Más lento y oculta qué etapa falló |

## Consecuencias
- (+) Un solo lugar para los umbrales, usado igual por el pipeline y por el agente de calidad; cambiarlos es un commit humano visible (PC-2).
- (+) El resumen del job muestra cada métrica con su umbral y estado.
- (−) La cobertura (pcov), Docker, k6 y ZAP solo se miden en CI, no en el equipo local.
