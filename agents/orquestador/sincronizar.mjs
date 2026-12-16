#!/usr/bin/env node
// Genera .claude/agents/<rol>.md (definiciones de subagentes de Claude Code) a partir de
// agents/<rol>/prompt.md y agents/<rol>/permisos.json, para que el mismo prompt versionado
// sirva en el orquestador (claude -p) y en una sesión interactiva (/agents).
// Con --verificar no escribe: falla si las definiciones no coinciden (lo ejecuta el pipeline).
import { readFileSync, writeFileSync, mkdirSync, existsSync } from 'node:fs'
import { join, resolve, dirname } from 'node:path'
import { fileURLToPath } from 'node:url'

const RAIZ = resolve(dirname(fileURLToPath(import.meta.url)), '..', '..')
const ROLES = ['desarrollador', 'pruebas', 'seguridad', 'calidad', 'documentacion']
const DESCRIPCIONES = {
  desarrollador: 'Implementa una historia de usuario a partir de sus criterios de aceptación y escenarios BDD, en la rama agente/hu-xxx (nunca en main).',
  pruebas: 'Verifica de forma independiente que una historia esté probada: revisa la cobertura de criterios, agrega pruebas en tests/ y ejecuta PHPUnit y Cucumber. Aprueba o rechaza.',
  seguridad: 'Revisa (solo lectura) el diff y los reportes SAST/SCA/DAST contra el modelo de amenazas, ASVS y OWASP Top 10; clasifica hallazgos y aprueba o rechaza.',
  calidad: 'Evalúa (solo lectura) las métricas medidas contra los umbrales ISO/IEC 25010 y la mantenibilidad del diff; aprueba o rechaza.',
  documentacion: 'Tras la aprobación humana, actualiza trazabilidad, ADR y OpenAPI; solo escribe en docs/.',
}
const verificar = process.argv.includes('--verificar')
let diferencias = 0
mkdirSync(join(RAIZ, '.claude', 'agents'), { recursive: true })

for (const rol of ROLES) {
  const permisos = JSON.parse(readFileSync(join(RAIZ, 'agents', rol, 'permisos.json'), 'utf8'))
  const prompt = readFileSync(join(RAIZ, 'agents', rol, 'prompt.md'), 'utf8').replace(/\r\n/g, '\n')
  const contenido = `---
name: ${rol}
description: ${DESCRIPCIONES[rol]}
tools: ${permisos.herramientas.join(', ')}
model: ${permisos.modelo}
---
<!-- GENERADO por agents/orquestador/sincronizar.mjs desde agents/${rol}/prompt.md. No editar a mano. -->

${prompt}`
  const destino = join(RAIZ, '.claude', 'agents', `${rol}.md`)
  const actual = existsSync(destino) ? readFileSync(destino, 'utf8').replace(/\r\n/g, '\n') : null
  if (verificar) {
    if (actual !== contenido) { diferencias++; console.error(`✖ .claude/agents/${rol}.md no coincide con agents/${rol}/ (ejecute: node agents/orquestador/sincronizar.mjs)`) } else console.log(`✔ ${rol}`)
  } else {
    writeFileSync(destino, contenido)
    console.log(`escrito .claude/agents/${rol}.md`)
  }
}
process.exit(diferencias ? 1 : 0)
