# language: es
# Fuente: 02_HU/HU-001-registrar-usuario.md · PRD v0.7 FR-001, NFR-002, NFR-004, RN-08, RN-09
# Modelo de datos: ER BD/database.sql — tabla users (uq_users_ci, uq_users_email_lower, ck_users_rol)
@HU-001 @FR-001 @gestion-usuarios
Característica: Registrar usuario
  Como Administrador
  quiero registrar al personal de la aseguradora como usuarios con un rol (ADM, SEG o SUPER)
  para que solo el personal autorizado trabaje en el sistema

  Antecedentes:
    Dado que el Administrador "Marta Rojas" ha iniciado sesión

  Regla: Todo usuario se registra con un rol válido y queda en estado Activo

    @BDD-001-01 @CA-01 @RN-01 @RN-03 @positivo @prioridad-critica
    Esquema del escenario: BDD-001-01 Registrar un usuario con cada rol permitido
      Cuando registra al usuario "<nombres>" "<apellidos>" con CI "<ci>", correo "<correo>", contraseña "Secreta123" y rol "<rol>"
      Entonces el usuario queda registrado con rol "<rol>" y estado "Activo"
      Y el usuario aparece en el listado de usuarios con su fecha de registro

      Ejemplos:
        | nombres | apellidos | ci      | correo                | rol   |
        | Ana     | Pérez     | 1234567 | ana@aseguradora.com   | SEG   |
        | Carla   | Vargas    | 3333333 | carla@aseguradora.com | SUPER |
        | Jorge   | Lima      | 2222222 | jorge@aseguradora.com | ADM   |

    @BDD-001-02 @CA-05 @positivo @prioridad-media
    Escenario: BDD-001-02 Registrar un usuario sin teléfono
      Cuando registra al usuario "Luis" "Gómez" con CI "7654321", correo "luis@aseguradora.com", contraseña "Secreta123", rol "SEG" y sin teléfono
      Entonces el usuario queda registrado con estado "Activo"

  Regla: Los datos obligatorios deben estar completos y ser válidos

    @BDD-001-03 @CA-02 @negativo @prioridad-alta
    Esquema del escenario: BDD-001-03 Rechazar el registro con un campo obligatorio vacío
      Cuando registra un usuario dejando vacío el campo "<campo>"
      Entonces el sistema indica que el campo "<campo>" es obligatorio
      Y el usuario no se registra

      Ejemplos:
        | campo               |
        | Nombres             |
        | Apellidos           |
        | Cédula de identidad |
        | Correo electrónico  |
        | Contraseña          |
        | Rol                 |

    @BDD-001-04 @negativo @prioridad-media
    Escenario: BDD-001-04 Rechazar un correo con formato inválido
      Cuando registra un usuario con el correo "ana-aseguradora.com"
      Entonces el sistema indica que el correo no tiene un formato válido
      Y el usuario no se registra

  Regla: La cédula de identidad y el correo no se repiten entre usuarios

    @BDD-001-05 @CA-03 @RN-02 @negativo @prioridad-alta
    Escenario: BDD-001-05 Rechazar una cédula de identidad duplicada
      Dado que existe el usuario "Ana Pérez" con CI "1234567" y correo "ana@aseguradora.com"
      Cuando registra otro usuario con CI "1234567" y correo "otra@aseguradora.com"
      Entonces el sistema indica que la cédula ya existe
      Y el usuario no se registra
      Y los datos de "Ana Pérez" no cambian

    @BDD-001-06 @CA-04 @RN-02 @negativo @prioridad-alta
    Esquema del escenario: BDD-001-06 Rechazar un correo duplicado
      Dado que existe el usuario "Ana Pérez" con CI "1234567" y correo "ana@aseguradora.com"
      Cuando registra otro usuario con CI "9876543" y correo "<correo>"
      Entonces el sistema indica que el correo ya existe
      Y el usuario no se registra

      # La variante en mayúsculas se deriva del índice único LOWER(email) del modelo de datos.
      Ejemplos:
        | correo              |
        | ana@aseguradora.com |
        | ANA@Aseguradora.com |

  Regla: La contraseña se almacena cifrada y nunca se muestra

    @BDD-001-07 @CA-06 @RN-04 @NFR-004 @seguridad @prioridad-critica
    Escenario: BDD-001-07 La contraseña no se muestra en el listado ni en el detalle
      Dado que existe el usuario "Ana Pérez" registrado con la contraseña "Secreta123"
      Cuando el Administrador consulta el listado y el detalle de "Ana Pérez"
      Entonces la contraseña no se muestra
      Y la contraseña almacenada no es "Secreta123" en texto plano

  Regla: Solo el Administrador registra usuarios

    @BDD-001-08 @CA-07 @NFR-002 @permisos @prioridad-critica
    Esquema del escenario: BDD-001-08 Un usuario que no es Administrador no puede registrar usuarios
      Dado que el usuario "<usuario>" con rol "<rol>" ha iniciado sesión
      Cuando intenta registrar un usuario
      Entonces el sistema deniega la operación
      Y el listado de usuarios no cambia

      Ejemplos:
        | usuario     | rol   |
        | Ana Pérez   | SEG   |
        | Carla Vargas| SUPER |
