# Gestión y seguimiento de documentos en empresas aseguradoras

Sistema web que centraliza los documentos de seguros (pólizas, certificados, documentos del cliente y para renovación), guarda su **copia digital** (PDF o imagen escaneada) como respaldo, asigna un responsable a cada uno, calcula su estado (**Vigente**, **Próximo a vencer**, **Vencido**), genera alertas a los **30, 15 y 7 días** antes del vencimiento y conserva el historial de renovaciones, reasignaciones y modificaciones.

**Problema que resuelve:** en la aseguradora los documentos y sus fechas se controlan a mano y en lugares distintos; los vencimientos se detectan tarde, no se sabe quién es responsable de cada documento ni qué cambios tuvo. Detalle en `docs/PRD.md`.

**Universidad Boliviana de Informática — Taller de Sistemas III — Proyecto Final**
**Integrante:** Wendy Fernandez

El Proyecto Final agrega al sistema del Segundo Parcial: arquitectura documentada (C4, ADR, OpenAPI), análisis de seguridad (STRIDE, ASVS, OWASP Top 10 y LLM Top 10, SAST/SCA/DAST/secretos), modelo de calidad ISO/IEC 25010, pirámide de pruebas completa, pipeline CI/CD con *quality gate* y un **sistema de agentes de IA** que controla el ciclo de vida de cada historia con revisión independiente y aprobación humana.

## Resumen para la revisión

| Qué | Resultado | Documento |
|---|---|---|
| **OWASP Top 10** | 90/100 (autoevaluación) | [`RESUMEN-OWASP.md`](docs/seguridad/RESUMEN-OWASP.md) |
| **ISO/IEC 25010** | 91 % (autoevaluación); 15 de 15 métricas cumplen | [`RESUMEN-ISO-25010.md`](docs/calidad/RESUMEN-ISO-25010.md) |
| **Diagrama C4** | Contexto, contenedores y componentes | [`c4.md`](docs/arquitectura/c4.md) |

## Mapa de la entrega

| Punto del enunciado | Dónde está |
|---|---|
| 3.1 Arquitectura | [`docs/arquitectura/c4.md`](docs/arquitectura/c4.md) (niveles 1, 2 y 3), [`docs/arquitectura/adr/`](docs/arquitectura/adr/) (8 ADR), [`docs/arquitectura/openapi.yaml`](docs/arquitectura/openapi.yaml) |
| 3.2 Implementación | `src/backend`, `src/frontend`; historias Must con BDD en verde; [`.env.example`](.env.example) (nunca `.env`) |
| 3.3 Seguridad | [`docs/seguridad/`](docs/seguridad/): `modelo-amenazas.md` (DFD + STRIDE), `asvs.md`, `owasp-top10.md`, `owasp-llm-top10.md`, `hallazgos.md` (SEC-01 corregido: `e2f98da` → `fdeaa58`; SEC-03 corregido: `e5a40d8` → `1ceff32`) |
| 3.4 Calidad | [`docs/calidad/modelo-calidad.md`](docs/calidad/modelo-calidad.md) (métrica, herramienta, umbral, resultado y pirámide de pruebas), [`docs/calidad/umbrales.json`](docs/calidad/umbrales.json) |
| 3.5 CI/CD | [`.github/workflows/ci.yml`](.github/workflows/ci.yml) + [`tools/quality-gate.mjs`](tools/quality-gate.mjs). Corre en GitHub Actions: [ejecuciones](https://github.com/wensfer/gestion-documentos-seguros/actions) · [capturas en verde y en rojo, y protección de `main`](evidencia/pipeline/README.md) |
| 3.6 Agentes | [`agents/`](agents/README.md): desarrollador, pruebas, seguridad, calidad, documentación y orquestador; flujo, puntos de control humano y plataforma |
| 3.7 Trazabilidad | [`docs/trazabilidad.md`](docs/trazabilidad.md) §4 |
| 3.8 Evidencia | [`evidencia/`](evidencia/README.md) |
| 3.9 Reflexión | [`docs/reflexion.md`](docs/reflexion.md) |
| Uso de IA | [`docs/bitacora-ia.md`](docs/bitacora-ia.md) |

## Contenido del repositorio

```
/
├── README.md · docker-compose.yml · .env.example
├── .github/workflows/ci.yml     ← pipeline: pruebas, BDD, cobertura, SAST, SCA, secretos, Docker, E2E, k6, ZAP, quality gate
├── src/backend/                 ← API REST (Laravel 12, PHP 8.2) + Dockerfile
├── src/frontend/                ← SPA (Vue 3 + Quasar 2) + Dockerfile (nginx)
├── tests/
│   ├── unit/ · integration/     ← PHPUnit
│   ├── e2e/                     ← Playwright + axe-core (accesibilidad)
│   └── performance/             ← k6
├── features/                    ← escenarios Gherkin en español + pasos de Cucumber.js
├── database/                    ← schema.sql y seed.sql (PostgreSQL)
├── agents/                      ← sistema de agentes (README, un directorio por agente, orquestador)
├── tools/quality-gate.mjs       ← compara los reportes con los umbrales y bloquea
├── docs/
│   ├── PRD.md · historias-usuario.md · trazabilidad.md · bitacora-ia.md · reflexion.md
│   ├── arquitectura/            ← C4, ADR, OpenAPI
│   ├── seguridad/               ← amenazas, ASVS, OWASP, hallazgos y reportes
│   ├── calidad/                 ← modelo ISO/IEC 25010 y umbrales
│   ├── modelo-er/ · bdd/ · agentes/ (agentes de los parciales anteriores)
└── evidencia/                   ← logs de los agentes por historia, casos de rechazo, pipeline
```

## Tecnologías

| Capa | Tecnología |
|---|---|
| Base de datos | **PostgreSQL 18** |
| Backend | Laravel 12, PHP 8.2, Sanctum (token Bearer, 8 h) |
| Frontend | Vue 3, Quasar 2 (Vite), servido por nginx en Docker |
| Pruebas | PHPUnit (unitarias e integración), Cucumber.js (BDD), Playwright + axe-core (E2E y accesibilidad), k6 (carga) |
| Seguridad | Semgrep (SAST), composer/npm audit y Trivy (SCA), Gitleaks (secretos), OWASP ZAP (DAST) |
| Calidad | PHPStan/Larastan nivel 5, ESLint (Vue + security), jscpd, Lighthouse, SonarCloud opcional |
| Agentes | Claude Code (`claude -p`) con orquestador propio en Node.js |

## Cómo ejecutar

### 0. Con Docker (recomendado)

```bash
cp .env.example .env    # completar APP_KEY y DB_PASSWORD (y DEMO_PASSWORD si DEMO_SEED=true)
docker compose up --build
# SPA en http://localhost:8080 · la API queda detrás de nginx en /api
```

Con `DEMO_SEED=true` se cargan usuarios y 60 documentos de demostración; la contraseña de esos usuarios es la que se define en `DEMO_PASSWORD` (no hay contraseñas fijas en el repositorio).

### 1. Solo la base de datos (scripts del entregable)

```bash
createdb gestion_documentos
psql -d gestion_documentos -f database/schema.sql
psql -d gestion_documentos -f database/seed.sql
```

El seed crea 5 usuarios **ficticios solo para pruebas locales** (comparten una contraseña de prueba que no se publica en el repositorio: pídala a la autora; no usar ese script en un entorno real), por ejemplo `carla.mendoza@aseguradora.local`, Administrador, 8 clientes, 15 documentos en los tres estados, 2 renovaciones, 19 alertas y 32 eventos de historial. Las fechas son relativas al día en que se ejecuta.

### 2. Sistema completo

```bash
# Backend (http://localhost:8000)
cd src/backend
composer install
cp .env.example .env          # configurar DB_* de PostgreSQL
php artisan key:generate
php artisan migrate
php artisan sistema:crear-administrador
php artisan serve

# Frontend (http://localhost:9000), en otra consola
cd src/frontend
npm install
npx quasar dev
```

La revisión diaria de vencimientos se ejecuta con `php artisan schedule:work` (desarrollo) o a mano con `php artisan documentos:revisar-vencimientos`. Al terminar envía por correo los avisos de las alertas nuevas (RF-18): con `MAIL_MAILER=log` (valor de `.env.example`) los correos se escriben en `src/backend/storage/logs/laravel.log`; en producción se configura `MAIL_MAILER=smtp` y los `MAIL_*` del servidor de correo, y `FRONTEND_URL` para el enlace del correo. Más detalle en `src/backend/README.md` y `src/frontend/README.md`.

### 3. Escenarios BDD

Necesita una base PostgreSQL **de pruebas** (`backend_test` por defecto), porque se reinicia en cada escenario.

```bash
npm install
npm run bdd:verificar        # analiza todos los escenarios con el parser de Gherkin (dry-run)
npm run bdd:login            # inicio de sesión (HU-012) contra la API real
npm run bdd:digitalizacion   # digitalización de documentos (HU-017) contra la API real
npm run bdd:must             # historias Must centrales: registro (HU-003), estado (HU-006), alertas (HU-008) y renovación (HU-009)
npm run bdd:mejoras          # correo (HU-018), panel (HU-019), búsqueda rápida (BDD-005-12/13) y vista previa (BDD-017-09)
npm run bdd             # todos los escenarios de las 22 historias (más de 30 minutos)
```

### 4. Pruebas automatizadas

```bash
cd src/backend && php artisan test          # 167 pruebas PHPUnit (tests/unit + tests/integration)
cd ../.. && npx playwright test -c tests/e2e/playwright.config.mjs   # E2E + accesibilidad (necesita la app en marcha y E2E_PASSWORD)
k6 run tests/performance/consulta-documentos.k6.js                 # carga (necesita K6_PASSWORD)
node tools/quality-gate.mjs --permitir-sin-datos                   # compara los reportes de reports/ con los umbrales
```

### 5. Ciclo de agentes

```bash
node agents/orquestador/orquestar.mjs --hu HU-021            # hasta el punto de control humano
node agents/orquestador/orquestar.mjs --hu HU-021 --decision aprobar --justificacion "..."
node --test agents/orquestador/guardia.test.mjs              # pruebas de la guardia de permisos
```

Detalle en [`agents/README.md`](agents/README.md).

## Funciones de seguridad agregadas por el ciclo de agentes

- **Eventos de seguridad (HU-020):** se registran los inicios de sesión correctos y fallidos, los bloqueos y los accesos denegados; solo el Administrador los consulta (`GET /api/eventos-seguridad`). `POST /api/login` admite 30 peticiones por minuto e IP. Variables: `TRUSTED_PROXIES` (en Docker vale `*`, seguro solo mientras el backend no publique puertos) y `EVENTOS_SEGURIDAD_RETENCION_DIAS` (365 por defecto, mínimo 30). Ver [ADR-008](docs/arquitectura/adr/ADR-008-registro-eventos-seguridad.md).
- **Cabeceras de seguridad (HU-021):** middleware global de la API. Ver [ADR-007](docs/arquitectura/adr/ADR-007-cabeceras-seguridad-middleware-global.md).
- **Cierre de sesiones (HU-022):** al cambiar la propia contraseña se cierran las demás sesiones; "Cerrar todas las sesiones" (`POST /api/logout/todas`) las cierra todas, incluida la actual.

## Reglas del repositorio

- Ningún secreto en el repositorio: `.env` está en `.gitignore`; las contraseñas de demostración y de CI se generan en cada ejecución; Gitleaks revisa todo el historial en cada push.
- `main` está protegida: solo se integra por pull request con el pipeline en verde (check *Quality gate*).
- Los agentes trabajan en ramas `agente/hu-xxx`; el merge lo decide una persona.
