import { defineBoot } from '#q-app'

/*
 * Cliente de la API REST interna (PRD 5.3). Usa fetch con el token Sanctum
 * guardado en localStorage. Si la API responde 401 (sesión expirada o usuario
 * desactivado), se limpia la sesión y se vuelve al inicio de sesión.
 */
const BASE = import.meta.env.QCLI_API_URL || 'http://localhost:8000/api'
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

async function solicitar (metodo, ruta, { datos, params, binario = false } = {}) {
  const consulta = limpiarParametros(params)
  const url = `${BASE}${ruta}${consulta ? `?${consulta}` : ''}`
  const token = obtenerToken()
  // FormData (subida de archivos): el navegador pone el Content-Type con el boundary.
  const esFormulario = datos instanceof FormData

  let respuesta
  try {
    respuesta = await fetch(url, {
      method: metodo,
      headers: {
        Accept: 'application/json',
        ...(datos !== undefined && !esFormulario ? { 'Content-Type': 'application/json' } : {}),
        ...(token ? { Authorization: `Bearer ${token}` } : {})
      },
      body: datos === undefined ? undefined : (esFormulario ? datos : JSON.stringify(datos))
    })
  }
  catch {
    throw new ApiError(0, { message: 'No se pudo conectar con el servidor.' })
  }

  if (respuesta.ok && binario) return respuesta.blob()

  const cuerpo = respuesta.status === 204 ? null : await respuesta.json().catch(() => null)

  if (!respuesta.ok) {
    if (respuesta.status === 401 && ruta !== '/login') {
      guardarToken(null)
      alExpirarSesion()
    }
    if (respuesta.status === 413) {
      throw new ApiError(413, { message: 'El archivo es demasiado grande para el servidor.' })
    }
    throw new ApiError(respuesta.status, cuerpo)
  }

  return cuerpo
}

export const api = {
  get: (ruta, params) => solicitar('GET', ruta, { params }),
  post: (ruta, datos = {}) => solicitar('POST', ruta, { datos }),
  put: (ruta, datos = {}) => solicitar('PUT', ruta, { datos }),
  patch: (ruta, datos = {}) => solicitar('PATCH', ruta, { datos }),
  /** Envía un FormData (archivos). */
  subir: (ruta, formulario) => solicitar('POST', ruta, { datos: formulario }),
  /** Descarga autenticada: devuelve un Blob. */
  blob: (ruta) => solicitar('GET', ruta, { binario: true })
}

export default defineBoot(({ router }) => {
  alExpirarSesion = () => {
    if (router.currentRoute.value.name !== 'login') {
      router.replace({ name: 'login', query: { expirada: '1' } })
    }
  }
})
