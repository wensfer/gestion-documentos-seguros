// Pasos compartidos por varios .feature: fecha de referencia, sesión y catálogos.
const { Given, Then, defineParameterType } = require('@cucumber/cucumber');
const assert = require('node:assert/strict');
const { iso } = require('../support/world');

// {fecha}: DD/MM/AAAA en el .feature → AAAA-MM-DD para la API (SOL-15).
defineParameterType({
  name: 'fecha',
  regexp: /\d{2}\/\d{2}\/\d{4}/,
  transformer: (texto) => iso(texto),
});

/** AAAA-MM-DD → DD/MM/AAAA (para volver a llamar a fijarHoy). */
const dmy = (fechaIso) => fechaIso.split('-').reverse().join('/');

Given('(que )hoy es {fecha}', function (fecha) {
  this.fijarHoy(dmy(fecha));
});

// "que Ana Pérez ha iniciado sesión", "Ana Pérez con rol SEG ha iniciado sesión"
// y "que el usuario ... con rol ..." son la misma acción: el rol lo fija la tabla de usuarios.
Given('(que ){string} ha iniciado sesión', async function (usuario) {
  this.tokenActual = await this.iniciarSesion(usuario);
  this.usuarioActual = usuario;
});

Given('(que )(el usuario ){string} con rol {string} ha iniciado sesión', async function (usuario, rol) {
  this.correo(usuario); // crea los usuarios base si el .feature no tiene tabla
  if (this.roles?.[usuario]) assert.equal(this.roles[usuario], rol, `${usuario} no tiene el rol ${rol}`);
  this.tokenActual = await this.iniciarSesion(usuario);
  this.usuarioActual = usuario;
});

Given('existen los clientes:', function (tabla) {
  this.prepararBase();
  for (const fila of tabla.hashes()) {
    this.fixture('cliente', { nombre: fila.cliente, estado: fila.estado, ci_nit: fila['CI/NIT'] });
  }
});

Given('existen los tipos de documento:', function (tabla) {
  this.prepararBase();
  this.fixture('tipos', tabla.hashes().map((f) => ({
    tipo: f.tipo,
    requiere: /^s[ií]$/i.test(f['requiere número de póliza']),
    estado: f.estado,
  })));
});

Then('el sistema deniega la operación', function () {
  assert.equal(this.respuesta.status, 403, `Se esperaba 403 y la API respondió ${this.respuesta.status}: ${JSON.stringify(this.cuerpo)}`);
  assert.equal(this.cuerpo?.codigo, 'SIN_PERMISO');
});
