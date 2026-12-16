# Modelo de amenazas

Sistema: Gestión y seguimiento de documentos en empresas aseguradoras · versión del Proyecto Final (PRD v1.2).
Método: diagrama de flujo de datos (DFD) con límites de confianza + análisis **STRIDE** por componente. Riesgo = **probabilidad × impacto** (escala 1 a 3 cada uno: 1-2 bajo, 3-4 medio, 6-9 alto).

## 1. Diagrama de flujo de datos (DFD) con límites de confianza

```mermaid
flowchart LR
    subgraph TB0["Límite 0 · Internet / red de la aseguradora (no confiable)"]
        U["👤 Usuario del personal<br/>ADM · SEG · SUPER<br/>(navegador)"]
        ATK["☠ Atacante externo"]
    end

    subgraph TB1["Límite 1 · Frontera HTTP (nginx, contenedor frontend)"]
        SPA["P1 · SPA Vue/Quasar<br/>(archivos estáticos)"]
        PX["P2 · Proxy inverso nginx<br/>cabeceras de seguridad, /api → backend"]
    end

    subgraph TB2["Límite 2 · Red interna de Docker (confiable)"]
        API["P3 · API Laravel<br/>Sanctum · RBAC · validación"]
        SCH["P4 · Programador de tareas<br/>revisión diaria y correos"]
        DB[("D1 · PostgreSQL<br/>usuarios, documentos, alertas,<br/>historial, tokens, eventos de seguridad")]
        FS[("D2 · Volumen privado<br/>copias digitales (PDF/imagen)")]
        LOG[("D3 · Logs (stderr del contenedor)")]
    end

    subgraph TB3["Límite 3 · Servicios externos"]
        SMTP["E1 · Servidor de correo"]
        MON["E2 · Monitor Uptime Kuma"]
    end

    subgraph TB4["Límite 4 · Ciclo de desarrollo con IA"]
        DEV["👩‍💻 Estudiante (supervisora)"]
        AG["P5 · Agentes de IA (claude -p)<br/>guardia de permisos"]
        GH["P6 · GitHub + Actions<br/>pipeline y quality gate"]
    end

    U -- "1 HTTPS: credenciales, token Bearer" --> PX
    ATK -. "ataques: fuerza bruta, XSS, IDOR, inyección" .-> PX
    PX -- "2 archivos estáticos" --> U
    PX -- "3 /api JSON + token" --> API
    API -- "4 SQL parametrizado" --> DB
    API -- "5 lectura/escritura de copias" --> FS
    API -- "6 eventos y errores (sin datos sensibles)" --> LOG
    SCH -- "7 revisión diaria" --> DB
    SCH -- "8 avisos de alerta (SMTP)" --> SMTP
    SCH -- "9 ping de salud" --> MON
    DEV -- "10 HU, .feature, aprobación" --> AG
    AG -- "11 commits en rama agente/hu-xxx" --> GH
    GH -- "12 imagen Docker probada" --> PX
```

| Límite | Qué separa | Qué cruza y cómo se protege |
|---|---|---|
| **0 → 1** | Navegador (cualquiera) ↔ servidor | Credenciales y token Bearer. HTTPS en producción, cabeceras de seguridad, CSP, rate limiting de login. |
| **1 → 2** | Proxy ↔ API y datos | Solo `/api` y `/up` llegan a la API; la base y el volumen no se publican fuera de la red de Docker. |
| **2 → 3** | Sistema ↔ terceros | Correo con datos mínimos (sin adjuntos ni contraseñas); credenciales SMTP en variables de entorno. |
| **4** | IA ↔ repositorio | Los agentes no tocan `main`, no ven secretos y no integran: un humano aprueba y el pipeline bloquea. Ver `owasp-llm-top10.md`. |

## 2. Análisis STRIDE

Estado: **Mitigado** (control implementado y verificado con prueba), **Parcial** (control implementado con riesgo residual aceptado), **Aceptado** (riesgo asumido y justificado).

### P1/P2 · SPA y proxy nginx

| ID | STRIDE | Amenaza | P | I | Riesgo | Control de mitigación | Estado / evidencia |
|---|---|---|---|---|---|---|---|
| T-01 | **T**ampering | XSS: un dato guardado (nombre de cliente, observaciones) se ejecuta como script en otro usuario | 2 | 3 | 6 Alto | Vue escapa por defecto; `v-html` prohibido por ESLint (`vue/no-v-html: error`); CSP `script-src 'self'` en nginx | Mitigado · `src/frontend/eslint.config.js`, `src/frontend/docker/nginx.conf` |
| T-02 | **S**poofing | Clickjacking: la app se carga en un iframe de otro sitio | 2 | 2 | 4 Medio | `X-Frame-Options: DENY` y `frame-ancestors 'none'` (SPA y API) | Mitigado · nginx.conf, HU-021 |
| T-03 | **I**nformation disclosure | El token en `localStorage` es robado por un XSS | 1 | 3 | 3 Medio | Prevención de XSS (T-01), CSP sin `unsafe-inline` en scripts, expiración de 8 h, cierre de otras sesiones (HU-022) | Parcial · ADR-003 explica por qué Bearer y no cookie |
| T-04 | **I**nformation disclosure | Cabeceras revelan versión de servidor/PHP | 3 | 1 | 3 Medio | `server_tokens off`, `expose_php=Off`, `ServerTokens Prod`, sin `X-Powered-By` | Mitigado · Dockerfiles, HU-021, ZAP baseline |

### P3 · API Laravel

| ID | STRIDE | Amenaza | P | I | Riesgo | Control de mitigación | Estado / evidencia |
|---|---|---|---|---|---|---|---|
| T-05 | **S**poofing | Fuerza bruta o *credential stuffing* contra `/api/login` | 3 | 3 | 9 Alto | 5 intentos fallidos por correo → bloqueo 15 min (`RateLimiter`); mensaje genérico; contraseñas ≥ 8 con letras y números; límite de 30 peticiones por minuto e IP en `/login` (HU-020) | Mitigado · `AuthController.php:40-56`, BDD-012-09, BDD-020-03 |
| T-06 | **S**poofing | Enumeración de usuarios por mensajes distintos | 2 | 2 | 4 Medio | Mismo mensaje para correo inexistente, clave errónea o usuario inactivo | Mitigado · `AuthController.php:52-56`, BDD-012-02 |
| T-07 | **S**poofing | Token robado sigue funcionando tras cambiar la contraseña | 2 | 3 | 6 Alto | Expiración 8 h; al cambiar contraseña se revocan los demás tokens; "cerrar todas las sesiones"; desactivar usuario revoca tokens | Mitigado · HU-022, `EstadoUsuarioService.php:46`, `config/sanctum.php:54` |
| T-08 | **E**levation of privilege | Un SEG llama directo a la API para operar como ADM | 3 | 3 | 9 Alto | Middleware `rol:` en rutas y `DocumentoPolicy` por documento; la interfaz no es el control | Mitigado · `routes/api.php:32,68`, `DocumentoPolicy.php`, BDD-012-06, `tests/unit/DocumentoPolicyTest.php` |
| T-09 | **I**nformation disclosure | IDOR: un SEG consulta o descarga documentos/copias de otro (`/documentos/{id}`, `/archivos/{id}/descarga`) | 3 | 3 | 9 Alto | `Gate::authorize('view')` en cada operación por id; alcance `visiblesPara` en listados | Mitigado · `DocumentoController.php:84-169`, `ArchivoDocumentoController.php:22-57`, BDD-005-08, BDD-017-07 |
| T-10 | **T**ampering | Inyección SQL en búsquedas y filtros | 2 | 3 | 6 Alto | Eloquent/Query Builder con parámetros enlazados (`whereRaw('... ?', [$x])`); sin concatenar entrada | Mitigado · Semgrep 0 hallazgos; `DocumentoController.php:66-69` |
| T-11 | **T**ampering | Asignación masiva de `estado`, `responsable_id`, `rol` | 2 | 3 | 6 Alto | `$fillable` explícito; estado calculado; responsable solo por reasignación (ADM) | Mitigado · `Documento.php:24-33`, `User.php:32-40` |
| T-12 | **T**ampering | Subida de archivo malicioso (ejecutable, *path traversal*, tamaño) | 2 | 3 | 6 Alto | Lista blanca de extensión **y** tipo MIME, máx. 10 MB, nombre interno UUID, disco privado fuera de `public/`, hash SHA-256 | Mitigado · `ArchivoDocumentoRequest.php:25-26`, `DigitalizacionDocumentoService.php:39-59` |
| T-13 | **R**epudiation | Un usuario niega haber modificado, renovado o reasignado un documento | 2 | 2 | 4 Medio | `historial_documentos` con usuario, fecha, valores anterior/nuevo (no editable desde la API) | Mitigado · HU-010, `HistorialDocumento` |
| T-14 | **R**epudiation | No hay rastro de intentos de acceso fallidos ni de accesos denegados | 3 | 2 | 6 Alto | Registro de eventos de seguridad (LOGIN_EXITOSO/FALLIDO/BLOQUEADO, ACCESO_DENEGADO) sin contraseñas; consulta solo ADM | Mitigado · HU-020 (implementada por los agentes) |
| T-15 | **I**nformation disclosure | Errores con traza, SQL o rutas internas en producción | 2 | 2 | 4 Medio | `APP_DEBUG=false` en Docker/producción; errores JSON con mensaje y código propios | Mitigado · `bootstrap/app.php`, `docker-compose.yml` |
| T-16 | **I**nformation disclosure | Datos personales en respuestas o logs (contraseña, CI, tokens) | 2 | 3 | 6 Alto | `password` oculto y con hash bcrypt; Resources explícitos; logs sin cuerpo de petición | Mitigado · `User.php:49-60`, BDD-001-07, HU-020 RN-02 |
| T-17 | **D**enial of service | Peticiones costosas (listas enormes, búsquedas) agotan la API | 2 | 2 | 4 Medio | Paginación con tope, validación de longitudes; prueba de carga k6 con umbral p95 | Parcial · `FiltroDocumentosRequest.php`, `tests/performance/` (solo `/login` tiene límite por IP, HU-020; falta rate limiting global: riesgo aceptado para uso interno) |
| T-18 | **D**enial of service | Subidas grandes llenan el disco | 2 | 2 | 4 Medio | Máx. 10 MB por archivo (`client_max_body_size 14m`, validación); volumen dedicado | Parcial · aceptado: uso interno y autenticado |

### D1/D2 · Datos (PostgreSQL y copias digitales)

| ID | STRIDE | Amenaza | P | I | Riesgo | Control de mitigación | Estado / evidencia |
|---|---|---|---|---|---|---|---|
| T-19 | **I**nformation disclosure | Acceso directo a la base o al volumen desde fuera | 1 | 3 | 3 Medio | La base no publica puertos en `docker-compose.yml`; credenciales por `.env` (nunca versionado) | Mitigado · `docker-compose.yml`, Gitleaks 0 |
| T-20 | **T**ampering | Una copia digital se altera en disco | 1 | 3 | 3 Medio | Hash SHA-256 guardado y verificable (`verificarIntegridad`) | Mitigado · `DigitalizacionDocumentoService.php:85-91` |
| T-21 | **I**nformation disclosure | Contraseñas legibles si se filtra la base | 1 | 3 | 3 Medio | bcrypt (cast `hashed`, 12 rondas) | Mitigado · `User.php:60`, `.env.example` (`BCRYPT_ROUNDS=12`) |

### P4 · Programador de tareas y E1 correo

| ID | STRIDE | Amenaza | P | I | Riesgo | Control de mitigación | Estado / evidencia |
|---|---|---|---|---|---|---|---|
| T-22 | **D**enial of service | La revisión diaria no corre y no se generan alertas | 2 | 3 | 6 Alto | Idempotente y recupera umbrales omitidos; ping al monitor al terminar (RNF-03) | Mitigado · BDD-007-05, `routes/console.php` |
| T-23 | **I**nformation disclosure | El correo de alerta expone datos de más | 1 | 2 | 2 Bajo | Solo datos mínimos y enlace; sin adjuntos | Mitigado · HU-018 RN-04 |

### P5/P6 · Ciclo de desarrollo con agentes y pipeline

| ID | STRIDE | Amenaza | P | I | Riesgo | Control de mitigación | Estado / evidencia |
|---|---|---|---|---|---|---|---|
| T-24 | **E**levation of privilege | Inyección de prompt (comentario en código o archivo) hace que un agente modifique o apruebe algo indebido | 2 | 3 | 6 Alto | Datos delimitados y declarados no confiables; revisores de solo lectura; guardia determinista; veredictos contrastados con mediciones; humano decide | Mitigado · `owasp-llm-top10.md`, `guardia.test.mjs` |
| T-25 | **I**nformation disclosure | Un agente lee `.env` y el secreto queda en el log o en el prompt | 2 | 3 | 6 Alto | La guardia bloquea `.env*`, `storage/logs`, claves; registros redactados | Mitigado · `guardia.mjs`, `redactar()` en `orquestar.mjs` |
| T-26 | **T**ampering | Código generado por IA con vulnerabilidad llega a `main` | 2 | 3 | 6 Alto | Revisión de seguridad + SAST/SCA/DAST en el pipeline + quality gate + rama protegida + aprobación humana | Mitigado · `.github/workflows/ci.yml` |
| T-27 | **T**ampering | Dependencia vulnerable o maliciosa (cadena de suministro) | 2 | 3 | 6 Alto | `composer audit`, `npm audit`, Trivy, Dependabot; los agentes no pueden instalar dependencias | Mitigado · hallazgo SEC-01, `permisos.json` |
| T-28 | **I**nformation disclosure | Secreto versionado en el repositorio o su historial | 1 | 3 | 3 Medio | `.env` en `.gitignore`, contraseñas de demo y de CI generadas en cada ejecución, Gitleaks sobre todo el historial | Mitigado · `ci.yml` (job sca-secretos) |

## 3. Resumen de riesgos

| Nivel | Cantidad | Estado |
|---|---|---|
| Alto (6-9) | 17 | 17 mitigados |
| Medio (3-4) | 10 | 7 mitigados, 3 parciales con riesgo residual aceptado (T-03, T-17, T-18) |
| Bajo (1-2) | 1 | mitigado |

Riesgos residuales aceptados (decisión de la estudiante, PC-2): token en `localStorage` (T-03, ver ADR-003), sin límite global de peticiones por IP (T-17) y sin cuota de almacenamiento por usuario (T-18). Son aceptables porque el sistema es interno, todos los usuarios están autenticados y la superficie XSS está controlada; se revisarán si el sistema se expone a Internet.
