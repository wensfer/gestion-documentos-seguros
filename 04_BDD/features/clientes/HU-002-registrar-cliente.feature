# language: es
# Fuente: 02_HU/HU-002-registrar-cliente.md · PRD v0.7 FR-002, NFR-004, RN-08, RN-09
# Modelo de datos: ER BD/database.sql — tabla clientes (uq_clientes_ci_nit, ck_clientes_tipo_cliente)
@HU-002 @FR-002 @gestion-clientes
Característica: Registrar cliente
  Como Administrador
  quiero registrar a los clientes de la aseguradora, sean personas naturales o jurídicas
  para asociarles sus documentos de seguros y encontrarlos en consultas y reportes

  Antecedentes:
    Dado que el Administrador "Marta Rojas" ha iniciado sesión

  Regla: El cliente es natural (CI) o jurídico (NIT) y queda en estado Activo

    @BDD-002-01 @CA-01 @RN-01 @RN-02 @RN-05 @positivo @prioridad-critica
    Escenario: BDD-002-01 Registrar un cliente natural
      Cuando registra un cliente "Natural" con nombre completo "Juan Mamani Choque" y CI "4455667"
      Entonces el cliente queda registrado con estado "Activo"
      Y el cliente aparece al buscar "Juan Mamani"

    @BDD-002-02 @CA-02 @RN-01 @RN-02 @RN-05 @positivo @prioridad-critica
    Escenario: BDD-002-02 Registrar un cliente jurídico
      Cuando registra un cliente "Jurídico" con razón social "Transportes Andes S.R.L." y NIT "102030"
      Entonces el cliente queda registrado con estado "Activo"
      Y el cliente puede seleccionarse al registrar un documento

    @BDD-002-03 @CA-05 @positivo @prioridad-media
    Escenario: BDD-002-03 Registrar un cliente sin correo, teléfono ni dirección
      Cuando registra un cliente "Natural" con nombre completo "Rosa Condori" y CI "6677889" sin correo, teléfono ni dirección
      Entonces el cliente queda registrado con estado "Activo"

  Regla: Los datos obligatorios deben estar completos y ser válidos

    @BDD-002-04 @CA-04 @negativo @prioridad-alta
    Esquema del escenario: BDD-002-04 Rechazar el registro con un campo obligatorio vacío
      Cuando registra un cliente dejando vacío el campo "<campo>"
      Entonces el sistema indica que el campo "<campo>" es obligatorio
      Y el cliente no se registra

      Ejemplos:
        | campo                          |
        | Tipo de cliente                |
        | Nombre completo o razón social |
        | CI o NIT                       |

    @BDD-002-05 @negativo @prioridad-media
    Escenario: BDD-002-05 Rechazar un correo opcional con formato inválido
      Cuando registra un cliente "Natural" con CI "6677889" y correo "correo-invalido"
      Entonces el sistema indica que el correo no tiene un formato válido
      Y el cliente no se registra

  Regla: El CI o NIT no se repite entre clientes

    @BDD-002-06 @CA-03 @RN-03 @negativo @prioridad-alta
    Escenario: BDD-002-06 Rechazar un NIT duplicado
      Dado que existe el cliente "Transportes Andes S.R.L." con NIT "102030"
      Cuando registra otro cliente "Jurídico" con razón social "Otra Empresa S.A." y NIT "102030"
      Entonces el sistema indica que el CI/NIT ya existe
      Y el cliente no se registra
      Y los datos de "Transportes Andes S.R.L." no cambian

  Regla: El cliente no tiene acceso al sistema

    @BDD-002-07 @CA-06 @RN-04 @seguridad @prioridad-alta
    Escenario: BDD-002-07 Registrar un cliente no crea un usuario
      Cuando registra un cliente "Jurídico" con razón social "Transportes Andes S.R.L." y NIT "102030"
      Entonces "Transportes Andes S.R.L." no figura en el listado de usuarios

    @BDD-002-08 @CA-07 @NFR-002 @permisos @prioridad-critica
    Esquema del escenario: BDD-002-08 Un usuario que no es Administrador no puede registrar clientes
      Dado que el usuario "<usuario>" con rol "<rol>" ha iniciado sesión
      Cuando intenta registrar un cliente
      Entonces el sistema deniega la operación
      Y el listado de clientes no cambia

      Ejemplos:
        | usuario      | rol   |
        | Ana Pérez    | SEG   |
        | Carla Vargas | SUPER |
