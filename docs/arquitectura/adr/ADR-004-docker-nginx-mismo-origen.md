# ADR-004 · Despliegue con Docker Compose y nginx como proxy en el mismo origen

- **Estado:** Aceptado · **Fecha:** 2026-12 (Proyecto Final) · **Decide:** la estudiante

## Contexto
El pipeline debe construir una imagen Docker y ejecutar pruebas E2E, de carga y DAST contra la aplicación real. Además el enunciado pide que el proyecto se levante de forma reproducible.

## Decisión
`docker-compose.yml` con cuatro servicios: `db` (postgres:18-alpine, sin puertos publicados), `backend` (php:8.2-apache, `APP_DEBUG=false`, migraciones al arrancar, healthcheck `/up`), `scheduler` (misma imagen con `schedule:work`) y `frontend` (nginx 1.29 con la SPA compilada y **proxy de `/api` al backend**). Los secretos (`APP_KEY`, `DB_PASSWORD`) solo vienen del `.env` local o de secretos generados en CI.

## Alternativas
| Alternativa | Por qué no |
|---|---|
| SPA y API en orígenes distintos | Requiere CORS con credenciales y complica la CSP |
| Una sola imagen con todo | Mezcla procesos (web, programador, BD) y empeora el aislamiento |
| Kubernetes | Excesivo para el alcance |

## Consecuencias
- (+) Mismo origen: CSP `connect-src 'self'`, sin CORS en producción; la base queda en la red interna (T-19).
- (+) ZAP, Playwright y k6 prueban exactamente la imagen que se integraría.
- (−) Docker no está disponible en el equipo local de desarrollo: la validación de la imagen ocurre en el pipeline.
