# OWASP Top 10 (versión vigente: 2025)

Cada categoría con la forma en que aparece (o podría aparecer) en este sistema, el control implementado, cómo se verifica y la amenaza del [modelo de amenazas](modelo-amenazas.md) que cubre.

| Categoría | Cómo aplica al sistema | Control implementado | Verificación | Amenazas |
|---|---|---|---|---|
| **A01:2025 Control de acceso roto** | Un SEG ve o modifica documentos de otro responsable (IDOR), o llama endpoints de ADM directamente | Middleware `rol:` en rutas, `DocumentoPolicy` (`view`, `update`, `renovar`, `reasignar`, `digitalizar`), alcance `visiblesPara` en listados, CORS limitado a `FRONTEND_URL` | BDD-005-08, BDD-012-06, BDD-017-07; `tests/unit/DocumentoPolicyTest.php`; ASVS V4 | T-08, T-09 |
| **A02:2025 Configuración de seguridad incorrecta** | `APP_DEBUG=true`, cabeceras ausentes, versión del servidor visible, puertos de la base publicados | `APP_DEBUG=false` en Docker, cabeceras CSP/XFO/nosniff/Referrer/Permissions en nginx y en la API (HU-021), `server_tokens off`, `expose_php=Off`, la base no publica puertos | ZAP baseline (SE-04 = 0 altos) en el pipeline; BDD-021-01 a 04; Trivy de la imagen | T-02, T-04, T-15, T-19 |
| **A03:2025 Fallas en la cadena de suministro de software** | Dependencias de Composer/npm con vulnerabilidades conocidas; acciones de GitHub o imágenes base comprometidas | `composer audit`, `npm audit`, Trivy (fs e imagen), Dependabot semanal, `composer.lock`/`package-lock.json` versionados, acciones con versión fija, los agentes no pueden instalar dependencias | Quality gate SE-02 (alta/crítica = 0); hallazgo **SEC-01** corregido (`e2f98da` → `fdeaa58`) | T-27 |
| **A04:2025 Fallas criptográficas** | Contraseñas o tokens recuperables si se filtra la base; copias alteradas; secretos en el repositorio | bcrypt 12 rondas (cast `hashed`), tokens Sanctum guardados como SHA-256, integridad SHA-256 de copias, HTTPS en producción, secretos solo en `.env`/GitHub Secrets | ASVS V6; Gitleaks sobre todo el historial (SE-03 = 0) | T-20, T-21, T-28 |
| **A05:2025 Inyección** | SQL en búsquedas (`texto`, filtros), XSS almacenado en nombres u observaciones | Eloquent y consultas parametrizadas, `FormRequest` con listas blancas, Vue escapa por defecto, `vue/no-v-html: error`, `eslint-plugin-no-unsanitized`, CSP `script-src 'self'` | Semgrep `p/owasp-top-ten`, `p/php`, `p/javascript` (SE-01 = 0); ESLint (MA-03 = 0); ZAP | T-01, T-10 |
| **A06:2025 Diseño inseguro** | Reglas de negocio eludibles (cambiar el estado a mano, duplicar pólizas, borrar historial) | Estado calculado por el sistema (RN), validación de duplicados RN-09, historial y eventos sin edición, modelo de amenazas STRIDE y casos de abuso en los `.feature` | Escenarios BDD de reglas (HU-002, HU-010); este modelo de amenazas | T-11, T-13 |
| **A07:2025 Fallas de autenticación** | Fuerza bruta, enumeración de usuarios, sesiones que no expiran, tokens válidos tras cambiar la contraseña | Bloqueo 5 intentos/15 min, mensaje genérico, expiración 8 h, bloqueo por inactividad, logout que revoca el token, revocación de otros tokens al cambiar la contraseña (HU-022) | BDD-012-01 a 09, BDD-022-01 a 03; ASVS V2/V3 | T-05, T-06, T-07 |
| **A08:2025 Fallas de integridad de software o datos** | Código no revisado llega a producción; subida de archivos maliciosos; imagen no verificada | Rama `main` protegida, PR con pipeline y quality gate, revisión de seguridad por agente + humano, validación de extensión y MIME de archivos, nombres UUID, hash SHA-256 | `.github/workflows/ci.yml` (job quality-gate); BDD-017-03 a 06 | T-12, T-26 |
| **A09:2025 Fallas de registro y alertas de seguridad** | No se sabe quién intentó entrar o quién accedió a lo que no debía | Tabla `eventos_seguridad` (HU-020) con LOGIN_EXITOSO/FALLIDO/BLOQUEADO y ACCESO_DENEGADO, sin contraseñas; historial de documentos; monitor Uptime Kuma para la revisión diaria | BDD-020-01 a 05; ASVS V7 | T-14, T-22 |
| **A10:2025 Manejo inadecuado de condiciones excepcionales** | Una excepción devuelve traza o HTML; un error a medias deja datos inconsistentes (archivo guardado sin registro) | Manejador global JSON (`bootstrap/app.php`), `ReglaNegocioException` con código propio, transacciones en operaciones compuestas (digitalización borra el archivo si falla la BD), revisión diaria idempotente | `DigitalizacionDocumentoService.php:52-80`; BDD-007-05; ZAP (sin divulgación de errores) | T-15, T-22 |

## Alcance de las herramientas en el pipeline

| Herramienta | Categorías que cubre | Job |
|---|---|---|
| Semgrep (SAST) | A01, A02, A04, A05, A10 | `sast-calidad` |
| PHPStan/Larastan, ESLint security | A05, A10 | `sast-calidad` |
| composer/npm audit, Trivy, Dependabot (SCA) | A03, A08 | `sca-secretos` |
| Gitleaks (secretos, historial completo) | A04, A02 | `sca-secretos` |
| OWASP ZAP baseline (DAST) | A01, A02, A05, A07 | `docker-dast` |
| Cucumber (escenarios de abuso) | A01, A06, A07, A09 | `bdd` |
