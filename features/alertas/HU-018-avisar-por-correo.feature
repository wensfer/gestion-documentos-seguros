# language: es
# Fuente: docs/historias-usuario.md#hu-018 · PRD v1.0 RF-18, RN-15, SOL-17
# Modelo de datos: alertas.correo_enviado_at (NULL = aviso pendiente)
# El contenido del correo (documento, cliente, umbral, vencimiento, días y enlace)
# lo verifica BACKEND/tests/Feature/Api/MejorasRevisionApiTest.php.
@HU-018 @RF-18 @alertas
Característica: Avisar las alertas por correo
  Como Personal de seguros responsable de un documento
  quiero recibir por correo las alertas de 30, 15 y 7 días
  para enterarme del vencimiento aunque no entre al sistema

  Antecedentes:
    Dado que hoy es 01/12/2026

  Regla: Cada alerta nueva se avisa por correo a su destinatario

    @BDD-018-01 @CA-01 @RN-15 @positivo @prioridad-alta
    Escenario: BDD-018-01 La revisión diaria envía el correo de la alerta al responsable
      Dado que el documento "DOC-0600" de "Ana Pérez" vence el 16/12/2026
      Cuando se generan las alertas
      Entonces se envía 1 correo
      Y la alerta "ALERT-15" de "DOC-0600" figura como avisada por correo a "Ana Pérez"

  Regla: Cada alerta se avisa una sola vez

    @BDD-018-02 @CA-02 @RN-15 @idempotencia @prioridad-alta
    Escenario: BDD-018-02 Repetir la revisión el mismo día no reenvía el correo
      Dado que el documento "DOC-0600" de "Ana Pérez" vence el 16/12/2026
      Y se generó su alerta "ALERT-15"
      Cuando se generan las alertas de nuevo el mismo día
      Entonces no se envía ningún correo
      Y "DOC-0600" sigue teniendo una sola alerta "ALERT-15"

  Regla: Una falla del correo no detiene la revisión y se reintenta

    @BDD-018-03 @CA-03 @RN-15 @negativo @prioridad-alta
    Escenario: BDD-018-03 Sin servidor de correo la alerta se genera igual y el aviso queda pendiente
      Dado que el documento "DOC-0600" de "Ana Pérez" vence el 16/12/2026
      Y el servidor de correo no está disponible
      Cuando se generan las alertas
      Entonces existe una alerta "ALERT-15" de "DOC-0600" dirigida a "Ana Pérez"
      Y la alerta "ALERT-15" de "DOC-0600" figura como pendiente de aviso por correo
      Cuando el servidor de correo vuelve a estar disponible
      Y se generan las alertas
      Entonces se envía 1 correo

  Regla: No se avisa a usuarios inactivos

    @BDD-018-04 @CA-04 @RN-15 @negativo @prioridad-media
    Escenario: BDD-018-04 Un destinatario inactivo no recibe correo
      Dado que el documento "DOC-0601" de "Pedro Quispe" vence el 16/12/2026
      Cuando se generan las alertas
      Entonces no se envía ningún correo
