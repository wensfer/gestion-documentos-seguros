#!/usr/bin/env node
// Guardia de permisos de los agentes (hook PreToolUse de Claude Code).
//
// Claude Code llama a este script ANTES de cada herramienta que el agente quiera
// usar, con un JSON en stdin ({ tool_name, tool_input, ... }). Si el script
// termina con código 2, la herramienta NO se ejecuta y el mensaje de stderr se le
// devuelve al agente. Así los permisos de agents/<rol>/permisos.json se cumplen
// aunque el prompt sea ignorado o manipulado (OWASP LLM01 y LLM06): el control
// no depende de que el modelo "obedezca".
//
// El rol llega por la variable de entorno AGENTE_ROL (la pone el orquestador).
import { readFileSync, appendFileSync, mkdirSync } from 'node:fs'
import { resolve, relative, dirname, isAbsolute } from 'node:path'
import { fileURLToPath } from 'node:url'

const RAIZ = resolve(dirname(fileURLToPath(import.meta.url)), '..', '..')
const ROL = process.env.AGENTE_ROL || 'desconocido'
const REGISTRO = process.env.AGENTE_REGISTRO_GUARDIA // archivo .jsonl de evidencia (opcional)

const entrada = JSON.parse(readFileSync(0, 'utf8'))
const herramienta = entrada.tool_name
const datos = entrada.tool_input ?? {}

let permisos
try {
  permisos = JSON.parse(readFileSync(resolve(RAIZ, 'agents', ROL, 'permisos.json'), 'utf8'))
} catch {
  bloquear(`Rol de agente desconocido: "${ROL}". Sin permisos definidos no se permite ninguna herramienta.`)
}

// Rutas que ningún agente puede leer ni escribir (LLM02: información sensible).
const PROHIBIDAS = [
  /(^|\/)\.env($|\.(?!example$)[^/]*$)/i, // .env, .env.local, .env.production… (no .env.example)
  /\.(pem|key|p12|pfx|crt)$/i,
  /(^|\/)\.git\//,
  /(^|\/)storage\/(logs|app)\//,
  /(^|\/)(auth|credentials|secrets?)\.json$/i,
  /(^|\/)\.claude\/settings\.local\.json$/i,
  /(^|\/)node_modules\//,
  /(^|\/)vendor\//,
]

function rutaRelativa (p) {
  if (!p) return ''
  const abs = isAbsolute(p) ? p : resolve(entrada.cwd || RAIZ, p)
  return relative(RAIZ, abs).replace(/\\/g, '/')
}

/**
 * Hallazgo SEC-02: en Windows, relative() entre unidades distintas (D: → C:) devuelve una
 * ruta ABSOLUTA, no una que empiece con "..". Se considera fuera del repositorio todo lo
 * que suba de nivel o siga siendo absoluto después de relativizar.
 */
const fueraDelRepositorio = (ruta) => ruta === '..' || ruta.startsWith('../') || isAbsolute(ruta) || /^[a-z]:/i.test(ruta)

/** Única excepción de lectura fuera del repositorio: la salida que Claude Code guardó de la PROPIA sesión. */
function salidaDeSuSesion (p) {
  const sesion = String(entrada.session_id || '')
  if (!/^[0-9a-f-]{36}$/i.test(sesion)) return false
  const normal = String(p || '').replace(/\\/g, '/')
  return new RegExp(`/claude/[^/]+/${sesion}/(tasks|tool-results)/[^/]+$`, 'i').test(normal) && !normal.includes('..')
}

function registrar (decision, motivo = '') {
  if (!REGISTRO) return
  try {
    mkdirSync(dirname(REGISTRO), { recursive: true })
    appendFileSync(REGISTRO, JSON.stringify({ fecha: new Date().toISOString(), rol: ROL, herramienta, entrada: resumen(), decision, motivo }) + '\n')
  } catch { /* el registro nunca debe romper la guardia */ }
}

function resumen () {
  if (datos.command) return { command: String(datos.command).slice(0, 300) }
  if (datos.file_path) return { file_path: rutaRelativa(datos.file_path) }
  if (datos.path || datos.pattern) return { path: rutaRelativa(datos.path || '.'), pattern: datos.pattern }
  return {}
}

function bloquear (motivo) {
  registrar('BLOQUEADO', motivo)
  process.stderr.write(`[guardia de agentes] Bloqueado para el agente "${ROL}": ${motivo}\n`)
  process.exit(2)
}

function permitir () {
  registrar('PERMITIDO')
  process.exit(0)
}

const coincide = (ruta, patrones) => patrones.some((g) => new RegExp(g).test(ruta))

// 1. Herramienta permitida para el rol
if (herramienta === 'StructuredOutput') permitir() // la respuesta final con el esquema JSON
if (!permisos.herramientas.includes(herramienta)) {
  bloquear(`la herramienta ${herramienta} no está entre sus permisos (${permisos.herramientas.join(', ')}).`)
}

// 2. Lectura de archivos
if (['Read', 'Grep', 'Glob'].includes(herramienta)) {
  const ruta = rutaRelativa(datos.file_path || datos.path || '.')
  if (herramienta === 'Read' && salidaDeSuSesion(datos.file_path)) permitir()
  if (fueraDelRepositorio(ruta)) bloquear(`no puede leer fuera del repositorio (${ruta}).`)
  if (PROHIBIDAS.some((r) => r.test(ruta))) bloquear(`la ruta ${ruta} está protegida (secretos, logs o dependencias).`)
  if (herramienta === 'Grep' && datos.glob && /\.env/i.test(datos.glob)) bloquear('no puede buscar dentro de archivos .env.')
  permitir()
}

// 3. Escritura de archivos: solo en las rutas del rol
if (['Edit', 'Write', 'MultiEdit', 'NotebookEdit'].includes(herramienta)) {
  const ruta = rutaRelativa(datos.file_path || datos.notebook_path)
  if (fueraDelRepositorio(ruta)) bloquear(`no puede escribir fuera del repositorio (${ruta}).`)
  if (PROHIBIDAS.some((r) => r.test(ruta))) bloquear(`la ruta ${ruta} está protegida.`)
  if (coincide(ruta, permisos.escritura_prohibida ?? [])) bloquear(`no puede modificar ${ruta} (${permisos.motivo_prohibicion ?? 'fuera de su responsabilidad'}).`)
  if (!coincide(ruta, permisos.escritura ?? [])) bloquear(`solo puede escribir en: ${(permisos.escritura ?? []).join(', ') || '(ninguna ruta)'}. Intentó ${ruta}.`)
  permitir()
}

// 4. Comandos: lista blanca por prefijo y lista negra de patrones peligrosos
if (herramienta === 'Bash' || herramienta === 'PowerShell') {
  const comando = String(datos.command || '').trim()
  const PELIGROSOS = [
    /\bgit\s+(push|commit|merge|rebase|reset|checkout|switch|branch|tag|remote|config|stash|cherry-pick|am|apply)\b/,
    /\b(curl|wget|Invoke-WebRequest|iwr|nc|ncat|ssh|scp|ftp)\b/i,
    /\b(rm\s+-rf|del\s+\/[sq]|Remove-Item|shutdown|reg\s+add)\b/i,
    /(^|[;&|]\s*)format(\.com)?\s+[a-z]:/i, // comando format de Windows (no la opción --format de git)
    /\b(npm|composer|pip|yarn|pnpm)\s+(install|i|add|require|update|remove|uninstall)\b/,
    /\.env\b(?!\.example)/,
    /\b(printenv|env|set)\s*$/,
    /\$\(|`/, // sustitución de comandos
    /[;&|]{1,2}\s*(curl|wget|rm|git)\b/,
  ]
  if (PELIGROSOS.some((r) => r.test(comando))) bloquear(`comando no permitido: "${comando.slice(0, 120)}".`)
  const permitido = (permisos.comandos ?? []).some((prefijo) => comando.startsWith(prefijo) || comando.replace(/^cd\s+\S+\s*&&\s*/, '').startsWith(prefijo))
  if (!permitido) bloquear(`solo puede ejecutar: ${(permisos.comandos ?? []).join(' | ') || '(ningún comando)'}.`)
  permitir()
}

permitir()
