# Casos en que un agente revisor rechazó el trabajo

## Caso 1 · HU-020: la IP registrada era la del proxy (defecto del código)

| Paso | Qué pasó | Evidencia |
|---|---|---|
| 1. Entrega | El desarrollador implementó el registro de eventos de seguridad. Pruebas (PHPUnit y BDD), Semgrep y PHPStan en verde | commit `34dc7ca` |
| 2. Revisión | **Pruebas y calidad aprobaron; seguridad RECHAZÓ** (`SEC-HU-020-1`, MEDIA): en Docker la API está detrás de nginx y todos los eventos guardarían la IP del proxy, no la del cliente. El registro no serviría para investigar accesos indebidos, que es el objetivo de la historia | [`04-iter1-seguridad.resultado.json`](../HU-020/04-iter1-seguridad.resultado.json), [`observaciones-iter1.md`](../HU-020/observaciones-iter1.md) |
| 3. Corrección | Proxies de confianza configurables (`TRUSTED_PROXIES`, vacío por defecto), límite de 30 inicios de sesión por minuto por IP y retención de eventos | commit `3e18540` |
| 4. Parte que el agente no podía hacer | La guardia no le permite escribir `docker-compose.yml`. Lo declaró como pendiente en su entrega y el cambio se hizo fuera del agente | commit `7a8a133` |
| 5. Nueva revisión | Seguridad APROBÓ: los dos hallazgos de la iteración 1 están corregidos, con pruebas contra la falsificación de la cabecera | [`08-iter2-seguridad.resultado.json`](../HU-020/08-iter2-seguridad.resultado.json) |

**Por qué importa:** todas las pruebas pasaban. Las pruebas llaman a la API directamente, sin nginx, así que no podían detectarlo. Lo encontró un revisor distinto del que escribió el código, leyendo la configuración del despliegue.

## Caso 2 · HU-021: dependencias vulnerables (no era culpa del desarrollador)

| Paso | Qué pasó | Evidencia |
|---|---|---|
| 1. Entrega | Cabeceras de seguridad en la API | commit `af8a18e` |
| 2. Revisión | **Seguridad y calidad RECHAZARON**: SE-02 medía 7 vulnerabilidades altas en Symfony 7.4.26, con avisos publicados ese mismo día. Ambos aclararon que el código de la historia era correcto | [`04-iter1-seguridad.resultado.json`](../HU-021/04-iter1-seguridad.resultado.json), [`05-iter1-calidad.resultado.json`](../HU-021/05-iter1-calidad.resultado.json) |
| 3. Corrección | Los agentes no pueden instalar dependencias: se actualizó Symfony en `main` (hallazgo SEC-03) y se integró en la rama | commits `e5a40d8` (antes) y `1ceff32` (después) |
| 4. Nueva revisión | Los tres revisores APROBARON en la iteración 2 | [`README de HU-021`](../HU-021/README.md) |

**Por qué importa:** la regla es "una métrica que no cumple bloquea", aunque la causa sea ajena a la historia. Un revisor más permisivo habría dejado pasar la vulnerabilidad.

## Ejecuciones anuladas (no son rechazos)

En HU-020, HU-021 y HU-022 hay ejecuciones marcadas como *anuladas* en el `README.md` de cada historia. Se deben a defectos del orquestador ya corregidos o al límite de uso de la cuenta, y se conservan para no ocultar lo que pasó. No cuentan como veredictos.
