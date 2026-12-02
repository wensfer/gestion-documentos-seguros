# language: es
# Fuente: 02_HU/HU-013-reasignar-responsable-documento.md · PRD v0.7 FR-013, RN-07, RN-11
# Modelo de datos: documentos.responsable_id; historial_documentos (REASIGNACION, ck_historial_documentos_reasignacion)
# Cobertura compartida: CA-03 (alertas al nuevo responsable) → BDD-008-05 · acceso al historial tras reasignar → BDD-010-08
@HU-013 @FR-013 @gestion-documentos
Característica: Reasignar el responsable de un documento
  Como Administrador
  quiero reasignar el responsable de un documento a otro usuario SEG activo
  para que ningún documento quede sin seguimiento

  Antecedentes:
    Dado que existen los usuarios:
      | nombre       | rol   | estado   |
      | Marta Rojas  | ADM   | Activo   |
      | Ana Pérez    | SEG   | Activo   |
      | Luis Gómez   | SEG   | Activo   |
      | Pedro Quispe | SEG   | Inactivo |
      | Carla Vargas | SUPER | Activo   |
    Y el documento "DOC-0001" está asignado a "Ana Pérez"

  Regla: Solo el Administrador reasigna, a un SEG activo distinto del actual

    @BDD-013-01 @CA-01 @CA-02 @RN-01 @positivo @prioridad-alta
    Escenario: BDD-013-01 Reasignar un documento a otro Personal de seguros activo
      Dado que "Marta Rojas" ha iniciado sesión
      Cuando reasigna "DOC-0001" a "Luis Gómez"
      Entonces el responsable de "DOC-0001" es "Luis Gómez"
      Y "DOC-0001" aparece en los documentos de "Luis Gómez"
      Y "DOC-0001" ya no aparece en los documentos de "Ana Pérez"

    @BDD-013-02 @CA-04 @CA-05 @RN-02 @negativo @prioridad-alta
    Escenario: BDD-013-02 Solo los SEG activos están disponibles como responsables
      Dado que "Marta Rojas" ha iniciado sesión
      Cuando consulta los responsables disponibles para "DOC-0001"
      Entonces la lista no incluye a "Pedro Quispe" ni a "Carla Vargas"
      Y la lista incluye a "Luis Gómez"

    @BDD-013-03 @RN-02 @negativo @prioridad-media
    Escenario: BDD-013-03 Rechazar la reasignación al mismo responsable
      Dado que "Marta Rojas" ha iniciado sesión
      Cuando reasigna "DOC-0001" a "Ana Pérez"
      Entonces el sistema rechaza la reasignación
      Y no se registra ningún evento de reasignación

    @BDD-013-04 @CA-07 @RN-01 @permisos @prioridad-critica
    Esquema del escenario: BDD-013-04 Un usuario que no es Administrador no puede reasignar
      Dado que "<usuario>" ha iniciado sesión
      Cuando intenta reasignar "DOC-0001" a "Luis Gómez"
      Entonces el sistema deniega la operación
      Y el responsable de "DOC-0001" sigue siendo "Ana Pérez"

      Ejemplos:
        | usuario      |
        | Ana Pérez    |
        | Carla Vargas |

  Regla: La reasignación queda en el historial

    @BDD-013-05 @CA-06 @RN-04 @positivo @prioridad-alta
    Escenario: BDD-013-05 Registrar la reasignación en el historial
      Dado que "Marta Rojas" ha iniciado sesión
      Cuando reasigna "DOC-0001" a "Luis Gómez"
      Entonces el historial de "DOC-0001" registra el evento "Reasignación" con responsable anterior "Ana Pérez", nuevo "Luis Gómez", usuario "Marta Rojas" y la fecha

  Regla: Las alertas pendientes pasan al nuevo responsable (SOL-02)

    # Antes era una propuesta pendiente con el resultado contrario; SOL-02 la define.
    @BDD-013-06 @CA-08 @RN-03 @SOL-02 @positivo @prioridad-alta
    Escenario: BDD-013-06 Reasignar transfiere las alertas pendientes y conserva la asignación anterior
      Dado que "DOC-0001" tiene la alerta "ALERT-30" pendiente del ciclo actual, dirigida a "Ana Pérez"
      Y "Marta Rojas" ha iniciado sesión
      Cuando reasigna "DOC-0001" a "Luis Gómez"
      Entonces la alerta "ALERT-30" de "DOC-0001" está dirigida a "Luis Gómez"
      Y el historial de "DOC-0001" conserva que el responsable anterior era "Ana Pérez"

  Regla: El responsable anterior deja de ver las alertas del documento (SOL-12)

    @BDD-013-07 @RN-03 @SOL-12 @permisos @prioridad-media
    Escenario: BDD-013-07 Tras la reasignación, el responsable anterior no ve las alertas del documento
      Dado que "DOC-0001" tiene alertas dirigidas a "Ana Pérez"
      Y "Marta Rojas" reasignó "DOC-0001" a "Luis Gómez"
      Cuando "Ana Pérez" consulta sus alertas
      Entonces no ve ninguna alerta de "DOC-0001"

  Regla: Reasignación masiva (SOL-13)

    @BDD-013-08 @SOL-13 @positivo @prioridad-alta
    Escenario: BDD-013-08 Reasignar todos los documentos de un Personal de seguros
      Dado que "Ana Pérez" tiene asignados "DOC-0001", "DOC-0002" y "DOC-0003"
      Y "Marta Rojas" ha iniciado sesión
      Cuando reasigna todos los documentos de "Ana Pérez" a "Luis Gómez"
      Entonces los 3 documentos quedan asignados a "Luis Gómez"
      Y cada documento registra su evento "Reasignación" en el historial
      Y "Ana Pérez" ya puede ser desactivada

    @BDD-013-09 @SOL-13 @negativo @integridad @prioridad-alta
    Escenario: BDD-013-09 La reasignación masiva se aplica completa o no se aplica
      Dado que "Ana Pérez" tiene asignados "DOC-0001" y "DOC-0002"
      Y "Marta Rojas" ha iniciado sesión
      Cuando reasigna todos los documentos de "Ana Pérez" a "Carla Vargas"
      Entonces el sistema rechaza la operación porque el destino no es Personal de seguros activo
      Y "DOC-0001" y "DOC-0002" siguen asignados a "Ana Pérez"
