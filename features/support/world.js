// Entorno de ejecución de los escenarios BDD.
//
// - Levanta la API Laravel en http://127.0.0.1:8001 con el servidor embebido de
//   PHP y la base de pruebas (BDD_DB, por defecto "backend_test"). Nunca usa la
//   base de desarrollo "backend".
// - Cada escenario que prepara datos reinicia la base (migrate:fresh) la primera
//   vez que los necesita, así los escenarios son independientes.
const { setWorldConstructor, BeforeAll, AfterAll, setDefaultTimeout, World } = require('@cucumber/cucumber');
const { spawn, execFileSync } = require('node:child_process');
const path = require('node:path');

setDefaultTimeout(60 * 1000);

const RAIZ = path.resolve(__dirname, '..', '..');
const BACKEND = path.join(RAIZ, 'BACKEND');
const PUERTO = process.env.BDD_PORT || '8001';
const API = `http://127.0.0.1:${PUERTO}/api`;
const BASE = process.env.BDD_DB || 'backend_test';

if (BASE === 'backend') {
  throw new Error('BDD_DB no puede ser la base de desarrollo "backend": los escenarios la reinician.');
}

// Copias digitales de los escenarios en una carpeta propia, que se vacía al reiniciar.
const DOCUMENTOS_RUTA = path.join(BACKEND, 'storage', 'app', 'bdd-documentos');
const ENTORNO = { ...process.env, DB_CONNECTION: 'pgsql', DB_DATABASE: BASE, APP_ENV: 'testing', DOCUMENTOS_RUTA };

let servidor;

BeforeAll(async function () {
  servidor = spawn(
    'php',
    // Igual que "php artisan serve": el router de Laravel espera ejecutarse desde public/.
    // No se usa "artisan serve" porque no transmite DB_DATABASE al proceso del servidor.
    ['-S', `127.0.0.1:${PUERTO}`, path.join(BACKEND, 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')],
    { cwd: path.join(BACKEND, 'public'), env: ENTORNO, stdio: 'ignore' },
  );
  for (let i = 0; i < 40; i++) {
    try {
      await fetch(`${API}/me`, { headers: { Accept: 'application/json' } });
      return;
    } catch {
      await new Promise((r) => setTimeout(r, 250));
    }
  }
  throw new Error(`La API no respondió en ${API}`);
});

AfterAll(function () {
  if (servidor) servidor.kill();
});

class MundoSeguros extends World {
  constructor(opciones) {
    super(opciones);
    this.baseLista = false;
    this.respuesta = null;
    this.cuerpo = null;
  }

  fixture(accion, datos) {
    return execFileSync('php', [path.join(__dirname, 'fixture.php'), accion], {
      cwd: RAIZ,
      env: ENTORNO,
      input: JSON.stringify(datos ?? null),
      stdio: ['pipe', 'pipe', 'pipe'],
      encoding: 'utf8',
    }).trim();
  }

  /** Envía un FormData (subida de archivos) o hace una descarga binaria. */
  async solicitudCruda(metodo, ruta, { formulario, token } = {}) {
    const headers = { Accept: 'application/json' };
    if (token) headers.Authorization = `Bearer ${token}`;
    this.respuesta = await fetch(`${API}${ruta}`, { method: metodo, headers, body: formulario });
    const tipo = this.respuesta.headers.get('content-type') || '';
    this.cuerpo = tipo.includes('application/json') ? await this.respuesta.json().catch(() => null) : null;
    return this.respuesta;
  }

  prepararBase() {
    if (!this.baseLista) {
      this.fixture('reiniciar');
      this.baseLista = true;
    }
  }

  async api(metodo, ruta, cuerpo, token) {
    const headers = { Accept: 'application/json', 'Content-Type': 'application/json' };
    if (token) headers.Authorization = `Bearer ${token}`;
    this.respuesta = await fetch(`${API}${ruta}`, {
      method: metodo,
      headers,
      body: cuerpo ? JSON.stringify(cuerpo) : undefined,
    });
    this.cuerpo = await this.respuesta.json().catch(() => null);
    return this.respuesta;
  }
}

setWorldConstructor(MundoSeguros);
