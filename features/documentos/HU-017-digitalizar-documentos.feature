# language: es
# Fuente: docs/historias-usuario.md#hu-017 · PRD v0.9 RF-17, RN-14, RNF-04 · SOL-16 (pedido del docente)
# Modelo de datos: archivos_documento (ruta privada, tipo_mime, tamano_bytes, hash_sha256), historial_documentos (evento DIGITALIZACION)
@HU-017 @RF-17 @documentos
Característica: Digitalizar documentos
  Como Personal de seguros responsable de un documento
  quiero subir la copia digital (PDF o imagen escaneada) del documento
  para tenerlo como respaldo y poder consultarlo o descargarlo sin buscar el original en papel

  Antecedentes:
    Dado que existen los usuarios:
      | nombre       | correo                | contraseña | rol   | estado |
      | Marta Rojas  | admin@aseguradora.com | Secreta123 | ADM   | Activo |
      | Ana Pérez    | ana@aseguradora.com   | Secreta123 | SEG   | Activo |
      | Luis Mamani  | luis@aseguradora.com  | Secreta123 | SEG   | Activo |
      | Carla Vargas | carla@aseguradora.com | Secreta123 | SUPER | Activo |
    Y que existe el documento "DOC-0001" con responsable "ana@aseguradora.com"

  Regla: El responsable y el Administrador digitalizan; la copia queda como respaldo

    @BDD-017-01 @CA-01 @RN-04 @positivo @prioridad-critica
    Escenario: BDD-017-01 Subir una copia en PDF
      Dado que "ana@aseguradora.com" ha iniciado sesión
      Cuando sube el archivo "poliza-firmada.pdf" al documento "DOC-0001" con la descripción "Póliza firmada"
      Entonces la copia digital queda guardada
      Y la copia tiene su huella SHA-256

    @BDD-017-02 @CA-02 @integridad @prioridad-alta
    Escenario: BDD-017-02 La digitalización queda en el historial
      Dado que "ana@aseguradora.com" ha iniciado sesión
      Cuando sube el archivo "poliza-firmada.pdf" al documento "DOC-0001" con la descripción "Póliza firmada"
      Entonces el historial de "DOC-0001" registra el evento "DIGITALIZACION" con el archivo "poliza-firmada.pdf"

    @BDD-017-03 @CA-03 @RN-01 @positivo @prioridad-alta
    Esquema del escenario: BDD-017-03 Formatos aceptados
      Dado que "ana@aseguradora.com" ha iniciado sesión
      Cuando sube el archivo "<archivo>" al documento "DOC-0001" con la descripción "Escaneo"
      Entonces la copia digital queda guardada

      Ejemplos:
        | archivo          |
        | poliza.pdf       |
        | escaneo.jpg      |
        | foto-firmada.png |

  Regla: Solo se aceptan archivos válidos y no repetidos

    @BDD-017-04 @CA-04 @RN-01 @negativo @limite @prioridad-alta
    Esquema del escenario: BDD-017-04 Rechazar formato o tamaño no permitido
      Dado que "ana@aseguradora.com" ha iniciado sesión
      Cuando sube el archivo "<archivo>" de <kb> KB al documento "DOC-0001"
      Entonces el sistema rechaza el archivo
      Y el documento "DOC-0001" no tiene copias digitales

      Ejemplos:
        | archivo       | kb    |
        | contrato.docx | 20    |
        | grande.pdf    | 10241 |

    @BDD-017-05 @CA-05 @RN-04 @negativo @prioridad-alta
    Escenario: BDD-017-05 Rechazar el mismo archivo dos veces
      Dado que "ana@aseguradora.com" ha iniciado sesión
      Y sube el archivo "poliza-firmada.pdf" al documento "DOC-0001" con la descripción "Original"
      Cuando sube de nuevo el mismo contenido como "copia.pdf" al documento "DOC-0001"
      Entonces el sistema rechaza el archivo por duplicado
      Y el documento "DOC-0001" tiene 1 copia digital

  Regla: El acceso a las copias sigue la matriz RBAC

    @BDD-017-06 @CA-06 @RN-02 @permisos @prioridad-critica
    Esquema del escenario: BDD-017-06 Quién puede subir copias
      Dado que "<usuario>" ha iniciado sesión
      Cuando sube el archivo "poliza.pdf" al documento "DOC-0001" con la descripción "Prueba"
      Entonces la subida es <resultado>

      Ejemplos:
        | usuario               | resultado |
        | ana@aseguradora.com   | aceptada  |
        | admin@aseguradora.com | aceptada  |
        | luis@aseguradora.com  | denegada  |
        | carla@aseguradora.com | denegada  |

    @BDD-017-07 @CA-07 @RN-02 @RN-05 @permisos @prioridad-alta
    Escenario: BDD-017-07 Consultar y descargar según el rol
      Dado que el documento "DOC-0001" tiene la copia digital "poliza-firmada.pdf"
      Cuando "carla@aseguradora.com" descarga la copia "poliza-firmada.pdf"
      Entonces recibe el archivo "poliza-firmada.pdf"
      Pero "luis@aseguradora.com" no puede descargarla

    @BDD-017-08 @CA-08 @RN-03 @integridad @prioridad-alta
    Escenario: BDD-017-08 Las copias no se eliminan
      Dado que el documento "DOC-0001" tiene la copia digital "poliza-firmada.pdf"
      Cuando "admin@aseguradora.com" intenta eliminar la copia "poliza-firmada.pdf"
      Entonces la operación no existe
      Y el documento "DOC-0001" tiene 1 copia digital

  Regla: La copia se puede ver en la misma pantalla del documento (v1.0)

    @BDD-017-09 @CA-09 @RN-02 @positivo @prioridad-media
    Escenario: BDD-017-09 Vista previa sin descargar el archivo
      Dado que el documento "DOC-0001" tiene la copia digital "poliza-firmada.pdf"
      Cuando "carla@aseguradora.com" abre la vista previa de la copia "poliza-firmada.pdf"
      Entonces ve el archivo "poliza-firmada.pdf" dentro de la pantalla, sin descargarlo
      Pero "luis@aseguradora.com" no puede abrir la vista previa

