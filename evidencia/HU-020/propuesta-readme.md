1. En la fila "3.1 Arquitectura", cambiar "(6 ADR)" por "(7 ADR)".

2. Agregar, en la parte de seguridad:

"**Eventos de seguridad (HU-020):** el sistema registra los inicios de sesión exitosos y fallidos, los bloqueos y los accesos denegados. Solo el Administrador los consulta (`GET /api/eventos-seguridad`). `POST /api/login` admite 30 peticiones por minuto e IP. Variables: `TRUSTED_PROXIES` (en Docker vale `*`; úsela así solo si el backend no publica puertos; con otro proxy o terminador TLS delante de nginx, indique las IP concretas) y `EVENTOS_SEGURIDAD_RETENCION_DIAS` (365 por defecto, mínimo 30). La depuración corre a diario con el programador de tareas."

3. Considerar agregar esas dos variables a `.env.example` (el diff de HU-020 no lo modifica).