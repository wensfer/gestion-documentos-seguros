// Pasos de HU-012 (inicio de sesión) ejecutados contra la API real.
// Los demás pasos de los .feature aún no tienen definición: Cucumber los informa
// como "undefined" y sugiere el código a implementar (snippets).
const { Given, When, Then } = require('@cucumber/cucumber');
const assert = require('node:assert/strict');

const ROLES = { ADM: 'Administrador', SEG: 'Personal de seguros', SUPER: 'Supervisor' };

Given('que existen los usuarios:', function (tabla) {
  this.prepararBase();
  this.fixture('usuarios', tabla.hashes());
  this.contrasenas = Object.fromEntries(tabla.hashes().map((u) => [u.correo, u['contraseña']]));
  this.correos = Object.fromEntries(tabla.hashes().map((u) => [u.nombre, u.correo]));
});

Given('que existe el cliente {string} con correo {string}', function (nombre, correo) {
  this.prepararBase();
  this.fixture('cliente', { nombre, correo });
});

When('{string} inicia sesión con la contraseña {string}', async function (correo, contrasena) {
  await this.api('POST', '/login', { email: correo, password: contrasena });
});

When('{string} intenta iniciar sesión', async function (correo) {
  // Un cliente no tiene credenciales: cualquier contraseña debe ser rechazada.
  await this.api('POST', '/login', { email: correo, password: 'Secreta123' });
});

Then('accede al sistema como {string}', function (rolEsperado) {
  assert.equal(this.respuesta.status, 200, `Se esperaba acceso (200) y la API respondió ${this.respuesta.status}`);
  assert.ok(this.cuerpo.token, 'La respuesta no incluye el token de sesión');
  const rol = this.cuerpo.usuario?.data?.rol ?? this.cuerpo.usuario?.rol;
  assert.equal(ROLES[rol], rolEsperado);
});

Then('el sistema deniega el acceso', function () {
  assert.equal(this.respuesta.status, 422, `Se esperaba rechazo (422) y la API respondió ${this.respuesta.status}`);
  assert.equal(this.cuerpo.token, undefined, 'No debe entregarse token');
});

Then('el sistema deniega el acceso con un mensaje genérico', function () {
  assert.equal(this.respuesta.status, 422);
  this.mensaje = (this.cuerpo.errors?.email ?? [this.cuerpo.message]).join(' ');
  assert.match(this.mensaje, /Credenciales incorrectas/);
});

Then('el mensaje no indica qué dato es incorrecto', function () {
  // El mismo texto para correo inexistente y contraseña errónea (RNF-04).
  assert.doesNotMatch(this.mensaje, /no existe|contraseña incorrecta|correo incorrecto|inactivo/i);
});
