# language: es
# Fuente: docs/historias-usuario.md#hu-022 · PRD v1.2 RNF-11 · ASVS V3.3.3
@HU-022 @RNF-11 @seguridad
Característica: Cerrar las demás sesiones
  Como usuario del personal
  quiero que al cambiar mi contraseña se cierren mis otras sesiones y poder cerrarlas todas a la vez
  para que nadie siga usando una sesión robada

  Antecedentes:
    Dado que existen los usuarios:
      | nombre    | correo              | contraseña | rol | estado |
      | Ana Pérez  | ana@aseguradora.com  | Secreta123 | SEG | Activo |
      | Luis Gómez | luis@aseguradora.com | Secreta123 | SEG | Activo |

  @BDD-022-01 @CA-01 @RN-01 @prioridad-critica
  Escenario: BDD-022-01 Cambiar la contraseña cierra las otras sesiones
    Dado que "ana@aseguradora.com" tiene abiertas las sesiones "oficina" y "casa"
    Cuando desde la sesión "oficina" cambia su contraseña de "Secreta123" a "NuevaClave456"
    Entonces la sesión "casa" ya no tiene acceso
    Y la sesión "oficina" sigue teniendo acceso

  @BDD-022-02 @CA-02 @RN-02 @prioridad-alta
  Escenario: BDD-022-02 Cerrar todas las sesiones
    Dado que "ana@aseguradora.com" tiene abiertas las sesiones "oficina" y "casa"
    Cuando desde la sesión "oficina" cierra todas sus sesiones
    Entonces la sesión "casa" ya no tiene acceso
    Y la sesión "oficina" ya no tiene acceso

  @BDD-022-03 @CA-03 @prioridad-alta
  Escenario: BDD-022-03 Solo se cierran las sesiones propias
    Dado que "ana@aseguradora.com" tiene abiertas las sesiones "oficina" y "casa"
    Y que "luis@aseguradora.com" tiene abierta la sesión "luis-oficina"
    Cuando desde la sesión "oficina" cierra todas sus sesiones
    Entonces la sesión "luis-oficina" sigue teniendo acceso
