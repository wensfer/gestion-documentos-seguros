// Prueba de carga del endpoint más crítico: GET /api/documentos (consulta con
// filtros, HU-005; RNF-01: respuesta < 2 s). Es la operación que más usan los
// tres roles y la que recalcula estados antes de filtrar.
//
// Umbral de calidad (docs/calidad/modelo-calidad.md, EF-01): p95 < 500 ms y
// menos de 1 % de errores con 20 usuarios virtuales durante 1 minuto.
//
// Ejecución:  k6 run -e BASE_URL=http://localhost:8080 -e K6_PASSWORD=... tests/performance/consulta-documentos.k6.js
import http from 'k6/http'
import { check, sleep } from 'k6'

const BASE = __ENV.BASE_URL || 'http://localhost:8080'
const CLAVE = __ENV.K6_PASSWORD

export const options = {
  scenarios: {
    consulta: {
      executor: 'ramping-vus',
      stages: [
        { duration: '15s', target: 20 },
        { duration: '45s', target: 20 },
        { duration: '10s', target: 0 },
      ],
    },
  },
  thresholds: {
    'http_req_duration{endpoint:documentos}': ['p(95)<500'],
    'http_req_failed{endpoint:documentos}': ['rate<0.01'],
    checks: ['rate>0.99'],
  },
  summaryTrendStats: ['avg', 'min', 'med', 'p(90)', 'p(95)', 'max'],
}

const CABECERAS = { 'Content-Type': 'application/json', Accept: 'application/json' }

export function setup () {
  if (!CLAVE) throw new Error('Defina K6_PASSWORD (la DEMO_PASSWORD de DemoSeeder)')
  const tokens = {}
  for (const [rol, correo] of [['adm', 'demo.adm@aseguradora.local'], ['seg', 'demo.seg@aseguradora.local'], ['super', 'demo.super@aseguradora.local']]) {
    const r = http.post(`${BASE}/api/login`, JSON.stringify({ email: correo, password: CLAVE }), { headers: CABECERAS })
    if (r.status !== 200) throw new Error(`Login de ${correo} falló: ${r.status}`)
    tokens[rol] = r.json('token')
  }
  return tokens
}

const FILTROS = ['', '?estado=PROXIMO_A_VENCER', '?estado=VENCIDO', '?buscar=DEMO-0001', '?per_page=50']

export default function (tokens) {
  const roles = Object.keys(tokens)
  const token = tokens[roles[__VU % roles.length]]
  const filtro = FILTROS[__ITER % FILTROS.length]

  const r = http.get(`${BASE}/api/documentos${filtro}`, {
    headers: { ...CABECERAS, Authorization: `Bearer ${token}` },
    tags: { endpoint: 'documentos' },
  })
  check(r, {
    'responde 200': (x) => x.status === 200,
    'devuelve una lista': (x) => Array.isArray(x.json('data')),
  })
  sleep(0.5)
}

export function handleSummary (data) {
  return {
    'reports/performance/k6-resumen.json': JSON.stringify(data, null, 2),
    stdout: `\np95 documentos: ${data.metrics['http_req_duration{endpoint:documentos}']?.values['p(95)']?.toFixed(1)} ms · errores: ${(100 * (data.metrics['http_req_failed{endpoint:documentos}']?.values.rate ?? 0)).toFixed(2)} %\n`,
  }
}
