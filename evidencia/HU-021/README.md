# Evidencia de HU-021 — ciclo de agentes

Rama: `agente/hu-021` · base: `a578382` · etapa actual: **lista_para_pr** · iteraciones: 3 · costo total: US$ 5.2822

## Ejecuciones de los agentes

| # | Iteración | Agente | Veredicto | Duración | Costo (US$) | Registro |
|---|---|---|---|---|---|---|
| 01 | 1 | desarrollador | entregó | 1393 s | 1.3092172000000002 | [01-iter1-desarrollador.resultado.json](01-iter1-desarrollador.resultado.json) |
| 02 | 1 | pruebas | ~~APROBADO~~ (anulada: defecto del orquestador, no se generó cucumber.json; la revisión se repite con mediciones válidas) | 52 s | 0.11085489999999999 | [02-iter1-pruebas.resultado.json](02-iter1-pruebas.resultado.json) |
| 03 | 1 | pruebas | APROBADO | 111 s | 0.18247539999999998 | [03-iter1-pruebas.resultado.json](03-iter1-pruebas.resultado.json) |
| 04 | 1 | seguridad | RECHAZADO | 94 s | 0.7599632 | [04-iter1-seguridad.resultado.json](04-iter1-seguridad.resultado.json) |
| 05 | 1 | calidad | RECHAZADO | 32 s | 0.1979154 | [05-iter1-calidad.resultado.json](05-iter1-calidad.resultado.json) |
| 06 | 2 | desarrollador | entregó | 311 s | 0.4817554 | [06-iter2-desarrollador.resultado.json](06-iter2-desarrollador.resultado.json) |
| 07 | 2 | pruebas | APROBADO | 64 s | 0.1048432 | [07-iter2-pruebas.resultado.json](07-iter2-pruebas.resultado.json) |
| 08 | 2 | seguridad | APROBADO | 72 s | 0.5389544 | [08-iter2-seguridad.resultado.json](08-iter2-seguridad.resultado.json) |
| 09 | 2 | calidad | APROBADO | 28 s | 0.14935179999999998 | [09-iter2-calidad.resultado.json](09-iter2-calidad.resultado.json) |
| 10 | 3 | desarrollador | entregó | 79 s | 0.2702474 | [10-iter3-desarrollador.resultado.json](10-iter3-desarrollador.resultado.json) |
| 11 | 3 | pruebas | APROBADO | 163 s | 0.1347499 | [11-iter3-pruebas.resultado.json](11-iter3-pruebas.resultado.json) |
| 12 | 3 | seguridad | APROBADO | 67 s | 0.5113011999999999 | [12-iter3-seguridad.resultado.json](12-iter3-seguridad.resultado.json) |
| 13 | 3 | calidad | APROBADO | 31 s | 0.1525436 | [13-iter3-calidad.resultado.json](13-iter3-calidad.resultado.json) |
| 14 | 3 | documentacion | entregó | 43 s | 0.3780116 | [14-iter3-documentacion.resultado.json](14-iter3-documentacion.resultado.json) |

Cada ejecución tiene: `.tarea.md` (lo que recibió), `.jsonl` (registro completo de la sesión, con secretos redactados) y `.resultado.json` (salida validada con su esquema). `guardia.jsonl` registra cada herramienta que pidieron los agentes y si la guardia la permitió o la bloqueó.

## Commits

- `af8a18e` (desarrollador, iteración 1): HU-021: cabeceras de seguridad en la API
- `aa89ca5` (pruebas, iteración 1): HU-021: pruebas agregadas por el agente de pruebas
- `34e07f8` (desarrollador, iteración 2): HU-021: unifica la aserción de cabeceras en las pruebas
- `5aea163` (desarrollador, iteración 3): HU-021: registro único del middleware y paso BDD más estricto
- `65af538` (documentacion, iteración 3): HU-021: documentación actualizada por el agente de documentación

## Mediciones del orquestador

```json
{
  "phpunit_total": 134,
  "phpunit_fallidas": 0,
  "bdd_escenarios": 25,
  "bdd_fallidos": 0,
  "quality_gate_local": true
}
```

## Veredictos por iteración

```json
{
  "iteracion_1": {
    "pruebas": {
      "veredicto": "APROBADO",
      "motivo": "Los cuatro CA tienen escenario BDD y pruebas PHPUnit que comprueban los valores de las cabeceras. Ejecuté PHPUnit (134 de 134 pasan, con 5 pruebas que agregué) y los escenarios @HU-021 (5 de 5 pasan). No ejecuté la suite BDD completa; el orquestador midió 25 escenarios sin fallos.",
      "anulado_por_orquestador": false
    },
    "seguridad": {
      "veredicto": "RECHAZADO",
      "motivo": "El código de HU-021 es correcto: no encontré en el diff ningún hallazgo CRITICA, ALTA ni MEDIA. El rechazo se debe al SCA. composer-audit.json informa 7 avisos altos en Symfony 7.4.26 y el quality gate falla en SE-02 (7, umbral 0). Uno de ellos, CVE-2026-149603 (FileBag), afecta al componente que procesa las subidas, y la API expone una subida de archivos con descarga posterior. No hay mitigación ni excepción documentada, así que aplica la regla de rechazo por hallazgo ALTA. El diff no toca composer.lock: la deuda es previa a la historia y los avisos se publicaron hoy (2026-12-16). La corrección es actualizar symfony/* a 7.4.27 o superior. Los agentes no pueden instalar dependencias, por lo que debe hacerlo una persona; después hay que repetir las mediciones. No es necesario reescribir el middleware. Límite de la revisión: la guardia bloquea vendor/, por lo que la explotabilidad de los CVE se evaluó con el título del aviso, la versión instalada y el código de la aplicación, sin prueba de explotación.",
      "anulado_por_orquestador": false
    },
    "calidad": {
      "veredicto": "RECHAZADO",
      "motivo": "SE-02 no cumple: el quality gate mide 7 vulnerabilidades altas o críticas y el umbral es 0. En composer-audit.json son 7 avisos de severidad alta en symfony/http-foundation, symfony/http-kernel y symfony/mime. No los introduce esta historia, porque el diff no toca dependencias, y los avisos revisados en el reporte están fechados el 2026-12-16. Aun así, la métrica medida NO_CUMPLE. La historia en sí está bien: los escenarios BDD pasan (25/25 en la suite), PHPUnit pasa 134/134 y no hay problemas serios de mantenibilidad.",
      "anulado_por_orquestador": false
    }
  },
  "iteracion_2": {
    "pruebas": {
      "veredicto": "APROBADO",
      "motivo": "Ejecuté las pruebas en esta iteración: PHPUnit 134/134 (594 aserciones) y BDD @HU-021 5/5 escenarios (25 pasos). Los cuatro CA están cubiertos con pruebas que comprueban los valores de las cabeceras, incluidos errores (401, 403, 404, 405, 422, 500), preflight CORS, login, los tres roles y la excepción de la vista previa. El quality gate medido por el orquestador figura como APROBADO.",
      "anulado_por_orquestador": false
    },
    "seguridad": {
      "veredicto": "APROBADO",
      "motivo": "No hay hallazgos CRÍTICOS, ALTOS ni MEDIOS. El middleware global CabecerasSeguridad cumple RN-01 a RN-03. Cubre también 401, 403, 404, 405, 422, 500 y el preflight CORS. La excepción de marcos se limita a la respuesta exitosa de la ruta nombrada archivos.vista, y FRONTEND_URL se valida antes de entrar en la CSP. La ruta conserva auth:sanctum, 'activo' y Gate::authorize('view'). Semgrep, PHPStan, composer audit y npm audit no reportan hallazgos; los 7 avisos de ESLint son falsos positivos preexistentes fuera del diff. Se informan 1 hallazgo BAJO (nginx duplica y contradice las cabeceras de la API; falla hacia el lado restrictivo) y 3 INFORMATIVOS, incluido el de ESLint. Revisión estática: no se ejecutó la aplicación y no había reporte de ZAP entre las entradas.",
      "anulado_por_orquestador": false
    },
    "calidad": {
      "veredicto": "APROBADO",
      "motivo": "Todas las métricas medidas cumplen su umbral. Los 4 escenarios BDD de HU-021 (5 ejecuciones) pasan dentro de los 25 ejecutados, sin fallos, y PHPUnit da 134/134. El diff es pequeño, concentra la lógica en un solo middleware y la cubre con pruebas; no hay problemas serios de mantenibilidad. Las métricas SIN_DATOS quedan pendientes del pipeline.",
      "anulado_por_orquestador": false
    }
  },
  "iteracion_3": {
    "pruebas": {
      "veredicto": "APROBADO",
      "motivo": "Pasan las 134 pruebas PHPUnit (594 aserciones) y los 5 escenarios @HU-021 (25 pasos) que ejecuté. Los cuatro CA tienen escenario BDD y prueba de integración que comprueban los valores de las cabeceras, incluidos los errores, los roles y la excepción de la vista previa.",
      "anulado_por_orquestador": false
    },
    "seguridad": {
      "veredicto": "APROBADO",
      "motivo": "No hay hallazgos CRÍTICOS, ALTOS ni MEDIOS. El middleware CabecerasSeguridad queda registrado una sola vez (bootstrap/app.php:26) y cumple RN-01 a RN-03 en las respuestas de Laravel, incluidos los errores y el preflight CORS. La excepción de marcos se limita a la respuesta exitosa de archivos.vista. Por configuración, nginx ya no duplica ni contradice las cabeceras de la API (hallazgo BAJO de la iteración 2). Queda 1 hallazgo BAJO: los errores que genera el propio nginx en /api/ (413, 502, 504) ya no llevan las cabeceras de RN-01. Hay además 3 INFORMATIVOS, uno de ellos un falso positivo de ESLint. Semgrep, PHPStan, composer audit y npm audit no reportan hallazgos. Revisión estática: no ejecuté la aplicación, no había reporte de ZAP entre las entradas y el comportamiento detrás de nginx se dedujo de la configuración.",
      "anulado_por_orquestador": false
    },
    "calidad": {
      "veredicto": "APROBADO",
      "motivo": "Las siete métricas medidas cumplen su umbral. Pasan los 25 escenarios BDD (incluidos BDD-021-01 a 04) y las 134 pruebas PHPUnit, según el quality gate. El diff es pequeño y cohesivo: la lógica nueva está en un solo middleware con pruebas de integración. No encontré problemas serios de mantenibilidad. Las métricas que solo se miden en el pipeline quedan SIN_DATOS; en particular, el DAST (SE-04) y la configuración de nginx no se han verificado en local.",
      "anulado_por_orquestador": false
    }
  }
}
```

## Decisiones humanas (puntos de control)

- 2026-12-16T14:40:30.353Z — **RECHAZAR** por Wendy Fernandez: En palabras de la estudiante: "la devolví para que el middleware quede registrado en un solo lugar". — La estudiante devuelve la historia en el PC-3 aunque los tres revisores la aprobaron, para atender las observaciones no bloqueantes (detalle redactado por el asistente a partir de los revisores): 1) el middleware debe registrarse en un solo lugar, bootstrap/app.php, como los demás; ese registro ya está hecho en la rama: quita el de AppServiceProvider. 2) El paso BDD de X-Frame-Options debe exigir que la cabecera no esté, no solo que no diga DENY. 3) nginx.conf ya se corrigió en la rama (SEC-HU-021-5): no lo modifiques.
- 2026-12-16T14:51:05.684Z — **APROBAR** por Wendy Fernandez: la apruebo porque el middleware ya quedó en un solo lugar
