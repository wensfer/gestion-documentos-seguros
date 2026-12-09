// Pasos de HU-001 (registrar usuario), HU-002 (registrar cliente) y HU-016
// (editar, desactivar y reactivar usuarios y clientes), contra la API real.
// La edición genérica "cambia el <campo> de <registro> a <valor>" también sirve
// a HU-015 (documentos).
const { Given, When, Then } = require('@cucumber/cucumber');
const assert = require('node:assert/strict');
const {
  constante, idUsuario, idCliente, idTipo, esUsuario, esDocumento, guardarInstantanea, conservaSusDatos,
  leerUsuario, leerCliente, editarUsuario, editarCliente, editarDocumento,
} = require('../support/ayudantes');
const { crearDocumento } = require('./documentos.steps');

/** Nombre del campo en el formulario → campo de la API (usuarios y clientes). */
const CAMPOS = {
  Nombres: 'nombres',
  Apellidos: 'apellidos',
  'Cédula de identidad': 'ci',
  'Correo electrónico': 'email',
  Contraseña: 'password',
  Rol: 'rol',
  'Tipo de cliente': 'tipo_cliente',
  'Nombre completo o razón social': 'nombre_razon_social',
  'CI o NIT': 'ci_nit',
};

/** Campo nombrado en "cambia el <campo> de ..." → campo de la API. */
const CAMPOS_EDICION = {
  teléfono: 'telefono',
  correo: 'email',
  CI: 'ci',
  rol: 'rol',
  dirección: 'direccion',
  'CI/NIT': 'ci_nit',
  'número de póliza': 'numero_poliza',
  código: 'codigo',
  tipo: 'tipo_documento_id',
  observaciones: 'observaciones',
};

const USUARIO_VALIDO = {
  nombres: 'Jorge', apellidos: 'Lima', ci: '2222222', email: 'jorge@aseguradora.com', password: 'Secreta123', rol: 'SEG',
};
const CLIENTE_VALIDO = {
  tipo_cliente: 'NATURAL', nombre_razon_social: 'Rosa Condori', ci_nit: '6677889',
};

async function contar(mundo, ruta) {
  const token = await mundo.tokenAdministrador();
  const respuesta = mundo.respuesta;
  const cuerpo = mundo.cuerpo;
  await mundo.api('GET', ruta, undefined, token);
  assert.equal(mundo.respuesta.status, 200);
  const total = mundo.cuerpo.data.length;
  mundo.respuesta = respuesta;
  mundo.cuerpo = cuerpo;
  return total;
}

async function registrarUsuario(mundo, datos) {
  mundo.usuariosAntes = await contar(mundo, '/usuarios');
  await mundo.api('POST', '/usuarios', datos, mundo.tokenActual);
  if (mundo.respuesta.status === 201) mundo.usuarioRegistrado = mundo.cuerpo.data;
}

async function registrarCliente(mundo, datos) {
  mundo.clientesAntes = await contar(mundo, '/clientes');
  await mundo.api('POST', '/clientes', datos, mundo.tokenActual);
  if (mundo.respuesta.status === 201) mundo.clienteRegistrado = mundo.cuerpo.data;
}

function rechazo(mundo) {
  assert.equal(mundo.respuesta.status, 422, `Se esperaba 422 y la API respondió ${mundo.respuesta.status}: ${JSON.stringify(mundo.cuerpo)}`);
}

/** El primer error de validación del campo. */
function errorDe(mundo, campo) {
  rechazo(mundo);
  const errores = mundo.cuerpo.errors?.[campo];
  assert.ok(errores?.length, `No hay error en "${campo}": ${JSON.stringify(mundo.cuerpo)}`);
  return errores[0];
}

/** Catálogo de registro de documentos tal como lo recibe el Personal de seguros. */
async function catalogoSeg(mundo) {
  const token = await mundo.iniciarSesion(Object.keys(mundo.roles).find((n) => mundo.roles[n] === 'SEG' && n !== 'Pedro Quispe'));
  await mundo.api('GET', '/catalogos', undefined, token);
  assert.equal(mundo.respuesta.status, 200);
  return mundo.cuerpo;
}

// ---------------------------------------------------------------------------
// Sesión
// ---------------------------------------------------------------------------

Given('(que )el Administrador {string} ha iniciado sesión', async function (usuario) {
  this.correo(usuario);
  assert.equal(this.roles?.[usuario], 'ADM', `${usuario} no es Administrador`);
  this.tokenActual = await this.iniciarSesion(usuario);
  this.usuarioActual = usuario;
});

// ---------------------------------------------------------------------------
// HU-001 Registrar usuario
// ---------------------------------------------------------------------------

When('registra al usuario {string} {string} con CI {string}, correo {string}, contraseña {string} y rol {string}', async function (nombres, apellidos, ci, email, password, rol) {
  await registrarUsuario(this, { nombres, apellidos, ci, email, password, rol });
});

When('registra al usuario {string} {string} con CI {string}, correo {string}, contraseña {string}, rol {string} y sin teléfono', async function (nombres, apellidos, ci, email, password, rol) {
  await registrarUsuario(this, { nombres, apellidos, ci, email, password, rol, telefono: null });
});

When('registra un usuario dejando vacío el campo {string}', async function (campo) {
  await registrarUsuario(this, { ...USUARIO_VALIDO, [CAMPOS[campo]]: '' });
});

When('registra un usuario con el correo {string}', async function (email) {
  await registrarUsuario(this, { ...USUARIO_VALIDO, email });
});

When('registra otro usuario con CI {string} y correo {string}', async function (ci, email) {
  await registrarUsuario(this, { ...USUARIO_VALIDO, ci, email });
});

When('intenta registrar un usuario', async function () {
  await registrarUsuario(this, USUARIO_VALIDO);
});

Given('que existe el usuario {string} con CI {string} y correo {string}', async function (nombre, ci, correo) {
  this.crearUsuarios([{ nombre, CI: ci, correo, rol: 'SEG' }]);
  await guardarInstantanea(this, nombre);
});

Given('que existe el usuario {string} registrado con la contraseña {string}', function (nombre, contrasena) {
  this.crearUsuarios([{ nombre, 'contraseña': contrasena, rol: 'SEG' }]);
  this.contrasenaEnClaro = contrasena;
});

When('el Administrador consulta el listado y el detalle de {string}', async function (nombre) {
  const token = await this.tokenAdministrador();
  await this.api('GET', '/usuarios', undefined, token);
  assert.equal(this.respuesta.status, 200);
  this.listado = this.cuerpo;
  this.detalle = await leerUsuario(this, nombre);
  this.usuarioConsultado = nombre;
});

Then('el usuario queda registrado con rol {string} y estado {string}', function (rol, estado) {
  assert.equal(this.respuesta.status, 201, JSON.stringify(this.cuerpo));
  assert.equal(this.usuarioRegistrado.rol, rol);
  assert.equal(this.usuarioRegistrado.estado, constante(estado));
});

Then('el usuario queda registrado con estado {string}', function (estado) {
  assert.equal(this.respuesta.status, 201, JSON.stringify(this.cuerpo));
  assert.equal(this.usuarioRegistrado.estado, constante(estado));
  assert.equal(this.usuarioRegistrado.telefono, null);
});

Then('el usuario aparece en el listado de usuarios con su fecha de registro', async function () {
  const token = await this.tokenAdministrador();
  await this.api('GET', '/usuarios', undefined, token);
  const fila = this.cuerpo.data.find((u) => u.email === this.usuarioRegistrado.email);
  assert.ok(fila, `${this.usuarioRegistrado.email} no aparece en el listado`);
  assert.ok(fila.created_at, 'El listado no muestra la fecha de registro');
});

Then('el sistema indica que el campo {string} es obligatorio', function (campo) {
  assert.match(errorDe(this, CAMPOS[campo]), /obligatorio/);
});

Then('el sistema indica que el correo no tiene un formato válido', function () {
  assert.match(errorDe(this, 'email'), /correo electrónico válido/);
});

Then('el sistema indica que la cédula ya existe', function () {
  assert.match(errorDe(this, 'ci'), /ya está registrado/);
});

Then('el sistema indica que el correo ya existe', function () {
  assert.match(errorDe(this, 'email'), /ya está registrado/);
});

Then(/^(?:el usuario no se registra|el listado de usuarios no cambia)$/, async function () {
  assert.notEqual(this.respuesta.status, 201);
  assert.equal(await contar(this, '/usuarios'), this.usuariosAntes, 'Cambió la cantidad de usuarios');
});

Then('los datos de {string} no cambian', async function (nombre) {
  await conservaSusDatos(this, nombre);
});

Then('la contraseña no se muestra', function () {
  const texto = JSON.stringify([this.listado, this.detalle]);
  for (const u of [...this.listado.data, this.detalle]) {
    assert.equal('password' in u, false, 'La respuesta incluye el campo password');
  }
  assert.equal(texto.includes(this.contrasenaEnClaro), false, 'La contraseña aparece en la respuesta');
});

Then('la contraseña almacenada no es {string} en texto plano', function (contrasena) {
  const almacenada = this.fixture('clave', { correo: this.correo(this.usuarioConsultado) });
  assert.notEqual(almacenada, contrasena);
  assert.match(almacenada, /^\$(2y|argon2id?)\$/, 'La contraseña no está cifrada con un hash');
});

// ---------------------------------------------------------------------------
// HU-002 Registrar cliente
// ---------------------------------------------------------------------------

When('registra un cliente {string} con nombre completo {string} y CI {string}', async function (tipo, nombre, ci) {
  await registrarCliente(this, { tipo_cliente: constante(tipo), nombre_razon_social: nombre, ci_nit: ci });
});

When('registra un cliente {string} con nombre completo {string} y CI {string} sin correo, teléfono ni dirección', async function (tipo, nombre, ci) {
  await registrarCliente(this, {
    tipo_cliente: constante(tipo), nombre_razon_social: nombre, ci_nit: ci, email: null, telefono: null, direccion: null,
  });
});

When(/^registra (?:un|otro) cliente "([^"]*)" con razón social "([^"]*)" y NIT "([^"]*)"$/, async function (tipo, nombre, nit) {
  await registrarCliente(this, { tipo_cliente: constante(tipo), nombre_razon_social: nombre, ci_nit: nit });
});

When('registra un cliente dejando vacío el campo {string}', async function (campo) {
  await registrarCliente(this, { ...CLIENTE_VALIDO, [CAMPOS[campo]]: '' });
});

When('registra un cliente {string} con CI {string} y correo {string}', async function (tipo, ci, email) {
  await registrarCliente(this, { ...CLIENTE_VALIDO, tipo_cliente: constante(tipo), ci_nit: ci, email });
});

When('intenta registrar un cliente', async function () {
  await registrarCliente(this, CLIENTE_VALIDO);
});

Given('que existe el cliente {string} con NIT {string}', async function (nombre, nit) {
  this.prepararBase();
  this.fixture('cliente', { nombre, ci_nit: nit, tipo: 'JURIDICO' });
  await guardarInstantanea(this, nombre);
});

Then('el cliente queda registrado con estado {string}', function (estado) {
  assert.equal(this.respuesta.status, 201, JSON.stringify(this.cuerpo));
  assert.equal(this.clienteRegistrado.estado, constante(estado));
});

Then('el cliente aparece al buscar {string}', async function (texto) {
  const token = await this.tokenAdministrador();
  await this.api('GET', `/clientes?buscar=${encodeURIComponent(texto)}`, undefined, token);
  assert.ok(this.cuerpo.data.some((c) => c.id === this.clienteRegistrado.id), `No aparece al buscar "${texto}"`);
});

Then('el cliente puede seleccionarse al registrar un documento', async function () {
  const catalogo = await catalogoSeg(this);
  const cliente = catalogo.clientes.find((c) => c.id === this.clienteRegistrado.id);
  assert.ok(cliente && cliente.estado === 'ACTIVO', 'El cliente no se ofrece al registrar un documento');
});

Then(/^(?:el cliente no se registra|el listado de clientes no cambia)$/, async function () {
  assert.notEqual(this.respuesta.status, 201);
  assert.equal(await contar(this, '/clientes'), this.clientesAntes, 'Cambió la cantidad de clientes');
});

Then('el sistema indica que el CI\\/NIT ya existe', function () {
  assert.match(errorDe(this, 'ci_nit'), /ya está registrado/);
});

Then('{string} no figura en el listado de usuarios', async function (nombre) {
  const token = await this.tokenAdministrador();
  await this.api('GET', '/usuarios', undefined, token);
  const coincide = this.cuerpo.data.filter((u) => u.nombre_completo.includes(nombre) || u.email === this.clienteRegistrado?.email);
  assert.deepEqual(coincide, []);
});

// ---------------------------------------------------------------------------
// Edición genérica: usuarios y clientes (HU-016) y documentos (HU-015)
// ---------------------------------------------------------------------------

When(/^cambia (?:el|la|las) (teléfono|correo|CI|rol|dirección|CI\/NIT|número de póliza|código|tipo|observaciones) de "([^"]*)" a "([^"]*)"$/, async function (campo, registro, valor) {
  const clave = CAMPOS_EDICION[campo];
  if (esDocumento(registro)) {
    await editarDocumento(this, registro, { [clave]: clave === 'tipo_documento_id' ? idTipo(this, valor) : valor });
  } else if (esUsuario(this, registro)) {
    await editarUsuario(this, registro, { [clave]: valor });
  } else {
    await editarCliente(this, registro, { [clave]: valor });
  }
});

Then('el cambio se guarda', function () {
  assert.equal(this.respuesta.status, 200, `Se esperaba 200 y la API respondió ${this.respuesta.status}: ${JSON.stringify(this.cuerpo)}`);
});

Then('el sistema rechaza el cambio', function () {
  rechazo(this);
});

Then('{string} conserva sus datos', async function (registro) {
  await conservaSusDatos(this, registro);
});

When('edita a {string}', async function (nombre) {
  this.detalle = await leerUsuario(this, nombre);
});

Then('la contraseña actual no se muestra', function () {
  assert.equal('password' in this.detalle, false, 'El formulario de edición recibe la contraseña');
});

Then('si asigna la nueva contraseña {string}, {string} inicia sesión con {string}', async function (nueva, nombre, clave) {
  await editarUsuario(this, nombre, { password: nueva });
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
  await this.api('POST', '/login', { email: this.correo(nombre), password: clave });
  assert.equal(this.respuesta.status, 200, `No pudo iniciar sesión con la nueva contraseña (${this.respuesta.status})`);
});

// ---------------------------------------------------------------------------
// HU-016 Desactivar y reactivar
// ---------------------------------------------------------------------------

/** "desactiva a", "intenta desactivar a", "activa a", "intenta desactivar al cliente"... */
When(/^(?:intenta )?(desactiva|activa)r? (?:a|al usuario|al cliente) "([^"]*)"$/, async function (accion, nombre) {
  if (esUsuario(this, nombre)) {
    await this.api('PATCH', `/usuarios/${idUsuario(this, nombre)}/${accion}r`, undefined, this.tokenActual);
  } else {
    this.clienteActual = nombre;
    await this.api('PATCH', `/clientes/${idCliente(this, nombre)}/${accion}r`, undefined, this.tokenActual);
  }
});

When('intenta editar al usuario {string}', async function (nombre) {
  await this.api('PUT', `/usuarios/${idUsuario(this, nombre)}`, { ...USUARIO_VALIDO, email: this.correo(nombre) }, this.tokenActual);
});

When('intenta desactivar su propio usuario', async function () {
  await this.api('PATCH', `/usuarios/${idUsuario(this, this.usuarioActual)}/desactivar`, undefined, this.tokenActual);
});

When('intenta cambiar su propio rol a {string}', async function (rol) {
  await editarUsuario(this, this.usuarioActual, { rol });
});

Given(/^(?:que )?"([^"]*)" (?:tiene|tenía) (\d+) documentos asignados$/, function (nombre, cantidad) {
  this.usuarioConDocumentos = nombre;
  this.documentosDelUsuario = [];
  for (let i = 1; i <= Number(cantidad); i++) {
    const codigo = `DOC-16${String(i).padStart(2, '0')}`;
    crearDocumento(this, { codigo, responsable: nombre });
    this.documentosDelUsuario.push(codigo);
  }
});

Given('que {string} no tiene documentos asignados', async function (nombre) {
  assert.equal((await leerUsuario(this, nombre)).documentos_asignados, 0);
});

Given('el Administrador los reasignó a {string}', async function (destino) {
  const token = await this.tokenAdministrador();
  await this.api('POST', '/documentos/reasignacion-masiva', {
    origen_id: idUsuario(this, this.usuarioConDocumentos),
    responsable_id: idUsuario(this, destino),
  }, token);
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
});

Given('que {string} tiene {int} documentos', async function (cliente, cantidad) {
  this.clienteActual = cliente;
  this.documentosDelCliente = [];
  for (let i = 1; i <= cantidad; i++) {
    const codigo = `DOC-17${String(i).padStart(2, '0')}`;
    crearDocumento(this, { codigo, cliente });
    this.documentosDelCliente.push(codigo);
    await guardarInstantanea(this, codigo);
  }
});

Given('que {string} es el único Administrador activo', async function (nombre) {
  const token = await this.tokenAdministrador();
  await this.api('GET', '/usuarios?rol=ADM&estado=ACTIVO', undefined, token);
  assert.deepEqual(this.cuerpo.data.map((u) => u.nombre_completo), [nombre]);
});

When('gestiona a {string} y a {string}', async function (usuario, cliente) {
  this.intentosEliminar = [];
  for (const ruta of [`/usuarios/${idUsuario(this, usuario)}`, `/clientes/${idCliente(this, cliente)}`]) {
    await this.api('DELETE', ruta, undefined, this.tokenActual);
    this.intentosEliminar.push({ ruta, estado: this.respuesta.status });
  }
  this.gestionados = { usuario, cliente };
});

Then('no existe la opción de eliminarlos, solo de desactivarlos', async function () {
  for (const intento of this.intentosEliminar) {
    assert.ok([404, 405].includes(intento.estado), `DELETE ${intento.ruta} respondió ${intento.estado}`);
  }
  // Siguen existiendo y se pueden desactivar.
  const { usuario, cliente } = this.gestionados;
  await this.api('PATCH', `/usuarios/${idUsuario(this, usuario)}/desactivar`, undefined, this.tokenActual);
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
  await this.api('PATCH', `/clientes/${idCliente(this, cliente)}/desactivar`, undefined, this.tokenActual);
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
});

Then(/^"([^"]*)" (?:queda|sigue) en estado "([^"]*)"$/, async function (nombre, estado) {
  assert.equal((await leerUsuario(this, nombre)).estado, constante(estado));
});

Then('{string} no puede iniciar sesión', async function (correo) {
  await this.api('POST', '/login', { email: correo, password: this.contrasenas[correo] });
  assert.equal(this.respuesta.status, 422, `Inició sesión (${this.respuesta.status})`);
});

Then('{string} puede volver a iniciar sesión', async function (correo) {
  await this.api('POST', '/login', { email: correo, password: this.contrasenas[correo] });
  assert.equal(this.respuesta.status, 200, `No pudo iniciar sesión (${this.respuesta.status}): ${JSON.stringify(this.cuerpo)}`);
});

Then('{string} no aparece como responsable disponible', async function (nombre) {
  const token = await this.tokenAdministrador();
  await this.api('GET', '/catalogos', undefined, token);
  // El formulario solo ofrece los responsables ACTIVOS (DocumentoFormPage / reasignación).
  const disponible = this.cuerpo.responsables.find((r) => r.nombre_completo === nombre && r.estado === 'ACTIVO');
  assert.equal(disponible, undefined, `${nombre} aparece como responsable disponible`);
});

Then('el sistema no completa la desactivación', function () {
  rechazo(this);
  assert.equal(this.cuerpo.codigo, 'DOCUMENTOS_ASIGNADOS');
  this.mensajeRechazo = this.cuerpo.message;
});

Then('el sistema indica que tiene {int} documentos que deben reasignarse antes', function (cantidad) {
  assert.match(this.mensajeRechazo, new RegExp(`${cantidad} documentos asignados que deben reasignarse`));
});

Then('el historial de esos {int} documentos conserva que {string} fue su responsable anterior', async function (cantidad, nombre) {
  assert.equal(this.documentosDelUsuario.length, cantidad);
  const token = await this.tokenAdministrador();
  for (const codigo of this.documentosDelUsuario) {
    await this.api('GET', `/documentos/${await this.idDocumento(codigo)}/historial`, undefined, token);
    const ev = this.cuerpo.data.find((e) => e.evento === 'REASIGNACION');
    assert.ok(ev, `${codigo} no registra la reasignación`);
    assert.equal(ev.responsable_anterior, nombre);
  }
});

Then('el cliente no está disponible al registrar un documento', async function () {
  const catalogo = await catalogoSeg(this);
  const cliente = catalogo.clientes.find((c) => c.nombre_razon_social === this.clienteActual);
  assert.ok(!cliente || cliente.estado !== 'ACTIVO', `${this.clienteActual} sigue disponible`);
});

Then('sus {int} documentos se conservan sin cambios', async function (cantidad) {
  assert.equal(this.documentosDelCliente.length, cantidad);
  for (const codigo of this.documentosDelCliente) await conservaSusDatos(this, codigo);
  assert.equal((await leerCliente(this, this.clienteActual)).documentos_count, cantidad);
});

Then('el sistema rechaza la operación con el motivo {string}', function (motivo) {
  rechazo(this);
  assert.ok(this.cuerpo.message.includes(motivo), `Motivo: ${this.cuerpo.message}`);
});

Then('{string} sigue activa con rol {string}', async function (nombre, rol) {
  const u = await leerUsuario(this, nombre);
  assert.equal(u.estado, 'ACTIVO');
  assert.equal(u.rol, rol);
});

Then('el sistema rechaza el cambio e indica que debe reasignar {int} documentos antes', function (cantidad) {
  rechazo(this);
  assert.equal(this.cuerpo.codigo, 'DOCUMENTOS_ASIGNADOS');
  assert.match(this.cuerpo.message, new RegExp(`${cantidad} documentos asignados`));
});

Then('{string} conserva el rol {string}', async function (nombre, rol) {
  assert.equal((await leerUsuario(this, nombre)).rol, rol);
});
