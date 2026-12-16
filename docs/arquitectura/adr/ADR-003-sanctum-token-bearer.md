# ADR-003 · Autenticación con token Bearer de Sanctum (no cookie de sesión)

- **Estado:** Aceptado · **Fecha:** 2026-10, revisado en el Proyecto Final · **Decide:** la estudiante

## Contexto
La SPA llama a la API. En desarrollo SPA y API están en orígenes distintos (`:9000` y `:8000`); en Docker comparten origen a través de nginx. Hay que autenticar, expirar sesiones y revocarlas (al cerrar sesión, al desactivar un usuario y al cambiar la contraseña).

## Decisión
Tokens personales de **Laravel Sanctum** enviados en `Authorization: Bearer`, con **expiración de 480 minutos**, guardados en `localStorage` por la SPA. El servidor guarda solo el hash SHA-256 del token, por lo que puede revocarlo (logout, desactivación, HU-022).

## Alternativas
| Alternativa | Por qué no |
|---|---|
| Sesión con cookie `HttpOnly` (Sanctum modo SPA) | Más resistente a robo por XSS, pero exige mismo dominio, CSRF y configuración de cookies distinta en desarrollo y Docker; se deja como mejora |
| JWT sin estado | No se puede revocar un token antes de que expire sin una lista negra |
| Token en `sessionStorage` | Se perdería al abrir otra pestaña; la diferencia de riesgo frente a XSS es mínima |

## Consecuencias
- (+) Sin CSRF (no hay cookies de sesión), revocación inmediata, expiración controlada (ASVS 3.3.1, 3.3.2).
- (−) Un XSS podría leer el token (T-03, riesgo residual aceptado). Se compensa con: Vue escapa la salida, `v-html` prohibido por ESLint, CSP `script-src 'self'`, expiración de 8 h y "cerrar todas las sesiones".
