# Registro de hallazgos de seguridad y calidad

Cada hallazgo indica la herramienta o agente que lo encontró, su severidad, la corrección y los commits **antes** y **después**. Los reportes originales se guardan en `docs/seguridad/reportes/`.

| ID | Fuente | Severidad | Título | Estado | Antes | Después |
|---|---|---|---|---|---|---|
| SEC-01 | SCA (composer audit, npm audit) | Crítica / Alta | Dependencias con vulnerabilidades conocidas | Corregido | `e2f98da` | `fdeaa58` |
| QA-01 | axe-core + Lighthouse | Alta (accesibilidad) | Contraste insuficiente y controles sin nombre accesible | Corregido | `80f54f8` | `a58d3a9` |
| SEC-02 | Revisión del registro de la guardia (ciclo de HU-021) | Alta | La guardia de los agentes permitía leer archivos fuera del repositorio en otra unidad | Corregido | `5d170ee` | `5d2ff0c` |
| SEC-03 | SCA (composer audit) y agentes de seguridad y calidad (ciclo de HU-021) | Alta | Avisos de Symfony publicados el 16/12/2026, un día después de SEC-01 | Corregido | `e5a40d8` | `1ceff32` |
| SEC-HU | Agente de seguridad (ciclo de agentes) | Según historia | Hallazgos sobre el código generado por el agente desarrollador | Ver `evidencia/<HU>/` | — | — |
| DAST | OWASP ZAP baseline (pipeline) | Ver reporte | Alertas sobre la aplicación desplegada en Docker | Ver artefacto `zap` del pipeline | — | — |

## SEC-01 · Dependencias vulnerables (SCA) — corregido

**Detección (commit `e2f98da`, reportes en `reportes/sca-antes/`):**

- `composer audit`: **57 avisos** (4 altos, 42 medios, 11 bajos) en `laravel/framework`, `symfony/http-kernel`, `symfony/yaml`, `symfony/http-foundation`, `guzzlehttp/*`, `league/commonmark`, `nesbot/carbon`, `laravel/pint`. Los altos:
  - `laravel/framework` < 12.74.0 — CVE-2026-142610 (agotamiento de recursos por validación numérica con exponentes extremos) y CVE-2026-142612 (DoS con un cuerpo JSON manipulado). Afectan directamente a la API: cualquier petición autenticada o el login podía usarse para un DoS (amenaza T-17).
  - `symfony/http-kernel` — CVE-2026-133743 (cabeceras reenviadas no confiables cambian la URL).
  - `symfony/yaml` — CVE-2026-123792 (tiempo de parseo exponencial).
- `npm audit` del frontend: **13 vulnerabilidades** (1 crítica `cross-spawn` 7.0.0–7.1.0, 9 altas: `vue`, `@vue/server-renderer`, `vite`, `quasar`, `@quasar/app-vite`, `nanoid`, `source-map-js`, …).
- `npm audit` de la raíz (herramientas BDD/E2E): 2 moderadas (`semver`).

**Clasificación:** OWASP A03:2025 (cadena de suministro), CWE-1395 (dependencia en componente vulnerable), ASVS 14.2.1. Riesgo alto: P 3 (exploits públicos) × I 3.

**Corrección (commit `fdeaa58`):** `composer update` (Laravel 12.69.3 → 12.77.0, Symfony 7.4.26), `npm audit fix` en el frontend y `overrides` de `semver ^7.8.6` en la raíz.

**Verificación (reportes en `reportes/sca-despues/`):** `composer audit` 0, `npm audit` 0 en frontend y raíz; 123 pruebas PHPUnit y el BDD en verde después de la actualización. Prevención: el job `sca-secretos` del pipeline (umbral SE-02 = 0 altas/críticas) y Dependabot semanal.

## QA-01 · Accesibilidad WCAG 2.1 AA — corregido

**Detección:** la prueba `tests/e2e/accesibilidad.spec.mjs` (axe-core) falló en el commit `80f54f8` con violaciones *serious*:

- `color-contrast`: textos `text-grey-7` (#757575 sobre blanco, 4,4:1), pestañas inactivas con opacidad 0,7, colores `secondary` y `positive` del tema por debajo de 4,5:1; el menú lateral se mostraba con fondo claro y texto claro.
- `button-name`: botones de solo ícono (editar, activar, desactivar) sin nombre accesible.
- `label-content-name-mismatch`: el botón del menú de usuario anunciaba "expand_more" (ligadura del ícono) y el texto pegado sin espacios.
- `aria-progressbar-name`: barras de progreso del inicio sin nombre.

**Corrección (commit `a58d3a9`):** paleta con contraste ≥ 4,5:1 (`#4b5563`, `$secondary #0f766e`, `$positive #15803d`), `text-grey-8`, `aria-label` en botones de ícono y barras, ícono SVG en el menú de usuario, `role` y `aria-label` en las listas del menú lateral.

**Verificación:** axe 0 violaciones graves o críticas en 10 páginas; Lighthouse accesibilidad 100 en `/login`. Prevención: umbrales US-01 y US-02 en el quality gate.

## SEC-02 · La guardia de los agentes permitía leer fuera del repositorio en otra unidad — corregido

**Detección:** durante la primera ejecución del ciclo de HU-021, el registro de la guardia (`evidencia/HU-021/guardia.jsonl`, extracto en `reportes/sec-02-registro-guardia.jsonl`) mostró que el agente desarrollador leyó un archivo en `C:/Users/<usuario>/AppData/Local/Temp/...` y la decisión fue **PERMITIDO**, aunque la regla dice que ningún agente lee fuera del repositorio (que está en `D:`).

**Causa:** `path.relative('D:\\repo', 'C:\\…')` en Windows devuelve la ruta absoluta `C:/…` (no hay forma relativa entre unidades), y la guardia solo bloqueaba rutas que empezaban con `..`. Un agente manipulado por inyección de prompt podía leer cualquier archivo de otra unidad (claves SSH, perfiles del navegador, documentos) y llevarlo a su contexto.

**Clasificación:** CWE-22 (recorrido de rutas) / CWE-41; OWASP LLM06 (agencia excesiva) y LLM02 (información sensible); amenaza T-25 del modelo. Severidad alta: P 2 × I 3.

**Corrección:**
- Commit *antes* `5d170ee`: pruebas que reproducen el defecto (`guardia.test.mjs`: 4 de 40 fallan, salida en `reportes/sec-02-antes.txt`).
- Commit *después* `5d2ff0c`: `fueraDelRepositorio()` trata como externa toda ruta que suba de nivel **o siga siendo absoluta** tras relativizar; única excepción, la salida que Claude Code guardó de la **propia** sesión del agente (se valida el `session_id` del hook). Se corrigió además un falso positivo (`git log --format=…` se bloqueaba por la palabra `format`) y el orquestador ahora reemplaza la carpeta personal del usuario por `~` en toda la evidencia.

**Verificación:** 40/40 pruebas de la guardia en verde (también en el pipeline, job `agentes`).

**Lección:** el control "solo lectura dentro del repositorio" era correcto en el diseño pero frágil en la implementación; se detectó porque cada decisión de la guardia queda registrada y se revisó el registro, no por confiar en que la regla funcionaba.

## SEC-03 · Avisos nuevos de Symfony el día de la entrega — corregido

**Detección:** en la revisión de HU-021 (iteración 1), la medición SE-02 del orquestador pasó de 0 a **7 vulnerabilidades altas**. Los agentes de **seguridad** (`SEC-HU-021-1` y `-2`) y de **calidad** rechazaron la entrega por ese motivo, aunque el código de la historia era correcto. Symfony publicó los avisos el 2026-12-16 (08:12 UTC), después de cerrar SEC-01.

**Alcance (reporte `reportes/sec-03/composer-audit-antes.json`, commit `e5a40d8`):** 25 avisos (7 altos) en 6 paquetes de Symfony 7.4.26. El más relevante para este sistema es CVE-2026-149603 (`http-foundation`, `FileBag`): una petición multipart manipulada crea archivos "subidos" que apuntan a cualquier archivo del servidor, y la API recibe copias digitales (HU-017). No se probó la explotación. Los de `UriSigner`, `PdoSessionHandler` y `HttpCache` están en funciones que la aplicación no usa.

**Por qué no se vio antes:** el orquestador mezclaba la salida de error de `npm` con el JSON y SE-02 quedaba "SIN DATOS", que el gate local tolera. Se corrigió en `d26ab85`; el hallazgo apareció en la medición siguiente.

**Clasificación:** OWASP A03:2025, CWE-1395, ASVS 14.2.1; amenaza T-27.

**Corrección (commit `1ceff32`):** `composer update "symfony/*" --with-all-dependencies` (7.4.26 → 7.4.27). Se hizo en `main` y no en la rama del agente: los agentes no pueden instalar dependencias.

**Verificación:** `composer audit` 0 avisos (`reportes/sec-03/composer-audit-despues.json`), PHPUnit 123/123, PHPStan sin avisos y BDD de HU-017 y HU-018 en verde.

**Lección:** "0 vulnerabilidades" es una foto de un día. Por eso el SCA corre en cada push y Dependabot cada semana.

## Hallazgos del ciclo de agentes

Los hallazgos que el agente de seguridad reporta al revisar cada historia (con id `SEC-<HU>-n`) quedan en `evidencia/<HU>/NN-iterN-seguridad.resultado.json`, junto con la corrección del desarrollador en la iteración siguiente y los commits de cada iteración (`evidencia/<HU>/README.md`).
