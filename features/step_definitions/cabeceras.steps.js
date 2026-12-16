// Pasos de HU-021 (cabeceras de seguridad), contra la API real. Los de la vista
// previa están en digitalizacion.steps.js, junto a los de HU-017.
const { When, Then } = require('@cucumber/cucumber');
const assert = require('node:assert/strict');

When('se llama a la API en {string}', async function (ruta) {
  // Sin sesión: las cabeceras también deben venir en las respuestas de error (401, 405).
  await this.api('GET', ruta.replace(/^\/api/, ''));
});

When('consulta sus documentos', async function () {
  await this.api('GET', '/documentos', undefined, this.tokenActual);
  assert.equal(this.respuesta.status, 200, JSON.stringify(this.cuerpo));
});

Then('la respuesta trae la cabecera {string} con {string}', function (cabecera, valor) {
  assert.equal(this.respuesta.headers.get(cabecera), valor);
});

Then('la respuesta trae la cabecera {string} que contiene {string}', function (cabecera, texto) {
  const valor = this.respuesta.headers.get(cabecera) ?? '';
  assert.ok(valor.includes(texto), `${cabecera}: "${valor}" no contiene "${texto}"`);
});

Then('la respuesta no trae la cabecera {string}', function (cabecera) {
  assert.equal(this.respuesta.headers.get(cabecera), null);
});

Then('la respuesta no trae la cabecera {string} con {string}', function (cabecera, valor) {
  // HU-021 RN-03: la cabecera no debe estar; otro valor (p. ej. SAMEORIGIN) también bloquearía la SPA.
  const recibido = this.respuesta.headers.get(cabecera);
  assert.equal(recibido, null, `${cabecera} no debe estar (ni con "${valor}"), pero vino "${recibido}"`);
});
