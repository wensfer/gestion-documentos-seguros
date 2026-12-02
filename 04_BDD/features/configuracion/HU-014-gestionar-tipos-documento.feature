# language: es
# Fuente: 02_HU/HU-014-gestionar-tipos-documento.md · PRD v0.7 FR-014, sección 6.4.3, 6.4.8
# Modelo de datos: tipos_documento (uq_tipos_documento_nombre_lower, requiere_numero_poliza, estado); catálogo inicial en database.sql §6
@HU-014 @FR-014 @configuracion
Característica: Gestionar tipos de documento
  Como Administrador
  quiero crear, editar y activar o desactivar tipos de documento
  para adaptar el sistema a nuevos tipos sin perder los existentes

  Antecedentes:
    Dado que "Marta Rojas" con rol "ADM" ha iniciado sesión

  Regla: El sistema incluye los tipos iniciales

    @BDD-014-01 @RN-01 @positivo @prioridad-alta
    Escenario: BDD-014-01 Tipos de documento iniciales
      Cuando consulta los tipos de documento
      Entonces existen los tipos activos:
        | tipo                      | requiere número de póliza |
        | Póliza                    | Sí                        |
        | Certificado de seguro     | No                        |
        | Documento del cliente     | No                        |
        | Documento para renovación | No                        |

  Regla: El nombre es obligatorio y único

    @BDD-014-02 @CA-01 @RN-03 @positivo @prioridad-alta
    Escenario: BDD-014-02 Crear un tipo de documento
      Cuando crea el tipo "Endoso" que requiere número de póliza
      Entonces el tipo "Endoso" queda en estado "Activo"
      Y "Endoso" está disponible al registrar un documento

    @BDD-014-03 @negativo @prioridad-media
    Escenario: BDD-014-03 Rechazar un tipo sin nombre
      Cuando crea un tipo de documento sin nombre
      Entonces el sistema indica que el nombre es obligatorio
      Y no se crea el tipo

    @BDD-014-04 @CA-02 @RN-02 @negativo @prioridad-alta
    Esquema del escenario: BDD-014-04 Rechazar un nombre duplicado
      Cuando crea el tipo "<nombre>"
      Entonces el sistema rechaza el registro por nombre duplicado

      # Las variantes de mayúsculas se derivan del índice único LOWER(nombre) del modelo de datos.
      Ejemplos:
        | nombre |
        | Póliza |
        | PÓLIZA |

  Regla: Cada tipo indica si exige número de póliza

    @BDD-014-05 @CA-03 @RN-03 @positivo @prioridad-alta
    Escenario: BDD-014-05 Cambiar un tipo para que no exija número de póliza
      Dado que existe el tipo "Endoso" que requiere número de póliza
      Cuando cambia "Endoso" para que no requiera número de póliza
      Entonces un nuevo documento de tipo "Endoso" se puede registrar sin número de póliza

  Regla: Un tipo se desactiva en lugar de eliminarse

    @BDD-014-06 @CA-04 @RN-04 @positivo @prioridad-alta
    Escenario: BDD-014-06 Desactivar un tipo con documentos registrados
      Dado que existe el tipo "Endoso" con el documento "DOC-0900"
      Cuando desactiva el tipo "Endoso"
      Entonces "Endoso" no está disponible al registrar un documento
      Y "DOC-0900" conserva el tipo "Endoso"

    @BDD-014-07 @CA-05 @RN-04 @positivo @prioridad-media
    Escenario: BDD-014-07 Reactivar un tipo
      Dado que el tipo "Endoso" está inactivo
      Cuando activa el tipo "Endoso"
      Entonces "Endoso" vuelve a estar disponible al registrar un documento

  Regla: Solo el Administrador gestiona los tipos

    @BDD-014-08 @CA-06 @permisos @prioridad-critica
    Esquema del escenario: BDD-014-08 Un usuario que no es Administrador no gestiona tipos
      Dado que "<usuario>" con rol "<rol>" ha iniciado sesión
      Cuando intenta crear un tipo de documento
      Entonces el sistema deniega la operación

      Ejemplos:
        | usuario      | rol   |
        | Ana Pérez    | SEG   |
        | Carla Vargas | SUPER |
