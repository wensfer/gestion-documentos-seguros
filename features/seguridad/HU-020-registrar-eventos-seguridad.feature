# language: es
# Fuente: docs/historias-usuario.md#hu-020 · PRD v1.2 RNF-09 · OWASP A09 · ASVS V7.1–V7.2
@HU-020 @RNF-09 @seguridad
Característica: Registrar eventos de seguridad
  Como Administrador
  quiero que el sistema registre los inicios de sesión, los bloqueos y los accesos denegados
  para detectar intentos de acceso indebido y saber quién hizo qué

  Antecedentes:
    Dado que existen los usuarios:
      | nombre       | correo                | contraseña | rol   | estado |
      | Marta Rojas  | admin@aseguradora.com | Secreta123 | ADM   | Activo |
      | Ana Pérez    | ana@aseguradora.com   | Secreta123 | SEG   | Activo |
      | Carla Vargas | carla@aseguradora.com | Secreta123 | SUPER | Activo |

  @BDD-020-01 @CA-01 @positivo @prioridad-alta
  Escenario: BDD-020-01 Se registra el inicio de sesión exitoso
    Cuando "ana@aseguradora.com" inicia sesión con la contraseña "Secreta123"
    Entonces se registra un evento de seguridad "LOGIN_EXITOSO" del usuario "ana@aseguradora.com"

  @BDD-020-02 @CA-02 @negativo @prioridad-critica
  Escenario: BDD-020-02 El inicio de sesión fallido se registra sin la contraseña
    Cuando "ana@aseguradora.com" inicia sesión con la contraseña "Equivocada99"
    Entonces se registra un evento de seguridad "LOGIN_FALLIDO" con el correo "ana@aseguradora.com"
    Y ningún evento de seguridad contiene el texto "Equivocada99"

  @BDD-020-03 @CA-03 @negativo @prioridad-alta
  Escenario: BDD-020-03 Se registra el bloqueo por intentos fallidos
    Dado que se intentó iniciar sesión 5 veces con "ana@aseguradora.com" y una contraseña incorrecta
    Cuando "ana@aseguradora.com" inicia sesión con la contraseña "Secreta123"
    Entonces se registra un evento de seguridad "LOGIN_BLOQUEADO" con el correo "ana@aseguradora.com"

  @BDD-020-04 @CA-04 @negativo @prioridad-alta
  Escenario: BDD-020-04 Se registra el acceso denegado
    Dado que "Ana Pérez" ha iniciado sesión
    Cuando intenta consultar la lista de usuarios
    Entonces la API rechaza la operación
    Y se registra un evento de seguridad "ACCESO_DENEGADO" del usuario "ana@aseguradora.com" en la ruta "api/usuarios"

  @BDD-020-05 @CA-05 @permisos @prioridad-alta
  Escenario: BDD-020-05 Solo el Administrador consulta los eventos de seguridad
    Dado que "ana@aseguradora.com" inició sesión con la contraseña "Secreta123"
    Cuando "Carla Vargas" consulta los eventos de seguridad
    Entonces la API rechaza la operación
    Cuando "Marta Rojas" consulta los eventos de seguridad
    Entonces ve el evento "LOGIN_EXITOSO" de "ana@aseguradora.com"
