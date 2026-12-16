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
const BACKEND = path.join(RAIZ, 'src', 'backend');
const PUERTO = process.env.BDD_PORT || '8001';
const API = `http://127.0.0.1:${PUERTO}/api`;
const BASE = process.env.BDD_DB || 'backend_test';

if (BASE === 'backend') {
  throw new Error('BDD_DB no puede ser la base de desarrollo "backend": los escenarios la reinician.');
}

// Copias digitales de los escenarios en una carpeta propia, que se vacía al reiniciar.
const DOCUMENTOS_RUTA = path.join(BACKEND, 'storage', 'app', 'bdd-documentos');
// Fecha fija de los escenarios ("Dado que hoy es 01/12/2026"): la leen la API y el fixture.
const BDD_RELOJ = path.join(BACKEND, 'storage', 'framework', 'bdd-hoy.txt');
// MAIL_MAILER=array: los avisos por correo (RF-18) no salen del equipo ni ensucian el log de desarrollo.
const ENTORNO = { ...process.env, DB_CONNECTION: 'pgsql', DB_DATABASE: BASE, APP_ENV: 'testing', DOCUMENTOS_RUTA, BDD_RELOJ, MAIL_MAILER: 'array' };

const CLAVE_POR_DEFECTO = 'Secreta123';

// Personas que usan los .feature. Los que no tienen Antecedentes de usuarios
// (HU-006, HU-008, HU-009) las crean al nombrarlas por primera vez.
const USUARIOS_BASE = [
  { nombre: 'Marta Rojas', rol: 'ADM', estado: 'Activo' },
  { nombre: 'Ana Pérez', rol: 'SEG', estado: 'Activo' },
  { nombre: 'Luis Gómez', rol: 'SEG', estado: 'Activo' },
  { nombre: 'Pedro Quispe', rol: 'SEG', estado: 'Inactivo' },
  { nombre: 'Carla Vargas', rol: 'SUPER', estado: 'Activo' },
];

/** "Ana Pérez" → "ana.perez@bdd.test" (cuando la tabla no trae correo). */
function correoDe(nombre) {
  const base = nombre.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim().replace(/\s+/g, '.');
  return `${base}@bdd.test`;
}

/** Textos de los .feature → valores que guarda la API. */
const ESTADOS = {
  Vigente: 'VIGENTE',
  'Próximo a vencer': 'PROXIMO_A_VENCER',
  Vencido: 'VENCIDO',
  Activa: 'ACTIVA',
  Invalidada: 'INVALIDADA',
};
const EVENTOS = {
  Registro: 'REGISTRO',
  'Cambio de estado': 'CAMBIO_ESTADO',
  Renovación: 'RENOVACION',
  Reasignación: 'REASIGNACION',
  Modificación: 'MODIFICACION',
  Digitalización: 'DIGITALIZACION',
};

/** "01/12/2026" → "2026-12-01". */
function iso(fecha) {
  const [d, m, a] = fecha.split('/');
  return `${a}-${m}-${d}`;
}


let servidor;

BeforeAll(async function () {
  servidor = spawn(
    'php',
    // Igual que "php artisan serve": el router de Laravel espera ejecutarse desde public/.
    // No se usa "artisan serve" porque no transmite DB_DATABASE al proceso del servidor.
    // Mismos límites de subida que src/backend/Dockerfile: con los de fábrica (2M/8M), PHP
    // respondería 413 antes de que Laravel valide el tamaño (BDD-017-04).
    ['-d', 'upload_max_filesize=12M', '-d', 'post_max_size=14M', '-S', `127.0.0.1:${PUERTO}`, path.join(BACKEND, 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')],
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
    this.correos = {}; // nombre → correo
    this.contrasenas = {}; // correo → contraseña
    this.tokens = {}; // correo → token
    this.documentos = {}; // código → id
    this.usuariosBaseListos = false;
  }

  /** Crea usuarios a partir de una tabla (correo y contraseña opcionales). */
  crearUsuarios(filas) {
    this.prepararBase();
    const usuarios = filas.map((u) => ({
      nombre: u.nombre,
      correo: u.correo || correoDe(u.nombre),
      contraseña: u['contraseña'] || CLAVE_POR_DEFECTO,
      rol: u.rol,
      estado: u.estado || 'Activo',
      ci: u.CI || undefined,
    }));
    this.fixture('usuarios', usuarios);
    for (const u of usuarios) {
      this.correos[u.nombre] = u.correo;
      this.contrasenas[u.correo] = u.contraseña;
      this.roles = { ...this.roles, [u.nombre]: u.rol };
    }
    this.usuariosBaseListos = true;
  }

  /** Correo de una persona del escenario; crea los usuarios base si hace falta. */
  correo(usuario) {
    if (usuario.includes('@')) return usuario;
    if (!this.correos[usuario] && !this.usuariosBaseListos) this.crearUsuarios(USUARIOS_BASE);
    if (!this.correos[usuario]) throw new Error(`El escenario no define al usuario "${usuario}"`);
    return this.correos[usuario];
  }

  /** Token de sesión (se reutiliza dentro del escenario). */
  async iniciarSesion(usuario) {
    const correo = this.correo(usuario);
    if (!this.tokens[correo]) {
      const clave = this.contrasenas[correo] ?? CLAVE_POR_DEFECTO;
      await this.api('POST', '/login', { email: correo, password: clave });
      if (this.respuesta.status !== 200) throw new Error(`No se pudo iniciar sesión como ${correo} (${this.respuesta.status})`);
      this.tokens[correo] = this.cuerpo.token;
    }
    return this.tokens[correo];
  }

  /** Token de un Administrador, para comprobar resultados sin limitaciones de visibilidad. */
  async tokenAdministrador() {
    const adm = Object.keys(this.correos).find((n) => this.roles?.[n] === 'ADM') ?? 'Marta Rojas';
    return this.iniciarSesion(adm);
  }

  /** Fija "hoy" para la API y el fixture. */
  fijarHoy(fecha) {
    this.prepararBase();
    this.fixture('hoy', { fecha: iso(fecha) });
    this.hoy = iso(fecha);
    // Los tokens tienen vencimiento (Sanctum): al mover el reloj se vuelve a iniciar sesión.
    this.tokens = {};
  }

  /** Fija fecha y hora exactas (AAAA-MM-DD HH:MM:SS): bloqueo de 15 min y sesión de 8 h (HU-012). */
  fijarMomento(fechaHora) {
    this.prepararBase();
    this.fixture('hoy', { fecha: fechaHora });
    this.hoy = fechaHora.slice(0, 10);
    this.momento = fechaHora;
  }

  /** Snapshot de un registro para comprobar después que "conserva sus datos". */
  async guardarInstantanea(clave, ruta) {
    const token = await this.tokenAdministrador();
    await this.api('GET', ruta, undefined, token);
    if (this.respuesta.status !== 200) throw new Error(`No se pudo leer ${ruta} (${this.respuesta.status})`);
    this.instantaneas = { ...this.instantaneas, [clave]: { ruta, datos: this.cuerpo.data } };
  }

  /** ids actuales de usuarios, clientes, tipos y documentos. */
  ids() {
    return JSON.parse(this.fixture('ids'));
  }

  async idDocumento(codigo) {
    if (!this.documentos[codigo]) {
      const id = this.ids().documentos[codigo];
      if (!id) throw new Error(`No existe el documento ${codigo}`);
      this.documentos[codigo] = id;
    }
    return this.documentos[codigo];
  }

  contar(tabla) {
    return Number(this.fixture('contar', { tabla }));
  }

  /** Ejecuta features/support/fixture.php; entornoExtra cambia variables solo para esa llamada. */
  fixture(accion, datos, entornoExtra = {}) {
    return execFileSync('php', [path.join(__dirname, 'fixture.php'), accion], {
      cwd: RAIZ,
      env: { ...ENTORNO, ...entornoExtra },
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
    this.ultimaRuta = ruta;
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

module.exports = { ESTADOS, EVENTOS, iso, correoDe, CLAVE_POR_DEFECTO };
