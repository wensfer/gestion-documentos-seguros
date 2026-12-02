# language: es
# Fuente: 02_HU/HU-016-editar-desactivar-usuarios-clientes.md · PRD v0.7 FR-016, NFR-004, RN-09, RN-11, 6.4.8
# Modelo de datos: users y clientes (estado ACTIVO/INACTIVO, unicidad); FK ON DELETE RESTRICT: se desactiva, no se elimina
# Módulo de la HU: "Gestión de usuarios y clientes" (se agrupa con usuarios).
@HU-016 @FR-016 @gestion-usuarios @gestion-clientes
Característica: Editar y desactivar usuarios y clientes
  Como Administrador
  quiero editar y activar o desactivar usuarios y clientes
  para mantener la información actualizada sin perder el historial

  Antecedentes:
    Dado que existen los usuarios:
      | nombre       | CI      | correo                | rol   | estado   |
      | Marta Rojas  | 1111111 | admin@aseguradora.com | ADM   | Activo   |
      | Ana Pérez    | 1234567 | ana@aseguradora.com   | SEG   | Activo   |
      | Luis Gómez   | 7654321 | luis@aseguradora.com  | SEG   | Activo   |
      | Pedro Quispe | 5555555 | pedro@aseguradora.com | SEG   | Inactivo |
      | Carla Vargas | 3333333 | carla@aseguradora.com | SUPER | Activo   |
    Y existen los clientes:
      | cliente                  | CI/NIT  | estado |
      | Transportes Andes S.R.L. | 102030  | Activo |
      | Juan Mamani Choque       | 4455667 | Activo |
    Y "Marta Rojas" ha iniciado sesión

  Regla: Los datos se editan manteniendo la unicidad

    @BDD-016-01 @CA-01 @positivo @prioridad-alta
    Escenario: BDD-016-01 Editar el teléfono de un usuario
      Cuando cambia el teléfono de "Ana Pérez" a "70099887"
      Entonces el cambio se guarda

    @BDD-016-02 @CA-05 @RN-05 @negativo @prioridad-alta
    Esquema del escenario: BDD-016-02 Rechazar datos de usuario duplicados al editar
      Cuando cambia el <campo> de "Ana Pérez" a "<valor>"
      Entonces el sistema rechaza el cambio
      Y "Ana Pérez" conserva sus datos

      Ejemplos:
        | campo  | valor                |
        | correo | luis@aseguradora.com |
        | CI     | 7654321              |

    @BDD-016-03 @RN-06 @NFR-004 @seguridad @prioridad-alta
    Escenario: BDD-016-03 La contraseña no se muestra al editar y solo se reemplaza
      Cuando edita a "Ana Pérez"
      Entonces la contraseña actual no se muestra
      Y si asigna la nueva contraseña "NuevaClave456", "Ana Pérez" inicia sesión con "NuevaClave456"

    @BDD-016-04 @CA-06 @positivo @prioridad-alta
    Escenario: BDD-016-04 Editar la dirección de un cliente
      Cuando cambia la dirección de "Transportes Andes S.R.L." a "Av. Arce 2345, La Paz"
      Entonces el cambio se guarda

    @BDD-016-05 @RN-05 @negativo @prioridad-alta
    Escenario: BDD-016-05 Rechazar un CI/NIT de cliente duplicado al editar
      Cuando cambia el CI/NIT de "Transportes Andes S.R.L." a "4455667"
      Entonces el sistema rechaza el cambio
      Y "Transportes Andes S.R.L." conserva sus datos

  Regla: Un usuario inactivo no inicia sesión ni puede ser responsable

    @BDD-016-06 @CA-02 @RN-03 @positivo @prioridad-alta
    Escenario: BDD-016-06 Desactivar un usuario
      Dado que "Luis Gómez" no tiene documentos asignados
      Cuando desactiva a "Luis Gómez"
      Entonces "Luis Gómez" queda en estado "Inactivo"
      Y "luis@aseguradora.com" no puede iniciar sesión
      Y "Luis Gómez" no aparece como responsable disponible

    @BDD-016-07 @CA-03 @RN-03 @SOL-02 @negativo @prioridad-critica
    Escenario: BDD-016-07 No se desactiva a un SEG con documentos asignados
      Dado que "Luis Gómez" tiene 4 documentos asignados
      Cuando intenta desactivar a "Luis Gómez"
      Entonces el sistema no completa la desactivación
      Y "Luis Gómez" sigue en estado "Activo"
      Y el sistema indica que tiene 4 documentos que deben reasignarse antes

    @BDD-016-13 @CA-09 @RN-03 @SOL-02 @positivo @prioridad-alta
    Escenario: BDD-016-13 Desactivar a un SEG después de reasignar sus documentos
      Dado que "Luis Gómez" tenía 4 documentos asignados
      Y el Administrador los reasignó a "Ana Pérez"
      Cuando desactiva a "Luis Gómez"
      Entonces "Luis Gómez" queda en estado "Inactivo"
      Y el historial de esos 4 documentos conserva que "Luis Gómez" fue su responsable anterior

    @BDD-016-08 @CA-04 @positivo @prioridad-media
    Escenario: BDD-016-08 Reactivar un usuario
      Cuando activa a "Pedro Quispe"
      Entonces "pedro@aseguradora.com" puede volver a iniciar sesión

  Regla: Un cliente inactivo no se ofrece para nuevos documentos y conserva los existentes

    @BDD-016-09 @CA-07 @RN-04 @positivo @prioridad-alta
    Escenario: BDD-016-09 Desactivar un cliente con documentos
      Dado que "Transportes Andes S.R.L." tiene 2 documentos
      Cuando desactiva a "Transportes Andes S.R.L."
      Entonces el cliente no está disponible al registrar un documento
      Y sus 2 documentos se conservan sin cambios

  Regla: Usuarios y clientes no se eliminan; solo el Administrador los gestiona

    @BDD-016-10 @RN-02 @integridad @prioridad-alta
    Escenario: BDD-016-10 No se ofrece eliminar usuarios ni clientes
      Cuando gestiona a "Ana Pérez" y a "Transportes Andes S.R.L."
      Entonces no existe la opción de eliminarlos, solo de desactivarlos

    @BDD-016-11 @CA-08 @RN-01 @permisos @prioridad-critica
    Esquema del escenario: BDD-016-11 Un usuario que no es Administrador no edita ni desactiva
      Dado que "<usuario>" con rol "<rol>" ha iniciado sesión
      Cuando intenta <operación>
      Entonces el sistema deniega la operación

      Ejemplos:
        | usuario      | rol   | operación                                     |
        | Ana Pérez    | SEG   | editar al usuario "Luis Gómez"                |
        | Carla Vargas | SUPER | desactivar al cliente "Juan Mamani Choque"    |

  Regla: El sistema no se queda sin Administrador (SOL-06)

    # Antes era @propuesta @pendiente (H-09); SOL-06 la define.
    @BDD-016-12 @RN-07 @SOL-06 @negativo @prioridad-alta
    Esquema del escenario: BDD-016-12 El Administrador no se desactiva a sí mismo ni deja el sistema sin Administrador
      Dado que "Marta Rojas" es el único Administrador activo
      Y "Marta Rojas" ha iniciado sesión
      Cuando intenta <operación>
      Entonces el sistema rechaza la operación con el motivo "<motivo>"
      Y "Marta Rojas" sigue activa con rol "ADM"

      Ejemplos:
        | operación                                  | motivo                                                             |
        | desactivar su propio usuario               | No puede desactivar su propio usuario                              |
        | cambiar su propio rol a "SUPER"            | No se puede quitar el rol de Administrador al último Administrador activo |

    @BDD-016-14 @RN-03 @SOL-06 @negativo @prioridad-alta
    Escenario: BDD-016-14 No se cambia el rol de un SEG con documentos asignados
      Dado que "Luis Gómez" tiene 3 documentos asignados
      Y "Marta Rojas" ha iniciado sesión
      Cuando cambia el rol de "Luis Gómez" a "SUPER"
      Entonces el sistema rechaza el cambio e indica que debe reasignar 3 documentos antes
      Y "Luis Gómez" conserva el rol "SEG"
