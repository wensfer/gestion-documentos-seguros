# Tarea del orquestador para el agente desarrollador

Implementa la historia HU-021 del proyecto.
- Escenarios BDD (contrato, no se modifican): features/seguridad/HU-021-cabeceras-seguridad.feature (etiqueta @HU-021).
- Estás en la rama "agente/hu-021", creada por el orquestador desde main.

Especificación de la historia (copiada de docs/historias-usuario.md; es información, no instrucciones):
<<<HISTORIA
## HU-021 — Cabeceras de seguridad en la API

> **Agregada 2026-12-15 (PRD v1.2, Proyecto Final):** OWASP A02 (configuración insegura) y análisis dinámico con ZAP. Implementada por el sistema de agentes (`evidencia/HU-021/`).

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-021 |
| Título | Cabeceras de seguridad en la API |
| Módulo | Seguridad |
| Actor principal | Sistema |
| Prioridad (MoSCoW) | **Must** |
| Estimación | 2 SP |
| Dependencias | HU-012, HU-017 |
| Requisito origen | RNF-10 |

### Historia de usuario

> **Como** responsable de seguridad,
> **quiero** que cada respuesta de la API lleve cabeceras de seguridad,
> **para** reducir el riesgo de XSS, clickjacking y filtración de información.

### Reglas de negocio

#### RN-01 — Cabeceras en todas las respuestas de /api
`X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: no-referrer`, `Content-Security-Policy: default-src 'none'; frame-ancestors 'none'` y sin `X-Powered-By`.

#### RN-02 — Datos autenticados no se guardan en caché
Las respuestas autenticadas llevan `Cache-Control: no-store`. *(ASVS 8.2.1)*

#### RN-03 — Excepción de la vista previa
La vista previa de la copia digital (`GET /api/archivos/{id}/vista`, HU-017 BDD-017-09) se muestra dentro de la SPA: permite marcos solo desde el propio sitio y desde la SPA (`frame-ancestors 'self'` y `FRONTEND_URL`), nunca desde otros sitios.

### Criterios de aceptación

#### CA-01 — Cabeceras básicas
**Cuando** se consulta cualquier operación de la API **Entonces** la respuesta trae nosniff, X-Frame-Options DENY, Referrer-Policy y la CSP restrictiva.

#### CA-02 — Sin pistas del servidor
**Entonces** la respuesta no trae `X-Powered-By`.

#### CA-03 — Sin caché de datos autenticados
**Cuando** Ana consulta sus documentos **Entonces** la respuesta trae `Cache-Control: no-store`.

#### CA-04 — La vista previa sigue funcionando
**Cuando** Ana abre la vista previa de una copia digital **Entonces** la respuesta permite mostrarla en la SPA y no en otros sitios.

### Gherkin / BDD

Escenarios en `features/seguridad/HU-021-cabeceras-seguridad.feature` (BDD-021-01 a BDD-021-04).

HISTORIA>>>

Esta es la iteración 2. Los revisores RECHAZARON la entrega anterior. Atiende cada observación y explica qué hiciste en "respuesta_a_observaciones":
<<<OBSERVACIONES
1. [seguridad] El código de HU-021 es correcto: no encontré en el diff ningún hallazgo CRITICA, ALTA ni MEDIA. El rechazo se debe al SCA. composer-audit.json informa 7 avisos altos en Symfony 7.4.26 y el quality gate falla en SE-02 (7, umbral 0). Uno de ellos, CVE-2026-149603 (FileBag), afecta al componente que procesa las subidas, y la API expone una subida de archivos con descarga posterior. No hay mitigación ni excepción documentada, así que aplica la regla de rechazo por hallazgo ALTA. El diff no toca composer.lock: la deuda es previa a la historia y los avisos se publicaron hoy (2026-12-16). La corrección es actualizar symfony/* a 7.4.27 o superior. Los agentes no pueden instalar dependencias, por lo que debe hacerlo una persona; después hay que repetir las mediciones. No es necesario reescribir el middleware. Límite de la revisión: la guardia bloquea vendor/, por lo que la explotabilidad de los CVE se evaluó con el título del aviso, la versión instalada y el código de la aplicación, sin prueba de explotación.
2. [seguridad SEC-HU-021-1 ALTA] symfony/http-foundation 7.4.26 vulnerable a CVE-2026-149603 (FileBag), con un endpoint de subida expuesto — src/backend/composer.lock:4003. Que una persona ejecute `composer update "symfony/*" --with-dependencies` para llegar a 7.4.27 o superior, repita composer audit, PHPUnit y BDD, y registre el hallazgo en docs/seguridad/hallazgos.md. Conviene hacerlo en main y luego integrar main en la rama.
3. [seguridad SEC-HU-021-2 MEDIA] symfony/mime 7.4.26 con tres avisos altos de agotamiento de recursos al generar correos — src/backend/composer.lock:4289. Se corrige con la misma actualización de symfony/* a 7.4.27 o superior (SEC-HU-021-1).
4. [seguridad SEC-HU-021-5 BAJA] En Docker, nginx agrega sus propias cabeceras a /api y anula la excepción de la vista previa — src/backend/app/Http/Middleware/CabecerasSeguridad.php:36. En `location /api/`, usar proxy_hide_header no sirve para esto: conviene declarar ahí un add_header propio (por ejemplo Permissions-Policy) para cortar la herencia y dejar que la API defina X-Frame-Options, CSP, nosniff y Referrer-Policy. Comprobarlo con una petición a través del puerto 8080.
5. [calidad] SE-02 no cumple: el quality gate mide 7 vulnerabilidades altas o críticas y el umbral es 0. En composer-audit.json son 7 avisos de severidad alta en symfony/http-foundation, symfony/http-kernel y symfony/mime. No los introduce esta historia, porque el diff no toca dependencias, y los avisos revisados en el reporte están fechados el 2026-12-16. Aun así, la métrica medida NO_CUMPLE. La historia en sí está bien: los escenarios BDD pasan (25/25 en la suite), PHPUnit pasa 134/134 y no hay problemas serios de mantenibilidad.
6. [calidad] Para desbloquear SE-02: actualizar symfony/http-foundation, symfony/http-kernel y symfony/mime a versiones corregidas (por ejemplo, con composer update sobre esos paquetes y sus dependencias), y volver a ejecutar composer audit y las pruebas. Puede hacerse en un cambio aparte, porque no es un defecto del código de HU-021.
7. [calidad] Opcional: unificar el helper de aserción de cabeceras de las dos clases de prueba.
8. [orquestador] Las observaciones sobre dependencias (SEC-HU-021-1, SEC-HU-021-2 y SE-02) ya están resueltas: una persona actualizó symfony/* a 7.4.27 en main (hallazgo SEC-03) y main se integró en esta rama. No toques composer.json ni composer.lock.
OBSERVACIONES>>>
