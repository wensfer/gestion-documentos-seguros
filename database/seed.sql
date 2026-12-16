-- =============================================================================
-- database/seed.sql
-- Datos de prueba realistas para el sistema de gestión y seguimiento de
-- documentos en empresas aseguradoras.
-- Motor: PostgreSQL 18 (probado en 18.6). Ejecutar DESPUÉS de schema.sql,
-- sobre una base recién creada:
--     psql -d gestion_documentos -f database/schema.sql
--     psql -d gestion_documentos -f database/seed.sql
--
-- Todas las fechas son relativas a CURRENT_DATE, así que el seed sirve
-- cualquier día: siempre hay documentos vigentes, próximos a vencer (en los
-- umbrales 30, 15 y 7) y vencidos. El estado se calcula con la misma regla del
-- sistema (RN-01): días = fecha_vencimiento - hoy; > 30 VIGENTE, 0..30
-- PROXIMO_A_VENCER, < 0 VENCIDO.
--
-- Los usuarios comparten una contraseña de prueba, guardada solo como hash bcrypt (RNF-08).
-- Los nombres, CI, NIT y correos son ficticios.
-- =============================================================================

BEGIN;

-- -----------------------------------------------------------------------------
-- 1. Usuarios (RF-01): 1 ADM, 1 SUPER, 3 SEG (uno inactivo y sin documentos)
-- -----------------------------------------------------------------------------
INSERT INTO users (id, nombres, apellidos, ci, email, password, rol, telefono, created_at, updated_at, estado) VALUES
    (1, 'Carla',  'Mendoza Quispe',  '4785123', 'carla.mendoza@aseguradora.local', '$2y$12$QL0J352mKsXOfQzQJHU8Xe5cMft4sageHLg4k0z0AScrXnMz63Bj6', 'ADM',   '71234567', CURRENT_TIMESTAMP - INTERVAL '400 days', CURRENT_TIMESTAMP - INTERVAL '400 days', 'ACTIVO'),
    (2, 'Jorge',  'Rojas Vargas',    '5123987', 'jorge.rojas@aseguradora.local',   '$2y$12$QL0J352mKsXOfQzQJHU8Xe5cMft4sageHLg4k0z0AScrXnMz63Bj6', 'SUPER', '72345678', CURRENT_TIMESTAMP - INTERVAL '390 days', CURRENT_TIMESTAMP - INTERVAL '390 days', 'ACTIVO'),
    (3, 'Lucía',  'Flores Mamani',   '6234561', 'lucia.flores@aseguradora.local',  '$2y$12$QL0J352mKsXOfQzQJHU8Xe5cMft4sageHLg4k0z0AScrXnMz63Bj6', 'SEG',   '73456789', CURRENT_TIMESTAMP - INTERVAL '380 days', CURRENT_TIMESTAMP - INTERVAL '380 days', 'ACTIVO'),
    (4, 'Marco',  'Gutiérrez Choque','7345612', 'marco.gutierrez@aseguradora.local','$2y$12$QL0J352mKsXOfQzQJHU8Xe5cMft4sageHLg4k0z0AScrXnMz63Bj6', 'SEG',   '74567890', CURRENT_TIMESTAMP - INTERVAL '380 days', CURRENT_TIMESTAMP - INTERVAL '380 days', 'ACTIVO'),
    (5, 'Ana',    'Paredes Limachi', '8456123', 'ana.paredes@aseguradora.local',   '$2y$12$QL0J352mKsXOfQzQJHU8Xe5cMft4sageHLg4k0z0AScrXnMz63Bj6', 'SEG',   NULL,       CURRENT_TIMESTAMP - INTERVAL '300 days', CURRENT_TIMESTAMP - INTERVAL '30 days',  'INACTIVO');

-- -----------------------------------------------------------------------------
-- 2. Clientes (RF-02): personas naturales (CI) y jurídicas (NIT); uno inactivo
-- -----------------------------------------------------------------------------
INSERT INTO clientes (id, tipo_cliente, nombre_razon_social, ci_nit, email, telefono, direccion, created_at, updated_at, estado) VALUES
    (1, 'NATURAL',  'Roberto Choque Apaza',          '6012345',    'roberto.choque@correo.local', '76012345', 'Av. Buenos Aires 1450, La Paz',          CURRENT_TIMESTAMP - INTERVAL '370 days', CURRENT_TIMESTAMP - INTERVAL '370 days', 'ACTIVO'),
    (2, 'NATURAL',  'María Elena Torrez Ríos',       '4598712',    'maria.torrez@correo.local',   '77098712', 'Calle 21 de Calacoto 8020, La Paz',      CURRENT_TIMESTAMP - INTERVAL '360 days', CURRENT_TIMESTAMP - INTERVAL '360 days', 'ACTIVO'),
    (3, 'JURIDICO', 'Transportes Illimani S.R.L.',   '1020304025', 'seguros@transillimani.local', '22441122', 'Av. 6 de Marzo 3300, El Alto',           CURRENT_TIMESTAMP - INTERVAL '350 days', CURRENT_TIMESTAMP - INTERVAL '350 days', 'ACTIVO'),
    (4, 'JURIDICO', 'Comercial Altiplano S.A.',      '2034567018', 'admin@altiplano.local',       '22783344', 'Av. Arce 2510, Edificio Torre Azul, La Paz', CURRENT_TIMESTAMP - INTERVAL '340 days', CURRENT_TIMESTAMP - INTERVAL '340 days', 'ACTIVO'),
    (5, 'NATURAL',  'Luis Fernando Arce Salinas',    '5567890',    NULL,                          '71567890', 'Calle Jaén 715, La Paz',                 CURRENT_TIMESTAMP - INTERVAL '200 days', CURRENT_TIMESTAMP - INTERVAL '200 days', 'ACTIVO'),
    (6, 'JURIDICO', 'Constructora Sajama Ltda.',     '3045678011', 'contacto@sajama.local',       '22915566', 'Av. Ballivián 1200, Calacoto, La Paz',   CURRENT_TIMESTAMP - INTERVAL '180 days', CURRENT_TIMESTAMP - INTERVAL '180 days', 'ACTIVO'),
    (7, 'NATURAL',  'Patricia Quisbert Laura',       '6789012',    'patricia.quisbert@correo.local', '79789012', 'Zona Villa Fátima, calle 3 n.º 45, La Paz', CURRENT_TIMESTAMP - INTERVAL '120 days', CURRENT_TIMESTAMP - INTERVAL '120 days', 'ACTIVO'),
    (8, 'JURIDICO', 'Farmacias Copacabana S.R.L.',   '4056789014', NULL,                          '22336677', 'Calle Comercio 980, La Paz',             CURRENT_TIMESTAMP - INTERVAL '330 days', CURRENT_TIMESTAMP - INTERVAL '20 days',  'INACTIVO');

-- -----------------------------------------------------------------------------
-- 3. Documentos (RF-03, RF-04, RF-06). Tipos de schema.sql: 1 Póliza (exige
--    número), 2 Certificado de seguro, 3 Documento del cliente,
--    4 Documento para renovación. vig/ven = días desde hoy.
-- -----------------------------------------------------------------------------
INSERT INTO documentos (id, codigo, nombre, tipo_documento_id, cliente_id, numero_poliza,
                        fecha_vigencia, fecha_vencimiento, observaciones, created_at, updated_at,
                        estado, responsable_id, registrado_por_id)
SELECT d.id, d.codigo, d.nombre, d.tipo, d.cliente, d.poliza,
       CURRENT_DATE + d.vig, CURRENT_DATE + d.ven, d.obs,
       CURRENT_TIMESTAMP - make_interval(days => d.creado), CURRENT_TIMESTAMP - make_interval(days => d.creado),
       CASE WHEN d.ven < 0 THEN 'VENCIDO' WHEN d.ven <= 30 THEN 'PROXIMO_A_VENCER' ELSE 'VIGENTE' END,
       d.resp, d.reg
FROM (VALUES
    ( 1, 'DOC-2026-0001', 'Póliza de automotor — Toyota Hilux 4521-KTR',       1, 1, 'POL-AUT-118204', -165,  200, NULL,                                      165, 3, 3),
    ( 2, 'DOC-2026-0002', 'Póliza de incendio — depósito El Alto',             1, 3, 'POL-INC-220931', -340,   25, 'Cliente pidió cotización de renovación.', 340, 3, 3),
    ( 3, 'DOC-2026-0003', 'Certificado de seguro de flota (12 vehículos)',     2, 3, NULL,             -353,   12, NULL,                                      350, 3, 1),
    ( 4, 'DOC-2026-0004', 'Póliza de salud colectiva — Comercial Altiplano',   1, 4, 'POL-SAL-330178', -360,    5, 'Pendiente de firma del representante legal.', 340, 4, 4),
    ( 5, 'DOC-2026-0005', 'Fotocopia de CI vigente del asegurado',             3, 2, NULL,             -375,  -10, NULL,                                      360, 4, 4),
    ( 6, 'DOC-2026-0006', 'Póliza de vida individual',                         1, 2, 'POL-VID-440512', -334,   31, NULL,                                      334, 3, 3),
    ( 7, 'DOC-2026-0007', 'Póliza de responsabilidad civil — obra Calacoto',   1, 6, 'POL-RC-550091',  -335,   30, 'Obra en ejecución hasta fin de año.',     175, 4, 1),
    ( 8, 'DOC-2026-0008', 'Certificado de seguro de carga',                    2, 4, NULL,             -180,    0, 'Vence hoy.',                              180, 4, 4),
    ( 9, 'DOC-2026-0009', 'Certificado de seguro contra robo — local Jaén',    2, 5, NULL,              -95,   90, NULL,                                       95, 3, 3),
    (10, 'DOC-2026-0010', 'Póliza de automotor — Nissan Frontier 3310-PLM',    1, 5, 'POL-AUT-118377',   -4,  361, 'Renovada.',                               190, 3, 3),
    (11, 'DOC-2026-0011', 'Póliza multirriesgo — oficinas Av. Arce',           1, 4, 'POL-MUL-660245',   -1,  364, 'Renovada antes del vencimiento.',         300, 4, 4),
    (12, 'DOC-2026-0012', 'Póliza de equipo de construcción',                  1, 6, 'POL-EQP-770033', -345,   20, 'Reasignado por redistribución de cartera.', 170, 3, 1),
    (13, 'DOC-2026-0013', 'Documento para renovación — formulario de declaración', 4, 7, NULL,          -100,  -40, 'El cliente no presentó el formulario.',   100, 4, 4),
    (14, 'DOC-2026-0014', 'Póliza de incendio — sucursal Comercio',            1, 8, 'POL-INC-221470', -215,  150, 'Cliente desactivado; el documento se conserva.', 215, 3, 3),
    (15, 'DOC-2026-0015', 'Certificado de seguro de accidentes personales',    2, 7, NULL,              -50,  315, NULL,                                       50, 4, 4)
) AS d(id, codigo, nombre, tipo, cliente, poliza, vig, ven, obs, creado, resp, reg);

-- -----------------------------------------------------------------------------
-- 4. Renovaciones (RF-09): DOC-10 se renovó después de vencer; DOC-11 antes.
-- -----------------------------------------------------------------------------
INSERT INTO renovaciones (id, documento_id, fecha_vigencia_anterior, fecha_vencimiento_anterior,
                          fecha_vigencia_nueva, fecha_vencimiento_nueva, observaciones, created_at, usuario_id) VALUES
    (1, 10, CURRENT_DATE - 190, CURRENT_DATE - 5, CURRENT_DATE - 4, CURRENT_DATE + 361, 'Renovación anual; pago confirmado.',  CURRENT_TIMESTAMP - INTERVAL '3 days', 3),
    (2, 11, CURRENT_DATE - 300, CURRENT_DATE + 3, CURRENT_DATE - 1, CURRENT_DATE + 364, 'Renovación anticipada solicitada por el cliente.', CURRENT_TIMESTAMP - INTERVAL '1 day', 1);

-- -----------------------------------------------------------------------------
-- 5. Alertas (RF-08): umbral más urgente alcanzado por ciclo (RN-04, RN-06).
--    DOC-11: la alerta de 7 días del ciclo cerrado quedó INVALIDADA al renovar
--    (SOL-11). DOC-12: alerta transferida al nuevo responsable (SOL-02).
-- -----------------------------------------------------------------------------
INSERT INTO alertas (id, documento_id, umbral, fecha_vencimiento_ciclo, created_at, updated_at, estado, destinatario_id) VALUES
    ( 1,  2, 30, CURRENT_DATE + 25, CURRENT_TIMESTAMP - INTERVAL '5 days',  NULL, 'ACTIVA', 3),
    ( 2,  3, 30, CURRENT_DATE + 12, CURRENT_TIMESTAMP - INTERVAL '18 days', NULL, 'ACTIVA', 3),
    ( 3,  3, 15, CURRENT_DATE + 12, CURRENT_TIMESTAMP - INTERVAL '3 days',  NULL, 'ACTIVA', 3),
    ( 4,  4, 30, CURRENT_DATE + 5,  CURRENT_TIMESTAMP - INTERVAL '25 days', NULL, 'ACTIVA', 4),
    ( 5,  4, 15, CURRENT_DATE + 5,  CURRENT_TIMESTAMP - INTERVAL '10 days', NULL, 'ACTIVA', 4),
    ( 6,  4,  7, CURRENT_DATE + 5,  CURRENT_TIMESTAMP - INTERVAL '2 days',  NULL, 'ACTIVA', 4),
    ( 7,  5, 30, CURRENT_DATE - 10, CURRENT_TIMESTAMP - INTERVAL '40 days', NULL, 'ACTIVA', 4),
    ( 8,  5, 15, CURRENT_DATE - 10, CURRENT_TIMESTAMP - INTERVAL '25 days', NULL, 'ACTIVA', 4),
    ( 9,  5,  7, CURRENT_DATE - 10, CURRENT_TIMESTAMP - INTERVAL '17 days', NULL, 'ACTIVA', 4),
    (10,  7, 30, CURRENT_DATE + 30, CURRENT_TIMESTAMP,                      NULL, 'ACTIVA', 4),
    (11,  8,  7, CURRENT_DATE,      CURRENT_TIMESTAMP - INTERVAL '7 days',  NULL, 'ACTIVA', 4),
    (12, 10, 30, CURRENT_DATE - 5,  CURRENT_TIMESTAMP - INTERVAL '35 days', CURRENT_TIMESTAMP - INTERVAL '3 days', 'INVALIDADA', 3),
    (13, 11, 30, CURRENT_DATE + 3,  CURRENT_TIMESTAMP - INTERVAL '27 days', CURRENT_TIMESTAMP - INTERVAL '1 day',  'INVALIDADA', 4),
    (14, 11, 15, CURRENT_DATE + 3,  CURRENT_TIMESTAMP - INTERVAL '12 days', CURRENT_TIMESTAMP - INTERVAL '1 day',  'INVALIDADA', 4),
    (15, 11,  7, CURRENT_DATE + 3,  CURRENT_TIMESTAMP - INTERVAL '4 days',  CURRENT_TIMESTAMP - INTERVAL '1 day',  'INVALIDADA', 4),
    (16, 12, 30, CURRENT_DATE + 20, CURRENT_TIMESTAMP - INTERVAL '10 days', CURRENT_TIMESTAMP - INTERVAL '2 days', 'ACTIVA', 3),
    (17, 13, 30, CURRENT_DATE - 40, CURRENT_TIMESTAMP - INTERVAL '70 days', NULL, 'ACTIVA', 4),
    (18, 13, 15, CURRENT_DATE - 40, CURRENT_TIMESTAMP - INTERVAL '55 days', NULL, 'ACTIVA', 4),
    (19, 13,  7, CURRENT_DATE - 40, CURRENT_TIMESTAMP - INTERVAL '47 days', NULL, 'ACTIVA', 4);

-- RF-18: cada alerta se avisó por correo al generarse (la revisión diaria no
-- vuelve a enviarlas). Las invalidadas también se habían avisado en su momento.
UPDATE alertas SET correo_enviado_at = created_at;

-- -----------------------------------------------------------------------------
-- 6. Historial (RF-10). usuario_id NULL = "Sistema" (revisión diaria, SOL-08).
-- -----------------------------------------------------------------------------
-- 6.1 Registro de cada documento, con el estado que tenía al registrarse.
INSERT INTO historial_documentos (documento_id, evento, estado_anterior, estado_nuevo, created_at, usuario_id)
SELECT d.id, 'REGISTRO', NULL,
       CASE WHEN d.id IN (10, 11) THEN 'VIGENTE'
            WHEN (d.fecha_vencimiento - (d.created_at::date)) > 30 THEN 'VIGENTE'
            WHEN (d.fecha_vencimiento - (d.created_at::date)) >= 0 THEN 'PROXIMO_A_VENCER'
            ELSE 'VENCIDO' END,
       d.created_at, d.registrado_por_id
FROM documentos d;

-- 6.2 Cambios de estado por el paso del tiempo (autor "Sistema").
INSERT INTO historial_documentos (documento_id, evento, estado_anterior, estado_nuevo, created_at, usuario_id) VALUES
    ( 2, 'CAMBIO_ESTADO', 'VIGENTE',          'PROXIMO_A_VENCER', CURRENT_TIMESTAMP - INTERVAL '5 days',  NULL),
    ( 3, 'CAMBIO_ESTADO', 'VIGENTE',          'PROXIMO_A_VENCER', CURRENT_TIMESTAMP - INTERVAL '18 days', NULL),
    ( 4, 'CAMBIO_ESTADO', 'VIGENTE',          'PROXIMO_A_VENCER', CURRENT_TIMESTAMP - INTERVAL '25 days', NULL),
    ( 5, 'CAMBIO_ESTADO', 'VIGENTE',          'PROXIMO_A_VENCER', CURRENT_TIMESTAMP - INTERVAL '40 days', NULL),
    ( 5, 'CAMBIO_ESTADO', 'PROXIMO_A_VENCER', 'VENCIDO',          CURRENT_TIMESTAMP - INTERVAL '9 days',  NULL),
    ( 7, 'CAMBIO_ESTADO', 'VIGENTE',          'PROXIMO_A_VENCER', CURRENT_TIMESTAMP,                      NULL),
    ( 8, 'CAMBIO_ESTADO', 'VIGENTE',          'PROXIMO_A_VENCER', CURRENT_TIMESTAMP - INTERVAL '30 days', NULL),
    (10, 'CAMBIO_ESTADO', 'VIGENTE',          'PROXIMO_A_VENCER', CURRENT_TIMESTAMP - INTERVAL '35 days', NULL),
    (10, 'CAMBIO_ESTADO', 'PROXIMO_A_VENCER', 'VENCIDO',          CURRENT_TIMESTAMP - INTERVAL '4 days',  NULL),
    (11, 'CAMBIO_ESTADO', 'VIGENTE',          'PROXIMO_A_VENCER', CURRENT_TIMESTAMP - INTERVAL '27 days', NULL),
    (12, 'CAMBIO_ESTADO', 'VIGENTE',          'PROXIMO_A_VENCER', CURRENT_TIMESTAMP - INTERVAL '10 days', NULL),
    (13, 'CAMBIO_ESTADO', 'VIGENTE',          'PROXIMO_A_VENCER', CURRENT_TIMESTAMP - INTERVAL '70 days', NULL),
    (13, 'CAMBIO_ESTADO', 'PROXIMO_A_VENCER', 'VENCIDO',          CURRENT_TIMESTAMP - INTERVAL '39 days', NULL);

-- 6.3 Renovaciones (RN-10, SOL-11).
INSERT INTO historial_documentos (documento_id, evento, estado_anterior, estado_nuevo, renovacion_id, detalle, created_at, usuario_id) VALUES
    (10, 'RENOVACION', 'VENCIDO',          'VIGENTE', 1,
         jsonb_build_object('fecha_vencimiento_anterior', CURRENT_DATE - 5, 'fecha_vencimiento_nueva', CURRENT_DATE + 361, 'alertas_invalidadas', jsonb_build_array(12)),
         CURRENT_TIMESTAMP - INTERVAL '3 days', 3),
    (11, 'RENOVACION', 'PROXIMO_A_VENCER', 'VIGENTE', 2,
         jsonb_build_object('fecha_vencimiento_anterior', CURRENT_DATE + 3, 'fecha_vencimiento_nueva', CURRENT_DATE + 364, 'alertas_invalidadas', jsonb_build_array(13, 14, 15)),
         CURRENT_TIMESTAMP - INTERVAL '1 day', 1);

-- 6.4 Reasignación de DOC-12 de Marco (4) a Lucía (3) por el ADM (RF-13, SOL-02).
INSERT INTO historial_documentos (documento_id, evento, responsable_anterior_id, responsable_nuevo_id, detalle, created_at, usuario_id) VALUES
    (12, 'REASIGNACION', 4, 3, jsonb_build_object('motivo', 'Redistribución de cartera', 'alertas_transferidas', jsonb_build_array(16)),
         CURRENT_TIMESTAMP - INTERVAL '2 days', 1);

-- 6.5 Modificación de DOC-04 (RF-15): corrección de observaciones.
INSERT INTO historial_documentos (documento_id, evento, detalle, created_at, usuario_id) VALUES
    (4, 'MODIFICACION', jsonb_build_object('observaciones', jsonb_build_object('anterior', NULL, 'nuevo', 'Pendiente de firma del representante legal.')),
        CURRENT_TIMESTAMP - INTERVAL '6 days', 4);

-- 6.6 Las copias digitales (archivos_documento, RF-17) no se cargan aquí: cada
--     fila exige su archivo en el disco del servidor. Se crean desde la
--     aplicación (detalle del documento → "Documentos digitalizados").

-- -----------------------------------------------------------------------------
-- 7. Ajustar las secuencias de identidad tras insertar id explícitos.
-- -----------------------------------------------------------------------------
SELECT setval(pg_get_serial_sequence('users', 'id'),        (SELECT MAX(id) FROM users));
SELECT setval(pg_get_serial_sequence('clientes', 'id'),     (SELECT MAX(id) FROM clientes));
SELECT setval(pg_get_serial_sequence('documentos', 'id'),   (SELECT MAX(id) FROM documentos));
SELECT setval(pg_get_serial_sequence('renovaciones', 'id'), (SELECT MAX(id) FROM renovaciones));
SELECT setval(pg_get_serial_sequence('alertas', 'id'),      (SELECT MAX(id) FROM alertas));

COMMIT;
