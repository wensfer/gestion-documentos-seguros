# language: es
# Fuente: docs/historias-usuario.md#hu-012 · PRD v0.8 RF-12, RNF-02, RNF-04, RN-08, RN-11, matriz RBAC 3.2
# División v1.0: cada escenario lleva la etiqueta de su parte (@HU-012.1, @HU-012.2…); ver historias-usuario.md#division
# Modelo de datos: users (email, password con hash, rol, estado)
# Cobertura compartida: CA-05 (documento no asignado) → BDD-009-07 y BDD-015-07.
# Cada fila de la matriz RBAC se verifica en la HU de su funcionalidad (ver MATRIZ_TRAZABILIDAD_BDD.md, sección 3).
@HU-012 @RF-12 @seguridad
Característica: Controlar el acceso por tipo de usuario
  Como sistema
  quiero autenticar a los usuarios y limitar lo que pueden hacer según su rol
  para proteger la información de la aseguradora y de sus clientes

  Antecedentes:
    Dado que existen los usuarios:
      | nombre       | correo                | contraseña | rol   | estado   |
      | Marta Rojas  | admin@aseguradora.com | Secreta123 | ADM   | Activo   |
      | Ana Pérez    | ana@aseguradora.com   | Secreta123 | SEG   | Activo   |
      | Carla Vargas | carla@aseguradora.com | Secreta123 | SUPER | Activo   |
      | Pedro Quispe | pedro@aseguradora.com | Secreta123 | SEG   | Inactivo |

  Regla: Solo los usuarios activos con credenciales correctas inician sesión

    @BDD-012-01 @HU-012.1 @CA-01 @RN-01 @positivo @prioridad-critica
    Escenario: BDD-012-01 Inicio de sesión correcto
      Cuando "ana@aseguradora.com" inicia sesión con la contraseña "Secreta123"
      Entonces accede al sistema como "Personal de seguros"

    @BDD-012-02 @HU-012.1 @CA-02 @negativo @seguridad @prioridad-critica
    Esquema del escenario: BDD-012-02 Credenciales inválidas con mensaje genérico
      Cuando "<correo>" inicia sesión con la contraseña "<contraseña>"
      Entonces el sistema deniega el acceso con un mensaje genérico
      Y el mensaje no indica qué dato es incorrecto

      Ejemplos:
        | correo                   | contraseña |
        | ana@aseguradora.com      | Incorrecta |
        | noexiste@aseguradora.com | Secreta123 |

    @BDD-012-03 @HU-012.1 @CA-03 @RN-01 @negativo @prioridad-critica
    Escenario: BDD-012-03 Un usuario inactivo no inicia sesión
      Cuando "pedro@aseguradora.com" inicia sesión con la contraseña "Secreta123"
      Entonces el sistema deniega el acceso

    @BDD-012-04 @HU-012.1 @RN-02 @negativo @prioridad-alta
    Escenario: BDD-012-04 Un cliente no puede iniciar sesión
      Dado que existe el cliente "Transportes Andes S.R.L." con correo "contacto@transandes.com"
      Cuando "contacto@transandes.com" intenta iniciar sesión
      Entonces el sistema deniega el acceso

  Regla: Cada rol ve solo las funciones permitidas por la matriz RBAC

    @BDD-012-05 @HU-012.2 @CA-06 @RN-03 @permisos @prioridad-alta
    Esquema del escenario: BDD-012-05 Menú según el rol
      Dado que "<usuario>" ha iniciado sesión
      Cuando visualiza el menú
      Entonces ve las funciones "<visibles>"
      Y no ve las funciones "<ocultas>"

      Ejemplos:
        | usuario      | visibles                                                                                          | ocultas                                                                                   |
        | Marta Rojas  | usuarios, clientes, tipos de documento, documentos, alertas, historial, reportes                  |                                                                                           |
        | Ana Pérez    | registrar documentos, consultar documentos, alertas, historial                                    | usuarios, clientes, tipos de documento, reportes                                          |
        | Carla Vargas | consultar documentos, alertas, historial, reportes                                                | usuarios, clientes, tipos de documento, registrar documentos                              |

  Regla: Los permisos se validan en la API, no solo en la interfaz

    @BDD-012-06 @HU-012.2 @CA-04 @RN-04 @RNF-02 @permisos @seguridad @prioridad-critica
    Escenario: BDD-012-06 La API rechaza una operación no permitida invocada directamente
      Dado que "Carla Vargas" ha iniciado sesión
      Y existe el documento "DOC-0800" asignado a "Ana Pérez"
      Cuando invoca directamente la API para modificar "DOC-0800"
      Entonces la API rechaza la operación
      Y "DOC-0800" no cambia

  Regla: Sin sesión no hay acceso

    @BDD-012-07 @HU-012.1 @CA-07 @seguridad @prioridad-critica
    Esquema del escenario: BDD-012-07 Acceso sin sesión
      Dado que nadie ha iniciado sesión
      Cuando se intenta acceder a "<recurso>"
      Entonces <resultado>

      Ejemplos:
        | recurso                         | resultado                                     |
        | la pantalla de documentos       | se redirige al inicio de sesión               |
        | la API de consulta de documentos | la API responde que no está autenticado      |

    @BDD-012-08 @HU-012.1 @CA-08 @seguridad @prioridad-alta
    Escenario: BDD-012-08 Después de cerrar sesión no hay acceso
      Dado que "Ana Pérez" ha iniciado sesión
      Cuando cierra sesión
      Y intenta consultar los documentos
      Entonces debe volver a autenticarse

  Regla: Política de contraseñas y de sesión (SOL-05)

    @BDD-012-09 @HU-012.1 @RN-05 @SOL-05 @seguridad @negativo @prioridad-alta
    Escenario: BDD-012-09 Cinco intentos fallidos bloquean el acceso durante 15 minutos
      Dado que se intentó iniciar sesión 5 veces con "ana@aseguradora.com" y una contraseña incorrecta
      Cuando "ana@aseguradora.com" inicia sesión con la contraseña "Secreta123"
      Entonces el sistema deniega el acceso indicando que espere antes de reintentar
      Y pasados 15 minutos "ana@aseguradora.com" puede iniciar sesión con la contraseña "Secreta123"

    @BDD-012-10 @HU-012.1 @RN-05 @SOL-05 @seguridad @limite @prioridad-alta
    Escenario: BDD-012-10 La sesión expira a las 8 horas
      Dado que "Ana Pérez" inició sesión hace 8 horas y 1 minuto
      Cuando intenta consultar los documentos
      Entonces debe volver a autenticarse

    @BDD-012-11 @HU-012.1 @RN-05 @SOL-05 @seguridad @negativo @prioridad-media
    Esquema del escenario: BDD-012-11 La contraseña cumple la política mínima
      Dado que "Ana Pérez" ha iniciado sesión
      Cuando cambia su contraseña por "<nueva>"
      Entonces el sistema <resultado>

      Ejemplos:
        | nueva          | resultado                                        |
        | corta1         | rechaza el cambio: mínimo 8 caracteres           |
        | solotexto      | rechaza el cambio: debe incluir números          |
        | 12345678       | rechaza el cambio: debe incluir letras           |
        | NuevaClave2026 | guarda la nueva contraseña                       |
