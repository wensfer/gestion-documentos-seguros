// Pasos de HU-020 (registro de eventos de seguridad). Los eventos se leen de la base
// de pruebas: consultarlos por la API exige iniciar sesión, lo que añadiría otro evento.
const { Given, When, Then } = require('@cucumber/cucumber');
const assert = require('node:assert/strict');

const eventos = (mundo) => JSON.parse(mundo.fixture('eventos-seguridad'));

/** Busca un evento que cumpla todos los campos y tenga la IP, el método y la fecha (RN-02). */
function exigirEvento(mundo, campos) {
  const todos = eventos(mundo);
  const evento = todos.find((e) => Object.entries(campos).every(([campo, valor]) => e[campo] === valor));
  assert.ok(evento, `No se registró ${JSON.stringify(campos)}. Eventos: ${JSON.stringify(todos)}`);
  assert.equal(evento.ip, '127.0.0.1');
  assert.ok(evento.metodo && evento.ruta && evento.created_at, JSON.stringify(evento));
  return evento;
}

Given('que {string} inició sesión con la contraseña {string}', async function (correo, contrasena) {
  await this.api('POST', '/login', { email: correo, password: contrasena });
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
});

When('intenta consultar la lista de usuarios', async function () {
  await this.api('GET', '/usuarios', undefined, this.tokenActual);
});

When('{string} consulta los eventos de seguridad', async function (usuario) {
  const token = await this.iniciarSesion(usuario);
  await this.api('GET', '/eventos-seguridad', undefined, token);
});

Then('se registra un evento de seguridad {string} del usuario {string}', function (tipo, usuario) {
  exigirEvento(this, { tipo, usuario });
});

Then('se registra un evento de seguridad {string} con el correo {string}', function (tipo, correo) {
  exigirEvento(this, { tipo, correo });
});

Then('se registra un evento de seguridad {string} del usuario {string} en la ruta {string}', function (tipo, usuario, ruta) {
  exigirEvento(this, { tipo, usuario, ruta, metodo: 'GET' });
});

Then('ningún evento de seguridad contiene el texto {string}', function (texto) {
  const todos = eventos(this);
  assert.ok(todos.length > 0, 'No hay eventos registrados que comprobar');
  assert.ok(!JSON.stringify(todos).includes(texto), 'Un evento de seguridad contiene el texto prohibido');
});

Then('ve el evento {string} de {string}', function (tipo, correo) {
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
  assert.ok(
    this.cuerpo.data.some((e) => e.tipo === tipo && e.usuario?.email === correo),
    `No aparece ${tipo} de ${correo}: ${JSON.stringify(this.cuerpo.data)}`,
  );
});
