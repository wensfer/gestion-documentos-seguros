# language: es
# Fuente: docs/historias-usuario.md#hu-019 · PRD v1.0 RF-05, RF-06, RF-08
# Modelo de datos: consultas de solo lectura sobre documentos (GET /api/resumen)
@HU-019 @RF-05 @consultas
Característica: Panel de inicio
  Como Personal de seguros
  quiero ver al entrar cuántos documentos tengo en cada estado y cuáles vencen esta semana
  para saber qué atender primero sin buscarlo

  Antecedentes:
    Dado que hoy es 01/12/2026
    Y existen los documentos:
      | código   | responsable | vencimiento |
      | DOC-0700 | Ana Pérez   | 01/12/2026  |
      | DOC-0701 | Ana Pérez   | 08/12/2026  |
      | DOC-0702 | Ana Pérez   | 09/12/2026  |
      | DOC-0703 | Ana Pérez   | 30/11/2026  |
      | DOC-0704 | Luis Gómez  | 05/12/2026  |
      | DOC-0705 | Ana Pérez   | 19/06/2027  |

  Regla: El panel cuenta los documentos por estado según lo que el rol puede ver

    @BDD-019-01 @CA-01 @positivo @prioridad-alta
    Escenario: BDD-019-01 Contadores del Personal de seguros
      Dado que "Ana Pérez" con rol "SEG" ha iniciado sesión
      Cuando abre el panel de inicio
      Entonces ve los contadores:
        | Vigentes          | 1 |
        | Próximos a vencer | 3 |
        | Vencidos          | 1 |

  Regla: La lista muestra los documentos que vencen en los próximos 7 días, hoy incluido

    @BDD-019-02 @CA-02 @limite @prioridad-alta
    Escenario: BDD-019-02 Mis documentos que vencen esta semana
      Dado que "Ana Pérez" con rol "SEG" ha iniciado sesión
      Cuando abre el panel de inicio
      Entonces la lista de documentos que vencen esta semana es "DOC-0700, DOC-0701"

    @BDD-019-03 @CA-03 @permisos @prioridad-media
    Escenario: BDD-019-03 El Supervisor ve los de todos, con su responsable
      Dado que "Carla Vargas" con rol "SUPER" ha iniciado sesión
      Cuando abre el panel de inicio
      Entonces la lista de documentos que vencen esta semana es "DOC-0700, DOC-0704, DOC-0701"
      Y cada documento de la lista muestra su responsable
