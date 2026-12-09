// Pasos de HU-004 (fechas de vigencia y vencimiento al registrar) y HU-015
// (modificar documento), contra la API real con la fecha fija del escenario.
// "cambia el <campo> de <documento> a <valor>" está en administracion.steps.js.
const { Given, When, Then } = require('@cucumber/cucumber');
const assert = require('node:assert/strict');
const { ESTADOS, EVENTOS, iso } = require('../support/world');
const { crearDocumento, verDocumento, historial, registrar, renovaciones, dmy } = require('./documentos.steps');
const { editarDocumento, idUsuario } = require('../support/ayudantes');

/** "32/12/2026" → "2026-12-32" sin validar (la API debe rechazarla); "" se envía vacía. */
const fechaCruda = (texto) => (texto ? iso(texto) : '');

const ATRIBUTOS = { 'fecha de vigencia': 'fecha_vigencia', 'fecha de vencimiento': 'fecha_vencimiento' };
const CAMPOS_HISTORIAL = { 'número de póliza': 'numero_poliza', vencimiento: 'fecha_vencimiento' };

/** Alertas del documento (todas), vistas por el Administrador. */
async function alertasDe(mundo, codigo) {
  const token = await mundo.tokenAdministrador();
  await mundo.api('GET', `/alertas?documento_id=${await mundo.idDocumento(codigo)}&solo_pendientes=0&por_pagina=200`, undefined, token);
  assert.equal(mundo.respuesta.status, 200, JSON.stringify(mundo.cuerpo));
  return mundo.cuerpo.data;
}

const umbral = (texto) => Number(texto.replace(/\D/g, ''));

function rechazo(mundo) {
  assert.equal(mundo.respuesta.status, 422, `Se esperaba 422 y la API respondió ${mundo.respuesta.status}: ${JSON.stringify(mundo.cuerpo)}`);
}

// ---------------------------------------------------------------------------
// HU-004 Fechas al registrar
// ---------------------------------------------------------------------------

Given(/^(?:que )?está registrando el documento "([^"]*)" de tipo "([^"]*)" para "([^"]*)"$/, function (codigo, tipo, cliente) {
  this.prepararBase();
  this.fixture('cliente', { nombre: cliente });
  this.borrador = { codigo, tipo, cliente };
});

When('ingresa la vigencia {string} y el vencimiento {string}', function (vigencia, vencimiento) {
  this.borrador.vigencia = fechaCruda(vigencia);
  this.borrador.vencimiento = fechaCruda(vencimiento);
});

When('guarda el documento', async function () {
  this.historialAntes = this.contar('historial_documentos');
  this.alertasAntes = this.contar('alertas');
  await registrar(this, this.borrador);
});

Then('el documento queda registrado con vigencia {string} y vencimiento {string}', function (vigencia, vencimiento) {
  assert.equal(this.respuesta.status, 201, JSON.stringify(this.cuerpo));
  assert.equal(this.documentoActual.fecha_vigencia, iso(vigencia));
  assert.equal(this.documentoActual.fecha_vencimiento, iso(vencimiento));
});

Then('el documento queda registrado con estado {string}', function (estado) {
  assert.equal(this.respuesta.status, 201, JSON.stringify(this.cuerpo));
  assert.equal(this.documentoActual.estado, ESTADOS[estado]);
});

Then('el sistema indica que la fecha de vencimiento debe ser posterior a la de vigencia', function () {
  rechazo(this);
  assert.match(this.cuerpo.errors?.fecha_vencimiento?.[0] ?? '', /posterior a la fecha de vigencia/);
});

Then('el sistema indica que la {string} es obligatoria', function (fecha) {
  rechazo(this);
  assert.match(this.cuerpo.errors?.[ATRIBUTOS[fecha]]?.[0] ?? '', /obligatorio/);
});

Then('el sistema indica que la fecha no es válida', function () {
  rechazo(this);
  const errores = [...(this.cuerpo.errors?.fecha_vigencia ?? []), ...(this.cuerpo.errors?.fecha_vencimiento ?? [])];
  assert.ok(errores.some((e) => /formato AAAA-MM-DD|fecha válida/.test(e)), JSON.stringify(this.cuerpo.errors));
});

Then('no se crea historial ni alertas para {string}', function (codigo) {
  assert.equal(this.ids().documentos[codigo], undefined, `${codigo} existe`);
  assert.equal(this.contar('historial_documentos'), this.historialAntes);
  assert.equal(this.contar('alertas'), this.alertasAntes);
});

// ---------------------------------------------------------------------------
// HU-015 Modificar documento
// ---------------------------------------------------------------------------

Given('que existe el documento {string} de {string} de tipo {string} sin número de póliza', function (codigo, responsable, tipo) {
  crearDocumento(this, { codigo, responsable, tipo, numero_poliza: null });
});

When('corrige las fechas de {string} a vigencia {fecha} y vencimiento {fecha}', async function (codigo, vigencia, vencimiento) {
  await editarDocumento(this, codigo, { fecha_vigencia: vigencia, fecha_vencimiento: vencimiento });
});

When(/^(?:cambia|corrige) el vencimiento de "([^"]*)" (?:de vuelta )?a ([0-9]{2}\/[0-9]{2}\/[0-9]{4})$/, async function (codigo, fecha) {
  await editarDocumento(this, codigo, { fecha_vencimiento: iso(fecha) });
});

When('guarda {string} con el vencimiento {fecha} y otra observación', async function (codigo, fecha) {
  await editarDocumento(this, codigo, { fecha_vencimiento: fecha, observaciones: 'Otra observación' });
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
});

When('intenta modificar {string}', async function (codigo) {
  await editarDocumento(this, codigo, { observaciones: 'Intento de modificación' });
});

When('edita {string}', async function (codigo) {
  this.codigoActual = codigo;
  await this.api('GET', `/documentos/${await this.idDocumento(codigo)}`, undefined, this.tokenActual);
  assert.equal(this.respuesta.status, 200);
  this.documentoActual = this.cuerpo.data;
});

Then('el sistema rechaza la modificación', function () {
  rechazo(this);
});

Then('{string} queda con el número de póliza {string}', async function (codigo, numero) {
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
  assert.equal((await verDocumento(this, codigo)).numero_poliza, numero);
});

Then('el historial de {string} registra una {string} del campo {string} de {string} a {string} por {string}', async function (codigo, evento, campo, anterior, nuevo, usuario) {
  const ev = (await historial(this, codigo)).find((e) => e.evento === EVENTOS[evento]);
  assert.ok(ev, `No hay evento ${evento}`);
  assert.equal(ev.usuario, usuario);
  assert.deepEqual(ev.detalle.campos.find((c) => c.campo === CAMPOS_HISTORIAL[campo]), {
    campo: CAMPOS_HISTORIAL[campo], anterior, nuevo,
  });
});

Then('el historial de {string} registra la {string} por {string}', async function (codigo, evento, usuario) {
  const ev = (await historial(this, codigo)).find((e) => e.evento === EVENTOS[evento]);
  assert.ok(ev, `No hay evento ${evento}`);
  assert.equal(ev.usuario, usuario);
});

Then('el historial de {string} registra una {string} del vencimiento de {fecha} a {fecha}', async function (codigo, evento, anterior, nuevo) {
  const ev = (await historial(this, codigo)).find((e) => e.evento === EVENTOS[evento]);
  assert.ok(ev, `No hay evento ${evento}`);
  assert.deepEqual(ev.detalle.campos.find((c) => c.campo === 'fecha_vencimiento'), {
    campo: 'fecha_vencimiento', anterior, nuevo,
  });
});

Then('el estado y el responsable se muestran pero no se pueden modificar', async function () {
  const antes = this.documentoActual;
  assert.ok(antes.estado && antes.responsable, 'La edición no muestra el estado o el responsable');
  // El formulario no los envía; si se fuerzan, la API los ignora (DocumentoController@update).
  await this.api('PUT', `/documentos/${antes.id}`, {
    estado: 'VENCIDO', responsable_id: idUsuario(this, 'Luis Gómez'),
  }, this.tokenActual);
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
  const despues = await verDocumento(this, this.codigoActual);
  assert.equal(despues.estado, antes.estado);
  assert.equal(despues.responsable_id, antes.responsable_id);
});

Then('la alerta {string} del ciclo {fecha} queda {string} y se conserva', async function (textoUmbral, ciclo, estado) {
  const alerta = (await alertasDe(this, this.codigoActual))
    .find((a) => a.umbral === umbral(textoUmbral) && a.fecha_vencimiento_ciclo === ciclo);
  assert.ok(alerta, `La alerta ${textoUmbral} del ciclo ${ciclo} ya no existe`);
  assert.equal(alerta.estado, ESTADOS[estado]);
});

Then('no se registra ninguna renovación de {string}', async function (codigo) {
  assert.deepEqual(await renovaciones(this, codigo), []);
});

Then('cuando hoy es {fecha} y se generan las alertas, existe una alerta {string} de {string} para el ciclo {fecha}', async function (hoy, textoUmbral, codigo, ciclo) {
  this.fijarHoy(dmy(hoy));
  this.resumenRevision = JSON.parse(this.fixture('revision', {}));
  const alerta = (await alertasDe(this, codigo))
    .find((a) => a.umbral === umbral(textoUmbral) && a.fecha_vencimiento_ciclo === ciclo);
  assert.ok(alerta, `No existe la alerta ${textoUmbral} del ciclo ${ciclo}`);
  assert.equal(alerta.estado, 'ACTIVA');
});

Then('la alerta {string} sigue pendiente', async function (textoUmbral) {
  const alertas = (await alertasDe(this, this.codigoActual)).filter((a) => a.umbral === umbral(textoUmbral));
  assert.equal(alertas.length, 1);
  assert.equal(alertas[0].estado, 'ACTIVA');
  assert.equal(alertas[0].pendiente, true);
});

Then('{string} sigue teniendo una sola alerta {string} en ese ciclo', async function (codigo, textoUmbral) {
  const { fecha_vencimiento: ciclo } = await verDocumento(this, codigo);
  const alertas = (await alertasDe(this, codigo))
    .filter((a) => a.umbral === umbral(textoUmbral) && a.fecha_vencimiento_ciclo === ciclo);
  assert.equal(alertas.length, 1, JSON.stringify(alertas));
});

Given('que {string} tiene la alerta {string} invalidada del ciclo con vencimiento {fecha}', function (codigo, textoUmbral, ciclo) {
  this.codigoActual = codigo;
  this.cicloActual = ciclo;
  this.fixture('alerta', { codigo, umbral: umbral(textoUmbral), ciclo, estado: 'INVALIDADA' });
});

Given('su vencimiento actual es {fecha}', function (vencimiento) {
  this.fixture('vencimiento', { codigo: this.codigoActual, vencimiento });
});

When('hoy es {fecha} y se generan las alertas', function (hoy) {
  this.fijarHoy(dmy(hoy));
  this.resumenRevision = JSON.parse(this.fixture('revision', {}));
});

Then('existe una alerta {string} pendiente de {string} para el ciclo {fecha}', async function (textoUmbral, codigo, ciclo) {
  const alertas = (await alertasDe(this, codigo))
    .filter((a) => a.umbral === umbral(textoUmbral) && a.fecha_vencimiento_ciclo === ciclo && a.estado === 'ACTIVA');
  assert.equal(alertas.length, 1, JSON.stringify(alertas));
  assert.equal(alertas[0].pendiente, true);
});

Then('se conserva la alerta {string} invalidada de ese mismo ciclo', async function (textoUmbral) {
  const alertas = (await alertasDe(this, this.codigoActual))
    .filter((a) => a.umbral === umbral(textoUmbral) && a.fecha_vencimiento_ciclo === this.cicloActual && a.estado === 'INVALIDADA');
  assert.equal(alertas.length, 1, JSON.stringify(alertas));
});
