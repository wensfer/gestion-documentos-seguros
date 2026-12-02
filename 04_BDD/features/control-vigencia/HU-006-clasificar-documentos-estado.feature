# language: es
# Fuente: 02_HU/HU-006-clasificar-documentos-estado.md · PRD v0.7 FR-006, RN-01, RN-02, RN-03
# Modelo de datos: documentos.estado ∈ {VIGENTE, PROXIMO_A_VENCER, VENCIDO}; historial_documentos (CAMBIO_ESTADO, usuario NULL = "Sistema")
@HU-006 @FR-006 @control-vigencia
Característica: Calcular el estado del documento
  Como sistema
  quiero calcular el estado de cada documento a partir de su fecha de vencimiento
  para que todos los usuarios vean el estado real en consultas, alertas y reportes

  Antecedentes:
    Dado que hoy es 01/12/2026

  Regla: Vigente con más de 30 días, Próximo a vencer de 0 a 30 días, Vencido con la fecha superada

    @BDD-006-01 @CA-01 @CA-02 @CA-03 @CA-04 @RN-01 @RN-04 @limite @prioridad-critica
    Esquema del escenario: BDD-006-01 Clasificar el documento según los días restantes
      Dado que existe el documento "DOC-0200" con vencimiento <vencimiento>
      Cuando el sistema calcula su estado
      Entonces el estado de "DOC-0200" es "<estado>"

      Ejemplos:
        | vencimiento | días restantes | estado           |
        | 01/01/2027  | 31             | Vigente          |
        | 31/12/2026  | 30             | Próximo a vencer |
        | 16/12/2026  | 15             | Próximo a vencer |
        | 08/12/2026  | 7              | Próximo a vencer |
        | 01/12/2026  | 0              | Próximo a vencer |
        | 30/11/2026  | -1             | Vencido          |

  Regla: Cada cambio de estado queda en el historial; sin cambio no hay registro

    @BDD-006-02 @CA-05 @RN-05 @positivo @prioridad-alta
    Escenario: BDD-006-02 El cambio de estado automático queda en el historial con autor "Sistema"
      Dado que el documento "DOC-0201" está "Vigente" con vencimiento 01/01/2027
      Y hoy es 02/12/2026
      Cuando se ejecuta la revisión diaria
      Entonces el estado de "DOC-0201" es "Próximo a vencer"
      Y el historial de "DOC-0201" registra un "Cambio de estado" de "Vigente" a "Próximo a vencer" con la fecha y el autor "Sistema"

    @BDD-006-03 @CA-06 @RN-05 @alternativo @prioridad-media
    Escenario: BDD-006-03 Sin cambio de estado no se crea historial
      Dado que el documento "DOC-0202" está "Vigente" con vencimiento 19/06/2027
      Y su historial tiene un solo evento
      Cuando se ejecuta la revisión diaria
      Entonces el estado de "DOC-0202" sigue siendo "Vigente"
      Y su historial sigue teniendo un solo evento

  Regla: El usuario no puede asignar ni cambiar el estado

    @BDD-006-04 @CA-07 @RN-03 @negativo @prioridad-alta
    Escenario: BDD-006-04 El estado no se puede editar
      Dado que el documento "DOC-0203" de "Ana Pérez" está "Vencido" con vencimiento 30/11/2026
      Y "Ana Pérez" con rol "SEG" ha iniciado sesión
      Cuando edita el documento "DOC-0203"
      Entonces el estado se muestra pero no se puede modificar
      Y si intenta enviar el estado "Vigente", el documento conserva el estado "Vencido"
