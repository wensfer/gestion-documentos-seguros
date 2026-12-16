// Pasos de HU-017 (digitalización de documentos) ejecutados contra la API real.
const { Given, When, Then } = require('@cucumber/cucumber');
const assert = require('node:assert/strict');
const crypto = require('node:crypto');

const PNG_1X1 = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==', 'base64');

/** Contenido de prueba con la firma real de cada formato; distinto para cada nombre. */
function contenido(nombre, kb) {
  const ext = nombre.split('.').pop().toLowerCase();
  const marca = Buffer.from(`\n% ${nombre}\n`);
  let base;
  if (ext === 'pdf') base = Buffer.concat([Buffer.from('%PDF-1.4\n1 0 obj\n<<>>\nendobj\n'), marca, Buffer.from('trailer\n<<>>\n%%EOF\n')]);
  else if (ext === 'jpg' || ext === 'jpeg') base = Buffer.concat([Buffer.from([0xFF, 0xD8, 0xFF, 0xE0, 0x00, 0x10, 0x4A, 0x46, 0x49, 0x46, 0x00, 0x01, 0x01, 0x00, 0x00, 0x01, 0x00, 0x01, 0x00, 0x00]), marca, Buffer.from([0xFF, 0xD9])]);
  else if (ext === 'png') base = Buffer.concat([PNG_1X1, marca]);
  else base = Buffer.concat([Buffer.from('PK\u0003\u0004'), marca]); // .docx (ZIP)
  if (kb && base.length < kb * 1024) base = Buffer.concat([base, Buffer.alloc(kb * 1024 - base.length, 0x20)]);
  return base;
}

function iniciarSesion(mundo, usuario) {
  // Acepta el correo o el nombre de la tabla de Antecedentes ("Ana Pérez").
  return mundo.iniciarSesion(usuario);
}

async function subir(mundo, nombre, codigo, { kb, descripcion, bytes } = {}) {
  const datos = bytes ?? contenido(nombre, kb);
  mundo.ultimoContenido = datos;
  const formulario = new FormData();
  formulario.append('archivo', new Blob([datos]), nombre);
  if (descripcion) formulario.append('descripcion', descripcion);
  await mundo.solicitudCruda('POST', `/documentos/${mundo.documentos[codigo]}/archivos`, { formulario, token: mundo.tokenActual });
}

async function copias(mundo, codigo) {
  const token = await iniciarSesion(mundo, 'admin@aseguradora.com');
  await mundo.api('GET', `/documentos/${mundo.documentos[codigo]}/archivos`, undefined, token);
  assert.equal(mundo.respuesta.status, 200);
  return mundo.cuerpo.data;
}

async function idCopia(mundo, codigo, nombre) {
  const lista = await copias(mundo, codigo);
  const copia = lista.find((c) => c.nombre_original === nombre);
  assert.ok(copia, `No existe la copia ${nombre}`);
  return copia.id;
}

Given('que existe el documento {string} con responsable {string}', function (codigo, usuario) {
  this.documentos[codigo] = Number(this.fixture('documento', { codigo, responsable: this.correo(usuario) }));
});

When('sube el archivo {string} al documento {string} con la descripción {string}', async function (nombre, codigo, descripcion) {
  await subir(this, nombre, codigo, { descripcion });
});

When('sube el archivo {string} de {int} KB al documento {string}', async function (nombre, kb, codigo) {
  await subir(this, nombre, codigo, { kb });
});

When('sube de nuevo el mismo contenido como {string} al documento {string}', async function (nombre, codigo) {
  await subir(this, nombre, codigo, { bytes: this.ultimoContenido });
});

Given('que el documento {string} tiene la copia digital {string}', async function (codigo, nombre) {
  this.tokenActual = await iniciarSesion(this, 'ana@aseguradora.com');
  await subir(this, nombre, codigo, { descripcion: 'Respaldo' });
  assert.equal(this.respuesta.status, 201);
  this.codigoActual = codigo;
});

When('{string} descarga la copia {string}', async function (correo, nombre) {
  const id = await idCopia(this, this.codigoActual, nombre);
  this.idCopia = id;
  const token = await iniciarSesion(this, correo);
  await this.solicitudCruda('GET', `/archivos/${id}/descarga`, { token });
  this.descarga = this.respuesta.ok ? Buffer.from(await this.respuesta.arrayBuffer()) : null;
});

When('{string} intenta eliminar la copia {string}', async function (correo, nombre) {
  const id = await idCopia(this, this.codigoActual, nombre);
  const token = await iniciarSesion(this, correo);
  await this.solicitudCruda('DELETE', `/archivos/${id}`, { token });
});

Then('la copia digital queda guardada', function () {
  assert.equal(this.respuesta.status, 201, `Se esperaba 201 y la API respondió ${this.respuesta.status}: ${JSON.stringify(this.cuerpo)}`);
});

Then('la copia tiene su huella SHA-256', function () {
  const esperado = crypto.createHash('sha256').update(this.ultimoContenido).digest('hex');
  assert.equal(this.cuerpo.data.hash_sha256, esperado);
});

Then('el historial de {string} registra el evento {string} con el archivo {string}', async function (codigo, evento, nombre) {
  await this.api('GET', `/documentos/${this.documentos[codigo]}/historial`, undefined, this.tokenActual);
  const ev = this.cuerpo.data.find((e) => e.evento === evento);
  assert.ok(ev, `No hay evento ${evento}`);
  assert.equal(ev.detalle.nombre, nombre);
});

Then('el sistema rechaza el archivo', function () {
  assert.equal(this.respuesta.status, 422);
  assert.ok(this.cuerpo.errors?.archivo, 'Se esperaba un error de validación en "archivo"');
});

Then('el sistema rechaza el archivo por duplicado', function () {
  assert.equal(this.respuesta.status, 422);
  assert.equal(this.cuerpo.codigo, 'ARCHIVO_DUPLICADO');
});

Then('el documento {string} no tiene copias digitales', async function (codigo) {
  assert.equal((await copias(this, codigo)).length, 0);
});

Then('el documento {string} tiene {int} copia digital', async function (codigo, n) {
  assert.equal((await copias(this, codigo)).length, n);
});

Then('la subida es {word}', function (resultado) {
  assert.equal(this.respuesta.status, resultado === 'aceptada' ? 201 : 403);
});

Then('recibe el archivo {string}', function (nombre) {
  assert.equal(this.respuesta.status, 200);
  assert.ok((this.respuesta.headers.get('content-disposition') || '').includes(nombre));
  assert.ok(this.descarga.length > 0);
});

Then('{string} no puede descargarla', async function (correo) {
  const token = await iniciarSesion(this, correo);
  await this.solicitudCruda('GET', `/archivos/${this.idCopia}/descarga`, { token });
  assert.equal(this.respuesta.status, 403);
});

Then('la operación no existe', function () {
  assert.ok([404, 405].includes(this.respuesta.status), `Respuesta inesperada ${this.respuesta.status}`);
});

// HU-017 CA-09: vista previa en la misma pantalla (GET /archivos/{id}/vista, "inline").
When('{string} abre la vista previa de la copia {string}', async function (correo, nombre) {
  const id = await idCopia(this, this.codigoActual, nombre);
  this.idCopia = id;
  const token = await iniciarSesion(this, correo);
  await this.solicitudCruda('GET', `/archivos/${id}/vista`, { token });
  this.descarga = this.respuesta.ok ? Buffer.from(await this.respuesta.arrayBuffer()) : null;
});

// HU-021 CA-04: la vista previa con la sesión ya iniciada en el escenario.
Given('que el documento {string} asignado a {string} tiene la copia digital {string}', async function (codigo, usuario, nombre) {
  this.documentos[codigo] = Number(this.fixture('documento', { codigo, responsable: this.correo(usuario) }));
  this.codigoActual = codigo;
  this.tokenActual = await iniciarSesion(this, usuario);
  await subir(this, nombre, codigo);
  assert.equal(this.respuesta.status, 201, JSON.stringify(this.cuerpo));
});

When('abre la vista previa de {string}', async function (nombre) {
  await this.api('GET', `/documentos/${this.documentos[this.codigoActual]}/archivos`, undefined, this.tokenActual);
  const copia = this.cuerpo.data.find((c) => c.nombre_original === nombre);
  assert.ok(copia, `No existe la copia ${nombre}`);
  await this.solicitudCruda('GET', `/archivos/${copia.id}/vista`, { token: this.tokenActual });
  assert.equal(this.respuesta.status, 200);
});

Then('ve el archivo {string} dentro de la pantalla, sin descargarlo', function (nombre) {
  assert.equal(this.respuesta.status, 200);
  const disposicion = this.respuesta.headers.get('content-disposition') || '';
  assert.ok(disposicion.startsWith('inline'), `Se esperaba "inline" y llegó "${disposicion}"`);
  assert.ok(disposicion.includes(nombre));
  assert.equal(this.respuesta.headers.get('content-type'), 'application/pdf');
  assert.ok(this.descarga.length > 0);
});

Then('{string} no puede abrir la vista previa', async function (correo) {
  const token = await iniciarSesion(this, correo);
  await this.solicitudCruda('GET', `/archivos/${this.idCopia}/vista`, { token });
  assert.equal(this.respuesta.status, 403);
});
