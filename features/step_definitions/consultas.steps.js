// Pasos de la búsqueda rápida (HU-005 CA-09) y del panel de inicio (HU-019),
// ejecutados contra la API real con la fecha fija del escenario.
const { When, Then } = require('@cucumber/cucumber');
const assert = require('node:assert/strict');

/** "DOC-0003, DOC-0004" → ['DOC-0003', 'DOC-0004'] */
const lista = (texto) => texto.split(',').map((c) => c.trim()).filter(Boolean);

// ---------------------------------------------------------------------------
// HU-005 Búsqueda rápida
// ---------------------------------------------------------------------------

When('busca {string}', async function (texto) {
  await this.api('GET', `/documentos?buscar=${encodeURIComponent(texto)}&por_pagina=100`, undefined, this.tokenActual);
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
  this.consulta = this.cuerpo.data;
});

Then('obtiene solo los documentos {string}', function (codigos) {
  assert.deepEqual(this.consulta.map((d) => d.codigo).sort(), lista(codigos).sort());
});

// ---------------------------------------------------------------------------
// HU-019 Panel de inicio
// ---------------------------------------------------------------------------

const CONTADORES = {
  Vigentes: 'VIGENTE',
  'Próximos a vencer': 'PROXIMO_A_VENCER',
  Vencidos: 'VENCIDO',
};

When('abre el panel de inicio', async function () {
  await this.api('GET', '/resumen', undefined, this.tokenActual);
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
  this.panel = this.cuerpo;
});

Then('ve los contadores:', function (tabla) {
  for (const [texto, valor] of Object.entries(tabla.rowsHash())) {
    assert.equal(this.panel.documentos[CONTADORES[texto]], Number(valor), `Contador "${texto}"`);
  }
});

Then('la lista de documentos que vencen esta semana es {string}', function (codigos) {
  // El orden importa: primero el que vence antes.
  assert.deepEqual(this.panel.vencen_esta_semana.map((d) => d.codigo), lista(codigos));
});

Then('cada documento de la lista muestra su responsable', function () {
  for (const d of this.panel.vencen_esta_semana) {
    assert.ok(d.responsable, `${d.codigo} no muestra el responsable`);
  }
  const porCodigo = Object.fromEntries(this.panel.vencen_esta_semana.map((d) => [d.codigo, d.responsable]));
  assert.equal(porCodigo['DOC-0704'], 'Luis Gómez');
});

// ---------------------------------------------------------------------------
// HU-005 Consultar documentos con filtros
// ---------------------------------------------------------------------------

const { Given } = require('@cucumber/cucumber');
const fs = require('node:fs');
const path = require('node:path');
const { ESTADOS, EVENTOS, iso } = require('../support/world');
const { crearDocumento, verDocumento } = require('./documentos.steps');

/** id del tipo; si el catálogo no lo tiene, se crea activo y sin documentos. */
function idTipoOCrear(mundo, nombre) {
  let id = mundo.ids().tipos[nombre];
  if (!id) {
    mundo.fixture('tipos', [{ tipo: nombre, requiere: false, estado: 'Activo' }]);
    id = mundo.ids().tipos[nombre];
  }
  return id;
}

When(/^consulta los documentos(?: de tipo "([^"]*)")?(?: del cliente "([^"]*)")?(?: del responsable "([^"]*)")?(?: con estado "([^"]*)")?(?: con vencimiento desde ([0-9]{2}\/[0-9]{2}\/[0-9]{4}) hasta ([0-9]{2}\/[0-9]{2}\/[0-9]{4}))?(?: sin filtros)?$/, async function (tipo, cliente, responsable, estado, desde, hasta) {
  const ids = this.ids();
  const filtros = { por_pagina: 100 };
  if (tipo) filtros.tipo_documento_id = idTipoOCrear(this, tipo);
  if (cliente) filtros.cliente_id = ids.clientes[cliente];
  if (responsable) filtros.responsable_id = ids.usuarios[this.correo(responsable)];
  if (estado) filtros.estado = ESTADOS[estado];
  if (desde) filtros.desde = iso(desde);
  if (hasta) filtros.hasta = iso(hasta);
  await this.api('GET', `/documentos?${new URLSearchParams(filtros)}`, undefined, this.tokenActual);
  this.consulta = this.respuesta.status === 200 ? this.cuerpo.data : null;
});

Then('obtiene los {int} documentos', function (cantidad) {
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
  assert.equal(this.consulta.length, cantidad);
});

// Compartido con HU-011: la consulta y los reportes usan la misma validación de filtros.
Then('el sistema indica que el rango de fechas no es válido', function () {
  assert.equal(this.respuesta.status, 422, JSON.stringify(this.cuerpo));
  assert.match(this.cuerpo.errors?.hasta?.[0] ?? '', /rango de fechas no es válido/);
});

// "No se encontraron documentos" es el texto de la tabla vacía (DocumentosPage.vue);
// "documento no encontrado" es la respuesta 404 de la API (HU-010).
Then('el sistema informa {string}', function (mensaje) {
  if (this.respuesta.status === 404) {
    assert.equal(this.cuerpo.codigo, 'NO_ENCONTRADO');
    assert.ok(this.cuerpo.message.toLowerCase().includes(mensaje.toLowerCase()), this.cuerpo.message);
    return;
  }
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
  assert.deepEqual(this.consulta, []);
  const pagina = fs.readFileSync(path.join(__dirname, '..', '..', 'src', 'frontend', 'src', 'pages', 'DocumentosPage.vue'), 'utf8');
  assert.ok(pagina.includes(`no-data-label="${mensaje}"`), `La pantalla no muestra "${mensaje}" cuando no hay resultados`);
});

When('intenta ver el detalle del documento {string}', async function (codigo) {
  await this.api('GET', `/documentos/${await this.idDocumento(codigo)}`, undefined, this.tokenActual);
});

Given('que el documento {string} figuraba como {string} con vencimiento {fecha}', async function (codigo, estado, vencimiento) {
  const documento = await verDocumento(this, codigo);
  assert.equal(documento.estado, ESTADOS[estado]);
  assert.equal(documento.fecha_vencimiento, vencimiento);
  this.codigoActual = codigo;
});

When('consulta el documento {string}', async function (codigo) {
  await this.api('GET', `/documentos/${await this.idDocumento(codigo)}`, undefined, this.tokenActual);
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
  this.documentoConsultado = this.cuerpo.data;
});

Then('el documento aparece con estado {string}', function (estado) {
  assert.equal(this.documentoConsultado.estado, ESTADOS[estado]);
});

// HU-005 (SOL-08) y HU-007: cambio de estado automático, cuyo autor es "Sistema".
Then(/^el historial de "([^"]*)" registra un "([^"]*)" de "([^"]*)" a "([^"]*)" con (?:el )?autor "([^"]*)"(?: \(SOL-08\))?$/, async function (codigo, evento, de, a, autor) {
  const token = await this.tokenAdministrador();
  await this.api('GET', `/documentos/${await this.idDocumento(codigo)}/historial`, undefined, token);
  const ev = this.cuerpo.data.find((e) => e.evento === EVENTOS[evento] && e.estado_anterior === ESTADOS[de]);
  assert.ok(ev, `No hay "${evento}" desde "${de}": ${JSON.stringify(this.cuerpo.data)}`);
  assert.equal(ev.estado_nuevo, ESTADOS[a]);
  assert.equal(ev.usuario, autor);
});

// ---------------------------------------------------------------------------
// HU-010 Consultar el historial
// ---------------------------------------------------------------------------

/** "16/11/2026 00:05" → "2026-11-16 00:05:00". */
const fechaHora = (texto) => {
  const [fecha, hora] = texto.trim().split(/\s+/);
  return `${iso(fecha)} ${hora}:00`;
};

const FECHA = '([0-9]{2}\\/[0-9]{2}\\/[0-9]{4})';

Given(/^(?:que )?el documento "([^"]*)" tiene el historial:$/, function (codigo, tabla) {
  this.prepararBase();
  const persona = (nombre) => (!nombre || nombre === 'Sistema' ? null : this.correo(nombre));
  let responsable = null;
  let estado = null;
  let vigencia = null;
  let vencimiento = null;
  const eventos = tabla.hashes().map((f) => {
    const ev = {
      fecha_hora: fechaHora(f['fecha y hora']),
      evento: EVENTOS[f.evento],
      estado_anterior: f['estado anterior'] ? ESTADOS[f['estado anterior']] : null,
      estado_nuevo: f['estado nuevo'] ? ESTADOS[f['estado nuevo']] : null,
      usuario: persona(f.usuario),
    };
    if (ev.evento === 'REGISTRO') responsable = ev.usuario;
    if (ev.estado_nuevo) estado = ev.estado_nuevo;
    const renov = new RegExp(`${FECHA}\\s*–\\s*${FECHA}\\s*→\\s*${FECHA}\\s*–\\s*${FECHA}`).exec(f.detalle);
    if (renov) {
      const [, va, vea, vn, ven] = renov.map((x, i) => (i ? iso(x) : x));
      ev.renovacion = { vigencia_anterior: va, vencimiento_anterior: vea, vigencia_nueva: vn, vencimiento_nueva: ven };
      vigencia = vn;
      vencimiento = ven;
    }
    const reasig = /responsable anterior (.+?) → responsable nuevo (.+)$/.exec(f.detalle.trim());
    if (reasig) {
      ev.responsable_anterior = persona(reasig[1]);
      ev.responsable_nuevo = persona(reasig[2]);
      responsable = ev.responsable_nuevo;
    }
    return ev;
  });
  this.documentos[codigo] = Number(this.fixture('historial', {
    codigo, responsable, estado, vigencia, vencimiento, eventos,
  }));
  this.codigoActual = codigo;
});

When(/^consulta el historial de "([^"]*)"$/, async function (codigo) {
  this.codigoActual = codigo;
  await this.api('GET', `/documentos/${await this.idDocumento(codigo)}/historial`, undefined, this.tokenActual);
  this.historialConsultado = this.respuesta.status === 200 ? this.cuerpo.data : null;
});

When('consulta el historial de un documento que no existe', async function () {
  await this.api('GET', '/documentos/999999/historial', undefined, this.tokenActual);
});

Then(/^ve los eventos "([^"]*)"(?: en ese orden|, incluidos los anteriores a la reasignación)$/, function (lista) {
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
  const esperados = lista.split(',').map((e) => EVENTOS[e.trim()]);
  assert.deepEqual(this.historialConsultado.map((e) => e.evento), esperados);
});

const eventoConsultado = (mundo, nombre) => {
  const ev = mundo.historialConsultado.find((e) => e.evento === EVENTOS[nombre]);
  assert.ok(ev, `No hay evento "${nombre}"`);
  return ev;
};

Then(new RegExp(`^el evento "([^"]*)" muestra el estado anterior "([^"]*)", el nuevo "([^"]*)", la fecha ${FECHA} (\\d{2}:\\d{2}) y el autor "([^"]*)"$`), function (evento, de, a, fecha, hora, autor) {
  const ev = eventoConsultado(this, evento);
  assert.equal(ev.estado_anterior, ESTADOS[de]);
  assert.equal(ev.estado_nuevo, ESTADOS[a]);
  assert.equal(ev.created_at.slice(0, 16), `${iso(fecha)}T${hora}`);
  assert.equal(ev.usuario, autor);
});

Then(new RegExp(`^el evento "([^"]*)" muestra la vigencia y el vencimiento anteriores ${FECHA} y ${FECHA}, los nuevos ${FECHA} y ${FECHA}, y el usuario "([^"]*)"$`), function (evento, va, vea, vn, ven, usuario) {
  const ev = eventoConsultado(this, evento);
  assert.ok(ev.renovacion, 'El evento no incluye la renovación');
  assert.equal(ev.renovacion.fecha_vigencia_anterior, iso(va));
  assert.equal(ev.renovacion.fecha_vencimiento_anterior, iso(vea));
  assert.equal(ev.renovacion.fecha_vigencia_nueva, iso(vn));
  assert.equal(ev.renovacion.fecha_vencimiento_nueva, iso(ven));
  assert.equal(ev.usuario, usuario);
});

Then('el evento {string} muestra el responsable anterior {string}, el nuevo {string} y el usuario {string}', function (evento, anterior, nuevo, usuario) {
  const ev = eventoConsultado(this, evento);
  assert.equal(ev.responsable_anterior, anterior);
  assert.equal(ev.responsable_nuevo, nuevo);
  assert.equal(ev.usuario, usuario);
});

// La API no publica rutas para cambiar o borrar eventos del historial (HU-010 RN-02):
// se prueban las que un cliente intentaría.
async function intentarSobreEventos(mundo, metodos) {
  const doc = await mundo.idDocumento(mundo.codigoActual);
  const ev = mundo.historialConsultado[0].id;
  const estados = [];
  for (const metodo of metodos) {
    for (const ruta of [`/documentos/${doc}/historial/${ev}`, `/historial/${ev}`, `/documentos/${doc}/historial`]) {
      await mundo.api(metodo, ruta, { evento: 'MODIFICACION', estado_nuevo: 'VENCIDO' }, mundo.tokenActual);
      estados.push(`${metodo} ${ruta} → ${mundo.respuesta.status}`);
      assert.ok([404, 405].includes(mundo.respuesta.status), estados.at(-1));
    }
  }
}

Then('no tiene opción de editar ni eliminar eventos', async function () {
  await intentarSobreEventos(this, ['DELETE']);
});

Then('si intenta modificar un evento, el sistema no lo permite y el historial no cambia', async function () {
  const antes = this.historialConsultado;
  await intentarSobreEventos(this, ['PUT', 'PATCH']);
  await this.api('GET', `/documentos/${await this.idDocumento(this.codigoActual)}/historial`, undefined, this.tokenActual);
  assert.deepEqual(this.cuerpo.data, antes);
});

Given(/^(?:que )?el documento "([^"]*)" está asignado a "([^"]*)"$/, function (codigo, responsable) {
  crearDocumento(this, { codigo, responsable });
});

Then('ve el historial del documento', function () {
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
  assert.ok(this.historialConsultado.length >= 1);
});

Given('que el documento {string} fue reasignado de {string} a {string} el {fecha}', async function (codigo, anterior, nuevo, fecha) {
  const token = await this.tokenAdministrador();
  await this.api('GET', `/documentos/${await this.idDocumento(codigo)}/historial`, undefined, token);
  const ev = this.cuerpo.data.find((e) => e.evento === 'REASIGNACION');
  assert.ok(ev, 'El documento no tiene reasignación');
  assert.equal(ev.responsable_anterior, anterior);
  assert.equal(ev.responsable_nuevo, nuevo);
  assert.ok(ev.created_at.startsWith(fecha));
});

Then('si {string} consulta el historial de {string}, el sistema le deniega el acceso', async function (usuario, codigo) {
  const token = await this.iniciarSesion(usuario);
  await this.api('GET', `/documentos/${await this.idDocumento(codigo)}/historial`, undefined, token);
  assert.equal(this.respuesta.status, 403, JSON.stringify(this.cuerpo));
  assert.equal(this.cuerpo.codigo, 'SIN_PERMISO');
});
