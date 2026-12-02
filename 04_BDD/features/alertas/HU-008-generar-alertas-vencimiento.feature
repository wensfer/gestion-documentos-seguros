# language: es
# Fuente: 02_HU/HU-008-generar-alertas-vencimiento.md · PRD v0.7 FR-008, RN-03, RN-04, RN-05
# Modelo de datos: alertas (uq_alertas_documento_umbral_ciclo, ck_alertas_umbral, destinatario_id)
# Este archivo también cubre HU-007 CA-06/CA-07, HU-009 CA-04, HU-013 CA-03/CA-08 y HU-015 CA-08 para no duplicar escenarios.
# PRD v0.7: transferencia de pendientes (SOL-02) e invalidación por corrección (SOL-03).
@HU-008 @FR-008 @alertas
Característica: Generar alertas de vencimiento
  Como responsable de un documento
  quiero recibir alertas a los 30, 15 y 7 días antes del vencimiento
  para renovarlo a tiempo

  Antecedentes:
    Dado que hoy es 01/12/2026

  Regla: Se genera una alerta para el responsable en cada umbral

    @BDD-008-01 @CA-01 @CA-02 @RN-01 @RN-03 @positivo @prioridad-critica
    Esquema del escenario: BDD-008-01 Generar la alerta del umbral para el responsable
      Dado que el documento "DOC-0400" de "Ana Pérez" vence el <vencimiento>
      Cuando se generan las alertas
      Entonces existe una alerta "<umbral>" de "DOC-0400" dirigida a "Ana Pérez"

      Ejemplos:
        | vencimiento | umbral   |
        | 31/12/2026  | ALERT-30 |
        | 16/12/2026  | ALERT-15 |
        | 08/12/2026  | ALERT-7  |

    @BDD-008-02 @CA-08 @positivo @prioridad-alta
    Escenario: BDD-008-02 Contenido de la alerta
      Dado que el documento "DOC-0401" "Póliza automotor" de "Ana Pérez" del cliente "Transportes Andes S.R.L." vence el 16/12/2026
      Y se generó su alerta "ALERT-15"
      Y "Ana Pérez" con rol "SEG" ha iniciado sesión
      Cuando visualiza la alerta
      Entonces ve el documento "DOC-0401", el cliente "Transportes Andes S.R.L.", el umbral "ALERT-15", el vencimiento 16/12/2026 y 15 días restantes

  Regla: Como máximo una alerta por documento, umbral y ciclo de vigencia

    @BDD-008-03 @CA-03 @RN-02 @HU-007 @idempotencia @prioridad-critica
    Escenario: BDD-008-03 No duplicar una alerta del mismo ciclo
      Dado que el documento "DOC-0402" de "Ana Pérez" vence el 16/12/2026
      Y ya existe su alerta "ALERT-15" para ese ciclo
      Cuando se generan las alertas de nuevo el mismo día
      Entonces "DOC-0402" sigue teniendo una sola alerta "ALERT-15"

    @BDD-008-04 @CA-04 @RN-02 @HU-007 @HU-009 @positivo @prioridad-critica
    Escenario: BDD-008-04 Una renovación inicia un nuevo ciclo de alertas
      Dado que el documento "DOC-0403" de "Ana Pérez" vence el 31/12/2026
      Y ya existe su alerta "ALERT-30" para el ciclo con vencimiento 31/12/2026
      Y el documento se renovó con vigencia 31/12/2026 y vencimiento 31/12/2027
      Y hoy es 01/12/2027
      Cuando se generan las alertas
      Entonces existe una nueva alerta "ALERT-30" de "DOC-0403" para el ciclo con vencimiento 31/12/2027
      Y se conserva la alerta "ALERT-30" del ciclo con vencimiento 31/12/2026 en estado "Invalidada" (SOL-11)

  Regla: La alerta se dirige al responsable en el momento de generarla

    @BDD-008-05 @CA-05 @RN-03 @HU-013 @positivo @prioridad-alta
    Escenario: BDD-008-05 Después de una reasignación la alerta va al nuevo responsable
      Dado que el documento "DOC-0404" de "Ana Pérez" vence el 16/12/2026
      Y el Administrador reasignó "DOC-0404" a "Luis Gómez"
      Cuando se generan las alertas
      Entonces la alerta "ALERT-15" de "DOC-0404" está dirigida a "Luis Gómez"

    @BDD-008-08 @CA-09 @RN-03 @HU-013 @SOL-02 @positivo @prioridad-alta
    Escenario: BDD-008-08 Las alertas pendientes se transfieren al nuevo responsable
      Dado que el documento "DOC-0407" de "Ana Pérez" vence el 31/12/2026
      Y tiene la alerta "ALERT-30" del ciclo con vencimiento 31/12/2026, dirigida a "Ana Pérez"
      Y tiene una alerta "ALERT-7" de un ciclo anterior, dirigida a "Ana Pérez"
      Cuando el Administrador reasigna "DOC-0407" a "Luis Gómez"
      Entonces la alerta "ALERT-30" del ciclo actual está dirigida a "Luis Gómez"
      Y la alerta "ALERT-7" del ciclo anterior sigue dirigida a "Ana Pérez"
      Y "Ana Pérez" ya no ve la alerta "ALERT-30" entre sus alertas pendientes

  Regla: Una corrección efectiva del vencimiento invalida las alertas pendientes

    @BDD-008-09 @CA-10 @RN-02 @HU-015 @SOL-03 @positivo @prioridad-alta
    Escenario: BDD-008-09 Las alertas invalidadas no se muestran como pendientes y se conservan
      Dado que el documento "DOC-0408" de "Ana Pérez" vence el 31/12/2026 y tiene la alerta "ALERT-30" pendiente
      Cuando "Ana Pérez" corrige la fecha de vencimiento de "DOC-0408" a 20/01/2027
      Entonces la alerta "ALERT-30" del ciclo 31/12/2026 queda "Invalidada"
      Y no aparece entre las alertas pendientes de "Ana Pérez"
      Y se conserva en el histórico de alertas de "DOC-0408"

  Regla: El SEG ve sus alertas; el Supervisor y el Administrador ven todas

    @BDD-008-06 @CA-06 @RN-04 @permisos @prioridad-alta
    Escenario: BDD-008-06 El Personal de seguros ve solo sus alertas
      Dado que existen alertas de "DOC-0405" para "Ana Pérez" y de "DOC-0406" para "Luis Gómez"
      Y "Ana Pérez" con rol "SEG" ha iniciado sesión
      Cuando consulta sus alertas
      Entonces ve solo la alerta de "DOC-0405"

    @BDD-008-07 @CA-07 @RN-04 @permisos @prioridad-alta
    Esquema del escenario: BDD-008-07 El Supervisor y el Administrador ven todas las alertas
      Dado que existen alertas de "DOC-0405" para "Ana Pérez" y de "DOC-0406" para "Luis Gómez"
      Y "<usuario>" con rol "<rol>" ha iniciado sesión
      Cuando consulta las alertas
      Entonces ve las alertas de "DOC-0405" y "DOC-0406" con el responsable de cada una

      Ejemplos:
        | usuario      | rol   |
        | Carla Vargas | SUPER |
        | Marta Rojas  | ADM   |
