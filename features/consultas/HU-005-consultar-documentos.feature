# language: es
# Fuente: docs/historias-usuario.md#hu-005 · PRD v0.8 RF-05, RN-02, matriz RBAC 3.2
# Modelo de datos: documentos (idx por estado, fecha_vencimiento, cliente_id, responsable_id)
@HU-005 @RF-05 @consultas
Característica: Consultar documentos
  Como usuario autorizado
  quiero consultar los documentos filtrando por tipo, estado, fechas, cliente y responsable
  para localizar rápidamente los documentos que necesito

  Antecedentes:
    Dado que hoy es 01/12/2026
    Y existen los documentos:
      | código   | tipo                  | cliente                  | vencimiento | responsable | estado           |
      | DOC-0001 | Póliza                | Transportes Andes S.R.L. | 19/06/2027  | Ana Pérez   | Vigente          |
      | DOC-0002 | Póliza                | Transportes Andes S.R.L. | 31/10/2026  | Ana Pérez   | Vencido          |
      | DOC-0003 | Certificado de seguro | Juan Mamani Choque       | 16/12/2026  | Ana Pérez   | Próximo a vencer |
      | DOC-0004 | Póliza                | Juan Mamani Choque       | 31/12/2026  | Luis Gómez  | Próximo a vencer |
      | DOC-0005 | Documento del cliente | Transportes Andes S.R.L. | 01/03/2027  | Luis Gómez  | Vigente          |
      | DOC-0006 | Póliza                | Juan Mamani Choque       | 30/11/2026  | Luis Gómez  | Vencido          |
      | DOC-0007 | Certificado de seguro | Transportes Andes S.R.L. | 01/01/2027  | Luis Gómez  | Vigente          |
      | DOC-0008 | Documento del cliente | Juan Mamani Choque       | 15/02/2027  | Luis Gómez  | Vigente          |

  Regla: Los filtros se pueden usar solos o combinados

    @BDD-005-01 @CA-01 @RN-01 @positivo @prioridad-alta
    Escenario: BDD-005-01 Filtrar por estado
      Dado que "Carla Vargas" con rol "SUPER" ha iniciado sesión
      Cuando consulta los documentos con estado "Próximo a vencer"
      Entonces obtiene solo los documentos "DOC-0003, DOC-0004"

    @BDD-005-02 @CA-02 @RN-01 @positivo @prioridad-alta
    Escenario: BDD-005-02 Filtrar por cliente
      Dado que "Marta Rojas" con rol "ADM" ha iniciado sesión
      Cuando consulta los documentos del cliente "Transportes Andes S.R.L."
      Entonces obtiene solo los documentos "DOC-0001, DOC-0002, DOC-0005, DOC-0007"

    @BDD-005-03 @CA-03 @RN-01 @positivo @prioridad-alta
    Escenario: BDD-005-03 Filtrar por responsable
      Dado que "Carla Vargas" con rol "SUPER" ha iniciado sesión
      Cuando consulta los documentos del responsable "Luis Gómez"
      Entonces obtiene solo los documentos "DOC-0004, DOC-0005, DOC-0006, DOC-0007, DOC-0008"

    @BDD-005-04 @CA-04 @RN-01 @positivo @prioridad-alta
    Escenario: BDD-005-04 Combinar los filtros de tipo y estado
      Dado que "Marta Rojas" con rol "ADM" ha iniciado sesión
      Cuando consulta los documentos de tipo "Póliza" con estado "Vencido"
      Entonces obtiene solo los documentos "DOC-0002, DOC-0006"

    @BDD-005-05 @RN-01 @positivo @limite @prioridad-media
    Escenario: BDD-005-05 Filtrar por rango de fechas de vencimiento con límites incluidos
      Dado que "Marta Rojas" con rol "ADM" ha iniciado sesión
      Cuando consulta los documentos con vencimiento desde 01/12/2026 hasta 01/01/2027
      Entonces obtiene solo los documentos "DOC-0003, DOC-0004, DOC-0007"

    @BDD-005-06 @CA-07 @negativo @prioridad-media
    Escenario: BDD-005-06 Rechazar un rango de fechas inválido
      Dado que "Marta Rojas" con rol "ADM" ha iniciado sesión
      Cuando consulta los documentos con vencimiento desde 01/01/2027 hasta 01/12/2026
      Entonces el sistema indica que el rango de fechas no es válido

    @BDD-005-07 @CA-08 @alternativo @prioridad-baja
    Escenario: BDD-005-07 Consulta sin resultados
      Dado que "Marta Rojas" con rol "ADM" ha iniciado sesión
      Cuando consulta los documentos de tipo "Documento para renovación"
      Entonces el sistema informa "No se encontraron documentos"

  Regla: La visibilidad depende del rol

    @BDD-005-08 @CA-05 @RN-02 @permisos @prioridad-critica
    Escenario: BDD-005-08 El Personal de seguros solo ve sus documentos asignados
      Dado que "Ana Pérez" con rol "SEG" ha iniciado sesión
      Cuando consulta los documentos sin filtros
      Entonces obtiene solo los documentos "DOC-0001, DOC-0002, DOC-0003"

    # Definido por SOL-01 (PRD v0.8, matriz 3.2).
    @BDD-005-09 @RN-02 @RNF-02 @SOL-01 @permisos @prioridad-alta
    Escenario: BDD-005-09 El Personal de seguros no accede al detalle de un documento ajeno
      Dado que "Ana Pérez" con rol "SEG" ha iniciado sesión
      Cuando intenta ver el detalle del documento "DOC-0004"
      Entonces el sistema deniega el acceso

    @BDD-005-10 @RN-02 @permisos @prioridad-alta
    Esquema del escenario: BDD-005-10 El Administrador y el Supervisor ven todos los documentos
      Dado que "<usuario>" con rol "<rol>" ha iniciado sesión
      Cuando consulta los documentos sin filtros
      Entonces obtiene los 8 documentos

      Ejemplos:
        | usuario      | rol   |
        | Marta Rojas  | ADM   |
        | Carla Vargas | SUPER |

  Regla: El estado se calcula al consultar

    @BDD-005-11 @CA-06 @RN-03 @limite @prioridad-alta
    Escenario: BDD-005-11 Un documento que llega a 30 días aparece como "Próximo a vencer"
      Dado que el documento "DOC-0007" figuraba como "Vigente" con vencimiento 01/01/2027
      Y hoy es 02/12/2026
      Y "Carla Vargas" con rol "SUPER" ha iniciado sesión
      Cuando consulta el documento "DOC-0007"
      Entonces el documento aparece con estado "Próximo a vencer"
      Y el historial de "DOC-0007" registra un "Cambio de estado" de "Vigente" a "Próximo a vencer" con el autor "Sistema" (SOL-08)

  Regla: La búsqueda rápida usa un solo cuadro para póliza, código, nombre o cliente (v1.0)

    @BDD-005-12 @CA-09 @RN-01 @positivo @prioridad-media
    Esquema del escenario: BDD-005-12 Buscar con un solo texto
      Dado que "Carla Vargas" con rol "SUPER" ha iniciado sesión
      Cuando busca "<texto>"
      Entonces obtiene solo los documentos "<documentos>"

      Ejemplos:
        | texto        | documentos                             | busca por          |
        | mamani       | DOC-0003, DOC-0004, DOC-0006, DOC-0008 | nombre del cliente |
        | ANDES        | DOC-0001, DOC-0002, DOC-0005, DOC-0007 | sin mayúsculas     |
        | POL-DOC-0004 | DOC-0004                               | número de póliza   |

    @BDD-005-13 @CA-09 @RN-02 @permisos @prioridad-alta
    Escenario: BDD-005-13 La búsqueda no muestra documentos de otro responsable
      Dado que "Ana Pérez" con rol "SEG" ha iniciado sesión
      Cuando busca "mamani"
      Entonces obtiene solo los documentos "DOC-0003"

