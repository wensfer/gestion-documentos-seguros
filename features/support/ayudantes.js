// Ayudantes compartidos por los pasos de administración (HU-001, HU-002, HU-016),
// modificación (HU-015), reasignación (HU-013) y seguridad (HU-012).
// No registra pasos: solo funciones que reciben el "mundo" del escenario.
const assert = require('node:assert/strict');

/** "Activo" → "ACTIVO"; "Natural" → "NATURAL"; "Jurídico" → "JURIDICO". */
const constante = (texto) => texto.normalize('NFD').replace(/[̀-ͯ]/g, '').toUpperCase();

/** "DOC-0001, DOC-0002" o "\"DOC-0001\", \"DOC-0002\" y \"DOC-0003\"" → códigos. */
const codigos = (texto) => texto.replace(/"/g, '').split(/,|\sy\s/).map((c) => c.trim()).filter(Boolean);

function idUsuario(mundo, nombre) {
  const id = mundo.ids().usuarios[mundo.correo(nombre)];
  if (!id) throw new Error(`No existe el usuario ${nombre}`);
  return id;
}

function idCliente(mundo, nombre) {
  const id = mundo.ids().clientes[nombre];
  if (!id) throw new Error(`No existe el cliente ${nombre}`);
  return id;
}

function idTipo(mundo, nombre) {
  const id = mundo.ids().tipos[nombre];
  if (!id) throw new Error(`No existe el tipo de documento ${nombre}`);
  return id;
}

/** ¿El nombre es una persona del escenario (usuario) o un cliente? */
const esUsuario = (mundo, nombre) => Boolean(mundo.correos[nombre]) || nombre.includes('@');
const esDocumento = (nombre) => /^DOC-/.test(nombre);

/** Ruta de la API para leer el registro por su nombre (usuario, cliente o documento). */
async function rutaDe(mundo, nombre) {
  if (esDocumento(nombre)) return `/documentos/${await mundo.idDocumento(nombre)}`;
  if (esUsuario(mundo, nombre)) return `/usuarios/${idUsuario(mundo, nombre)}`;
  return `/clientes/${idCliente(mundo, nombre)}`;
}

async function guardarInstantanea(mundo, nombre) {
  await mundo.guardarInstantanea(nombre, await rutaDe(mundo, nombre));
}

/** Compara el registro con la instantánea tomada antes de la operación. */
async function conservaSusDatos(mundo, nombre) {
  const previa = mundo.instantaneas?.[nombre];
  assert.ok(previa, `No se tomó la instantánea de ${nombre} antes de la operación`);
  const respuesta = mundo.respuesta;
  const cuerpo = mundo.cuerpo;
  const token = await mundo.tokenAdministrador();
  await mundo.api('GET', previa.ruta, undefined, token);
  assert.equal(mundo.respuesta.status, 200);
  assert.deepEqual(mundo.cuerpo.data, previa.datos, `Los datos de ${nombre} cambiaron`);
  // Restaura la respuesta de la operación para los pasos siguientes.
  mundo.respuesta = respuesta;
  mundo.cuerpo = cuerpo;
}

/** Lee un usuario como Administrador. */
async function leerUsuario(mundo, nombre) {
  const token = await mundo.tokenAdministrador();
  await mundo.api('GET', `/usuarios/${idUsuario(mundo, nombre)}`, undefined, token);
  assert.equal(mundo.respuesta.status, 200, JSON.stringify(mundo.cuerpo));
  return mundo.cuerpo.data;
}

async function leerCliente(mundo, nombre) {
  const token = await mundo.tokenAdministrador();
  await mundo.api('GET', `/clientes/${idCliente(mundo, nombre)}`, undefined, token);
  assert.equal(mundo.respuesta.status, 200, JSON.stringify(mundo.cuerpo));
  return mundo.cuerpo.data;
}

/**
 * PUT /usuarios/{id} con todos los datos actuales más los cambios (la API exige
 * el formulario completo). Se envía con la sesión actual del escenario.
 */
async function editarUsuario(mundo, nombre, cambios) {
  const u = await leerUsuario(mundo, nombre);
  mundo.instantaneas = { ...mundo.instantaneas, [nombre]: { ruta: `/usuarios/${u.id}`, datos: u } };
  const cuerpo = {
    nombres: u.nombres, apellidos: u.apellidos, ci: u.ci, email: u.email, rol: u.rol, telefono: u.telefono, ...cambios,
  };
  await mundo.api('PUT', `/usuarios/${u.id}`, cuerpo, mundo.tokenActual);
}

async function editarCliente(mundo, nombre, cambios) {
  const c = await leerCliente(mundo, nombre);
  mundo.instantaneas = { ...mundo.instantaneas, [nombre]: { ruta: `/clientes/${c.id}`, datos: c } };
  const cuerpo = {
    tipo_cliente: c.tipo_cliente,
    nombre_razon_social: c.nombre_razon_social,
    ci_nit: c.ci_nit,
    email: c.email,
    telefono: c.telefono,
    direccion: c.direccion,
    ...cambios,
  };
  await mundo.api('PUT', `/clientes/${c.id}`, cuerpo, mundo.tokenActual);
}

/** PUT /documentos/{id} parcial (la modificación acepta solo los campos cambiados). */
async function editarDocumento(mundo, codigo, cambios) {
  await guardarInstantanea(mundo, codigo);
  mundo.codigoActual = codigo;
  await mundo.api('PUT', `/documentos/${await mundo.idDocumento(codigo)}`, cambios, mundo.tokenActual);
}

module.exports = {
  constante,
  codigos,
  idUsuario,
  idCliente,
  idTipo,
  esUsuario,
  esDocumento,
  guardarInstantanea,
  conservaSusDatos,
  leerUsuario,
  leerCliente,
  editarUsuario,
  editarCliente,
  editarDocumento,
};
