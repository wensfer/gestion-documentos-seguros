# language: es
# Fuente: docs/historias-usuario.md#hu-021 · PRD v1.2 RNF-10 · OWASP A02 · ASVS V14.4
@HU-021 @RNF-10 @seguridad
Característica: Cabeceras de seguridad en la API
  Como responsable de seguridad
  quiero que cada respuesta de la API lleve cabeceras de seguridad
  para reducir el riesgo de XSS, clickjacking y filtración de información

  Antecedentes:
    Dado que existen los usuarios:
      | nombre    | correo              | contraseña | rol | estado |
      | Ana Pérez | ana@aseguradora.com | Secreta123 | SEG | Activo |

  @BDD-021-01 @CA-01 @prioridad-critica
  Esquema del escenario: BDD-021-01 Cabeceras de seguridad en las respuestas de la API
    Cuando se llama a la API en "<ruta>"
    Entonces la respuesta trae la cabecera "X-Content-Type-Options" con "nosniff"
    Y la respuesta trae la cabecera "X-Frame-Options" con "DENY"
    Y la respuesta trae la cabecera "Referrer-Policy" con "no-referrer"
    Y la respuesta trae la cabecera "Content-Security-Policy" que contiene "frame-ancestors 'none'"

    Ejemplos:
      | ruta           |
      | /api/login     |
      | /api/documentos |

  @BDD-021-02 @CA-02 @prioridad-alta
  Escenario: BDD-021-02 La API no revela la tecnología del servidor
    Cuando se llama a la API en "/api/login"
    Entonces la respuesta no trae la cabecera "X-Powered-By"

  @BDD-021-03 @CA-03 @prioridad-alta
  Escenario: BDD-021-03 Los datos autenticados no se guardan en caché
    Dado que "Ana Pérez" ha iniciado sesión
    Cuando consulta sus documentos
    Entonces la respuesta trae la cabecera "Cache-Control" que contiene "no-store"

  @BDD-021-04 @CA-04 @prioridad-alta
  Escenario: BDD-021-04 La vista previa de la copia digital se puede mostrar en la SPA
    Dado que "Ana Pérez" ha iniciado sesión
    Y que el documento "DOC-2100" asignado a "Ana Pérez" tiene la copia digital "poliza.pdf"
    Cuando abre la vista previa de "poliza.pdf"
    Entonces la respuesta trae la cabecera "Content-Security-Policy" que contiene "frame-ancestors 'self'"
    Y la respuesta no trae la cabecera "X-Frame-Options" con "DENY"
