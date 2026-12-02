import { defineBoot } from '#q-app'

/*
 * Cliente de la API REST interna (PRD 5.3). Usa fetch con el token Sanctum
 * guardado en localStorage. Si la API responde 401 (sesión expirada o usuario
 * desactivado), se limpia la sesión y se vuelve al inicio de sesión.
 */
const BASE = import.meta.env.QCLI_API_URL
const CLAVE_TOKEN = 'token'

let alExpirarSesion = () => {}

export class ApiError extends Error {
  constructor (status, cuerpo) {
    super(cuerpo?.message || 'Error inesperado. Intente nuevamente.')
    this.status = status
    this.codigo = cuerpo?.codigo || null
    this.errores = cuerpo?.errors || {}
    this.contexto = cuerpo?.contexto || {}
  }

  /** Primer mensaje de validación de cada campo, para mostrar bajo el input. */
  erroresPorCampo () {
    return Object.fromEntries(Object.entries(this.errores).map(([campo, msgs]) => [campo, msgs[0]]))
  }
}

export function obtenerToken () {
  return localStorage.getItem(CLAVE_TOKEN)
}

export function guardarToken (token) {
  if (token) localStorage.setItem(CLAVE_TOKEN, token)
  else localStorage.removeItem(CLAVE_TOKEN)
}

function limpiarParametros (params = {}) {
  const limpios = {}
  for (const [clave, valor] of Object.entries(params)) {
    if (valor !== null && valor !== undefined && valor !== '') limpios[clave] = valor
  }
  return new URLSearchParams(limpios).toString()
}

async function solicitar (metodo, ruta, { datos, params } = {}) {
  const consulta = limpiarParametros(params)
  const url = `${BASE}${ruta}${consulta ? `?${consulta}` : ''}`
  const token = obtenerToken()

  let respuesta
  try {
    respuesta = await fetch(url, {
      method: metodo,
      headers: {
        Accept: 'application/json',
        ...(datos !== undefined ? { 'Content-Type': 'application/json' } : {}),
        ...(token ? { Authorization: `Bearer ${token}` } : {})
      },
      body: datos !== undefined ? JSON.stringify(datos) : undefined
    })
  }
  catch {
    throw new ApiError(0, { message: 'No se pudo conectar con el servidor.' })
  }

  const cuerpo = respuesta.status === 204 ? null : await respuesta.json().catch(() => null)

  if (!respuesta.ok) {
    if (respuesta.status === 401 && ruta !== '/login') {
      guardarToken(null)
      alExpirarSesion()
    }
    throw new ApiError(respuesta.status, cuerpo)
  }

  return cuerpo
}

export const api = {
  get: (ruta, params) => solicitar('GET', ruta, { params }),
  post: (ruta, datos = {}) => solicitar('POST', ruta, { datos }),
  put: (ruta, datos = {}) => solicitar('PUT', ruta, { datos }),
  patch: (ruta, datos = {}) => solicitar('PATCH', ruta, { datos })
}

export default defineBoot(({ router }) => {
  alExpirarSesion = () => {
    if (router.currentRoute.value.name !== 'login') {
      router.replace({ name: 'login', query: { expirada: '1' } })
    }
  }
})
