# language: es
# Fuente: 02_HU/HU-015-modificar-documento.md · PRD v0.7 FR-015, NFR-006, RN-02, RN-07, RN-09, matriz RBAC 3.2
# Modelo de datos: documentos (mismas restricciones que el registro); historial_documentos (MODIFICACION, detalle con campos modificados)
@HU-015 @FR-015 @gestion-documentos
Característica: Modificar documento
  Como responsable de un documento o Administrador
  quiero corregir los datos de un documento registrado
  para mantener la información correcta

  Antecedentes:
    Dado que hoy es 01/12/2026
    Y existen los documentos:
      | código   | tipo   | cliente                  | número de póliza | vigencia   | vencimiento | responsable | estado  |
      | DOC-0001 | Póliza | Transportes Andes S.R.L. | 55-001           | 01/12/2026 | 19/06/2027  | Ana Pérez   | Vigente |
      | DOC-0002 | Póliza | Juan Mamani Choque       | 55-002           | 01/06/2026 | 01/06/2027  | Luis Gómez  | Vigente |

  Regla: Toda modificación válida se guarda y queda en el historial

    @BDD-015-01 @CA-01 @RN-04 @positivo @prioridad-alta
    Escenario: BDD-015-01 Corregir el número de póliza
      Dado que "Ana Pérez" con rol "SEG" ha iniciado sesión
      Cuando cambia el número de póliza de "DOC-0001" a "55-001-A"
      Entonces "DOC-0001" queda con el número de póliza "55-001-A"
      Y el historial de "DOC-0001" registra una "Modificación" del campo "número de póliza" de "55-001" a "55-001-A" por "Ana Pérez"

    @BDD-015-02 @CA-02 @RN-04 @positivo @prioridad-alta
    Escenario: BDD-015-02 Corregir la fecha de vencimiento recalcula el estado
      Dado que "Ana Pérez" con rol "SEG" ha iniciado sesión
      Cuando corrige las fechas de "DOC-0001" a vigencia 11/12/2025 y vencimiento 11/12/2026
      Entonces el estado de "DOC-0001" es "Próximo a vencer"

  Regla: Se aplican las mismas validaciones que en el registro

    @BDD-015-03 @CA-03 @RN-03 @negativo @prioridad-alta
    Escenario: BDD-015-03 Rechazar un código ya usado por otro documento
      Dado que "Marta Rojas" con rol "ADM" ha iniciado sesión
      Cuando cambia el código de "DOC-0001" a "DOC-0002"
      Entonces el sistema rechaza la modificación
      Y "DOC-0001" conserva sus datos

    @BDD-015-04 @CA-04 @RN-03 @negativo @prioridad-alta
    Escenario: BDD-015-04 Rechazar fechas incoherentes
      Dado que "Ana Pérez" con rol "SEG" ha iniciado sesión
      Cuando cambia el vencimiento de "DOC-0001" a 01/11/2026
      Entonces el sistema rechaza la modificación
      Y "DOC-0001" conserva sus datos

    @BDD-015-05 @RN-03 @negativo @prioridad-media
    Escenario: BDD-015-05 Rechazar el cambio a un tipo que exige número de póliza sin indicarlo
      Dado que existe el documento "DOC-0003" de "Ana Pérez" de tipo "Certificado de seguro" sin número de póliza
      Y "Ana Pérez" con rol "SEG" ha iniciado sesión
      Cuando cambia el tipo de "DOC-0003" a "Póliza"
      Entonces el sistema indica que el número de póliza es obligatorio
      Y "DOC-0003" conserva sus datos

  Regla: El estado, el responsable y los datos de registro no se editan aquí

    @BDD-015-06 @CA-05 @RN-02 @negativo @prioridad-alta
    Escenario: BDD-015-06 El estado y el responsable no se pueden modificar
      Dado que "Ana Pérez" con rol "SEG" ha iniciado sesión
      Cuando edita "DOC-0001"
      Entonces el estado y el responsable se muestran pero no se pueden modificar

  Regla: El SEG modifica solo sus documentos; el ADM cualquiera; el SUPER ninguno

    @BDD-015-07 @CA-06 @RN-01 @HU-012 @permisos @prioridad-critica
    Escenario: BDD-015-07 El Personal de seguros no modifica un documento ajeno
      Dado que "Ana Pérez" con rol "SEG" ha iniciado sesión
      Cuando intenta modificar "DOC-0002"
      Entonces el sistema deniega la operación
      Y "DOC-0002" conserva sus datos

    @BDD-015-08 @RN-01 @permisos @positivo @prioridad-alta
    Escenario: BDD-015-08 El Administrador modifica cualquier documento
      Dado que "Marta Rojas" con rol "ADM" ha iniciado sesión
      Cuando cambia las observaciones de "DOC-0002" a "Corrección administrativa"
      Entonces el cambio se guarda
      Y el historial de "DOC-0002" registra la "Modificación" por "Marta Rojas"

    @BDD-015-09 @CA-07 @RN-01 @permisos @prioridad-critica
    Escenario: BDD-015-09 El Supervisor no modifica documentos
      Dado que "Carla Vargas" con rol "SUPER" ha iniciado sesión
      Cuando intenta modificar "DOC-0001"
      Entonces el sistema deniega la operación
      Y "DOC-0001" conserva sus datos

  Regla: Una corrección efectiva del vencimiento reinicia las alertas; la misma fecha no (SOL-03)

    @BDD-015-10 @CA-08 @RN-06 @SOL-03 @positivo @prioridad-alta
    Escenario: BDD-015-10 Corregir el vencimiento invalida las alertas pendientes y reinicia la programación
      Dado que hoy es 02/05/2027
      Y "DOC-0002" tiene la alerta "ALERT-30" pendiente del ciclo con vencimiento 01/06/2027
      Y "Luis Gómez" con rol "SEG" ha iniciado sesión
      Cuando corrige el vencimiento de "DOC-0002" a 05/06/2027
      Entonces la alerta "ALERT-30" del ciclo 01/06/2027 queda "Invalidada" y se conserva
      Y no se registra ninguna renovación de "DOC-0002"
      Y el historial de "DOC-0002" registra una "Modificación" del vencimiento de 01/06/2027 a 05/06/2027
      Y cuando hoy es 06/05/2027 y se generan las alertas, existe una alerta "ALERT-30" de "DOC-0002" para el ciclo 05/06/2027

    @BDD-015-11 @CA-09 @RN-06 @SOL-03 @alternativo @prioridad-alta
    Escenario: BDD-015-11 Guardar la misma fecha de vencimiento no reinicia las alertas
      Dado que hoy es 02/05/2027
      Y "DOC-0002" tiene la alerta "ALERT-30" pendiente del ciclo con vencimiento 01/06/2027
      Y "Luis Gómez" con rol "SEG" ha iniciado sesión
      Cuando guarda "DOC-0002" con el vencimiento 01/06/2027 y otra observación
      Entonces la alerta "ALERT-30" sigue pendiente
      Y "DOC-0002" sigue teniendo una sola alerta "ALERT-30" en ese ciclo

    @BDD-015-12 @RN-06 @SOL-03 @limite @prioridad-media
    Escenario: BDD-015-12 Volver a una fecha ya corregida permite generar de nuevo la alerta
      Dado que "DOC-0002" tiene la alerta "ALERT-30" invalidada del ciclo con vencimiento 01/06/2027
      Y su vencimiento actual es 05/06/2027
      Y "Luis Gómez" con rol "SEG" ha iniciado sesión
      Cuando corrige el vencimiento de "DOC-0002" de vuelta a 01/06/2027
      Y hoy es 02/05/2027 y se generan las alertas
      Entonces existe una alerta "ALERT-30" pendiente de "DOC-0002" para el ciclo 01/06/2027
      Y se conserva la alerta "ALERT-30" invalidada de ese mismo ciclo
