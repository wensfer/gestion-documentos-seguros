# Tarea del orquestador para el agente documentacion

La historia HU-020 fue APROBADA por el humano. Actualiza la documentación en docs/.
- Diff: reports/agentes/HU-020/diff.patch · Evidencia y veredictos: evidencia/HU-020/README.md
- Commits de la rama agente/hu-020: [{"sha":"34dc7ca","rol":"desarrollador","iteracion":1,"titulo":"HU-020: registrar y consultar eventos de seguridad"},{"sha":"0776c42","rol":"pruebas","iteracion":1,"titulo":"HU-020: pruebas agregadas por el agente de pruebas"},{"sha":"3e18540","rol":"desarrollador","iteracion":2,"titulo":"HU-020: IP real tras el proxy, límite por IP y retención"}]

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
