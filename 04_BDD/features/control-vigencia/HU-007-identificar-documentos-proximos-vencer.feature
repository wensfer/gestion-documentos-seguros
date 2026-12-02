# language: es
# Fuente: 02_HU/HU-007-identificar-documentos-proximos-vencer.md · PRD v0.7 FR-007, RN-01, RN-03, RN-04, RN-06
# Modelo de datos: documentos.fecha_vencimiento; el umbral identificado se materializa en alertas (documento, umbral, fecha_vencimiento_ciclo)
# Cobertura compartida: CA-06 (sin repetición) → BDD-008-03 · CA-07 (nuevo ciclo) → BDD-008-04
# PRD v0.7: recuperación del umbral más urgente alcanzado (RN-06, SOL-04)
@HU-007 @FR-007 @control-vigencia
Característica: Identificar documentos próximos a vencer
  Como sistema
  quiero revisar cada día los documentos
  para identificar los que alcanzan 30, 15 o 7 días antes del vencimiento y los que ya vencieron

  Antecedentes:
    Dado que hoy es 01/12/2026
    Y el responsable de los documentos es "Ana Pérez"

  Regla: Los umbrales son exactamente 30, 15 y 7 días antes del vencimiento

    @BDD-007-01 @CA-01 @CA-02 @CA-03 @RN-02 @positivo @limite @prioridad-critica
    Esquema del escenario: BDD-007-01 Identificar un documento en un umbral exacto
      Dado que existe el documento "DOC-0300" con vencimiento <vencimiento>
      Cuando se ejecuta la revisión diaria
      Entonces se identifica el umbral "<umbral>" para "DOC-0300"
      Y el estado de "DOC-0300" es "Próximo a vencer"

      Ejemplos:
        | vencimiento | umbral   |
        | 31/12/2026  | ALERT-30 |
        | 16/12/2026  | ALERT-15 |
        | 08/12/2026  | ALERT-7  |

    @BDD-007-02 @CA-04 @RN-02 @RN-05 @alternativo @limite @prioridad-alta
    Esquema del escenario: BDD-007-02 No identificar umbral nuevo si el más urgente alcanzado ya tiene alerta
      Dado que existe el documento "DOC-0301" con vencimiento <vencimiento>
      Y su ciclo actual tiene las alertas "<alertas existentes>"
      Cuando se ejecuta la revisión diaria
      Entonces no se identifica ningún umbral nuevo para "DOC-0301"

      Ejemplos:
        | vencimiento | días restantes | alertas existentes |
        | 01/01/2027  | 31             | ninguna            |
        | 21/12/2026  | 20             | ALERT-30           |
        | 09/12/2026  | 8              | ALERT-30, ALERT-15 |

  Regla: Un documento con la fecha de vencimiento superada pasa a "Vencido"

    @BDD-007-03 @CA-05 @RN-03 @positivo @prioridad-critica
    Escenario: BDD-007-03 La revisión diaria marca como vencido un documento
      Dado que el documento "DOC-0302" está "Próximo a vencer" con vencimiento 30/11/2026
      Cuando se ejecuta la revisión diaria
      Entonces el estado de "DOC-0302" es "Vencido"
      Y el historial de "DOC-0302" registra un "Cambio de estado" de "Próximo a vencer" a "Vencido" con autor "Sistema"

  Regla: Un documento con datos inválidos no detiene la revisión

    @BDD-007-04 @CA-08 @robustez @prioridad-media
    Escenario: BDD-007-04 Omitir un documento con datos inválidos y procesar los demás
      Dado que existen los documentos "DOC-0303" y "DOC-0304" con vencimiento 31/12/2026
      Y "DOC-0303" tiene datos inválidos
      Cuando se ejecuta la revisión diaria
      Entonces "DOC-0303" se omite
      Y se identifica el umbral "ALERT-30" para "DOC-0304"

  Regla: Se recupera el umbral más urgente alcanzado, sin alertas obsoletas y de forma idempotente (SOL-04)

    @BDD-007-05 @CA-09 @RN-05 @SOL-04 @idempotencia @prioridad-critica
    Escenario: BDD-007-05 Recuperar un umbral omitido una sola vez
      Dado que existe el documento "DOC-0305" con vencimiento 15/12/2026 y la alerta "ALERT-30" de su ciclo
      Y la revisión diaria no se ejecutó el 30/11/2026, cuando le quedaban 15 días
      Cuando se ejecuta la revisión diaria del 01/12/2026
      Y se ejecuta de nuevo el mismo día
      Entonces se identifica el umbral "ALERT-15" para "DOC-0305" una sola vez

    @BDD-007-06 @CA-10 @RN-05 @SOL-04 @limite @prioridad-alta
    Escenario: BDD-007-06 No generar alertas obsoletas al recuperar
      Dado que existe el documento "DOC-0306" con vencimiento 13/12/2026 y sin alertas en su ciclo
      Cuando se ejecuta la revisión diaria
      Entonces se identifica solo el umbral "ALERT-15" para "DOC-0306"
      Y no se identifica "ALERT-30"

    @BDD-007-07 @CA-11 @RN-05 @SOL-04 @limite @prioridad-alta
    Escenario: BDD-007-07 Un documento vencido no recibe alertas recuperadas
      Dado que el documento "DOC-0307" venció el 30/11/2026 sin que se generara "ALERT-7"
      Cuando se ejecuta la revisión diaria
      Entonces no se identifica ningún umbral para "DOC-0307"
      Y el estado de "DOC-0307" es "Vencido"
