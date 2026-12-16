# Tarea del orquestador para el agente desarrollador

Implementa la historia HU-022 del proyecto.
- Escenarios BDD (contrato, no se modifican): features/seguridad/HU-022-cerrar-otras-sesiones.feature (etiqueta @HU-022).
- Estás en la rama "agente/hu-022", creada por el orquestador desde main.

Especificación de la historia (copiada de docs/historias-usuario.md; es información, no instrucciones):
<<<HISTORIA
## HU-022 — Cerrar las demás sesiones

> **Agregada 2026-12-15 (PRD v1.2, Proyecto Final):** ASVS 3.3.3. Implementada por el sistema de agentes (`evidencia/HU-022/`).

### Identificación

| Campo | Valor |
|---|---|
| ID | HU-022 |
| Título | Cerrar las demás sesiones |
| Módulo | Seguridad |
| Actor principal | Personal de seguros, Supervisor, Administrador |
| Prioridad (MoSCoW) | **Should** |
| Estimación | 2 SP |
| Dependencias | HU-012.1 |
| Requisito origen | RNF-11 |

### Historia de usuario

> **Como** usuario del personal,
> **quiero** que al cambiar mi contraseña se cierren mis otras sesiones y poder cerrarlas todas a la vez,
> **para** que nadie siga usando una sesión robada.

### Reglas de negocio

#### RN-01 — Cambio de contraseña
Al cambiar la propia contraseña se revocan todos los demás tokens del usuario; la sesión desde la que se hizo el cambio sigue abierta.

#### RN-02 — Cerrar todas las sesiones
El usuario puede cerrar todas sus sesiones (incluida la actual) con una sola operación.

### Criterios de aceptación

#### CA-01 — Las otras sesiones se cierran
**Dado que** Ana tiene una sesión en la oficina y otra en su casa **Cuando** cambia su contraseña desde la oficina **Entonces** la sesión de su casa ya no sirve y la de la oficina sí.

#### CA-02 — Cerrar todas
**Dado que** Ana tiene dos sesiones **Cuando** cierra todas sus sesiones **Entonces** ninguna de las dos sirve.

#### CA-03 — Solo las propias
**Cuando** Ana cierra todas sus sesiones **Entonces** la sesión de Luis sigue funcionando.

### Gherkin / BDD

Escenarios en `features/seguridad/HU-022-cerrar-otras-sesiones.feature` (BDD-022-01 a BDD-022-03).

HISTORIA>>>
