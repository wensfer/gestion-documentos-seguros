// Pasos de HU-014 (gestionar tipos de documento), contra la API real.
const { Given, When, Then } = require('@cucumber/cucumber');
const assert = require('node:assert/strict');
const { idTipo } = require('../support/ayudantes');
const { crearDocumento, registrar, sumarDias } = require('./documentos.steps');

async function tipos(mundo) {
  const token = await mundo.tokenAdministrador();
  const respuesta = mundo.respuesta;
  const cuerpo = mundo.cuerpo;
  await mundo.api('GET', '/tipos-documento', undefined, token);
  assert.equal(mundo.respuesta.status, 200, JSON.stringify(mundo.cuerpo));
  const lista = mundo.cuerpo.data;
  mundo.respuesta = respuesta;
  mundo.cuerpo = cuerpo;
  return lista;
}

async function crearTipo(mundo, cuerpo) {
  mundo.tiposAntes = (await tipos(mundo)).length;
  await mundo.api('POST', '/tipos-documento', cuerpo, mundo.tokenActual);
}

/** Tipo tal como lo recibe el formulario de registro de un documento (catálogo del SEG). */
async function tipoEnRegistro(mundo, nombre) {
  const token = await mundo.iniciarSesion('Ana Pérez');
  await mundo.api('GET', '/catalogos', undefined, token);
  assert.equal(mundo.respuesta.status, 200);
  return mundo.cuerpo.tipos_documento.find((t) => t.nombre === nombre);
}

// ---------------------------------------------------------------------------
// Datos
// ---------------------------------------------------------------------------

Given('que existe el tipo {string} que requiere número de póliza', function (nombre) {
  this.prepararBase();
  this.fixture('tipos', [{ tipo: nombre, requiere: true, estado: 'Activo' }]);
});

Given('que existe el tipo {string} con el documento {string}', function (nombre, codigo) {
  this.prepararBase();
  this.fixture('tipos', [{ tipo: nombre, requiere: true, estado: 'Activo' }]);
  crearDocumento(this, { codigo, tipo: nombre });
});

Given('que el tipo {string} está inactivo', function (nombre) {
  this.prepararBase();
  this.fixture('tipos', [{ tipo: nombre, requiere: true, estado: 'Inactivo' }]);
});

// ---------------------------------------------------------------------------
// Acciones
// ---------------------------------------------------------------------------

When('consulta los tipos de documento', async function () {
  await this.api('GET', '/tipos-documento', undefined, this.tokenActual);
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
  this.tipos = this.cuerpo.data;
});

When('crea el tipo {string} que requiere número de póliza', async function (nombre) {
  await crearTipo(this, { nombre, requiere_numero_poliza: true });
  this.tipoActual = nombre;
});

When('crea el tipo {string}', async function (nombre) {
  await crearTipo(this, { nombre, requiere_numero_poliza: false });
});

When('crea un tipo de documento sin nombre', async function () {
  await crearTipo(this, { nombre: '', requiere_numero_poliza: false });
});

When('intenta crear un tipo de documento', async function () {
  await crearTipo(this, { nombre: 'Endoso', requiere_numero_poliza: true });
});

When('cambia {string} para que no requiera número de póliza', async function (nombre) {
  await this.api('PUT', `/tipos-documento/${idTipo(this, nombre)}`, { nombre, requiere_numero_poliza: false }, this.tokenActual);
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
});

When(/^(desactiva|activa) el tipo "([^"]*)"$/, async function (accion, nombre) {
  await this.api('PATCH', `/tipos-documento/${idTipo(this, nombre)}/${accion}r`, undefined, this.tokenActual);
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
});

// ---------------------------------------------------------------------------
// Resultados
// ---------------------------------------------------------------------------

Then('existen los tipos activos:', function (tabla) {
  for (const fila of tabla.hashes()) {
    const tipo = this.tipos.find((t) => t.nombre === fila.tipo);
    assert.ok(tipo, `No existe el tipo ${fila.tipo}`);
    assert.equal(tipo.estado, 'ACTIVO');
    assert.equal(Boolean(tipo.requiere_numero_poliza), /^s[ií]$/i.test(fila['requiere número de póliza']), fila.tipo);
  }
});

Then('el tipo {string} queda en estado {string}', function (nombre, estado) {
  assert.equal(this.respuesta.status, 201, JSON.stringify(this.cuerpo));
  assert.equal(this.cuerpo.data.nombre, nombre);
  assert.equal(this.cuerpo.data.estado, estado.toUpperCase());
});

Then(/^"([^"]*)" (?:está|vuelve a estar) disponible al registrar un documento$/, async function (nombre) {
  const tipo = await tipoEnRegistro(this, nombre);
  assert.ok(tipo && tipo.estado === 'ACTIVO', `${nombre} no se ofrece al registrar un documento`);
});

Then('{string} no está disponible al registrar un documento', async function (nombre) {
  const tipo = await tipoEnRegistro(this, nombre);
  assert.ok(!tipo || tipo.estado !== 'ACTIVO', `${nombre} sigue disponible`);
});

Then('el sistema indica que el nombre es obligatorio', function () {
  assert.equal(this.respuesta.status, 422, JSON.stringify(this.cuerpo));
  assert.match(this.cuerpo.errors?.nombre?.[0] ?? '', /obligatorio/);
});

Then('no se crea el tipo', async function () {
  assert.equal((await tipos(this)).length, this.tiposAntes);
});

Then('el sistema rechaza el registro por nombre duplicado', async function () {
  assert.equal(this.respuesta.status, 422, JSON.stringify(this.cuerpo));
  assert.match(this.cuerpo.errors?.nombre?.[0] ?? '', /Ya existe un tipo de documento con ese nombre/);
  assert.equal((await tipos(this)).length, this.tiposAntes);
});

Then('un nuevo documento de tipo {string} se puede registrar sin número de póliza', async function (tipo) {
  this.prepararBase();
  this.fixture('cliente', { nombre: 'Transportes Andes S.R.L.' });
  const hoy = new Date().toISOString().slice(0, 10);
  this.hoy = hoy;
  this.usuarioActual = 'Marta Rojas';
  await registrar(this, {
    codigo: 'DOC-0901', tipo, sinPoliza: true, vigencia: hoy, vencimiento: sumarDias(hoy, 365),
  });
  assert.equal(this.respuesta.status, 201, JSON.stringify(this.cuerpo));
  assert.equal(this.cuerpo.data.numero_poliza, null);
});

Then('{string} conserva el tipo {string}', async function (codigo, tipo) {
  const token = await this.tokenAdministrador();
  await this.api('GET', `/documentos/${await this.idDocumento(codigo)}`, undefined, token);
  assert.equal(this.cuerpo.data.tipo_documento.nombre, tipo);
});
