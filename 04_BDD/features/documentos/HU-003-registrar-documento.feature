# language: es
# Fuente: 02_HU/HU-003-registrar-documento.md · PRD v0.7 FR-003, NFR-006, RN-02, RN-07, RN-09
# Modelo de datos: documentos (uq_documentos_codigo, uq_documentos_tipo_cliente_fechas), historial_documentos (evento REGISTRO)
@HU-003 @FR-003 @gestion-documentos
Característica: Registrar documento
  Como Personal de seguros
  quiero registrar los documentos de seguros de cada cliente
  para tenerlos centralizados, con un responsable y un estado que me permita darles seguimiento

  Antecedentes:
    Dado que hoy es 01/12/2026
    Y existen los usuarios:
      | nombre       | rol   | estado   |
      | Marta Rojas  | ADM   | Activo   |
      | Ana Pérez    | SEG   | Activo   |
      | Luis Gómez   | SEG   | Activo   |
      | Pedro Quispe | SEG   | Inactivo |
      | Carla Vargas | SUPER | Activo   |
    Y existen los clientes:
      | cliente                  | estado   |
      | Transportes Andes S.R.L. | Activo   |
      | Juan Mamani Choque       | Activo   |
      | Comercial Sur S.A.       | Inactivo |
    Y existen los tipos de documento:
      | tipo                      | requiere número de póliza | estado   |
      | Póliza                    | Sí                        | Activo   |
      | Certificado de seguro     | No                        | Activo   |
      | Documento para renovación | No                        | Inactivo |

  Regla: El responsable es el SEG que registra o un SEG activo elegido por el Administrador

    @BDD-003-01 @CA-01 @RN-03 @RN-04 @positivo @prioridad-critica
    Escenario: BDD-003-01 El Personal de seguros registra una póliza y queda como responsable
      Dado que "Ana Pérez" ha iniciado sesión
      Cuando registra el documento:
        | código           | DOC-0001                 |
        | nombre           | Póliza automotor         |
        | tipo             | Póliza                   |
        | cliente          | Transportes Andes S.R.L. |
        | número de póliza | 55-001                   |
        | vigencia         | 01/12/2026               |
        | vencimiento      | 19/06/2027               |
      Entonces el documento "DOC-0001" queda registrado
      Y su responsable es "Ana Pérez"
      Y su estado es "Vigente"
      Y queda registrado que lo registró "Ana Pérez" con la fecha de registro

    @BDD-003-02 @CA-03 @RN-03 @positivo @prioridad-critica
    Escenario: BDD-003-02 El Administrador registra un documento y elige al responsable
      Dado que "Marta Rojas" ha iniciado sesión
      Cuando registra el documento "DOC-0002" de tipo "Certificado de seguro" para "Juan Mamani Choque" con responsable "Luis Gómez"
      Entonces el documento "DOC-0002" queda registrado
      Y su responsable es "Luis Gómez"

    @BDD-003-03 @CA-04 @RN-03 @negativo @prioridad-alta
    Escenario: BDD-003-03 El Administrador no indica responsable
      Dado que "Marta Rojas" ha iniciado sesión
      Cuando registra el documento "DOC-0003" sin seleccionar responsable
      Entonces el sistema indica que el responsable es obligatorio
      Y el documento no se registra

    @BDD-003-04 @RN-03 @negativo @prioridad-alta
    Esquema del escenario: BDD-003-04 El responsable elegido no es un SEG activo
      Dado que "Marta Rojas" ha iniciado sesión
      Cuando registra el documento "DOC-0004" con responsable "<responsable>"
      Entonces el sistema rechaza el registro
      Y el documento no se registra

      Ejemplos:
        | responsable  | motivo           |
        | Pedro Quispe | SEG inactivo     |
        | Carla Vargas | rol SUPER        |

  Regla: El estado se calcula al registrar, no se asigna "Vigente" por defecto

    @BDD-003-05 @CA-02 @RN-04 @positivo @prioridad-critica
    Escenario: BDD-003-05 Un documento registrado a 20 días del vencimiento queda "Próximo a vencer"
      Dado que "Ana Pérez" ha iniciado sesión
      Cuando registra el documento "DOC-0005" de tipo "Certificado de seguro" para "Juan Mamani Choque" con vigencia 21/12/2025 y vencimiento 21/12/2026
      Entonces su estado es "Próximo a vencer"

  Regla: El número de póliza es obligatorio solo si el tipo lo requiere

    @BDD-003-06 @CA-05 @RN-02 @negativo @prioridad-alta
    Escenario: BDD-003-06 Rechazar una póliza sin número de póliza
      Dado que "Ana Pérez" ha iniciado sesión
      Cuando registra el documento "DOC-0006" de tipo "Póliza" sin número de póliza
      Entonces el sistema indica que el número de póliza es obligatorio
      Y el documento no se registra

    @BDD-003-07 @RN-02 @positivo @prioridad-media
    Escenario: BDD-003-07 Registrar sin número de póliza un tipo que no lo requiere
      Dado que "Ana Pérez" ha iniciado sesión
      Cuando registra el documento "DOC-0007" de tipo "Certificado de seguro" sin número de póliza
      Entonces el documento "DOC-0007" queda registrado

  Regla: No hay documentos duplicados

    @BDD-003-08 @CA-06 @RN-05 @negativo @prioridad-alta
    Escenario: BDD-003-08 Rechazar un código de documento duplicado
      Dado que existe el documento "DOC-0001" de tipo "Póliza" del cliente "Transportes Andes S.R.L."
      Y "Ana Pérez" ha iniciado sesión
      Cuando registra otro documento con código "DOC-0001" para "Juan Mamani Choque"
      Entonces el sistema indica que el código ya existe
      Y el documento no se registra

    @BDD-003-09 @CA-07 @RN-05 @NFR-006 @negativo @prioridad-alta
    Escenario: BDD-003-09 Rechazar un documento del mismo tipo, cliente y fechas
      Dado que existe el documento "DOC-0001" de tipo "Póliza" del cliente "Transportes Andes S.R.L." con vigencia 01/12/2026 y vencimiento 19/06/2027
      Y "Ana Pérez" ha iniciado sesión
      Cuando registra el documento "DOC-0009" de tipo "Póliza" para "Transportes Andes S.R.L." con vigencia 01/12/2026 y vencimiento 19/06/2027
      Entonces el sistema rechaza el registro por duplicidad
      Y el documento no se registra

  Regla: Solo se usan clientes y tipos de documento activos

    @BDD-003-10 @CA-08 @RN-01 @negativo @prioridad-alta
    Escenario: BDD-003-10 Clientes y tipos inactivos no están disponibles
      Dado que "Ana Pérez" ha iniciado sesión
      Cuando abre el registro de un documento
      Entonces el cliente "Comercial Sur S.A." no está disponible para seleccionar
      Y el tipo "Documento para renovación" no está disponible para seleccionar

  Regla: El registro crea el evento inicial del historial

    @BDD-003-11 @CA-09 @RN-06 @positivo @prioridad-alta
    Escenario: BDD-003-11 Se registra el evento "Registro" en el historial
      Dado que "Ana Pérez" ha iniciado sesión
      Cuando registra el documento "DOC-0005" de tipo "Certificado de seguro" para "Juan Mamani Choque" con vigencia 21/12/2025 y vencimiento 21/12/2026
      Entonces el historial de "DOC-0005" tiene un único evento "Registro"
      Y el evento muestra el estado "Próximo a vencer", el usuario "Ana Pérez" y la fecha

  Regla: El Supervisor no registra documentos

    @BDD-003-12 @CA-10 @NFR-002 @permisos @prioridad-critica
    Escenario: BDD-003-12 El Supervisor no puede registrar documentos
      Dado que "Carla Vargas" ha iniciado sesión
      Cuando intenta registrar un documento
      Entonces el sistema deniega la operación
      Y no se registra ningún documento
