# language: es
# Fuente: 02_HU/HU-009-actualizar-renovacion.md · PRD v0.7 FR-009, RN-04, RN-09, RN-10, matriz RBAC 3.2
# Modelo de datos: renovaciones (inmutable, ck_renovaciones_fechas_nuevas), historial_documentos (RENOVACION con renovacion_id)
# Cobertura compartida: CA-04 (nuevo ciclo de alertas) → BDD-008-04
@HU-009 @FR-009 @gestion-documentos
Característica: Registrar renovación de documento
  Como responsable de un documento o Administrador
  quiero registrar la renovación con nuevas fechas
  para mantener el documento vigente sin perder las fechas anteriores

  Antecedentes:
    Dado que hoy es 01/12/2026
    Y existen los documentos:
      | código   | responsable | vigencia   | vencimiento | estado           |
      | DOC-0500 | Ana Pérez   | 16/12/2025 | 16/12/2026  | Próximo a vencer |
      | DOC-0501 | Ana Pérez   | 30/11/2025 | 30/11/2026  | Vencido          |
      | DOC-0502 | Luis Gómez  | 31/12/2025 | 31/12/2026  | Próximo a vencer |

  Regla: La renovación actualiza las fechas y recalcula el estado

    @BDD-009-01 @CA-01 @RN-04 @positivo @prioridad-alta
    Escenario: BDD-009-01 Renovar un documento próximo a vencer
      Dado que "Ana Pérez" con rol "SEG" ha iniciado sesión
      Cuando registra la renovación de "DOC-0500" con vigencia 16/12/2026, vencimiento 16/12/2027 y observación "Renovación anual"
      Entonces "DOC-0500" queda con vigencia 16/12/2026 y vencimiento 16/12/2027
      Y el estado de "DOC-0500" es "Vigente"

    @BDD-009-02 @CA-02 @RN-04 @positivo @prioridad-alta
    Esquema del escenario: BDD-009-02 Renovar un documento vencido recalcula su estado
      Dado que "Ana Pérez" con rol "SEG" ha iniciado sesión
      Cuando registra la renovación de "DOC-0501" con vigencia <vigencia> y vencimiento <vencimiento>
      Entonces el estado de "DOC-0501" es "<estado>"

      Ejemplos:
        | vigencia   | vencimiento | estado           |
        | 01/12/2026 | 30/11/2027  | Vigente          |
        | 01/12/2026 | 20/12/2026  | Próximo a vencer |

  Regla: La renovación conserva las fechas anteriores y no se modifica

    @BDD-009-03 @CA-03 @RN-02 @positivo @prioridad-alta
    Escenario: BDD-009-03 La renovación guarda fechas anteriores, nuevas, usuario y fecha
      Dado que "Ana Pérez" con rol "SEG" ha iniciado sesión
      Cuando registra la renovación de "DOC-0500" con vigencia 16/12/2026 y vencimiento 16/12/2027
      Entonces la renovación de "DOC-0500" registra:
        | vigencia anterior    | 16/12/2025 |
        | vencimiento anterior | 16/12/2026 |
        | nueva vigencia       | 16/12/2026 |
        | nuevo vencimiento    | 16/12/2027 |
        | usuario              | Ana Pérez  |
        | fecha de renovación  | 01/12/2026 |
      Y el historial de "DOC-0500" registra el evento "Renovación" de "Próximo a vencer" a "Vigente"

    @BDD-009-04 @RN-06 @negativo @prioridad-media
    Escenario: BDD-009-04 Una renovación registrada no se puede modificar ni eliminar
      Dado que "DOC-0500" tiene una renovación registrada
      Y "Marta Rojas" con rol "ADM" ha iniciado sesión
      Cuando intenta modificar o eliminar esa renovación
      Entonces el sistema no lo permite
      Y la renovación conserva sus datos

  Regla: Las nuevas fechas deben ser coherentes

    @BDD-009-05 @CA-05 @RN-03 @negativo @limite @prioridad-alta
    Esquema del escenario: BDD-009-05 Rechazar una renovación con fechas inválidas
      Dado que "Ana Pérez" con rol "SEG" ha iniciado sesión
      Cuando registra la renovación de "DOC-0500" con vigencia "<vigencia>" y vencimiento "<vencimiento>"
      Entonces el sistema rechaza la renovación
      Y "DOC-0500" conserva la vigencia 16/12/2025, el vencimiento 16/12/2026 y el estado "Próximo a vencer"
      Y no se registra ninguna renovación

      Ejemplos:
        | vigencia   | vencimiento | caso                 |
        | 16/12/2027 | 16/12/2026  | vencimiento anterior |
        | 16/12/2026 | 16/12/2026  | vencimiento igual    |
        |            | 16/12/2027  | vigencia vacía       |
        | 16/12/2026 |             | vencimiento vacío    |

    # Antes era @propuesta @pendiente (H-06); SOL-07 la define.
    @BDD-009-06 @RN-03 @SOL-07 @negativo @prioridad-alta
    Escenario: BDD-009-06 Rechazar un nuevo vencimiento que no es posterior al anterior
      Dado que "Ana Pérez" con rol "SEG" ha iniciado sesión
      Cuando registra la renovación de "DOC-0500" con vigencia 01/01/2026 y vencimiento 01/06/2026
      Entonces el sistema rechaza la renovación indicando que el vencimiento debe ser posterior al 16/12/2026
      Y no se registra ninguna renovación

  Regla: La renovación cierra el ciclo de alertas anterior (SOL-11)

    @BDD-009-10 @RN-05 @SOL-11 @positivo @prioridad-alta
    Escenario: BDD-009-10 Las alertas pendientes del ciclo anterior quedan invalidadas
      Dado que "DOC-0500" tiene la alerta "ALERT-30" pendiente del ciclo con vencimiento 16/12/2026
      Y "Ana Pérez" con rol "SEG" ha iniciado sesión
      Cuando registra la renovación de "DOC-0500" con vigencia 16/12/2026 y vencimiento 16/12/2027
      Entonces la alerta "ALERT-30" del ciclo con vencimiento 16/12/2026 queda en estado "Invalidada"
      Y la alerta se conserva como histórico
      Y el historial de la renovación indica la alerta invalidada

  Regla: El SEG renueva solo sus documentos; el ADM cualquiera; el SUPER ninguno

    @BDD-009-07 @CA-06 @RN-01 @HU-012 @permisos @prioridad-critica
    Escenario: BDD-009-07 El Personal de seguros no renueva un documento ajeno
      Dado que "Ana Pérez" con rol "SEG" ha iniciado sesión
      Cuando intenta renovar "DOC-0502" con vigencia 31/12/2026 y vencimiento 31/12/2027
      Entonces el sistema deniega la operación
      Y "DOC-0502" conserva sus fechas

    @BDD-009-08 @RN-01 @permisos @positivo @prioridad-alta
    Escenario: BDD-009-08 El Administrador renueva cualquier documento
      Dado que "Marta Rojas" con rol "ADM" ha iniciado sesión
      Cuando registra la renovación de "DOC-0502" con vigencia 31/12/2026 y vencimiento 31/12/2027
      Entonces la renovación queda registrada con el usuario "Marta Rojas"

    @BDD-009-09 @CA-07 @RN-01 @permisos @prioridad-critica
    Escenario: BDD-009-09 El Supervisor no renueva documentos
      Dado que "Carla Vargas" con rol "SUPER" ha iniciado sesión
      Cuando intenta renovar "DOC-0500"
      Entonces el sistema deniega la operación
      Y no se registra ninguna renovación
