# language: es
# Fuente: docs/historias-usuario.md#hu-011 · PRD v0.8 RF-11, sección 6.5, matriz RBAC 3.2
# División v1.0: cada escenario lleva la etiqueta de su parte (@HU-011.1, @HU-011.2…); ver historias-usuario.md#division
# Modelo de datos: consultas de solo lectura sobre documentos, clientes, users y renovaciones (no hay tabla de reportes)
@HU-011 @RF-11 @reportes
Característica: Generar reportes
  Como Supervisor o Administrador
  quiero generar reportes de los documentos
  para supervisar la situación general

  Antecedentes:
    Dado que hoy es 01/12/2026
    Y existen 15 documentos distribuidos así:
      | responsable | cliente                  | Vigente | Próximo a vencer | Vencido |
      | Ana Pérez   | Transportes Andes S.R.L. | 2       | 1                | 0       |
      | Luis Gómez  | Transportes Andes S.R.L. | 1       | 0                | 0       |
      | Luis Gómez  | Juan Mamani Choque       | 7       | 2                | 2       |

  Regla: Los reportes muestran los datos actuales con su estado calculado

    @BDD-011-01 @HU-011.1 @CA-01 @RN-01 @positivo @prioridad-baja
    Escenario: BDD-011-01 Reporte general de documentos
      Dado que "Carla Vargas" con rol "SUPER" ha iniciado sesión
      Cuando genera el reporte "General de documentos"
      Entonces ve los 15 documentos con su estado
      Y ve los totales: 10 "Vigente", 3 "Próximo a vencer" y 2 "Vencido"

    @BDD-011-02 @HU-011.1 @CA-02 @RN-01 @RN-03 @positivo @prioridad-baja
    Esquema del escenario: BDD-011-02 Reportes por estado
      Dado que "Carla Vargas" con rol "SUPER" ha iniciado sesión
      Cuando genera el reporte "<reporte>"
      Entonces ve <total> documentos, todos con estado "<estado>"

      Ejemplos:
        | reporte             | estado           | total |
        | Documentos vigentes | Vigente          | 10    |
        | Próximos a vencer   | Próximo a vencer | 3     |
        | Documentos vencidos | Vencido          | 2     |

    @BDD-011-03 @HU-011.2 @CA-03 @RN-01 @positivo @prioridad-baja
    Escenario: BDD-011-03 Reporte de renovaciones de un mes
      Dado que existen las renovaciones:
        | documento | fechas anteriores       | nuevas fechas           | usuario    | fecha de renovación |
        | DOC-0701  | 15/11/2025 – 15/11/2026 | 15/11/2026 – 15/11/2027 | Ana Pérez  | 10/11/2026          |
        | DOC-0702  | 01/12/2025 – 01/12/2026 | 01/12/2026 – 01/12/2027 | Luis Gómez | 28/11/2026          |
        | DOC-0703  | 01/10/2025 – 01/10/2026 | 01/10/2026 – 01/10/2027 | Luis Gómez | 01/10/2026          |
      Y "Marta Rojas" con rol "ADM" ha iniciado sesión
      Cuando genera el reporte "Renovaciones" desde 01/11/2026 hasta 30/11/2026
      Entonces ve solo las renovaciones de "DOC-0701" y "DOC-0702"
      Y cada una muestra el documento, las fechas anteriores, las nuevas fechas y el usuario

    @BDD-011-04 @HU-011.3 @CA-04 @RN-01 @positivo @prioridad-baja
    Escenario: BDD-011-04 Reporte por responsable
      Dado que "Carla Vargas" con rol "SUPER" ha iniciado sesión
      Cuando genera el reporte "Por responsable"
      Entonces ve los documentos agrupados: "Ana Pérez" con 3 y "Luis Gómez" con 12, cada uno con su estado

    @BDD-011-05 @HU-011.3 @CA-05 @RN-01 @positivo @prioridad-baja
    Escenario: BDD-011-05 Reporte por cliente
      Dado que "Carla Vargas" con rol "SUPER" ha iniciado sesión
      Cuando genera el reporte "Por cliente" para "Transportes Andes S.R.L."
      Entonces ve 4 documentos con su estado

    @BDD-011-06 @HU-011.1 @CA-06 @alternativo @prioridad-baja
    Escenario: BDD-011-06 Reporte sin datos para los criterios
      Dado que "Carla Vargas" con rol "SUPER" ha iniciado sesión
      Cuando genera el reporte "General de documentos" filtrando por el tipo "Documento para renovación"
      Entonces el sistema indica que no hay documentos para los criterios

    @BDD-011-07 @HU-011.1 @negativo @prioridad-baja
    Escenario: BDD-011-07 Rango de fechas inválido
      Dado que "Marta Rojas" con rol "ADM" ha iniciado sesión
      Cuando genera el reporte "Renovaciones" desde 30/11/2026 hasta 01/11/2026
      Entonces el sistema indica que el rango de fechas no es válido

  Regla: Solo el Supervisor y el Administrador generan reportes

    @BDD-011-08 @HU-011.1 @HU-011.2 @HU-011.3 @CA-07 @RN-02 @permisos @prioridad-alta
    Escenario: BDD-011-08 El Personal de seguros no genera reportes
      Dado que "Ana Pérez" con rol "SEG" ha iniciado sesión
      Cuando intenta generar el reporte "General de documentos"
      Entonces el sistema deniega el acceso

  Regla: La exportación a Excel y PDF no forma parte de la primera versión (SOL-14)

    # Antes era @propuesta @pendiente (H-15). SOL-14 la deja fuera de la v1.
    @BDD-011-09 @HU-011.1 @RN-04 @SOL-14 @alternativo @prioridad-baja
    Escenario: BDD-011-09 El reporte se consulta en pantalla y se imprime desde el navegador
      Dado que "Carla Vargas" con rol "SUPER" ha iniciado sesión
      Cuando genera el reporte "General de documentos"
      Entonces el reporte se muestra en pantalla con el total de registros y la fecha de generación
      Y no se ofrece la exportación a Excel ni a PDF
