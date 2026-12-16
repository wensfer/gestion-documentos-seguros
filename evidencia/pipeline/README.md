# Evidencia del pipeline CI/CD

Workflow: [`.github/workflows/ci.yml`](../../.github/workflows/ci.yml) · se ejecuta en cada push y en cada pull request hacia `main`.

**Dónde se ejecuta:** el pipeline corre en GitHub Actions, en [github.com/wensfer/gestion-documentos-seguros](https://github.com/wensfer/gestion-documentos-seguros/actions), que es público. Allí se abren los pull requests y está protegida `main`. El repositorio de GitLab recibe el contenido de esa rama `main` ya integrada, por eso en GitLab no aparecen ejecuciones.

| Ejecución | Resultado | Qué muestra | Enlace |
|---|---|---|---|
| Rama `main` después de integrar el PR #15, commit `4dce628` | ✅ Verde | Los siete jobs aprobados en la rama principal | [run 49902988402](https://github.com/wensfer/gestion-documentos-seguros/actions/runs/49902988402) · [captura](capturas/verde-main.png) |
| Rama `integracion/hu-020-022`, commit `dcf06af` | ✅ Verde | Todos los jobs y el quality gate aprobados, con HU-020, HU-021 y HU-022 integradas | [run 49886932095](https://github.com/wensfer/gestion-documentos-seguros/actions/runs/49886932095) |
| Rama `demo/quality-gate-rojo`, commit `5ab208c` | ❌ Rojo, a propósito | Código inseguro agregado adrede (`v-html`): falla el job de SAST y calidad, y el quality gate lo bloquea. También fallaba el BDD, porque las tres historias aún no estaban integradas. Esta rama no se integra | [run 49823112035](https://github.com/wensfer/gestion-documentos-seguros/actions/runs/49823112035) · [captura](capturas/rojo-quality-gate.png) |
| Rama `integracion/hu-020-022`, commit `78eedcb` | ❌ Rojo, real | Primer intento de integración: fallaron AF-01 (BDD-017-04, por los límites de subida de PHP) y SE-03 (falso positivo de Gitleaks) | [run 49880554747](https://github.com/wensfer/gestion-documentos-seguros/actions/runs/49880554747) |

**Del rojo al verde:** `b9f9ce4` corrigió los límites de subida del BDD y `dcf06af` agregó la excepción de Gitleaks para un único texto ficticio, autorizada por la estudiante. Ningún umbral de `docs/calidad/umbrales.json` se cambió para conseguirlo. Detalle en `docs/bitacora-ia.md`, filas 20 y 21.

**Por qué se integraron juntas:** los escenarios BDD de las tres historias ya estaban en `main`. Cada rama por separado dejaba sin implementar los escenarios de las otras dos, y el quality gate la bloqueaba.

## Capturas

**Verde, en `main`:**

![Pipeline de main en verde](capturas/verde-main.png)

**Rojo, bloqueado por el quality gate:**

![Pipeline en rojo por el quality gate](capturas/rojo-quality-gate.png)

## Protección de `main`

`main` exige el check **Quality gate** y la regla se aplica a todos (`enforcement_level: everyone`). Respuesta de la API pública de GitHub del 2026-12-16: [`proteccion-main-github.json`](proteccion-main-github.json).

El [PR #15](https://github.com/wensfer/gestion-documentos-seguros/pull/15) integró las tres historias con sus 14 comprobaciones en verde ([captura](capturas/pr-15.png)).

## Detalle de cada ejecución

El resumen de cada ejecución (pestaña *Summary* del run) incluye la tabla del quality gate con cada métrica, su umbral y su estado; el artefacto `quality-gate` guarda `quality-gate.json`.
