# ADR-007 · Registro de eventos de seguridad en la base de datos, con IP real tras el proxy

- **Estado:** Aceptado · **Fecha:** 2026-12-16 (HU-020) · **Decide:** la estudiante

## Contexto
RNF-09 y HU-020 piden registrar inicios de sesión, bloqueos y accesos denegados, con consulta solo para el Administrador. En Docker la API está detrás de nginx (ADR-004): sin configurar proxies de confianza, todos los eventos guardaban la IP del contenedor nginx (hallazgo SEC-HU-020-1). Además, probar muchos correos podía llenar la tabla (SEC-HU-020-2).

## Decisión
- Tabla `eventos_seguridad`, solo inserción desde la aplicación; la API solo ofrece `GET /api/eventos-seguridad` (ADM). No tiene columnas para contraseña, token ni cuerpo de la petición.
- Middleware `RegistrarAccesoDenegado` en el grupo autenticado: registra toda respuesta 403, venga del middleware `rol`, de una Policy o de un servicio. Los eventos de inicio de sesión los registra `AuthController`.
- Si el registro falla, la respuesta de la petición no cambia y el fallo va al log sin datos personales.
- Proxies de confianza según `TRUSTED_PROXIES` (vacío por defecto; `*` en `docker-compose.yml`), aceptando solo `X-Forwarded-For` y `X-Forwarded-Proto`.
- Límite de 30 peticiones por minuto e IP en `POST /login`, además del bloqueo por correo de HU-012.
- Retención de `EVENTOS_SEGURIDAD_RETENCION_DIAS` días (365 por defecto, mínimo 30), depurada a diario a las 02:00 con `model:prune`.

## Alternativas
| Alternativa | Por qué no |
|---|---|
| Solo archivos de log | El Administrador no podría consultarlos ni filtrarlos desde la API (RN-03) |
| Registrar en cada controlador o Policy | Es fácil olvidar un 403 en operaciones nuevas |
| Confiar en rangos privados completos | Un equipo de la red interna podría falsificar su IP |

## Consecuencias
- (+) Intentos de acceso indebido investigables: quién, cuándo, desde dónde y a qué ruta.
- (−) `TRUSTED_PROXIES=*` es seguro solo mientras el backend no publique puertos.
- (−) Con otro proxy o terminador TLS delante de nginx, los eventos y el límite usarían la IP de ese proxy (SEC-HU-020-3): hay que ajustar la configuración. No se ejecutó en Docker durante la revisión.
- (−) Un correo muy largo podría dar error 500 sin dejar evento (SEC-HU-020-4, deducido del código, no reproducido).
- (−) Las peticiones rechazadas por el límite por IP no dejan evento (SEC-HU-020-5).
