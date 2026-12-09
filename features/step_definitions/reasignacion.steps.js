// Pasos de HU-013 (reasignar el responsable de un documento), individual y
// masiva (SOL-13), contra la API real.
const { Given, When, Then } = require('@cucumber/cucumber');
const assert = require('node:assert/strict');
const { codigos, idUsuario } = require('../support/ayudantes');
const { crearDocumento, verDocumento, historial } = require('./documentos.steps');

async function reasignar(mundo, codigo, nuevo, token = mundo.tokenActual) {
  mundo.codigoActual = codigo;
  await mundo.api('PATCH', `/documentos/${await mundo.idDocumento(codigo)}/responsable`, {
    responsable_id: idUsuario(mundo, nuevo),
  }, token);
}

/** Códigos de los documentos que ve un usuario en su consulta. */
async function documentosQueVe(mundo, usuario) {
  const token = await mundo.iniciarSesion(usuario);
  await mundo.api('GET', '/documentos?por_pagina=200', undefined, token);
  assert.equal(mundo.respuesta.status, 200);
  return mundo.cuerpo.data.map((d) => d.codigo);
}

async function responsableDe(mundo, codigo) {
  return (await verDocumento(mundo, codigo)).responsable.nombre_completo;
}

// ---------------------------------------------------------------------------
// Datos
// ---------------------------------------------------------------------------

Given('que {string} tiene la alerta {string} pendiente del ciclo actual, dirigida a {string}', function (codigo, textoUmbral, destinatario) {
  this.codigoActual = codigo;
  this.fixture('alerta', { codigo, umbral: Number(textoUmbral.replace(/\D/g, '')), destinatario: this.correo(destinatario) });
});

Given('que {string} tiene alertas dirigidas a {string}', function (codigo, destinatario) {
  this.codigoActual = codigo;
  for (const u of [30, 15]) this.fixture('alerta', { codigo, umbral: u, destinatario: this.correo(destinatario) });
});

Given('{string} reasignó {string} a {string}', async function (administrador, codigo, nuevo) {
  await reasignar(this, codigo, nuevo, await this.iniciarSesion(administrador));
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
});

// "que "Ana Pérez" tiene asignados "DOC-0001", "DOC-0002" y "DOC-0003"": crea los que falten.
Given(/^que "([^"]*)" tiene asignados (.+)$/, function (responsable, lista) {
  this.asignados = codigos(lista);
  const existentes = this.ids().documentos;
  for (const codigo of this.asignados) {
    if (!existentes[codigo]) crearDocumento(this, { codigo, responsable });
  }
});

// ---------------------------------------------------------------------------
// Acciones
// ---------------------------------------------------------------------------

When(/^(?:intenta )?reasignar? "([^"]*)" a "([^"]*)"$/, async function (codigo, nuevo) {
  await reasignar(this, codigo, nuevo);
});

When('consulta los responsables disponibles para {string}', async function (codigo) {
  const documento = await verDocumento(this, codigo);
  await this.api('GET', '/catalogos', undefined, this.tokenActual);
  assert.equal(this.respuesta.status, 200);
  // Igual que la pantalla de reasignación (DocumentoDetallePage.vue): SEG activos distintos del actual.
  this.disponibles = this.cuerpo.responsables
    .filter((r) => r.estado === 'ACTIVO' && r.id !== documento.responsable_id)
    .map((r) => r.nombre_completo);
});

When('{string} consulta sus alertas', async function (usuario) {
  await this.api('GET', '/alertas?por_pagina=200', undefined, await this.iniciarSesion(usuario));
  assert.equal(this.respuesta.status, 200);
  this.panel = this.cuerpo.data;
});

When('reasigna todos los documentos de {string} a {string}', async function (origen, destino) {
  await this.api('POST', '/documentos/reasignacion-masiva', {
    origen_id: idUsuario(this, origen),
    responsable_id: idUsuario(this, destino),
  }, this.tokenActual);
  this.origenMasiva = origen;
});

// ---------------------------------------------------------------------------
// Resultados
// ---------------------------------------------------------------------------

Then(/^el responsable de "([^"]*)" (?:es|sigue siendo) "([^"]*)"$/, async function (codigo, nombre) {
  assert.equal(await responsableDe(this, codigo), nombre);
});

Then('{string} aparece en los documentos de {string}', async function (codigo, usuario) {
  assert.ok((await documentosQueVe(this, usuario)).includes(codigo), `${usuario} no ve ${codigo}`);
});

Then('{string} ya no aparece en los documentos de {string}', async function (codigo, usuario) {
  assert.equal((await documentosQueVe(this, usuario)).includes(codigo), false, `${usuario} todavía ve ${codigo}`);
});

Then('la lista no incluye a {string} ni a {string}', function (a, b) {
  assert.equal(this.disponibles.includes(a), false, `${a} está en la lista`);
  assert.equal(this.disponibles.includes(b), false, `${b} está en la lista`);
});

Then('la lista incluye a {string}', function (nombre) {
  assert.ok(this.disponibles.includes(nombre), `${nombre} no está en la lista: ${this.disponibles}`);
});

Then('el sistema rechaza la reasignación', function () {
  assert.equal(this.respuesta.status, 422, JSON.stringify(this.cuerpo));
  assert.equal(this.cuerpo.codigo, 'MISMO_RESPONSABLE');
});

Then('no se registra ningún evento de reasignación', async function () {
  const eventos = await historial(this, this.codigoActual);
  assert.equal(eventos.some((e) => e.evento === 'REASIGNACION'), false);
});

Then('el historial de {string} registra el evento {string} con responsable anterior {string}, nuevo {string}, usuario {string} y la fecha', async function (codigo, evento, anterior, nuevo, usuario) {
  const ev = (await historial(this, codigo)).find((e) => e.evento === 'REASIGNACION');
  assert.ok(ev, `No hay evento ${evento}`);
  assert.equal(ev.responsable_anterior, anterior);
  assert.equal(ev.responsable_nuevo, nuevo);
  assert.equal(ev.usuario, usuario);
  assert.ok(ev.created_at, 'El evento no tiene fecha');
});

Then('el historial de {string} conserva que el responsable anterior era {string}', async function (codigo, anterior) {
  const ev = (await historial(this, codigo)).find((e) => e.evento === 'REASIGNACION');
  assert.ok(ev, 'No hay evento de reasignación');
  assert.equal(ev.responsable_anterior, anterior);
});

Then('no ve ninguna alerta de {string}', function (codigo) {
  assert.deepEqual(this.panel.filter((a) => a.documento.codigo === codigo), []);
});

Then('los {int} documentos quedan asignados a {string}', async function (cantidad, nombre) {
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
  assert.equal(this.cuerpo.reasignados, cantidad);
  for (const codigo of this.asignados) assert.equal(await responsableDe(this, codigo), nombre);
});

Then('cada documento registra su evento {string} en el historial', async function (_evento) {
  for (const codigo of this.asignados) {
    const eventos = (await historial(this, codigo)).filter((e) => e.evento === 'REASIGNACION');
    assert.equal(eventos.length, 1, `${codigo}: ${JSON.stringify(eventos)}`);
  }
});

Then('{string} ya puede ser desactivada', async function (nombre) {
  await this.api('PATCH', `/usuarios/${idUsuario(this, nombre)}/desactivar`, undefined, this.tokenActual);
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
  assert.equal(this.cuerpo.data.estado, 'INACTIVO');
});

Then('el sistema rechaza la operación porque el destino no es Personal de seguros activo', function () {
  assert.equal(this.respuesta.status, 422, JSON.stringify(this.cuerpo));
  assert.equal(this.cuerpo.codigo, 'RESPONSABLE_INVALIDO');
  assert.match(this.cuerpo.message, /Personal de seguros activo/);
});

Then(/^((?:"[^"]*"(?:, | y )?)+) siguen asignados a "([^"]*)"$/, async function (lista, nombre) {
  for (const codigo of codigos(lista)) assert.equal(await responsableDe(this, codigo), nombre);
});
