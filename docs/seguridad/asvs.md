# Checklist OWASP ASVS 4.0.3

**Nivel elegido: L1 completo en los capítulos pedidos, más controles L2 seleccionados** (marcados *L2*).
Justificación: el sistema es interno, con usuarios autenticados del personal y datos personales y contractuales de clientes de una aseguradora. L1 es el mínimo para cualquier aplicación; los controles L2 se agregaron donde el modelo de amenazas tiene riesgos altos (fuerza bruta T-05, sesiones T-07, IDOR T-09, repudio T-14).

Estado: **C** = Cumple · **NC** = No cumple · **NA** = No aplica. La evidencia es un archivo y línea, una prueba (PHPUnit/BDD) o un reporte de herramienta.

## V2 · Autenticación

| Control | Requisito (resumen) | Estado | Evidencia |
|---|---|---|---|
| 2.1.1 | Contraseñas de al menos 12 caracteres | NC | `UsuarioRequest.php:25` exige 8 con letras y números (RNF-01 del PRD). Ver nota 1 |
| 2.1.2 | Se permiten contraseñas de 64 caracteres o más | C | Sin límite máximo menor a 64 en la regla; bcrypt usa 72 bytes |
| 2.1.3 | No se trunca la contraseña | C | Sin `substr`/truncado; se valida completa |
| 2.1.4 | Cualquier carácter Unicode imprimible | C | La regla no restringe caracteres |
| 2.1.5 | El usuario puede cambiar su contraseña | C | `PUT /api/me/password`, `AuthController::cambiarContrasena` |
| 2.1.6 | El cambio exige la contraseña actual | C | `AuthController.php:87` `current_password:sanctum` |
| 2.1.7 | Se rechazan contraseñas filtradas | NC | No se consulta una lista de contraseñas comprometidas (`->uncompromised()` requiere salida a Internet; pendiente, riesgo aceptado para red interna) |
| 2.1.8 | Medidor de fortaleza | NC | No implementado (mejora de usabilidad pendiente) |
| 2.1.9 | Sin reglas de composición más allá de la longitud | NC | Se exige letras y números (regla de negocio del PRD RNF-01); desviación aceptada |
| 2.1.10 | Sin rotación periódica obligatoria | C | No existe vencimiento de contraseña |
| 2.1.11 | Se permite pegar y gestores de contraseñas | C | El campo de la SPA no bloquea pegar; `autocomplete="current-password"` (`LoginPage.vue:63`) |
| 2.1.12 | Mostrar/ocultar la contraseña | C | Botón de visibilidad `LoginPage.vue:69` |
| 2.2.1 | Controles contra fuerza bruta | C | `AuthController.php:26,40` 5 intentos → bloqueo 900 s; BDD-012-09 |
| 2.2.2 | Autenticadores débiles (SMS/correo) no como único factor | NA | No se usan OTP por SMS ni correo |
| 2.2.3 | Notificación tras cambios de credenciales | NC | No se envía correo al cambiar la contraseña (pendiente) |
| 2.3.1 | Contraseñas iniciales aleatorias o de un solo uso | C | Las asigna el ADM; las de demo y CI se generan en cada ejecución (`DemoSeeder`, `ci.yml`) |
| 2.4.1 *L2* | Contraseñas con hash resistente (bcrypt/argon2) | C | `User.php:60` cast `hashed` (bcrypt) |
| 2.4.4 *L2* | bcrypt con factor de trabajo suficiente | C | `BCRYPT_ROUNDS=12` en `src/backend/.env.example:18` |
| 2.5.x | Recuperación de contraseña | NA | No hay recuperación autoservicio: la restablece el ADM (PRD fuera de alcance) |
| 2.7–2.9 | OTP, autenticadores criptográficos | NA | No hay MFA en el alcance (PRD sección 9) |

## V3 · Gestión de sesiones

| Control | Requisito | Estado | Evidencia |
|---|---|---|---|
| 3.1.1 | El token nunca va en la URL | C | Token solo en la cabecera `Authorization: Bearer` (`boot/api.js`); ZAP no reporta tokens en URL |
| 3.2.1 | Token nuevo al autenticarse | C | `AuthController.php:60` `createToken` en cada login |
| 3.2.2 | Al menos 64 bits de entropía | C | Sanctum: 40 caracteres aleatorios; en BD solo su SHA-256 |
| 3.2.3 | Almacenamiento seguro en el navegador | C | `localStorage` + CSP estricta y prevención de XSS (ADR-003; riesgo residual T-03) |
| 3.3.1 | El cierre de sesión invalida el token en el servidor | C | `AuthController.php:75` borra `currentAccessToken()`; BDD-012-05 |
| 3.3.2 | Expiración por inactividad o absoluta | C | `config/sanctum.php:54` 480 min; bloqueo por inactividad en la SPA (HU-012) |
| 3.3.3 *L2* | Opción de cerrar las demás sesiones tras cambiar la contraseña | C | HU-022 (BDD-022-01 a 03) |
| 3.3.4 *L2* | El usuario puede ver/cerrar sus sesiones activas | C | HU-022: "cerrar todas las sesiones" |
| 3.4.x | Atributos de cookies | NA | La API no usa cookies de sesión (token Bearer) |
| 3.5.2 | Tokens estáticos de API evitados | C | Tokens con expiración; no hay claves de API fijas |
| 3.7.1 *L2* | Reautenticación antes de operaciones sensibles | C | El cambio de contraseña pide la actual |

## V4 · Control de acceso

| Control | Requisito | Estado | Evidencia |
|---|---|---|---|
| 4.1.1 | Se aplica en el servidor (capa de confianza) | C | Middleware `rol:` (`routes/api.php:32,68`), `EnsureRol`, `DocumentoPolicy`; la SPA solo oculta botones |
| 4.1.2 | Los atributos de autorización no los manipula el usuario | C | Rol y responsable no están en `$fillable` de peticiones del propio usuario (`User.php:32-40`) |
| 4.1.3 | Mínimo privilegio | C | Matriz de roles ADM/SEG/SUPER en PRD sección 6; `tests/unit/DocumentoPolicyTest.php` |
| 4.1.5 | Falla de forma segura | C | Sin permiso → 403 por defecto (`Gate::authorize`), `ReglaNegocioException` |
| 4.2.1 | Protección contra IDOR | C | `Gate::authorize('view')` por id: `DocumentoController.php:84-169`, `ArchivoDocumentoController.php:22-57`; BDD-005-08, BDD-017-07 |
| 4.2.2 | Protección CSRF | NA | API con token Bearer, sin cookies: no hay CSRF. CORS limitado a `FRONTEND_URL` |
| 4.3.1 | Interfaces administrativas con controles adicionales | C | Usuarios, tipos y reasignación solo `rol:ADM` |
| 4.3.2 | Sin listado de directorios ni metadatos expuestos | C | nginx sin `autoindex`; `.git`/`.env` fuera de la imagen (`.dockerignore`) |

## V5 · Validación, saneamiento y codificación

| Control | Requisito | Estado | Evidencia |
|---|---|---|---|
| 5.1.1 | Defensa contra contaminación de parámetros | C | `FormRequest` con reglas por campo; solo `validated()` llega a los modelos |
| 5.1.2 | Protección contra asignación masiva | C | `$fillable` explícitos (`Documento.php:24-33`) |
| 5.1.3 | Validación de entrada por lista blanca | C | `Rule::in` de estados y tipos, fechas `date`, longitudes `max:` (`DocumentoRequest.php`, `FiltroDocumentosRequest.php`) |
| 5.1.4 | Datos estructurados con tipo | C | Fechas, enteros, enums validados; BDD-002-03 a 06 |
| 5.1.5 | Redirecciones solo a destinos permitidos | NA | La API no redirige a URL recibidas |
| 5.2.1 | HTML no confiable saneado | C | No se acepta HTML; la SPA escapa (`vue/no-v-html: error`) |
| 5.2.4 | Sin `eval` ni ejecución dinámica | C | Semgrep (`p/javascript`, `p/php`): 0 hallazgos |
| 5.2.6 | Protección SSRF | NA | La API no hace peticiones a URL del usuario |
| 5.3.1 | Codificación de salida según contexto | C | Respuestas JSON (`JsonResource`); Vue interpola escapando |
| 5.3.3 | Escape contra XSS | C | ESLint `no-unsanitized`, CSP `script-src 'self'` |
| 5.3.4 | Consultas parametrizadas | C | Eloquent y `whereRaw('… ?', [$x])` (`DocumentoController.php:66-69`); Semgrep 0 |
| 5.3.8 | Protección contra inyección de comandos del SO | C | La API no ejecuta comandos con entrada del usuario |
| 12.1.1/12.2.1 (V12) | Archivos: tamaño y tipo validados | C | `ArchivoDocumentoRequest.php:25-26` extensión + MIME + 10 MB |
| 12.3.1 (V12) | Nombre de archivo del usuario no usado como ruta | C | `DigitalizacionDocumentoService.php:49` nombre UUID |

## V6 · Criptografía almacenada

| Control | Requisito | Estado | Evidencia |
|---|---|---|---|
| 6.1.1 *L2* | Datos personales regulados cifrados en reposo | NC | CI/NIT y datos de contacto se guardan en claro en PostgreSQL; se protege con acceso a la base (T-19). Riesgo aceptado en el alcance académico |
| 6.2.1 | Los módulos criptográficos fallan de forma segura | C | Se usan las primitivas de Laravel/PHP (bcrypt, `hash_file`, `random_bytes` de Sanctum) |
| 6.2.2 | Algoritmos y librerías probados, sin cripto propia | C | bcrypt, SHA-256; nada implementado a mano |
| 6.2.5 | Sin algoritmos inseguros (MD5/SHA-1 para seguridad) | C | Integridad con SHA-256 (`DigitalizacionDocumentoService.php:39`); Semgrep 0 |
| 6.3.1 | Números aleatorios con CSPRNG | C | `Str::uuid()`, tokens de Sanctum (`random_bytes`), secretos de CI con `openssl rand` |
| 6.4.1 | Gestión de secretos fuera del código | C | `.env` (no versionado), `.env.example` sin valores, secretos de GitHub Actions; Gitleaks 0 |
| 6.4.2 | El material de claves no se expone a la aplicación cliente | C | La SPA solo conoce la URL de la API (`QCLI_API_URL`) |

## V7 · Manejo de errores y registro

| Control | Requisito | Estado | Evidencia |
|---|---|---|---|
| 7.1.1 | No se registran credenciales ni tokens de sesión | C | HU-020 RN-02: el evento guarda correo, IP y resultado, nunca la contraseña; BDD-020-04 |
| 7.1.2 | No se registran otros datos sensibles | C | Los logs de Laravel no incluyen cuerpos de petición |
| 7.1.3 *L2* | Se registran eventos de seguridad (login, fallos, accesos denegados) | C | HU-020: LOGIN_EXITOSO, LOGIN_FALLIDO, LOGIN_BLOQUEADO, ACCESO_DENEGADO |
| 7.1.4 *L2* | Cada evento tiene información para investigar (quién, cuándo, desde dónde) | C | HU-020: usuario/correo, IP, método, ruta, fecha |
| 7.2.1 *L2* | Se registran las decisiones de autenticación | C | HU-020 BDD-020-01 a 03 |
| 7.2.2 *L2* | Se registran las fallas de control de acceso | C | HU-020 BDD-020-05 |
| 7.3.1 *L2* | Codificación del log contra inyección | C | Eventos en tabla con columnas tipadas, no en texto concatenado |
| 7.3.3 *L2* | Logs protegidos contra modificación | C | Sin endpoints de edición/borrado de `eventos_seguridad` ni `historial_documentos` |
| 7.4.1 | Mensaje de error genérico, sin datos internos | C | `APP_DEBUG=false` en Docker; manejador JSON en `bootstrap/app.php`; ZAP sin alertas de divulgación |
| 7.4.2 | Manejo de excepciones en todo el código | C | `ReglaNegocioException` y manejador global |

## V8 · Protección de datos

| Control | Requisito | Estado | Evidencia |
|---|---|---|---|
| 8.1.1 *L2* | Datos sensibles no cacheados en componentes del servidor | C | Respuestas de la API con `Cache-Control: no-store` (HU-021 BDD-021-02) |
| 8.2.1 | Cabeceras anti-caché para datos sensibles en el navegador | C | HU-021 `Cache-Control: no-store, private` |
| 8.2.2 | Datos en el almacenamiento del navegador sin información sensible | C | `localStorage` guarda solo el token y nombre/rol del usuario; nada de documentos |
| 8.2.3 | Los datos de la sesión se borran al cerrar sesión | C | `stores/auth.js` limpia el almacenamiento en logout y al expirar |
| 8.3.1 | Datos sensibles en el cuerpo o cabeceras, no en la URL | C | Los filtros de búsqueda son de documentos (no credenciales); el token va en cabecera |
| 8.3.4 | Se identifican los datos sensibles y se protegen | C | PRD sección 8 (datos personales); Resources explícitos sin `password`/`remember_token` (`User.php:49`) |
| 8.3.5 *L2* | Se audita el acceso a datos sensibles | C | Historial (HU-010) + eventos de seguridad (HU-020) |
| 8.3.x | Retención y borrado de datos | NC | Los eventos de seguridad se depuran a diario (365 días por defecto, HU-020); no hay política de retención para el resto de los datos (los documentos no se eliminan: PRD RN). Pendiente |

## Resumen

| Capítulo | Cumple | No cumple | No aplica |
|---|---|---|---|
| V2 Autenticación | 12 | 5 | 3 |
| V3 Sesiones | 10 | 0 | 1 |
| V4 Control de acceso | 7 | 0 | 1 |
| V5 Validación | 12 | 0 | 2 |
| V6 Criptografía | 6 | 1 | 0 |
| V7 Errores y logs | 10 | 0 | 0 |
| V8 Protección de datos | 7 | 1 | 0 |

**No cumple (todos con riesgo aceptado y justificado):** 2.1.1 longitud mínima 12, 2.1.7 contraseñas filtradas, 2.1.8 medidor de fortaleza, 2.1.9 reglas de composición, 2.2.3 aviso de cambio de credenciales, 6.1.1 cifrado en reposo de datos personales, 8.3.x retención. Son la cola de mejoras de seguridad para una versión productiva.

Nota 1: ASVS 4.0.3 2.1.1 exige *al menos 12 caracteres*. El PRD fijó 8 con letras y números (RNF-01) por decisión del negocio; queda como No cumple y se recomienda subir a 12 antes de producción (cambio de una línea en `UsuarioRequest::reglaContrasena`).
