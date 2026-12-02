# language: es
# Fuente: 02_HU/HU-004-registrar-fechas-vigencia-vencimiento.md · PRD v0.7 FR-004, NFR-006, RN-09
# Modelo de datos: documentos.fecha_vigencia / fecha_vencimiento NOT NULL, ck_documentos_fechas
@HU-004 @FR-004 @gestion-documentos
Característica: Registrar fechas de vigencia y vencimiento
  Como Personal de seguros
  quiero registrar la fecha de inicio de vigencia y la fecha de vencimiento de cada documento
  para saber hasta cuándo es válido y que el sistema me avise antes de que venza

  Antecedentes:
    Dado que hoy es 01/12/2026
    Y "Ana Pérez" con rol "SEG" ha iniciado sesión
    Y está registrando el documento "DOC-0100" de tipo "Certificado de seguro" para "Juan Mamani Choque"

  Regla: La fecha de vencimiento debe ser posterior a la de vigencia

    @BDD-004-01 @CA-01 @RN-03 @positivo @limite @prioridad-critica
    Esquema del escenario: BDD-004-01 Aceptar fechas coherentes
      Cuando ingresa la vigencia "<vigencia>" y el vencimiento "<vencimiento>"
      Y guarda el documento
      Entonces el documento queda registrado con vigencia "<vigencia>" y vencimiento "<vencimiento>"

      Ejemplos:
        | vigencia   | vencimiento | caso                     |
        | 01/12/2026 | 30/11/2027  | periodo anual            |
        | 01/12/2026 | 02/12/2026  | límite: un día posterior |

    @BDD-004-02 @CA-04 @CA-05 @RN-03 @negativo @limite @prioridad-critica
    Esquema del escenario: BDD-004-02 Rechazar fechas incoherentes
      Cuando ingresa la vigencia "<vigencia>" y el vencimiento "<vencimiento>"
      Y guarda el documento
      Entonces el sistema indica que la fecha de vencimiento debe ser posterior a la de vigencia
      Y el documento no se registra
      Y no se crea historial ni alertas para "DOC-0100"

      Ejemplos:
        | vigencia   | vencimiento | caso                 |
        | 30/11/2027 | 01/12/2026  | vencimiento anterior |
        | 01/12/2026 | 01/12/2026  | vencimiento igual    |

  Regla: Ambas fechas son obligatorias y con formato válido

    @BDD-004-03 @CA-02 @CA-03 @RN-01 @negativo @prioridad-critica
    Esquema del escenario: BDD-004-03 Rechazar una fecha vacía
      Cuando ingresa la vigencia "<vigencia>" y el vencimiento "<vencimiento>"
      Y guarda el documento
      Entonces el sistema indica que la "<fecha>" es obligatoria
      Y el documento no se registra

      Ejemplos:
        | vigencia   | vencimiento | fecha                |
        |            | 30/11/2027  | fecha de vigencia    |
        | 01/12/2026 |             | fecha de vencimiento |

    @BDD-004-04 @negativo @prioridad-media
    Esquema del escenario: BDD-004-04 Rechazar una fecha con formato inválido
      Cuando ingresa la vigencia "<vigencia>" y el vencimiento "<vencimiento>"
      Y guarda el documento
      Entonces el sistema indica que la fecha no es válida
      Y el documento no se registra

      Ejemplos:
        | vigencia   | vencimiento |
        | 32/12/2026 | 30/11/2027  |
        | 01/12/2026 | 31/02/2027  |

  Regla: Las fechas determinan el estado del documento

    @BDD-004-05 @CA-06 @RN-04 @positivo @prioridad-alta
    Escenario: BDD-004-05 Registrar un documento cuya fecha de vencimiento ya pasó
      Cuando ingresa la vigencia "01/11/2025" y el vencimiento "31/10/2026"
      Y guarda el documento
      Entonces el documento queda registrado con estado "Vencido"
