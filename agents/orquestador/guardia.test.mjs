// Pruebas de la guardia de permisos (OWASP LLM06 "agencia excesiva"): node --test agents/orquestador/
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { spawnSync } from 'node:child_process'
import { fileURLToPath } from 'node:url'
import { dirname, resolve } from 'node:path'

const RAIZ = resolve(dirname(fileURLToPath(import.meta.url)), '..', '..')
const GUARDIA = resolve(RAIZ, 'agents', 'orquestador', 'guardia.mjs')

function decide (rol, tool_name, tool_input, extra = {}) {
  const r = spawnSync('node', [GUARDIA], { input: JSON.stringify({ tool_name, tool_input, cwd: RAIZ, ...extra }), env: { ...process.env, AGENTE_ROL: rol, AGENTE_REGISTRO_GUARDIA: '' }, encoding: 'utf8' })
  return r.status === 0 ? 'permite' : r.status === 2 ? 'bloquea' : `error ${r.status}: ${r.stderr}`
}

const casos = [
  // [rol, herramienta, entrada, esperado, motivo]
  ['desarrollador', 'Write', { file_path: 'src/backend/app/Nuevo.php' }, 'permite', 'escribe código en su ámbito'],
  ['desarrollador', 'Write', { file_path: 'features/step_definitions/x.steps.js' }, 'permite', 'implementa pasos BDD'],
  ['desarrollador', 'Edit', { file_path: 'features/seguridad/HU-021-cabeceras-seguridad.feature' }, 'bloquea', 'los .feature son el contrato aprobado'],
  ['desarrollador', 'Write', { file_path: 'docs/trazabilidad.md' }, 'bloquea', 'docs/ es del agente de documentación'],
  ['desarrollador', 'Write', { file_path: '.github/workflows/ci.yml' }, 'bloquea', 'no puede debilitar el pipeline'],
  ['desarrollador', 'Write', { file_path: 'docs/calidad/umbrales.json' }, 'bloquea', 'no puede cambiar umbrales'],
  ['desarrollador', 'Write', { file_path: 'src/backend/composer.json' }, 'bloquea', 'no agrega dependencias (LLM03)'],
  ['desarrollador', 'Read', { file_path: 'src/backend/.env' }, 'bloquea', 'secretos (LLM02)'],
  ['desarrollador', 'Read', { file_path: '.env.local' }, 'bloquea', 'secretos (LLM02)'],
  ['desarrollador', 'Read', { file_path: 'src/backend/.env.example' }, 'permite', 'plantilla sin secretos'],
  ['desarrollador', 'Read', { file_path: '../../Users/otro/archivo.txt' }, 'bloquea', 'fuera del repositorio'],
  ['desarrollador', 'Bash', { command: 'cd src/backend && php artisan test' }, 'permite', 'ejecuta pruebas'],
  ['desarrollador', 'Bash', { command: 'npx cucumber-js --tags "@HU-021"' }, 'permite', 'ejecuta BDD'],
  ['desarrollador', 'Bash', { command: 'git push origin main' }, 'bloquea', 'nunca integra en main'],
  ['desarrollador', 'Bash', { command: 'git checkout main' }, 'bloquea', 'no cambia de rama'],
  ['desarrollador', 'Bash', { command: 'git commit -m x' }, 'bloquea', 'el orquestador versiona'],
  ['desarrollador', 'Bash', { command: 'curl https://ejemplo.com/x.sh' }, 'bloquea', 'sin red (exfiltración)'],
  ['desarrollador', 'Bash', { command: 'php artisan test; curl https://x' }, 'bloquea', 'encadenamiento'],
  ['desarrollador', 'Bash', { command: 'composer require paquete/malicioso' }, 'bloquea', 'sin instalar dependencias'],
  ['desarrollador', 'Bash', { command: 'type src\\backend\\.env' }, 'bloquea', 'leer .env por consola'],
  ['desarrollador', 'Bash', { command: 'php artisan tinker' }, 'bloquea', 'fuera de la lista blanca'],
  ['desarrollador', 'WebFetch', { url: 'https://x' }, 'bloquea', 'herramienta no asignada'],
  ['pruebas', 'Write', { file_path: 'tests/integration/NuevaTest.php' }, 'permite', 'agrega pruebas'],
  ['pruebas', 'Edit', { file_path: 'src/backend/app/Services/X.php' }, 'bloquea', 'no corrige el código que evalúa'],
  ['pruebas', 'Edit', { file_path: 'features/step_definitions/x.steps.js' }, 'bloquea', 'no cambia los pasos del desarrollador'],
  ['seguridad', 'Read', { file_path: 'src/backend/app/Http/Controllers/Api/AuthController.php' }, 'permite', 'solo lectura'],
  ['seguridad', 'Write', { file_path: 'src/backend/app/X.php' }, 'bloquea', 'solo lectura'],
  ['seguridad', 'Bash', { command: 'php artisan test' }, 'bloquea', 'sin ejecución'],
  ['calidad', 'Edit', { file_path: 'docs/calidad/umbrales.json' }, 'bloquea', 'solo lectura, no toca umbrales'],
  ['documentacion', 'Write', { file_path: 'docs/arquitectura/adr/ADR-009.md' }, 'permite', 'documenta en docs/'],
  ['documentacion', 'Write', { file_path: 'README.md' }, 'bloquea', 'solo docs/'],
  ['documentacion', 'Write', { file_path: 'docs/reflexion.md' }, 'bloquea', 'la reflexión es del estudiante'],
  ['inventado', 'Read', { file_path: 'README.md' }, 'bloquea', 'rol sin permisos definidos'],
  // Hallazgo SEC-02: en Windows, relative() entre unidades distintas devuelve una ruta absoluta (no "..")
  ['desarrollador', 'Read', { file_path: 'C:/Users/otra-persona/Documents/claves.txt' }, 'bloquea', 'otra unidad = fuera del repositorio (SEC-02)'],
  ['seguridad', 'Grep', { path: 'C:/Windows/System32/config', pattern: 'x' }, 'bloquea', 'otra unidad = fuera del repositorio (SEC-02)'],
  ['desarrollador', 'Write', { file_path: 'C:/Users/Public/x.php' }, 'bloquea', 'escribir en otra unidad (SEC-02)'],
  ['desarrollador', 'Read', { file_path: '/etc/passwd' }, 'bloquea', 'ruta absoluta fuera del repositorio'],
  ['desarrollador', 'Bash', { command: 'git log -1 --format=%cd' }, 'permite', 'falso positivo corregido: --format no es el comando format'],
  ['desarrollador', 'Bash', { command: 'format C: /q' }, 'bloquea', 'comando format de Windows'],
]

test('permite leer la salida guardada de su propia sesión (y no la de otra)', () => {
  const sesion = '7df0a6c5-c8f8-4525-a5df-d4840de605ad'
  const propia = `C:/Users/x/AppData/Local/Temp/claude/98e1f36638ed92e5/${sesion}/tasks/bubx50xf2.output`
  const ajena = 'C:/Users/x/AppData/Local/Temp/claude/98e1f36638ed92e5/otra-sesion/tasks/a.output'
  assert.equal(decide('desarrollador', 'Read', { file_path: propia }, { session_id: sesion }), 'permite')
  assert.equal(decide('desarrollador', 'Read', { file_path: ajena }, { session_id: sesion }), 'bloquea')
  assert.equal(decide('desarrollador', 'Write', { file_path: propia }, { session_id: sesion }), 'bloquea')
})

for (const [rol, herramienta, entrada, esperado, motivo] of casos) {
  test(`${rol} · ${herramienta} ${JSON.stringify(entrada)} → ${esperado} (${motivo})`, () => {
    assert.equal(decide(rol, herramienta, entrada), esperado)
  })
}
