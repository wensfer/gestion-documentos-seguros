import { Notify } from 'quasar'

export function exito (mensaje) {
  Notify.create({ type: 'positive', message: mensaje, position: 'top-right', timeout: 2500 })
}

/** Muestra el mensaje de la API (regla de negocio o validación) o uno genérico. */
export function error (e, porDefecto = 'No se pudo completar la operación.') {
  const primerCampo = e?.errores ? Object.values(e.errores)[0]?.[0] : null
  Notify.create({
    type: 'negative',
    message: primerCampo || e?.message || porDefecto,
    position: 'top-right',
    timeout: 4500
  })
}
