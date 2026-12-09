// Pasos de la búsqueda rápida (HU-005 CA-09) y del panel de inicio (HU-019),
// ejecutados contra la API real con la fecha fija del escenario.
const { When, Then } = require('@cucumber/cucumber');
const assert = require('node:assert/strict');

/** "DOC-0003, DOC-0004" → ['DOC-0003', 'DOC-0004'] */
const lista = (texto) => texto.split(',').map((c) => c.trim()).filter(Boolean);

// ---------------------------------------------------------------------------
// HU-005 Búsqueda rápida
// ---------------------------------------------------------------------------

When('busca {string}', async function (texto) {
  await this.api('GET', `/documentos?buscar=${encodeURIComponent(texto)}&por_pagina=100`, undefined, this.tokenActual);
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
  this.consulta = this.cuerpo.data;
});

Then('obtiene solo los documentos {string}', function (codigos) {
  assert.deepEqual(this.consulta.map((d) => d.codigo).sort(), lista(codigos).sort());
});

// ---------------------------------------------------------------------------
// HU-019 Panel de inicio
// ---------------------------------------------------------------------------

const CONTADORES = {
  Vigentes: 'VIGENTE',
  'Próximos a vencer': 'PROXIMO_A_VENCER',
  Vencidos: 'VENCIDO',
};

When('abre el panel de inicio', async function () {
  await this.api('GET', '/resumen', undefined, this.tokenActual);
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
  this.panel = this.cuerpo;
});

Then('ve los contadores:', function (tabla) {
  for (const [texto, valor] of Object.entries(tabla.rowsHash())) {
    assert.equal(this.panel.documentos[CONTADORES[texto]], Number(valor), `Contador "${texto}"`);
  }
});

Then('la lista de documentos que vencen esta semana es {string}', function (codigos) {
  // El orden importa: primero el que vence antes.
  assert.deepEqual(this.panel.vencen_esta_semana.map((d) => d.codigo), lista(codigos));
});

Then('cada documento de la lista muestra su responsable', function () {
  for (const d of this.panel.vencen_esta_semana) {
    assert.ok(d.responsable, `${d.codigo} no muestra el responsable`);
  }
  const porCodigo = Object.fromEntries(this.panel.vencen_esta_semana.map((d) => [d.codigo, d.responsable]));
  assert.equal(porCodigo['DOC-0704'], 'Luis Gómez');
});
