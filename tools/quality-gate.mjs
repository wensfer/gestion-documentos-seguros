#!/usr/bin/env node
// Quality gate (Proyecto Final 3.4 y 3.5): compara las métricas medidas con los
// umbrales de docs/calidad/umbrales.json y termina con código 1 si alguno no se
// cumple. Lo ejecutan el pipeline (bloquea la integración) y el agente de calidad.
//
// Uso: node tools/quality-gate.mjs [--solo AF-02,FI-01,...] [--reportes reports]
// Cada métrica se lee de un archivo de reports/; si el archivo no existe la
// métrica queda "SIN DATOS" y, salvo que se pase --permitir-sin-datos, falla.
import { readFileSync, existsSync, writeFileSync, mkdirSync, appendFileSync } from 'node:fs'
import { join, resolve, dirname } from 'node:path'
import { fileURLToPath } from 'node:url'

const RAIZ = resolve(dirname(fileURLToPath(import.meta.url)), '..')
const args = process.argv.slice(2)
const opcion = (n) => { const i = args.indexOf(n); return i >= 0 ? args[i + 1] : undefined }
const DIR = resolve(RAIZ, opcion('--reportes') || 'reports')
const SOLO = opcion('--solo')?.split(',')
const PERMITIR_SIN_DATOS = args.includes('--permitir-sin-datos')

const { umbrales } = JSON.parse(readFileSync(join(RAIZ, 'docs/calidad/umbrales.json'), 'utf8'))
const leer = (f) => { const p = join(DIR, f); return existsSync(p) ? readFileSync(p, 'utf8') : null }
const json = (f) => { const t = leer(f); return t === null ? null : JSON.parse(t.replace(/^﻿/, '')) }

/** Cada métrica devuelve un número o null (sin datos). */
const MEDIDORES = {
  'AF-01': () => { // Cucumber: reports/cucumber.json (formatter json)
    const r = json('cucumber.json'); if (!r) return null
    const esc = r.flatMap((f) => f.elements ?? []).filter((e) => e.type === 'scenario')
    if (!esc.length) return null
    const ok = esc.filter((e) => e.steps.every((s) => s.result?.status === 'passed' || s.hidden)).length
    return (100 * ok) / esc.length
  },
  'AF-02': () => { // PHPUnit: reports/junit.xml
    const x = leer('junit.xml'); if (!x) return null
    const raiz = x.match(/<testsuite\b[^>]*>/)?.[0]
    if (!raiz) return null
    const attr = (n) => Number(raiz.match(new RegExp(`\\b${n}="(\\d+)"`))?.[1] ?? 0)
    const t = attr('tests')
    return t ? (100 * (t - attr('failures') - attr('errors'))) / t : null
  },
  'FI-01': () => { // reports/coverage.xml (Clover)
    const x = leer('coverage.xml'); if (!x) return null
    const m = x.match(/<project[^>]*>[\s\S]*<metrics[^>]*\bstatements="(\d+)"[^>]*\bcoveredstatements="(\d+)"[^>]*\/>\s*<\/project>/)
    if (!m) return null
    return (100 * Number(m[2])) / Number(m[1])
  },
  'FI-02': () => { // Playwright: reports/e2e/resultados.json
    const r = json('e2e/resultados.json'); if (!r?.stats) return null
    const { expected = 0, unexpected = 0, flaky = 0 } = r.stats
    const total = expected + unexpected + flaky
    return total ? (100 * (expected + flaky)) / total : null
  },
  'MA-01': () => json('jscpd/jscpd-report.json')?.statistics?.total?.percentage ?? null,
  'MA-02': () => { const r = json('phpstan.json'); return r ? r.totals.file_errors + r.totals.errors : null },
  'MA-03': () => { const r = json('eslint.json'); return r ? r.reduce((a, f) => a + f.errorCount, 0) : null },
  'SE-01': () => { const r = json('semgrep.json'); return r ? r.results.filter((x) => x.extra?.severity === 'ERROR').length : null },
  'SE-02': () => {
    const archivos = ['npm-audit-frontend.json', 'npm-audit-raiz.json', 'composer-audit.json'].map(json)
    if (archivos.every((a) => a === null)) return null
    let n = 0
    for (const a of archivos.slice(0, 2)) if (a?.metadata) n += a.metadata.vulnerabilities.high + a.metadata.vulnerabilities.critical
    const c = archivos[2]
    if (c?.advisories) n += Object.values(c.advisories).flat().filter((x) => ['high', 'critical'].includes(x.severity)).length
    return n
  },
  'SE-03': () => { const r = json('gitleaks.json'); return r ? r.length : null },
  'SE-04': () => {
    const r = json('zap/report_json.json'); if (!r) return null
    return (r.site ?? []).flatMap((s) => s.alerts ?? []).filter((a) => Number(a.riskcode) >= 3).length
  },
  'EF-01': () => json('performance/k6-resumen.json')?.metrics?.['http_req_duration{endpoint:documentos}']?.values?.['p(95)'] ?? null,
  'EF-02': () => { const v = json('performance/k6-resumen.json')?.metrics?.['http_req_failed{endpoint:documentos}']?.values?.rate; return v === undefined ? null : 100 * v },
  'US-01': () => { // reports/e2e/resultados.json: las pruebas A11Y pasan solo con 0 violaciones graves
    const r = json('e2e/resultados.json'); if (!r) return null
    const a11y = [];
    const recorrer = (s) => { for (const x of s.suites ?? []) recorrer(x); for (const sp of s.specs ?? []) if (/A11Y/.test(sp.title)) a11y.push(sp) }
    for (const s of r.suites ?? []) recorrer(s)
    if (!a11y.length) return null
    return a11y.filter((sp) => !sp.ok).length
  },
  'US-02': () => { const r = json('lighthouse.json'); return r ? Math.round(100 * r.categories.accessibility.score) : null },
}

const cumple = (v, op, u) => ({ '>=': v >= u, '>': v > u, '<=': v <= u, '<': v < u })[op]

const filas = []
let falla = false
for (const [id, u] of Object.entries(umbrales)) {
  if (SOLO && !SOLO.includes(id)) continue
  let valor = null
  try { valor = MEDIDORES[id]?.() ?? null } catch (e) { valor = null; console.error(`${id}: no se pudo leer (${e.message})`) }
  const estado = valor === null ? (PERMITIR_SIN_DATOS ? 'SIN DATOS' : 'FALLA (sin datos)') : cumple(valor, u.operador, u.valor) ? 'CUMPLE' : 'FALLA'
  if (estado.startsWith('FALLA')) falla = true
  filas.push({ id, ...u, resultado: valor === null ? null : Math.round(valor * 100) / 100, estado })
}

const tabla = ['| Id | Característica | Métrica | Umbral | Resultado | Estado |', '|---|---|---|---|---|---|',
  ...filas.map((f) => `| ${f.id} | ${f.caracteristica} | ${f.metrica} | ${f.operador} ${f.valor} ${f.unidad} | ${f.resultado ?? '—'} | ${f.estado === 'CUMPLE' ? '✅' : f.estado === 'SIN DATOS' ? '⚪' : '❌'} ${f.estado} |`)].join('\n')

console.log(tabla)
mkdirSync(DIR, { recursive: true })
writeFileSync(join(DIR, 'quality-gate.json'), JSON.stringify({ fecha: new Date().toISOString(), aprobado: !falla, metricas: filas }, null, 2))
if (process.env.GITHUB_STEP_SUMMARY) appendFileSync(process.env.GITHUB_STEP_SUMMARY, `## Quality gate (ISO/IEC 25010)\n\n${tabla}\n\n**${falla ? '❌ RECHAZADO' : '✅ APROBADO'}**\n`)
console.log(falla ? '\nQUALITY GATE: RECHAZADO' : '\nQUALITY GATE: APROBADO')
process.exit(falla ? 1 : 0)
