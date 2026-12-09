// Pasos de HU-008 (generar alertas de vencimiento) y de las alertas de HU-009
// (SOL-11), ejecutados contra la API real con la fecha fija del escenario.
// "Se generan las alertas" ejecuta la misma revisión diaria que programa
// routes/console.php (RevisionVencimientosService).
const { Given, When, Then } = require('@cucumber/cucumber');
const assert = require('node:assert/strict');
const { ESTADOS } = require('../support/world');
const { sumarDias, crearDocumento } = require('./documentos.steps');

/** "ALERT-15" → 15. */
const umbral = (texto) => Number(texto.replace(/\D/g, ''));

/** Todas las alertas del documento (pendientes e históricas), vistas por el Administrador. */
async function alertasDe(mundo, codigo) {
  const token = await mundo.tokenAdministrador();
  const id = await mundo.idDocumento(codigo);
  await mundo.api('GET', `/alertas?documento_id=${id}&solo_pendientes=0&por_pagina=200`, undefined, token);
  assert.equal(mundo.respuesta.status, 200, JSON.stringify(mundo.cuerpo));
  return mundo.cuerpo.data;
}

/** Alertas pendientes que ve un usuario en su panel. */
async function panelDe(mundo, usuario) {
  const token = usuario ? await mundo.iniciarSesion(usuario) : mundo.tokenActual;
  await mundo.api('GET', '/alertas?por_pagina=200', undefined, token);
  assert.equal(mundo.respuesta.status, 200, JSON.stringify(mundo.cuerpo));
  return mundo.cuerpo.data;
}

async function unaAlerta(mundo, codigo, textoUmbral, filtro = () => true) {
  const alertas = (await alertasDe(mundo, codigo)).filter((a) => a.umbral === umbral(textoUmbral) && filtro(a));
  assert.equal(alertas.length, 1, `Se esperaba una alerta ${textoUmbral} de ${codigo}: ${JSON.stringify(alertas)}`);
  return alertas[0];
}

function crearAlerta(mundo, codigo, textoUmbral, { ciclo, destinatario } = {}) {
  mundo.idAlerta = Number(mundo.fixture('alerta', {
    codigo,
    umbral: umbral(textoUmbral),
    ciclo,
    destinatario: destinatario && mundo.correo(destinatario),
  }));
  return mundo.idAlerta;
}

function generarAlertas(mundo) {
  // "sin_servidor" no es un transporte de correo válido: cada envío falla (BDD-018-03).
  const correo = mundo.servidorCorreoCaido ? { MAIL_MAILER: 'sin_servidor' } : {};
  mundo.resumenRevision = JSON.parse(mundo.fixture('revision', null, correo));
}

async function reasignar(mundo, codigo, nuevo) {
  const token = await mundo.iniciarSesion('Marta Rojas');
  const ids = mundo.ids();
  await mundo.api('PATCH', `/documentos/${await mundo.idDocumento(codigo)}/responsable`, {
    responsable_id: ids.usuarios[mundo.correo(nuevo)],
    motivo: 'Escenario BDD',
  }, token);
  assert.equal(mundo.respuesta.status, 200, JSON.stringify(mundo.cuerpo));
}

// ---------------------------------------------------------------------------
// Datos
// ---------------------------------------------------------------------------

Given('(que )el documento {string} de {string} vence el {fecha}', function (codigo, responsable, vencimiento) {
  crearDocumento(this, { codigo, responsable, vencimiento });
  this.vencimientos = { ...this.vencimientos, [codigo]: vencimiento };
});

Given('(que )el documento {string} {string} de {string} del cliente {string} vence el {fecha}', function (codigo, nombre, responsable, cliente, vencimiento) {
  crearDocumento(this, { codigo, nombre, responsable, cliente, vencimiento });
});

Given('(que )el documento {string} de {string} vence el {fecha} y tiene la alerta {string} pendiente', function (codigo, responsable, vencimiento, textoUmbral) {
  crearDocumento(this, { codigo, responsable, vencimiento });
  crearAlerta(this, codigo, textoUmbral);
});

Given('se generó su alerta {string}', async function (textoUmbral) {
  generarAlertas(this);
  await unaAlerta(this, this.codigoActual, textoUmbral);
});

Given('ya existe su alerta {string} para ese ciclo', function (textoUmbral) {
  crearAlerta(this, this.codigoActual, textoUmbral);
});

Given('ya existe su alerta {string} para el ciclo con vencimiento {fecha}', function (textoUmbral, ciclo) {
  crearAlerta(this, this.codigoActual, textoUmbral, { ciclo });
});

Given('tiene la alerta {string} del ciclo con vencimiento {fecha}, dirigida a {string}', function (textoUmbral, ciclo, destinatario) {
  crearAlerta(this, this.codigoActual, textoUmbral, { ciclo, destinatario });
});

Given('tiene una alerta {string} de un ciclo anterior, dirigida a {string}', function (textoUmbral, destinatario) {
  const ciclo = sumarDias(this.vencimientos[this.codigoActual], -365);
  crearAlerta(this, this.codigoActual, textoUmbral, { ciclo, destinatario });
});

Given('(que ){string} tiene la alerta {string} pendiente del ciclo con vencimiento {fecha}', function (codigo, textoUmbral, ciclo) {
  crearAlerta(this, codigo, textoUmbral, { ciclo });
});

Given('(que )existen alertas de {string} para {string} y de {string} para {string}', function (doc1, resp1, doc2, resp2) {
  // Clientes distintos: dos documentos del mismo tipo, cliente y fechas serían duplicados (RN-09).
  for (const [codigo, responsable, cliente] of [[doc1, resp1, 'Transportes Andes S.R.L.'], [doc2, resp2, 'Juan Mamani Choque']]) {
    crearDocumento(this, { codigo, responsable, cliente, vencimiento: sumarDias(this.hoy, 15) });
    crearAlerta(this, codigo, 'ALERT-15');
  }
});

Given('el documento se renovó con vigencia {fecha} y vencimiento {fecha}', async function (vigencia, vencimiento) {
  const token = await this.iniciarSesion('Marta Rojas');
  await this.api('POST', `/documentos/${await this.idDocumento(this.codigoActual)}/renovaciones`, {
    fecha_vigencia: vigencia,
    fecha_vencimiento: vencimiento,
  }, token);
  assert.equal(this.respuesta.status, 201, JSON.stringify(this.cuerpo));
});

Given('el Administrador reasignó {string} a {string}', async function (codigo, nuevo) {
  await reasignar(this, codigo, nuevo);
});

// ---------------------------------------------------------------------------
// Acciones
// ---------------------------------------------------------------------------

When(/^se generan las alertas(?: de nuevo el mismo día)?$/, function () {
  generarAlertas(this);
});

When('el Administrador reasigna {string} a {string}', async function (codigo, nuevo) {
  await reasignar(this, codigo, nuevo);
});

When('{string} corrige la fecha de vencimiento de {string} a {fecha}', async function (usuario, codigo, fecha) {
  const token = await this.iniciarSesion(usuario);
  await this.api('PUT', `/documentos/${await this.idDocumento(codigo)}`, { fecha_vencimiento: fecha }, token);
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
});

When('visualiza la alerta', async function () {
  const alertas = (await panelDe(this)).filter((a) => a.documento.codigo === this.codigoActual);
  assert.equal(alertas.length, 1);
  this.alertaVista = alertas[0];
});

When(/^consulta (?:sus|las) alertas$/, async function () {
  this.panel = await panelDe(this);
});

// ---------------------------------------------------------------------------
// Resultados
// ---------------------------------------------------------------------------

Then('existe una alerta {string} de {string} dirigida a {string}', async function (textoUmbral, codigo, destinatario) {
  const alerta = await unaAlerta(this, codigo, textoUmbral);
  assert.equal(alerta.destinatario, destinatario);
  assert.equal(alerta.estado, 'ACTIVA');
});

Then('ve el documento {string}, el cliente {string}, el umbral {string}, el vencimiento {fecha} y {int} días restantes', function (codigo, cliente, textoUmbral, vencimiento, dias) {
  const a = this.alertaVista;
  assert.equal(a.documento.codigo, codigo);
  assert.equal(a.documento.cliente, cliente);
  assert.equal(a.umbral, umbral(textoUmbral));
  assert.equal(a.documento.fecha_vencimiento, vencimiento);
  assert.equal(a.documento.dias_restantes, dias);
});

Then('{string} sigue teniendo una sola alerta {string}', async function (codigo, textoUmbral) {
  await unaAlerta(this, codigo, textoUmbral);
});

Then('existe una nueva alerta {string} de {string} para el ciclo con vencimiento {fecha}', async function (textoUmbral, codigo, ciclo) {
  const alerta = await unaAlerta(this, codigo, textoUmbral, (a) => a.fecha_vencimiento_ciclo === ciclo);
  assert.equal(alerta.estado, 'ACTIVA');
  assert.equal(alerta.pendiente, true);
});

Then('se conserva la alerta {string} del ciclo con vencimiento {fecha} en estado {string} \\(SOL-11)', async function (textoUmbral, ciclo, estado) {
  const alerta = await unaAlerta(this, this.codigoActual, textoUmbral, (a) => a.fecha_vencimiento_ciclo === ciclo);
  assert.equal(alerta.estado, ESTADOS[estado]);
});

Then('la alerta {string} de {string} está dirigida a {string}', async function (textoUmbral, codigo, destinatario) {
  assert.equal((await unaAlerta(this, codigo, textoUmbral)).destinatario, destinatario);
});

Then('la alerta {string} del ciclo actual está dirigida a {string}', async function (textoUmbral, destinatario) {
  const ciclo = this.vencimientos[this.codigoActual];
  const alerta = await unaAlerta(this, this.codigoActual, textoUmbral, (a) => a.fecha_vencimiento_ciclo === ciclo);
  assert.equal(alerta.destinatario, destinatario);
});

Then('la alerta {string} del ciclo anterior sigue dirigida a {string}', async function (textoUmbral, destinatario) {
  const ciclo = this.vencimientos[this.codigoActual];
  const alerta = await unaAlerta(this, this.codigoActual, textoUmbral, (a) => a.fecha_vencimiento_ciclo < ciclo);
  assert.equal(alerta.destinatario, destinatario);
});

Then('{string} ya no ve la alerta {string} entre sus alertas pendientes', async function (usuario, textoUmbral) {
  const visibles = (await panelDe(this, usuario))
    .filter((a) => a.documento.codigo === this.codigoActual && a.umbral === umbral(textoUmbral));
  assert.equal(visibles.length, 0, JSON.stringify(visibles));
});

Then(/^la alerta "([^"]*)" del ciclo (?:con vencimiento )?(\d{2}\/\d{2}\/\d{4}) queda (?:en estado )?"([^"]*)"$/, async function (textoUmbral, ciclo, estado) {
  const cicloIso = ciclo.split('/').reverse().join('-');
  const alerta = await unaAlerta(this, this.codigoActual, textoUmbral, (a) => a.fecha_vencimiento_ciclo === cicloIso);
  assert.equal(alerta.estado, ESTADOS[estado]);
  assert.equal(alerta.pendiente, false);
});

Then('no aparece entre las alertas pendientes de {string}', async function (usuario) {
  const visibles = (await panelDe(this, usuario)).filter((a) => a.id === this.idAlerta);
  assert.equal(visibles.length, 0);
});

Then(/^(?:se conserva en el histórico de alertas de "([^"]*)"|la alerta se conserva como histórico)$/, async function (codigo) {
  const alertas = await alertasDe(this, codigo ?? this.codigoActual);
  assert.ok(alertas.some((a) => a.id === this.idAlerta), 'La alerta ya no existe');
});

Then('el historial de la renovación indica la alerta invalidada', async function () {
  const token = await this.tokenAdministrador();
  await this.api('GET', `/documentos/${await this.idDocumento(this.codigoActual)}/historial`, undefined, token);
  const renovacion = this.cuerpo.data.find((e) => e.evento === 'RENOVACION');
  assert.ok(renovacion, 'No hay evento de renovación');
  assert.deepEqual(renovacion.detalle.alertas_invalidadas, [this.idAlerta]);
});

Then('ve solo la alerta de {string}', function (codigo) {
  assert.deepEqual(this.panel.map((a) => a.documento.codigo), [codigo]);
});

Then('ve las alertas de {string} y {string} con el responsable de cada una', function (doc1, doc2) {
  const porCodigo = Object.fromEntries(this.panel.map((a) => [a.documento.codigo, a.destinatario]));
  assert.deepEqual(Object.keys(porCodigo).sort(), [doc1, doc2].sort());
  assert.equal(porCodigo[doc1], 'Ana Pérez');
  assert.equal(porCodigo[doc2], 'Luis Gómez');
});

// ---------------------------------------------------------------------------
// HU-018 Avisos por correo (RF-18, SOL-17)
// ---------------------------------------------------------------------------

Given('el servidor de correo no está disponible', function () {
  this.servidorCorreoCaido = true;
});

When('el servidor de correo vuelve a estar disponible', function () {
  this.servidorCorreoCaido = false;
});

Then('se envía(n) {int} correo(s)', function (cantidad) {
  assert.equal(this.resumenRevision.correos_enviados, cantidad, JSON.stringify(this.resumenRevision));
  assert.equal(this.resumenRevision.correos_fallidos, 0);
});

Then('no se envía ningún correo', function () {
  assert.equal(this.resumenRevision.correos_enviados, 0, JSON.stringify(this.resumenRevision));
});

Then('la alerta {string} de {string} figura como avisada por correo a {string}', async function (textoUmbral, codigo, destinatario) {
  const alerta = await unaAlerta(this, codigo, textoUmbral);
  assert.equal(alerta.destinatario, destinatario);
  assert.ok(alerta.correo_enviado_at, 'La alerta no registra el envío del correo');
  assert.ok(alerta.correo_enviado_at.startsWith(this.hoy));
});

Then('la alerta {string} de {string} figura como pendiente de aviso por correo', async function (textoUmbral, codigo) {
  const alerta = await unaAlerta(this, codigo, textoUmbral);
  assert.equal(alerta.correo_enviado_at, null);
  assert.equal(this.resumenRevision.correos_fallidos, 1);
});
