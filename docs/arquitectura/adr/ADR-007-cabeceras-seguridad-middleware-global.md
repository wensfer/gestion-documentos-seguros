# ADR-007 · Cabeceras de seguridad de la API en un middleware global de Laravel

- **Estado:** Aceptado · **Fecha:** 2026-12-16 (HU-021) · **Decide:** la estudiante (aprobación en el PC-3)

## Contexto
RNF-10 pide cabeceras de seguridad en todas las respuestas de `/api`, incluidas las de error (OWASP A02). La vista previa de la copia digital (HU-017) es la única respuesta que la SPA debe poder mostrar en un marco. Detrás de Docker, nginx (ADR-004) agregaba además sus propias cabeceras a `/api`, que se duplicaban con las de Laravel y contradecían esa excepción.

## Decisión
- El middleware `CabecerasSeguridad` es la fuente de las cabeceras de `/api`. Se registra una sola vez, al principio de la pila global (`bootstrap/app.php`), y solo actúa sobre `api` y `api/*`.
- Envía `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: no-referrer`, `Content-Security-Policy: default-src 'none'; frame-ancestors 'none'` y `Cache-Control: no-store` (en toda la API, también en `/login`, que entrega el token). Quita `X-Powered-By`.
- Excepción: en la respuesta exitosa de la ruta `archivos.vista` no envía `X-Frame-Options`, y `frame-ancestors` admite `'self'` y el origen de `FRONTEND_URL`, si es válido.
- En `location /api/`, nginx declara solo `Permissions-Policy` y `Cross-Origin-Opener-Policy`, y así no hereda las cabeceras del bloque `server`, que quedan para la SPA.

## Alternativas
| Alternativa | Por qué no |
|---|---|
| nginx como fuente de las cabeceras de `/api` | La excepción depende de la ruta y del resultado de la respuesta, que conoce Laravel; además, las pruebas de integración llaman directamente a Laravel |
| Registrar el middleware también en `AppServiceProvider` | La estudiante devolvió la historia para que el registro quede en un solo lugar, como los demás middleware |

## Consecuencias
- (+) Cubre también las respuestas de error de Laravel y el preflight CORS, con pruebas de integración.
- (+) Una sola fuente para `/api`, sin cabeceras repetidas según la configuración.
- (−) Las respuestas que nginx genera sin llegar a Laravel (413, 502, 504) no llevan las cabeceras de RN-01 (SEC-HU-021-1, severidad baja, pendiente).
- (−) El comportamiento detrás de nginx se dedujo de la configuración; no se verificó en local. Falta comprobarlo en el pipeline (Docker, E2E, ZAP).
- (−) La API no envía `Strict-Transport-Security` (SEC-HU-021-2, informativo).
