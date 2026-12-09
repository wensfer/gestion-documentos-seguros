// Pasos de HU-003 (registrar documento), HU-006 (calcular el estado) y
// HU-009 (renovar), ejecutados contra la API real con la fecha fija del escenario.
const { Given, When, Then } = require('@cucumber/cucumber');
const assert = require('node:assert/strict');
const { ESTADOS, EVENTOS, iso } = require('../support/world');

const dmy = (fechaIso) => fechaIso.split('-').reverse().join('/');

/** Suma días a una fecha AAAA-MM-DD. */
function sumarDias(fechaIso, dias) {
  const d = new Date(`${fechaIso}T00:00:00Z`);
  d.setUTCDate(d.getUTCDate() + dias);
  return d.toISOString().slice(0, 10);
}

// ---------------------------------------------------------------------------
// Ayudantes
// ---------------------------------------------------------------------------

/**
 * Registra un documento con POST /documentos como el usuario que inició sesión.
 * Los datos que el escenario no menciona toman valores válidos por defecto.
 */
async function registrar(mundo, datos) {
  const ids = mundo.ids();
  const hoy = mundo.hoy;
  const tipo = datos.tipo ?? 'Certificado de seguro';
  const cuerpo = {
    codigo: datos.codigo,
    nombre: datos.nombre ?? `Documento ${datos.codigo}`,
    tipo_documento_id: ids.tipos[tipo],
    cliente_id: ids.clientes[datos.cliente ?? 'Transportes Andes S.R.L.'],
    numero_poliza: datos.numero_poliza ?? (tipo === 'Póliza' && !datos.sinPoliza ? `POL-${datos.codigo}` : null),
    fecha_vigencia: datos.vigencia ?? hoy,
    fecha_vencimiento: datos.vencimiento ?? sumarDias(hoy, 200),
  };
  if (datos.sinPoliza) cuerpo.numero_poliza = null;
  if (datos.responsable) cuerpo.responsable_id = ids.usuarios[mundo.correo(datos.responsable)];
  else if (mundo.roles?.[mundo.usuarioActual] === 'ADM' && !datos.sinResponsable) {
    // El ADM debe elegir un responsable; si el escenario no lo nombra, el primer SEG activo.
    cuerpo.responsable_id = ids.usuarios[mundo.correo('Ana Pérez')];
  }

  mundo.documentosAntes = mundo.contar('documentos');
  mundo.codigoActual = datos.codigo;
  await mundo.api('POST', '/documentos', cuerpo, mundo.tokenActual);
  if (mundo.respuesta.status === 201) {
    mundo.documentoActual = mundo.cuerpo.data;
    mundo.documentos[datos.codigo] = mundo.cuerpo.data.id;
  }
}

/** Documento tal como lo ve el Administrador (GET recalcula el estado, HU-006). */
async function verDocumento(mundo, codigo) {
  const token = await mundo.tokenAdministrador();
  await mundo.api('GET', `/documentos/${await mundo.idDocumento(codigo)}`, undefined, token);
  assert.equal(mundo.respuesta.status, 200);
  return mundo.cuerpo.data;
}

async function historial(mundo, codigo) {
  const token = await mundo.tokenAdministrador();
  await mundo.api('GET', `/documentos/${await mundo.idDocumento(codigo)}/historial`, undefined, token);
  assert.equal(mundo.respuesta.status, 200);
  return mundo.cuerpo.data;
}

async function renovaciones(mundo, codigo) {
  const token = await mundo.tokenAdministrador();
  await mundo.api('GET', `/documentos/${await mundo.idDocumento(codigo)}/renovaciones`, undefined, token);
  assert.equal(mundo.respuesta.status, 200);
  return mundo.cuerpo.data;
}

/** POST /documentos/{id}/renovaciones como el usuario que inició sesión. */
async function renovar(mundo, codigo, vigencia, vencimiento, observaciones) {
  const cuerpo = { observaciones };
  if (vigencia) cuerpo.fecha_vigencia = vigencia;
  if (vencimiento) cuerpo.fecha_vencimiento = vencimiento;
  mundo.codigoActual = codigo;
  mundo.renovacionesAntes = mundo.contar('renovaciones');
  await mundo.api('POST', `/documentos/${await mundo.idDocumento(codigo)}/renovaciones`, cuerpo, mundo.tokenActual);
}

function crearDocumento(mundo, datos) {
  mundo.prepararBase();
  const id = Number(mundo.fixture('documento', { ...datos, responsable: mundo.correo(datos.responsable ?? 'Ana Pérez') }));
  mundo.documentos[datos.codigo] = id;
  mundo.codigoActual = datos.codigo;
  return id;
}

// ---------------------------------------------------------------------------
// HU-003 Registrar documento
// ---------------------------------------------------------------------------

When('registra el documento:', async function (tabla) {
  const f = tabla.rowsHash();
  await registrar(this, {
    codigo: f['código'],
    nombre: f.nombre,
    tipo: f.tipo,
    cliente: f.cliente,
    numero_poliza: f['número de póliza'],
    vigencia: iso(f.vigencia),
    vencimiento: iso(f.vencimiento),
  });
});

When('registra el documento {string} de tipo {string} para {string} con responsable {string}', async function (codigo, tipo, cliente, responsable) {
  await registrar(this, { codigo, tipo, cliente, responsable });
});

When('registra el documento {string} sin seleccionar responsable', async function (codigo) {
  await registrar(this, { codigo, sinResponsable: true });
});

When('registra el documento {string} con responsable {string}', async function (codigo, responsable) {
  await registrar(this, { codigo, responsable });
});

When('registra el documento {string} de tipo {string} para {string} con vigencia {fecha} y vencimiento {fecha}', async function (codigo, tipo, cliente, vigencia, vencimiento) {
  await registrar(this, { codigo, tipo, cliente, vigencia, vencimiento });
});

When('registra el documento {string} de tipo {string} sin número de póliza', async function (codigo, tipo) {
  await registrar(this, { codigo, tipo, sinPoliza: true });
});

When('registra otro documento con código {string} para {string}', async function (codigo, cliente) {
  await registrar(this, { codigo, cliente });
});

When('intenta registrar un documento', async function () {
  await registrar(this, { codigo: 'DOC-9999' });
});

When('abre el registro de un documento', async function () {
  await this.api('GET', '/catalogos', undefined, this.tokenActual);
  assert.equal(this.respuesta.status, 200);
  this.catalogos = this.cuerpo;
});

Given('(que )existe el documento {string} de tipo {string} del cliente {string}', function (codigo, tipo, cliente) {
  crearDocumento(this, { codigo, tipo, cliente });
});

Given('(que )existe el documento {string} de tipo {string} del cliente {string} con vigencia {fecha} y vencimiento {fecha}', function (codigo, tipo, cliente, vigencia, vencimiento) {
  crearDocumento(this, { codigo, tipo, cliente, vigencia, vencimiento });
});

Then('el documento {string} queda registrado', function (codigo) {
  assert.equal(this.respuesta.status, 201, `Se esperaba 201 y la API respondió ${this.respuesta.status}: ${JSON.stringify(this.cuerpo)}`);
  assert.equal(this.documentoActual.codigo, codigo);
});

Then('su responsable es {string}', function (nombre) {
  assert.equal(this.documentoActual.responsable.nombre_completo, nombre);
});

Then('su estado es {string}', function (estado) {
  assert.equal(this.respuesta.status, 201, JSON.stringify(this.cuerpo));
  assert.equal(this.documentoActual.estado, ESTADOS[estado]);
});

Then('queda registrado que lo registró {string} con la fecha de registro', function (nombre) {
  assert.equal(this.documentoActual.registrado_por.nombre_completo, nombre);
  assert.ok(this.documentoActual.created_at.startsWith(this.hoy), `Fecha de registro ${this.documentoActual.created_at}, se esperaba ${this.hoy}`);
});

Then('el sistema indica que el responsable es obligatorio', function () {
  assert.equal(this.respuesta.status, 422);
  assert.equal(this.cuerpo.codigo, 'RESPONSABLE_INVALIDO');
  assert.match(this.cuerpo.message, /obligatorio/);
});

Then('el sistema rechaza el registro', function () {
  assert.equal(this.respuesta.status, 422, JSON.stringify(this.cuerpo));
  assert.equal(this.cuerpo.codigo, 'RESPONSABLE_INVALIDO');
});

Then('el sistema indica que el número de póliza es obligatorio', function () {
  assert.equal(this.respuesta.status, 422);
  assert.equal(this.cuerpo.codigo, 'NUMERO_POLIZA_REQUERIDO');
});

Then('el sistema indica que el código ya existe', function () {
  assert.equal(this.respuesta.status, 422);
  assert.deepEqual(this.cuerpo.errors?.codigo, ['Ya existe un documento con ese código.']);
});

Then('el sistema rechaza el registro por duplicidad', function () {
  assert.equal(this.respuesta.status, 422);
  assert.equal(this.cuerpo.codigo, 'DOCUMENTO_DUPLICADO');
});

Then(/^(?:el documento no se registra|no se registra ningún documento)$/, function () {
  assert.notEqual(this.respuesta.status, 201);
  assert.equal(this.contar('documentos'), this.documentosAntes, 'Se registró un documento');
});

// La API entrega el catálogo con el estado de cada opción: el SEG no recibe
// clientes inactivos y el formulario solo ofrece los tipos ACTIVO
// (DocumentoFormPage.vue). Si se forzara uno inactivo, el servicio lo rechaza.
Then('el cliente {string} no está disponible para seleccionar', function (nombre) {
  const cliente = this.catalogos.clientes.find((c) => c.nombre_razon_social === nombre);
  assert.ok(!cliente || cliente.estado !== 'ACTIVO', `${nombre} aparece como seleccionable`);
});

Then('el tipo {string} no está disponible para seleccionar', function (nombre) {
  const tipo = this.catalogos.tipos_documento.find((t) => t.nombre === nombre);
  assert.ok(!tipo || tipo.estado !== 'ACTIVO', `${nombre} aparece como seleccionable`);
});

Then('el historial de {string} tiene un único evento {string}', async function (codigo, evento) {
  const eventos = await historial(this, codigo);
  assert.equal(eventos.length, 1, JSON.stringify(eventos));
  assert.equal(eventos[0].evento, EVENTOS[evento]);
  this.eventoActual = eventos[0];
});

Then('el evento muestra el estado {string}, el usuario {string} y la fecha', function (estado, usuario) {
  assert.equal(this.eventoActual.estado_nuevo, ESTADOS[estado]);
  assert.equal(this.eventoActual.usuario, usuario);
  assert.ok(this.eventoActual.created_at.startsWith(this.hoy));
});

// ---------------------------------------------------------------------------
// HU-006 Calcular el estado del documento
// ---------------------------------------------------------------------------

Given('(que )existe el documento {string} con vencimiento {fecha}', function (codigo, vencimiento) {
  // Se guarda con un estado desactualizado: el paso "Cuando" debe recalcularlo.
  crearDocumento(this, { codigo, vencimiento, estado: 'DESACTUALIZADO' });
});

Given('(que )el documento {string} está {string} con vencimiento {fecha}', function (codigo, estado, vencimiento) {
  crearDocumento(this, { codigo, vencimiento, estado: ESTADOS[estado] });
});

Given('(que )el documento {string} de {string} está {string} con vencimiento {fecha}', function (codigo, responsable, estado, vencimiento) {
  crearDocumento(this, { codigo, responsable, vencimiento, estado: ESTADOS[estado] });
});

Given('su historial tiene un solo evento', async function () {
  assert.equal((await historial(this, this.codigoActual)).length, 1);
});

When('el sistema calcula su estado', async function () {
  await verDocumento(this, this.codigoActual);
});

When(/^se ejecuta la revisión diaria$/, function () {
  this.resumenRevision = JSON.parse(this.fixture('revision', { fallan: this.documentosQueFallan ?? [] }));
});

Then(/^el estado de "([^"]*)" (?:es|sigue siendo) "([^"]*)"$/, async function (codigo, estado) {
  const documento = await verDocumento(this, codigo);
  assert.equal(documento.estado, ESTADOS[estado]);
});

Then('el historial de {string} registra un {string} de {string} a {string} con la fecha y el autor {string}', async function (codigo, evento, de, a, autor) {
  const eventos = await historial(this, codigo);
  const ev = eventos.find((e) => e.evento === EVENTOS[evento]);
  assert.ok(ev, `No hay evento ${evento}: ${JSON.stringify(eventos)}`);
  assert.equal(ev.estado_anterior, ESTADOS[de]);
  assert.equal(ev.estado_nuevo, ESTADOS[a]);
  assert.equal(ev.usuario, autor);
  assert.ok(ev.created_at.startsWith(this.hoy), `Fecha ${ev.created_at}, se esperaba ${this.hoy}`);
});

Then('su historial sigue teniendo un solo evento', async function () {
  assert.equal((await historial(this, this.codigoActual)).length, 1);
});

When('edita el documento {string}', async function (codigo) {
  // Abrir el formulario de edición = consultar el documento como el usuario actual.
  this.codigoActual = codigo;
  await this.api('GET', `/documentos/${await this.idDocumento(codigo)}`, undefined, this.tokenActual);
  assert.equal(this.respuesta.status, 200);
  this.documentoActual = this.cuerpo.data;
});

Then('el estado se muestra pero no se puede modificar', function () {
  // Se muestra: la API lo entrega. No se puede modificar: "estado" no es un campo
  // editable del formulario (DocumentoRequest) y el siguiente paso lo intenta.
  assert.equal(this.documentoActual.estado, ESTADOS.Vencido);
});

Then('si intenta enviar el estado {string}, el documento conserva el estado {string}', async function (enviado, conservado) {
  const id = await this.idDocumento(this.codigoActual);
  await this.api('PUT', `/documentos/${id}`, { estado: ESTADOS[enviado] }, this.tokenActual);
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
  assert.equal(this.cuerpo.data.estado, ESTADOS[conservado]);
  assert.equal((await verDocumento(this, this.codigoActual)).estado, ESTADOS[conservado]);
});

// ---------------------------------------------------------------------------
// HU-009 Registrar renovación
// ---------------------------------------------------------------------------

// Columnas obligatorias: código, responsable, vencimiento. Opcionales: vigencia
// (por defecto, un año antes), tipo, cliente y estado (por defecto, el calculado).
Given('existen los documentos:', function (tabla) {
  this.prepararBase();
  this.fechasOriginales = {};
  for (const f of tabla.hashes()) {
    const vencimiento = iso(f.vencimiento);
    const vigencia = f.vigencia ? iso(f.vigencia) : sumarDias(vencimiento, -365);
    crearDocumento(this, {
      codigo: f['código'],
      responsable: f.responsable,
      tipo: f.tipo,
      cliente: f.cliente,
      numero_poliza: f['número de póliza'],
      vigencia,
      vencimiento,
      estado: f.estado ? ESTADOS[f.estado] : undefined,
    });
    this.fechasOriginales[f['código']] = { vigencia, vencimiento };
  }
});

When('registra la renovación de {string} con vigencia {fecha}, vencimiento {fecha} y observación {string}', async function (codigo, vigencia, vencimiento, observacion) {
  await renovar(this, codigo, vigencia, vencimiento, observacion);
});

When('registra la renovación de {string} con vigencia {fecha} y vencimiento {fecha}', async function (codigo, vigencia, vencimiento) {
  await renovar(this, codigo, vigencia, vencimiento);
});

// Fechas entre comillas: pueden venir vacías (BDD-009-05).
When('registra la renovación de {string} con vigencia {string} y vencimiento {string}', async function (codigo, vigencia, vencimiento) {
  await renovar(this, codigo, vigencia && iso(vigencia), vencimiento && iso(vencimiento));
});

When('intenta renovar {string} con vigencia {fecha} y vencimiento {fecha}', async function (codigo, vigencia, vencimiento) {
  await renovar(this, codigo, vigencia, vencimiento);
});

When('intenta renovar {string}', async function (codigo) {
  const actual = this.fechasOriginales[codigo];
  await renovar(this, codigo, actual.vencimiento, sumarDias(actual.vencimiento, 365));
});

Then('{string} queda con vigencia {fecha} y vencimiento {fecha}', async function (codigo, vigencia, vencimiento) {
  assert.equal(this.respuesta.status, 201, JSON.stringify(this.cuerpo));
  const documento = await verDocumento(this, codigo);
  assert.equal(documento.fecha_vigencia, vigencia);
  assert.equal(documento.fecha_vencimiento, vencimiento);
});

Then('la renovación de {string} registra:', async function (codigo, tabla) {
  const [renovacion] = await renovaciones(this, codigo);
  assert.ok(renovacion, 'No hay renovaciones');
  const f = tabla.rowsHash();
  assert.equal(renovacion.fecha_vigencia_anterior, iso(f['vigencia anterior']));
  assert.equal(renovacion.fecha_vencimiento_anterior, iso(f['vencimiento anterior']));
  assert.equal(renovacion.fecha_vigencia_nueva, iso(f['nueva vigencia']));
  assert.equal(renovacion.fecha_vencimiento_nueva, iso(f['nuevo vencimiento']));
  assert.equal(renovacion.usuario, f.usuario);
  assert.ok(renovacion.created_at.startsWith(iso(f['fecha de renovación'])));
});

Then('el historial de {string} registra el evento {string} de {string} a {string}', async function (codigo, evento, de, a) {
  const ev = (await historial(this, codigo)).find((e) => e.evento === EVENTOS[evento]);
  assert.ok(ev, `No hay evento ${evento}`);
  assert.equal(ev.estado_anterior, ESTADOS[de]);
  assert.equal(ev.estado_nuevo, ESTADOS[a]);
  assert.ok(ev.renovacion, 'El evento no enlaza la renovación');
});

Given('(que ){string} tiene una renovación registrada', async function (codigo) {
  const actual = this.fechasOriginales[codigo];
  this.tokenActual = await this.iniciarSesion('Marta Rojas');
  await renovar(this, codigo, actual.vencimiento, sumarDias(actual.vencimiento, 365), 'Renovación anual');
  assert.equal(this.respuesta.status, 201, JSON.stringify(this.cuerpo));
  this.renovacionOriginal = this.cuerpo.renovacion;
});

When('intenta modificar o eliminar esa renovación', async function () {
  // La API no publica rutas para cambiar o borrar renovaciones (RN-06): se prueban las obvias.
  const id = this.renovacionOriginal.id;
  const doc = await this.idDocumento(this.codigoActual);
  this.intentos = [];
  for (const [metodo, ruta] of [
    ['PUT', `/documentos/${doc}/renovaciones/${id}`],
    ['PATCH', `/documentos/${doc}/renovaciones/${id}`],
    ['DELETE', `/documentos/${doc}/renovaciones/${id}`],
    ['PUT', `/renovaciones/${id}`],
    ['DELETE', `/renovaciones/${id}`],
  ]) {
    await this.api(metodo, ruta, { fecha_vencimiento_nueva: '2030-01-01' }, this.tokenActual);
    this.intentos.push(this.respuesta.status);
  }
});

Then('el sistema no lo permite', function () {
  for (const estado of this.intentos) assert.ok([403, 404, 405].includes(estado), `Respuesta inesperada ${estado}`);
});

Then('la renovación conserva sus datos', async function () {
  const [renovacion] = await renovaciones(this, this.codigoActual);
  assert.deepEqual(renovacion, this.renovacionOriginal);
});

Then('el sistema rechaza la renovación', function () {
  assert.equal(this.respuesta.status, 422, JSON.stringify(this.cuerpo));
});

Then('el sistema rechaza la renovación indicando que el vencimiento debe ser posterior al {fecha}', function (fecha) {
  assert.equal(this.respuesta.status, 422);
  assert.equal(this.cuerpo.codigo, 'VENCIMIENTO_NO_POSTERIOR');
  assert.ok(this.cuerpo.message.includes(dmy(fecha)), this.cuerpo.message);
});

Then('{string} conserva la vigencia {fecha}, el vencimiento {fecha} y el estado {string}', async function (codigo, vigencia, vencimiento, estado) {
  const documento = await verDocumento(this, codigo);
  assert.equal(documento.fecha_vigencia, vigencia);
  assert.equal(documento.fecha_vencimiento, vencimiento);
  assert.equal(documento.estado, ESTADOS[estado]);
});

Then('{string} conserva sus fechas', async function (codigo) {
  const documento = await verDocumento(this, codigo);
  assert.equal(documento.fecha_vigencia, this.fechasOriginales[codigo].vigencia);
  assert.equal(documento.fecha_vencimiento, this.fechasOriginales[codigo].vencimiento);
});

Then('no se registra ninguna renovación', function () {
  assert.notEqual(this.respuesta.status, 201);
  assert.equal(this.contar('renovaciones'), this.renovacionesAntes);
});

Then('la renovación queda registrada con el usuario {string}', function (usuario) {
  assert.equal(this.respuesta.status, 201, JSON.stringify(this.cuerpo));
  assert.equal(this.cuerpo.renovacion.usuario, usuario);
});

module.exports = { sumarDias, crearDocumento, verDocumento, historial, registrar, renovaciones, dmy };
