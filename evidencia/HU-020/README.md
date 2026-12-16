# Evidencia de HU-020 — ciclo de agentes

Rama: `agente/hu-020` · base: `d26ab85` · etapa actual: **lista_para_pr** · iteraciones: 2 · costo total: US$ 6.2802

## Ejecuciones de los agentes

| # | Iteración | Agente | Veredicto | Duración | Costo (US$) | Registro |
|---|---|---|---|---|---|---|
| 01 | 1 | desarrollador | entregó | 618 s | 1.3575207999999999 | [01-iter1-desarrollador.resultado.json](01-iter1-desarrollador.resultado.json) |
| 02 | 1 | pruebas | ~~APROBADO~~ (anulada: la medición no incluyó Semgrep; se repite la revisión con todas las mediciones) | 131 s | 0.2343145 | [02-iter1-pruebas.resultado.json](02-iter1-pruebas.resultado.json) |
| 03 | 1 | pruebas | APROBADO | 89 s | 0.153916 | [03-iter1-pruebas.resultado.json](03-iter1-pruebas.resultado.json) |
| 04 | 1 | seguridad | RECHAZADO | 66 s | 0.5854576 | [04-iter1-seguridad.resultado.json](04-iter1-seguridad.resultado.json) |
| 05 | 1 | calidad | APROBADO | 30 s | 0.190521 | [05-iter1-calidad.resultado.json](05-iter1-calidad.resultado.json) |
| 06 | 2 | desarrollador | entregó | 488 s | 1.0850012 | [06-iter2-desarrollador.resultado.json](06-iter2-desarrollador.resultado.json) |
| 07 | 2 | pruebas | APROBADO | 89 s | 0.227125 | [07-iter2-pruebas.resultado.json](07-iter2-pruebas.resultado.json) |
| 08 | 2 | seguridad | APROBADO | 69 s | 0.6297931999999999 | [08-iter2-seguridad.resultado.json](08-iter2-seguridad.resultado.json) |
| 09 | 2 | calidad | ~~entregó~~ (anulada: límite de uso de la cuenta alcanzado: el agente no llegó a ejecutarse) | 15 s | 0.16713489999999998 | [09-iter2-calidad.resultado.json](09-iter2-calidad.resultado.json) |
| 10 | 3 | desarrollador | ~~entregó~~ (anulada: límite de uso de la cuenta alcanzado: el agente no llegó a ejecutarse) | 2 s | 0 | [10-iter3-desarrollador.resultado.json](10-iter3-desarrollador.resultado.json) |
| 11 | 3 | pruebas | ~~entregó~~ (anulada: límite de uso de la cuenta alcanzado: el agente no llegó a ejecutarse) | 3 s | 0 | [11-iter3-pruebas.resultado.json](11-iter3-pruebas.resultado.json) |
| 12 | 3 | seguridad | ~~entregó~~ (anulada: límite de uso de la cuenta alcanzado: el agente no llegó a ejecutarse) | 2 s | 0 | [12-iter3-seguridad.resultado.json](12-iter3-seguridad.resultado.json) |
| 13 | 3 | calidad | ~~entregó~~ (anulada: límite de uso de la cuenta alcanzado: el agente no llegó a ejecutarse) | 3 s | 0 | [13-iter3-calidad.resultado.json](13-iter3-calidad.resultado.json) |
| 14 | 2 | pruebas | APROBADO | 90 s | 0.24120229999999998 | [14-iter2-pruebas.resultado.json](14-iter2-pruebas.resultado.json) |
| 15 | 2 | seguridad | APROBADO | 77 s | 0.7169034 | [15-iter2-seguridad.resultado.json](15-iter2-seguridad.resultado.json) |
| 16 | 2 | calidad | APROBADO | 23 s | 0.21255610000000003 | [16-iter2-calidad.resultado.json](16-iter2-calidad.resultado.json) |
| 17 | 2 | documentacion | entregó | 62 s | 0.4787543 | [17-iter2-documentacion.resultado.json](17-iter2-documentacion.resultado.json) |

Cada ejecución tiene: `.tarea.md` (lo que recibió), `.jsonl` (registro completo de la sesión, con secretos redactados) y `.resultado.json` (salida validada con su esquema). `guardia.jsonl` registra cada herramienta que pidieron los agentes y si la guardia la permitió o la bloqueó.

## Commits

- `34dc7ca` (desarrollador, iteración 1): HU-020: registrar y consultar eventos de seguridad
- `0776c42` (pruebas, iteración 1): HU-020: pruebas agregadas por el agente de pruebas
- `3e18540` (desarrollador, iteración 2): HU-020: IP real tras el proxy, límite por IP y retención
- `046ab17` (documentacion, iteración 2): HU-020: documentación actualizada por el agente de documentación

## Mediciones del orquestador

```json
{
  "phpunit_total": 147,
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
      "motivo": "En mi ejecución pasan las 140 pruebas PHPUnit (503 aserciones) y los 5 escenarios BDD de @HU-020 (22 pasos). Los cinco criterios de aceptación están cubiertos por BDD y PHPUnit, y las pruebas comprueban los datos guardados y lo que no debe guardarse (contraseña, token, cuerpo y parámetros de consulta). No agregué pruebas en esta revisión: la rama ya incluye casos límite en EventosSeguridadBordesApiTest.php. El total BDD que informo (5) corresponde solo a @HU-020; no ejecuté los 25 escenarios del resumen del orquestador.",
      "anulado_por_orquestador": false
    },
    "seguridad": {
      "veredicto": "RECHAZADO",
      "motivo": "Hay un hallazgo MEDIA sin mitigación ni justificación documentada (SEC-HU-020-1). En el despliegue Docker, la API está detrás de nginx y no configura proxies de confianza, así que $request->ip() devuelve la IP interna del contenedor nginx en todos los eventos. La IP de origen que exigen RN-02, CA-01 y ASVS 7.1.4 queda inservible para investigar intentos de acceso indebido, que es el objetivo de la historia. Las pruebas no lo detectan porque llaman a la API directamente desde 127.0.0.1. El resto del cambio es correcto: la consulta es solo para ADM y se valida en el servidor, no hay rutas de escritura, no se guardan contraseña, token ni cuerpo, las consultas están parametrizadas y un fallo del registro no altera la respuesta. Las herramientas no reportan hallazgos (Semgrep 0, composer audit 0, npm audit 0, PHPStan 0 avisos nuevos, quality gate aprobado). Los demás hallazgos son BAJA o INFORMATIVA y no bloquean. La conclusión sale de leer el código y la configuración; no se ejecutó el sistema en Docker.",
      "anulado_por_orquestador": false
    },
    "calidad": {
      "veredicto": "APROBADO",
      "motivo": "Las 7 métricas medidas en el quality gate cumplen sus umbrales. El orquestador informa 140 pruebas PHPUnit sin fallos y 25 escenarios BDD sin fallos, incluidos los de HU-020 (BDD-020-01 a 05). La lógica nueva es pequeña, está separada en servicio, middleware, modelo, resource y controlador, tiene pruebas de integración y de casos límite, y jscpd no marca clones en los archivos revisados del backend. Quedan solo observaciones menores. FI-01, FI-02, SE-03, SE-04, EF-01, EF-02, US-01 y US-02 no se midieron en local y deben verificarse en el pipeline.",
      "anulado_por_orquestador": false
    }
  },
  "iteracion_2": {
    "pruebas": {
      "veredicto": "APROBADO",
      "motivo": "Ejecuté las pruebas: 147 de 147 en PHPUnit y 5 de 5 escenarios BDD de @HU-020 (22 pasos), lo que coincide con lo medido por el orquestador. Los cinco CA están cubiertos por BDD y PHPUnit, con comprobaciones de comportamiento y de datos que no deben guardarse (contraseña, token, cuerpo y parámetros de consulta). No agregué pruebas porque no encontré un hueco importante en los criterios de aceptación.",
      "anulado_por_orquestador": false
    },
    "seguridad": {
      "veredicto": "APROBADO",
      "motivo": "No hay hallazgos CRITICA, ALTA ni MEDIA. Los dos hallazgos de la iteración 1 están corregidos. SEC-HU-020-1: se confía solo en X-Forwarded-For y X-Forwarded-Proto del proxy inmediato, vacío por defecto y \"*\" en Docker, donde el backend no publica puertos; hay pruebas con cabecera falsificada y con origen no confiable. SEC-HU-020-2: hay un límite de 30 peticiones por minuto e IP en /login y una depuración diaria con retención mínima de 30 días. La consulta exige sesión y rol ADM en la API, no hay rutas de escritura, no se guardan contraseña, token, cuerpo ni parámetros de consulta, y el SQL va parametrizado. Las herramientas no reportan hallazgos: Semgrep 0, composer audit 0, npm audit 0 y PHPStan 0; el quality gate está aprobado. Quedan 2 hallazgos BAJA y 2 INFORMATIVA que no bloquean. Límites de la revisión: se basa en leer código, configuración y reportes; no se ejecutó el sistema en Docker ni se pudo leer el código de vendor, protegido por la guardia.",
      "anulado_por_orquestador": false
    },
    "calidad": {
      "veredicto": "APROBADO",
      "motivo": "Las 7 métricas medidas cumplen su umbral. Según el resumen del orquestador, pasan las 147 pruebas PHPUnit y los 25 escenarios BDD; los 5 de HU-020 (BDD-020-01 a 05) están en cucumber.json, sin estados fallidos, pendientes ni indefinidos. La revisión del diff no muestra problemas serios de mantenibilidad. Las 9 métricas restantes quedan SIN_DATOS porque se miden en el pipeline; esta aprobación no las cubre.",
      "anulado_por_orquestador": false
    }
  }
}
```

## Decisiones humanas (puntos de control)

- 2026-12-16T19:04:56.782Z — **APROBAR** por Wendy Fernandez: En palabras de la estudiante: "apruebo" (no agregó motivo). Contexto redactado por el asistente, que recomendó aprobarla: seguridad rechazó la iteración 1 porque se guardaba la IP de nginx y no la del usuario; la corrección fue revisada y aprobada por los tres agentes, y las observaciones pendientes son menores.
