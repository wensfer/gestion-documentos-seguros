# Registro de hallazgos de seguridad y calidad

Cada hallazgo indica la herramienta o agente que lo encontró, su severidad, la corrección y los commits **antes** y **después**. Los reportes originales se guardan en `docs/seguridad/reportes/`.

| ID | Fuente | Severidad | Título | Estado | Antes | Después |
|---|---|---|---|---|---|---|
| SEC-01 | SCA (composer audit, npm audit) | Crítica / Alta | Dependencias con vulnerabilidades conocidas | Corregido | `e2f98da` | `fdeaa58` |
| QA-01 | axe-core + Lighthouse | Alta (accesibilidad) | Contraste insuficiente y controles sin nombre accesible | Corregido | `80f54f8` | `a58d3a9` |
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

## Hallazgos del ciclo de agentes

Los hallazgos que el agente de seguridad reporta al revisar cada historia (con id `SEC-<HU>-n`) quedan en `evidencia/<HU>/NN-iterN-seguridad.resultado.json`, junto con la corrección del desarrollador en la iteración siguiente y los commits de cada iteración (`evidencia/<HU>/README.md`).
