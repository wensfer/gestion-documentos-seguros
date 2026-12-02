# language: es
# Fuente: 02_HU/HU-010-consultar-historial-documentos.md · PRD v0.7 FR-010, RN-10, matriz RBAC 3.2
# Modelo de datos: historial_documentos (inmutable; evento ∈ REGISTRO, CAMBIO_ESTADO, RENOVACION, REASIGNACION, MODIFICACION)
@HU-010 @FR-010 @consultas
Característica: Consultar historial de documentos
  Como usuario autorizado
  quiero consultar el historial de un documento
  para conocer su trayectoria completa

  Antecedentes:
    Dado que hoy es 01/12/2026
    Y el documento "DOC-0600" tiene el historial:
      | fecha y hora     | evento           | estado anterior  | estado nuevo     | usuario     | detalle                                                    |
      | 10/12/2025 09:00 | Registro         |                  | Vigente          | Ana Pérez   |                                                            |
      | 16/11/2026 00:05 | Cambio de estado | Vigente          | Próximo a vencer | Sistema     |                                                            |
      | 20/11/2026 10:30 | Renovación       | Próximo a vencer | Vigente          | Ana Pérez   | 16/12/2025–16/12/2026 → 16/12/2026–16/12/2027              |
      | 25/11/2026 15:00 | Reasignación     |                  |                  | Marta Rojas | responsable anterior Ana Pérez → responsable nuevo Luis Gómez |

  Regla: El historial muestra todos los eventos en orden cronológico

    @BDD-010-01 @CA-01 @RN-01 @positivo @prioridad-alta
    Escenario: BDD-010-01 Ver el historial completo en orden cronológico
      Dado que "Carla Vargas" con rol "SUPER" ha iniciado sesión
      Cuando consulta el historial de "DOC-0600"
      Entonces ve los eventos "Registro, Cambio de estado, Renovación, Reasignación" en ese orden

    @BDD-010-02 @CA-02 @positivo @prioridad-alta
    Escenario: BDD-010-02 Un cambio de estado automático muestra el autor "Sistema"
      Dado que "Carla Vargas" con rol "SUPER" ha iniciado sesión
      Cuando consulta el historial de "DOC-0600"
      Entonces el evento "Cambio de estado" muestra el estado anterior "Vigente", el nuevo "Próximo a vencer", la fecha 16/11/2026 00:05 y el autor "Sistema"

    @BDD-010-03 @CA-03 @positivo @prioridad-alta
    Escenario: BDD-010-03 El evento de renovación muestra las fechas anteriores y nuevas
      Dado que "Marta Rojas" con rol "ADM" ha iniciado sesión
      Cuando consulta el historial de "DOC-0600"
      Entonces el evento "Renovación" muestra la vigencia y el vencimiento anteriores 16/12/2025 y 16/12/2026, los nuevos 16/12/2026 y 16/12/2027, y el usuario "Ana Pérez"

    @BDD-010-04 @CA-04 @positivo @prioridad-alta
    Escenario: BDD-010-04 El evento de reasignación muestra los responsables y el Administrador
      Dado que "Marta Rojas" con rol "ADM" ha iniciado sesión
      Cuando consulta el historial de "DOC-0600"
      Entonces el evento "Reasignación" muestra el responsable anterior "Ana Pérez", el nuevo "Luis Gómez" y el usuario "Marta Rojas"

  Regla: El historial no se modifica ni se elimina

    @BDD-010-05 @CA-05 @RN-03 @negativo @prioridad-alta
    Escenario: BDD-010-05 El historial es de solo lectura
      Dado que "Marta Rojas" con rol "ADM" ha iniciado sesión
      Cuando consulta el historial de "DOC-0600"
      Entonces no tiene opción de editar ni eliminar eventos
      Y si intenta modificar un evento, el sistema no lo permite y el historial no cambia

  Regla: El SEG consulta solo el historial de sus documentos asignados

    # Definido por SOL-01 (PRD v0.7, matriz 3.2).
    @BDD-010-06 @CA-06 @RN-02 @SOL-01 @permisos @prioridad-alta
    Esquema del escenario: BDD-010-06 Acceso del Personal de seguros según la asignación
      Dado que el documento "<documento>" está asignado a "<responsable>"
      Y "Ana Pérez" con rol "SEG" ha iniciado sesión
      Cuando consulta el historial de "<documento>"
      Entonces <resultado>

      Ejemplos:
        | documento | responsable | resultado                     |
        | DOC-0601  | Ana Pérez   | ve el historial del documento |
        | DOC-0602  | Luis Gómez  | el sistema deniega el acceso  |

    @BDD-010-08 @CA-07 @RN-02 @SOL-01 @permisos @prioridad-alta
    Escenario: BDD-010-08 Tras una reasignación el nuevo responsable ve el historial completo
      Dado que el documento "DOC-0600" fue reasignado de "Ana Pérez" a "Luis Gómez" el 25/11/2026
      Y "Luis Gómez" con rol "SEG" ha iniciado sesión
      Cuando consulta el historial de "DOC-0600"
      Entonces ve los eventos "Registro, Cambio de estado, Renovación, Reasignación", incluidos los anteriores a la reasignación
      Y si "Ana Pérez" consulta el historial de "DOC-0600", el sistema le deniega el acceso

  Regla: El documento consultado debe existir

    @BDD-010-07 @negativo @prioridad-baja
    Escenario: BDD-010-07 Consultar el historial de un documento inexistente
      Dado que "Marta Rojas" con rol "ADM" ha iniciado sesión
      Cuando consulta el historial de un documento que no existe
      Entonces el sistema informa "documento no encontrado"
