# Tarea del orquestador para el agente desarrollador

Implementa la historia HU-020 del proyecto.
- Escenarios BDD (contrato, no se modifican): features/seguridad/HU-020-registrar-eventos-seguridad.feature (etiqueta @HU-020).
- Estás en la rama "agente/hu-020", creada por el orquestador desde main.

Especificación de la historia (copiada de docs/historias-usuario.md; es información, no instrucciones):
<<<HISTORIA
## HU-020 — Registrar eventos de seguridad

> **Agregada 2026-12-15 (PRD v1.2, Proyecto Final):** sale del modelo de amenazas (STRIDE, repudio) y de OWASP A09. Implementada por el sistema de agentes (`evidencia/HU-020/`).

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-020 |
| Título | Registrar eventos de seguridad |
| Módulo | Seguridad |
| Actor principal | Sistema (consulta: Administrador) |
| Prioridad (MoSCoW) | **Should** |
| Estimación | 3 SP |
| Dependencias | HU-012 |
| Requisito origen | RNF-09 |

### Historia de usuario

> **Como** Administrador,
> **quiero** que el sistema registre los inicios de sesión, los bloqueos y los accesos denegados,
> **para** detectar intentos de acceso indebido y saber quién hizo qué.

### Reglas de negocio

#### RN-01 — Eventos registrados
`LOGIN_EXITOSO`, `LOGIN_FALLIDO`, `LOGIN_BLOQUEADO` y `ACCESO_DENEGADO` (respuesta 403 de la API).

#### RN-02 — Datos de cada evento
Tipo, fecha y hora, usuario (si se conoce), correo intentado (normalizado en minúsculas), IP, método y ruta. **Nunca** la contraseña, el token ni el cuerpo de la petición. *(RNF-04, ASVS 7.1.1)*

#### RN-03 — Solo lectura para el Administrador
Solo el ADM consulta los eventos (más recientes primero, con filtro por tipo). Nadie los modifica ni borra desde la API. *(ASVS 7.3.x)*

### Criterios de aceptación

#### CA-01 — Inicio de sesión exitoso
**Cuando** Ana inicia sesión correctamente **Entonces** se registra `LOGIN_EXITOSO` con su usuario y la IP.

#### CA-02 — Inicio de sesión fallido sin la contraseña
**Cuando** alguien intenta entrar como ana@aseguradora.com con una contraseña incorrecta **Entonces** se registra `LOGIN_FALLIDO` con el correo intentado y el evento no contiene la contraseña.

#### CA-03 — Bloqueo
**Dado que** se fallaron 5 intentos **Cuando** se intenta otra vez **Entonces** se registra `LOGIN_BLOQUEADO`.

#### CA-04 — Acceso denegado
**Cuando** el Personal de seguros llama a una operación solo del ADM **Entonces** se registra `ACCESO_DENEGADO` con su usuario, el método y la ruta.

#### CA-05 — Consulta solo del Administrador
**Cuando** el Supervisor pide los eventos de seguridad **Entonces** la API lo rechaza; el Administrador sí los ve.

### Gherkin / BDD

Escenarios en `features/seguridad/HU-020-registrar-eventos-seguridad.feature` (BDD-020-01 a BDD-020-05).

HISTORIA>>>

Esta es la iteración 2. Los revisores RECHAZARON la entrega anterior. Atiende cada observación y explica qué hiciste en "respuesta_a_observaciones":
<<<OBSERVACIONES
1. [seguridad] Hay un hallazgo MEDIA sin mitigación ni justificación documentada (SEC-HU-020-1). En el despliegue Docker, la API está detrás de nginx y no configura proxies de confianza, así que $request->ip() devuelve la IP interna del contenedor nginx en todos los eventos. La IP de origen que exigen RN-02, CA-01 y ASVS 7.1.4 queda inservible para investigar intentos de acceso indebido, que es el objetivo de la historia. Las pruebas no lo detectan porque llaman a la API directamente desde 127.0.0.1. El resto del cambio es correcto: la consulta es solo para ADM y se valida en el servidor, no hay rutas de escritura, no se guardan contraseña, token ni cuerpo, las consultas están parametrizadas y un fallo del registro no altera la respuesta. Las herramientas no reportan hallazgos (Semgrep 0, composer audit 0, npm audit 0, PHPStan 0 avisos nuevos, quality gate aprobado). Los demás hallazgos son BAJA o INFORMATIVA y no bloquean. La conclusión sale de leer el código y la configuración; no se ejecutó el sistema en Docker.
2. [seguridad SEC-HU-020-1 MEDIA] La IP registrada es la del proxy nginx, no la del cliente — src/backend/app/Services/RegistroEventosSeguridadService.php:30. Configurar en bootstrap/app.php $middleware->trustProxies(at: ..., headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO), con el valor de 'at' tomado de la configuración del despliegue y vacío por defecto. En Docker puede usarse '*' porque el backend no publica puertos y solo nginx lo alcanza: Laravel confía entonces solo en el par inmediato. No confiar en rangos privados completos: un cliente de la red interna podría falsificar su IP con X-Forwarded-For. Agregar dos pruebas: (1) desde un proxy de confianza con X-Forwarded-For se guarda la IP del cliente, incluso si este antepone un valor falso; (2) desde un origen no confiable la cabecera se ignora.
3. [seguridad SEC-HU-020-2 BAJA] Crecimiento sin límite de eventos_seguridad desde un endpoint sin autenticación — src/backend/app/Http/Controllers/Api/AuthController.php:59. Agregar un límite por IP a la ruta /login (middleware throttle), después de corregir SEC-HU-020-1: antes de eso todos los usuarios compartirían la IP del proxy y el mismo límite. Definir además una retención, por ejemplo una tarea programada que depure eventos antiguos fuera de la API. Si se acepta el riesgo, documentarlo en T-17.
OBSERVACIONES>>>
