// Pasos de HU-012 (inicio de sesión, permisos, sesión y contraseñas) ejecutados
// contra la API real. El menú y la redirección al inicio de sesión se comprueban
// sobre la configuración de la SPA (rutas y menú lateral), que es de donde salen.
const { Given, When, Then } = require('@cucumber/cucumber');
const assert = require('node:assert/strict');

const ROLES = { ADM: 'Administrador', SEG: 'Personal de seguros', SUPER: 'Supervisor' };

// La tabla puede traer correo y contraseña (HU-012, HU-017) o solo nombre, rol y
// estado (HU-003): en ese caso se usa nombre.apellido@bdd.test y la clave por defecto.
Given(/^(?:que )?existen los usuarios:$/, function (tabla) {
  this.crearUsuarios(tabla.hashes());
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

// En el inicio de sesión "deniega el acceso" es un 422 sin token; en cualquier
// otra operación (detalle, historial o reporte ajeno al rol) es un 403.
Then('el sistema deniega el acceso', function () {
  if (this.ultimaRuta === '/login') {
    assert.equal(this.respuesta.status, 422, `Se esperaba rechazo (422) y la API respondió ${this.respuesta.status}`);
    assert.equal(this.cuerpo.token, undefined, 'No debe entregarse token');
    return;
  }
  assert.equal(this.respuesta.status, 403, `Se esperaba 403 y la API respondió ${this.respuesta.status}: ${JSON.stringify(this.cuerpo)}`);
  assert.equal(this.cuerpo?.codigo, 'SIN_PERMISO');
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

// ---------------------------------------------------------------------------
// HU-012 Menú según el rol (matriz RBAC en la SPA y en la API)
// ---------------------------------------------------------------------------

const fs = require('node:fs');
const path = require('node:path');
const { pathToFileURL } = require('node:url');
const { crearDocumento } = require('./documentos.steps');
const { guardarInstantanea, conservaSusDatos, editarDocumento } = require('../support/ayudantes');

const SPA = path.join(__dirname, '..', '..', 'src', 'frontend', 'src');

/**
 * Función del .feature → ruta de la SPA y consulta de la API que la respalda.
 * "menu": la opción aparece en el menú lateral (MainLayout.vue); registrar
 * documentos e historial se abren desde la consulta de documentos.
 */
const FUNCIONES = {
  usuarios: { ruta: 'usuarios', menu: true, api: '/usuarios' },
  clientes: { ruta: 'clientes', menu: true, api: '/clientes' },
  'tipos de documento': { ruta: 'tipos-documento', menu: true, api: '/tipos-documento' },
  documentos: { ruta: 'documentos', menu: true, api: '/documentos' },
  'consultar documentos': { ruta: 'documentos', menu: true, api: '/documentos' },
  'registrar documentos': { ruta: 'documento-nuevo', menu: false },
  historial: { ruta: 'documento', menu: false },
  alertas: { ruta: 'alertas', menu: true, api: '/alertas' },
  reportes: { ruta: 'reportes', menu: true, api: '/reportes/general' },
};

/** Roles de cada ruta (router/routes.js, meta.roles) que aplica la guarda del router. */
async function rolesDeRutas() {
  const { default: rutas } = await import(pathToFileURL(path.join(SPA, 'router', 'routes.js')).href);
  const roles = {};
  const recorrer = (lista) => lista.forEach((r) => {
    if (r.name) roles[r.name] = r.meta ?? {};
    if (r.children) recorrer(r.children);
  });
  recorrer(rutas);
  return roles;
}

/** Opciones del menú lateral con sus roles (const OPCIONES de MainLayout.vue). */
function opcionesDelMenu() {
  const fuente = fs.readFileSync(path.join(SPA, 'layouts', 'MainLayout.vue'), 'utf8');
  const opciones = {};
  for (const m of fuente.matchAll(/\{\s*ruta:\s*'([^']+)'[^}]*roles:\s*\[([^\]]*)\]\s*\}/g)) {
    opciones[m[1]] = m[2].match(/[A-Z]+/g);
  }
  assert.ok(Object.keys(opciones).length, 'No se encontró el menú en MainLayout.vue');
  return opciones;
}

const lista = (texto) => texto.split(',').map((f) => f.trim()).filter(Boolean);

When('visualiza el menú', async function () {
  const rol = this.roles[this.usuarioActual];
  const rutas = await rolesDeRutas();
  const menu = opcionesDelMenu();
  this.funcionesVisibles = new Set();
  for (const [funcion, def] of Object.entries(FUNCIONES)) {
    const permitidaEnRuta = (rutas[def.ruta]?.roles ?? []).includes(rol);
    const enMenu = !def.menu || (menu[def.ruta] ?? []).includes(rol);
    if (permitidaEnRuta && enMenu) this.funcionesVisibles.add(funcion);
  }
});

Then('ve las funciones {string}', async function (texto) {
  for (const funcion of lista(texto)) {
    assert.ok(this.funcionesVisibles.has(funcion), `No ve "${funcion}"`);
    const { api } = FUNCIONES[funcion];
    if (api) {
      await this.api('GET', api, undefined, this.tokenActual);
      assert.equal(this.respuesta.status, 200, `La API niega "${funcion}" (${this.respuesta.status})`);
    }
  }
});

Then('no ve las funciones {string}', async function (texto) {
  for (const funcion of lista(texto)) {
    assert.equal(this.funcionesVisibles.has(funcion), false, `Ve "${funcion}"`);
    const { api } = FUNCIONES[funcion];
    // "registrar documentos" no tiene consulta propia; los demás deben negarse también en la API.
    if (api) {
      await this.api('GET', api, undefined, this.tokenActual);
      assert.equal(this.respuesta.status, 403, `La API permite "${funcion}" (${this.respuesta.status})`);
    }
  }
});

// ---------------------------------------------------------------------------
// HU-012 La API valida los permisos
// ---------------------------------------------------------------------------

Given('(que )existe el documento {string} asignado a {string}', async function (codigo, responsable) {
  crearDocumento(this, { codigo, responsable });
  await guardarInstantanea(this, codigo);
});

When('invoca directamente la API para modificar {string}', async function (codigo) {
  await editarDocumento(this, codigo, { observaciones: 'Modificado sin permiso' });
});

Then('la API rechaza la operación', function () {
  assert.equal(this.respuesta.status, 403, JSON.stringify(this.cuerpo));
  assert.equal(this.cuerpo.codigo, 'SIN_PERMISO');
});

Then('{string} no cambia', async function (codigo) {
  await conservaSusDatos(this, codigo);
});

// ---------------------------------------------------------------------------
// HU-012 Sin sesión, cierre de sesión y expiración
// ---------------------------------------------------------------------------

Given('que nadie ha iniciado sesión', function () {
  this.prepararBase();
  this.tokenActual = null;
});

When('se intenta acceder a {string}', async function (recurso) {
  this.recurso = recurso;
  if (recurso === 'la API de consulta de documentos') {
    await this.api('GET', '/documentos', undefined, null);
  }
});

Then('se redirige al inicio de sesión', async function () {
  // La pantalla de documentos no es pública y la guarda del router envía al login
  // a quien no tiene sesión (src/frontend/src/router/index.js).
  const rutas = await rolesDeRutas();
  assert.ok(rutas.documentos, 'No existe la pantalla de documentos');
  assert.notEqual(rutas.documentos.publica, true, 'La pantalla de documentos es pública');
  const guarda = fs.readFileSync(path.join(SPA, 'router', 'index.js'), 'utf8');
  assert.match(guarda, /if \(!auth\.autenticado\) \{\s*return \{ name: 'login'/);
});

Then(/^(?:la API responde que no está autenticado|debe volver a autenticarse)$/, function () {
  assert.equal(this.respuesta.status, 401, `Se esperaba 401 y la API respondió ${this.respuesta.status}`);
  assert.equal(this.cuerpo.codigo, 'NO_AUTENTICADO');
});

When('cierra sesión', async function () {
  await this.api('POST', '/logout', undefined, this.tokenActual);
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
});

When('intenta consultar los documentos', async function () {
  await this.api('GET', '/documentos', undefined, this.tokenActual);
});

/** Fecha y hora "AAAA-MM-DD HH:MM:SS" sumando minutos (UTC, igual que la API). */
function sumarMinutos(fechaHora, minutos) {
  const d = new Date(`${fechaHora.replace(' ', 'T')}Z`);
  d.setUTCMinutes(d.getUTCMinutes() + minutos);
  return d.toISOString().slice(0, 19).replace('T', ' ');
}

const INICIO = '2026-12-01 09:00:00';

Given('que se intentó iniciar sesión {int} veces con {string} y una contraseña incorrecta', async function (veces, correo) {
  this.fijarMomento(INICIO);
  for (let i = 0; i < veces; i++) {
    await this.api('POST', '/login', { email: correo, password: 'Incorrecta1' });
    assert.equal(this.respuesta.status, 422);
  }
});

Then('el sistema deniega el acceso indicando que espere antes de reintentar', function () {
  assert.equal(this.respuesta.status, 429, JSON.stringify(this.cuerpo));
  assert.equal(this.cuerpo.codigo, 'BLOQUEO_TEMPORAL');
  assert.match(this.cuerpo.message, /Intente de nuevo en 15 minutos/);
});

Then('pasados {int} minutos {string} puede iniciar sesión con la contraseña {string}', async function (minutos, correo, contrasena) {
  this.fijarMomento(sumarMinutos(this.momento, minutos));
  await this.api('POST', '/login', { email: correo, password: contrasena });
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
});

Given('que {string} inició sesión hace {int} horas y {int} minuto(s)', async function (usuario, horas, minutos) {
  this.fijarMomento(INICIO);
  this.tokenActual = await this.iniciarSesion(usuario);
  this.fijarMomento(sumarMinutos(INICIO, horas * 60 + minutos));
});

// ---------------------------------------------------------------------------
// HU-012 Política de contraseñas (SOL-05)
// ---------------------------------------------------------------------------

When('cambia su contraseña por {string}', async function (nueva) {
  const correo = this.correo(this.usuarioActual);
  this.nuevaContrasena = nueva;
  await this.api('PUT', '/me/password', {
    password_actual: this.contrasenas[correo],
    password: nueva,
    password_confirmation: nueva,
  }, this.tokenActual);
});

const MOTIVOS = {
  'mínimo 8 caracteres': /al menos 8 caracteres/,
  'debe incluir números': /al menos un número/,
  'debe incluir letras': /al menos una letra/,
};

Then(/^el sistema rechaza el cambio: (.+)$/, function (motivo) {
  assert.equal(this.respuesta.status, 422, JSON.stringify(this.cuerpo));
  const errores = (this.cuerpo.errors?.password ?? []).join(' ');
  assert.match(errores, MOTIVOS[motivo], errores);
});

Then('el sistema guarda la nueva contraseña', async function () {
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
  await this.api('POST', '/login', { email: this.correo(this.usuarioActual), password: this.nuevaContrasena });
  assert.equal(this.respuesta.status, 200, 'No puede iniciar sesión con la nueva contraseña');
});

// ---------------------------------------------------------------------------
// HU-022 Cerrar las demás sesiones
// ---------------------------------------------------------------------------

/** Abre una sesión nueva con nombre (un token por sesión) y comprueba que funciona. */
async function abrirSesion(mundo, correo, nombre) {
  await mundo.api('POST', '/login', { email: correo, password: mundo.contrasenas[correo] });
  assert.equal(mundo.respuesta.status, 200, JSON.stringify(mundo.cuerpo));
  mundo.sesiones = { ...mundo.sesiones, [nombre]: mundo.cuerpo.token };
  await consultarCon(mundo, nombre);
  assert.equal(mundo.respuesta.status, 200, `La sesión "${nombre}" no funciona recién abierta`);
}

function tokenDeSesion(mundo, nombre) {
  const token = mundo.sesiones?.[nombre];
  assert.ok(token, `El escenario no abrió la sesión "${nombre}"`);
  return token;
}

async function consultarCon(mundo, nombre) {
  await mundo.api('GET', '/me', undefined, tokenDeSesion(mundo, nombre));
}

Given('que {string} tiene abiertas las sesiones {string} y {string}', async function (correo, una, otra) {
  await abrirSesion(this, correo, una);
  await abrirSesion(this, correo, otra);
});

Given('que {string} tiene abierta la sesión {string}', async function (correo, nombre) {
  await abrirSesion(this, correo, nombre);
});

When('desde la sesión {string} cambia su contraseña de {string} a {string}', async function (nombre, actual, nueva) {
  await this.api('PUT', '/me/password', {
    password_actual: actual,
    password: nueva,
    password_confirmation: nueva,
  }, tokenDeSesion(this, nombre));
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
});

When('desde la sesión {string} cierra todas sus sesiones', async function (nombre) {
  await this.api('POST', '/logout/todas', undefined, tokenDeSesion(this, nombre));
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
});

Then('la sesión {string} ya no tiene acceso', async function (nombre) {
  await consultarCon(this, nombre);
  assert.equal(this.respuesta.status, 401, `La sesión "${nombre}" sigue abierta (${this.respuesta.status})`);
  assert.equal(this.cuerpo.codigo, 'NO_AUTENTICADO');
});

Then('la sesión {string} sigue teniendo acceso', async function (nombre) {
  await consultarCon(this, nombre);
  assert.equal(this.respuesta.status, 200, `La sesión "${nombre}" se cerró (${this.respuesta.status})`);
});
