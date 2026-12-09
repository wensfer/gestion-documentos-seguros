// Pasos de HU-007 (identificar documentos próximos a vencer): la revisión diaria
// (RevisionVencimientosService) con la fecha fija del escenario. "Identificar un
// umbral" es que la revisión genere la alerta de ese umbral para el ciclo actual.
const { Given, When, Then } = require('@cucumber/cucumber');
const assert = require('node:assert/strict');
const { ESTADOS } = require('../support/world');
const { crearDocumento } = require('./documentos.steps');

/** "ALERT-15" → 15. */
const umbral = (texto) => Number(texto.replace(/\D/g, ''));

/** Alertas del documento (todas), vistas por el Administrador. */
async function alertasDe(mundo, codigo) {
  const token = await mundo.tokenAdministrador();
  await mundo.api('GET', `/alertas?documento_id=${await mundo.idDocumento(codigo)}&solo_pendientes=0&por_pagina=200`, undefined, token);
  assert.equal(mundo.respuesta.status, 200, JSON.stringify(mundo.cuerpo));
  return mundo.cuerpo.data;
}

function ejecutarRevision(mundo) {
  mundo.resumenRevision = JSON.parse(mundo.fixture('revision', { fallan: mundo.documentosQueFallan ?? [] }));
}

function crearAlerta(mundo, codigo, textoUmbral, extra = {}) {
  mundo.fixture('alerta', { codigo, umbral: umbral(textoUmbral), ...extra });
}

// ---------------------------------------------------------------------------
// Datos
// ---------------------------------------------------------------------------

Given('el responsable de los documentos es {string}', function (nombre) {
  // crearDocumento asigna por defecto a "Ana Pérez"; aquí se deja explícito.
  assert.equal(nombre, 'Ana Pérez');
  this.correo(nombre);
});

Given('su ciclo actual tiene las alertas {string}', function (lista) {
  this.alertasPrevias = 0;
  if (lista === 'ninguna') return;
  for (const texto of lista.split(',')) {
    crearAlerta(this, this.codigoActual, texto.trim());
    this.alertasPrevias++;
  }
});

Given('que existen los documentos {string} y {string} con vencimiento {fecha}', function (doc1, doc2, vencimiento) {
  crearDocumento(this, { codigo: doc1, vencimiento });
  crearDocumento(this, { codigo: doc2, vencimiento });
});

Given('{string} tiene datos inválidos', function (codigo) {
  this.documentosQueFallan = [...(this.documentosQueFallan ?? []), codigo];
});

Given('que existe el documento {string} con vencimiento {fecha} y la alerta {string} de su ciclo', function (codigo, vencimiento, textoUmbral) {
  crearDocumento(this, { codigo, vencimiento });
  crearAlerta(this, codigo, textoUmbral);
});

Given('la revisión diaria no se ejecutó el {fecha}, cuando le quedaban {int} días', async function (fecha, dias) {
  // No hay nada que ejecutar: se comprueba que ese umbral quedó sin alerta.
  const alertas = await alertasDe(this, this.codigoActual);
  assert.equal(alertas.some((a) => a.umbral === dias), false, `Ya existe la alerta de ${dias} días`);
  this.fechaOmitida = fecha;
});

Given('que existe el documento {string} con vencimiento {fecha} y sin alertas en su ciclo', function (codigo, vencimiento) {
  crearDocumento(this, { codigo, vencimiento });
});

Given('que el documento {string} venció el {fecha} sin que se generara {string}', function (codigo, vencimiento, _umbral) {
  // Se guarda como "Próximo a vencer" (el estado del día anterior) y sin alertas.
  crearDocumento(this, { codigo, vencimiento, estado: ESTADOS['Próximo a vencer'] });
});

// ---------------------------------------------------------------------------
// Acciones
// ---------------------------------------------------------------------------

When('se ejecuta la revisión diaria del {fecha}', function (fecha) {
  this.fijarHoy(fecha.split('-').reverse().join('/'));
  ejecutarRevision(this);
});

When('se ejecuta de nuevo el mismo día', function () {
  ejecutarRevision(this);
});

// ---------------------------------------------------------------------------
// Resultados
// ---------------------------------------------------------------------------

Then(/^se identifica (?:solo )?el umbral "([^"]*)" para "([^"]*)"(?: una sola vez)?$/, async function (textoUmbral, codigo) {
  this.codigoActual = codigo;
  const alertas = await alertasDe(this, codigo);
  const delUmbral = alertas.filter((a) => a.umbral === umbral(textoUmbral));
  assert.equal(delUmbral.length, 1, `Alertas ${textoUmbral} de ${codigo}: ${JSON.stringify(alertas)}`);
  assert.equal(delUmbral[0].estado, 'ACTIVA');
});

Then('no se identifica {string}', async function (textoUmbral) {
  const alertas = await alertasDe(this, this.codigoActual);
  assert.equal(alertas.some((a) => a.umbral === umbral(textoUmbral)), false, `Se generó ${textoUmbral}`);
});

Then(/^no se identifica ningún umbral(?: nuevo)? para "([^"]*)"$/, async function (codigo) {
  const alertas = await alertasDe(this, codigo);
  assert.equal(alertas.length, this.alertasPrevias ?? 0, `Alertas de ${codigo}: ${JSON.stringify(alertas)}`);
  assert.equal(this.resumenRevision.alertas_generadas, 0);
});

Then('{string} se omite', async function (codigo) {
  assert.deepEqual(this.resumenRevision.omitidos, [codigo]);
  assert.deepEqual(await alertasDe(this, codigo), []);
});
