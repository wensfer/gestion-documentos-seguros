// Pasos de HU-011 (generar reportes), contra la API real con la fecha fija del
// escenario. Los reportes se ven en pantalla (ReportesPage.vue); la exportación a
// Excel/PDF no forma parte de la primera versión (SOL-14).
const { Given, When, Then } = require('@cucumber/cucumber');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { ESTADOS, iso } = require('../support/world');
const { crearDocumento, sumarDias } = require('./documentos.steps');

const TIPOS = {
  'General de documentos': 'general',
  'Documentos vigentes': 'vigentes',
  'Próximos a vencer': 'proximos',
  'Documentos vencidos': 'vencidos',
  Renovaciones: 'renovaciones',
  'Por responsable': 'por_responsable',
  'Por cliente': 'por_cliente',
};

/** Días hasta el vencimiento con los que cada estado queda calculado así. */
const DIAS_POR_ESTADO = { Vigente: 200, 'Próximo a vencer': 20, Vencido: -10 };

const pantallaReportes = () => fs.readFileSync(
  path.join(__dirname, '..', '..', 'src', 'frontend', 'src', 'pages', 'ReportesPage.vue'), 'utf8',
);

/** "15/11/2025 – 15/11/2026" → ['2025-11-15', '2026-11-15'] */
const periodo = (texto) => texto.split(/\s*[–-]\s*/).map((f) => iso(f.trim()));

// ---------------------------------------------------------------------------
// Datos
// ---------------------------------------------------------------------------

Given('existen {int} documentos distribuidos así:', function (total, tabla) {
  this.prepararBase();
  let n = 0;
  for (const fila of tabla.hashes()) {
    for (const estado of Object.keys(DIAS_POR_ESTADO)) {
      for (let i = 0; i < Number(fila[estado]); i++) {
        n++;
        crearDocumento(this, {
          codigo: `DOC-11${String(n).padStart(2, '0')}`,
          responsable: fila.responsable,
          cliente: fila.cliente,
          vencimiento: sumarDias(this.hoy, DIAS_POR_ESTADO[estado] + i),
        });
      }
    }
  }
  assert.equal(n, total, 'La tabla no suma el total indicado');
});

Given('que existen las renovaciones:', function (tabla) {
  this.renovacionesEsperadas = {};
  for (const f of tabla.hashes()) {
    const anteriores = periodo(f['fechas anteriores']);
    const nuevas = periodo(f['nuevas fechas']);
    crearDocumento(this, {
      codigo: f.documento, responsable: f.usuario, vigencia: nuevas[0], vencimiento: nuevas[1],
    });
    this.fixture('renovacion', {
      codigo: f.documento, anteriores, nuevas, usuario: this.correo(f.usuario), fecha: iso(f['fecha de renovación']),
    });
    this.renovacionesEsperadas[f.documento] = { anteriores, nuevas, usuario: f.usuario };
  }
});

// ---------------------------------------------------------------------------
// Acciones
// ---------------------------------------------------------------------------

When(/^(?:intenta )?generar? el reporte "([^"]*)"(?: desde ([0-9]{2}\/[0-9]{2}\/[0-9]{4}) hasta ([0-9]{2}\/[0-9]{2}\/[0-9]{4}))?(?: para "([^"]*)")?(?: filtrando por el tipo "([^"]*)")?$/, async function (nombre, desde, hasta, cliente, tipo) {
  const filtros = {};
  if (desde) filtros.desde = iso(desde);
  if (hasta) filtros.hasta = iso(hasta);
  if (cliente) filtros.cliente_id = this.ids().clientes[cliente];
  if (tipo) {
    // El tipo existe en el catálogo pero no tiene documentos.
    this.fixture('tipos', [{ tipo, requiere: false, estado: 'Activo' }]);
    filtros.tipo_documento_id = this.ids().tipos[tipo];
  }
  await this.api('GET', `/reportes/${TIPOS[nombre]}?${new URLSearchParams(filtros)}`, undefined, this.tokenActual);
  this.reporte = this.respuesta.status === 200 ? this.cuerpo : null;
});

// ---------------------------------------------------------------------------
// Resultados
// ---------------------------------------------------------------------------

function documentosDelReporte(mundo) {
  assert.equal(mundo.respuesta.status, 200, JSON.stringify(mundo.cuerpo));
  return mundo.reporte.documentos ?? mundo.reporte.grupos.flatMap((g) => g.documentos);
}

Then('ve los {int} documentos con su estado', function (cantidad) {
  const documentos = documentosDelReporte(this);
  assert.equal(this.reporte.total, cantidad);
  assert.equal(documentos.length, cantidad);
  for (const d of documentos) assert.ok(Object.values(ESTADOS).includes(d.estado), `${d.codigo} sin estado`);
});

Then('ve los totales: {int} {string}, {int} {string} y {int} {string}', function (n1, e1, n2, e2, n3, e3) {
  assert.deepEqual(this.reporte.por_estado, { [ESTADOS[e1]]: n1, [ESTADOS[e2]]: n2, [ESTADOS[e3]]: n3 });
});

Then('ve {int} documentos, todos con estado {string}', function (cantidad, estado) {
  const documentos = documentosDelReporte(this);
  assert.equal(documentos.length, cantidad);
  assert.ok(documentos.every((d) => d.estado === ESTADOS[estado]), JSON.stringify(documentos.map((d) => d.estado)));
});

Then('ve {int} documentos con su estado', function (cantidad) {
  const documentos = documentosDelReporte(this);
  assert.equal(this.reporte.total, cantidad);
  assert.ok(documentos.every((d) => d.estado));
});

Then('ve solo las renovaciones de {string} y {string}', function (doc1, doc2) {
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
  assert.deepEqual(this.reporte.renovaciones.map((r) => r.documento.codigo).sort(), [doc1, doc2].sort());
});

Then('cada una muestra el documento, las fechas anteriores, las nuevas fechas y el usuario', function () {
  for (const r of this.reporte.renovaciones) {
    const esperada = this.renovacionesEsperadas[r.documento.codigo];
    assert.deepEqual([r.fecha_vigencia_anterior, r.fecha_vencimiento_anterior], esperada.anteriores);
    assert.deepEqual([r.fecha_vigencia_nueva, r.fecha_vencimiento_nueva], esperada.nuevas);
    assert.equal(r.usuario, esperada.usuario);
  }
});

Then('ve los documentos agrupados: {string} con {int} y {string} con {int}, cada uno con su estado', function (r1, n1, r2, n2) {
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
  const grupos = Object.fromEntries(this.reporte.grupos.map((g) => [g.nombre, g]));
  assert.deepEqual(Object.keys(grupos).sort(), [r1, r2].sort());
  assert.equal(grupos[r1].total, n1);
  assert.equal(grupos[r2].total, n2);
  for (const g of this.reporte.grupos) {
    assert.ok(g.por_estado, `${g.nombre} sin totales por estado`);
    assert.ok(g.documentos.every((d) => d.estado));
  }
});

Then('el sistema indica que no hay documentos para los criterios', function () {
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
  assert.equal(this.reporte.total, 0);
  assert.ok(pantallaReportes().includes('No hay documentos para los criterios seleccionados.'));
});

Then('el reporte se muestra en pantalla con el total de registros y la fecha de generación', function () {
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
  assert.match(this.respuesta.headers.get('content-type'), /application\/json/);
  assert.equal(typeof this.reporte.total, 'number');
  assert.ok(this.reporte.generado_en.startsWith(this.hoy), this.reporte.generado_en);
});

Then('no se ofrece la exportación a Excel ni a PDF', async function () {
  // Ni la API tiene una ruta de exportación...
  for (const ruta of ['/reportes/general/excel', '/reportes/general/pdf', '/reportes/general/exportar']) {
    await this.api('GET', ruta, undefined, this.tokenActual);
    assert.equal(this.respuesta.status, 404, `${ruta} respondió ${this.respuesta.status}`);
  }
  // ...ni la pantalla un botón para exportar (solo "Imprimir").
  const pantalla = pantallaReportes();
  assert.doesNotMatch(pantalla, /label="[^"]*(Excel|PDF|Exportar)[^"]*"/i);
  assert.match(pantalla, /label="Imprimir"/);
});
