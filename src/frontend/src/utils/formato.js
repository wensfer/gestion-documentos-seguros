/*
 * Formatos de presentación (SOL-15): la API usa fechas ISO (AAAA-MM-DD) y la
 * interfaz las muestra como DD/MM/AAAA.
 */
export function fecha (iso) {
  if (!iso) return '—'
  const [anio, mes, dia] = iso.slice(0, 10).split('-')
  return `${dia}/${mes}/${anio}`
}

export function fechaHora (iso) {
  if (!iso) return '—'
  const d = new Date(iso)
  const dos = (n) => String(n).padStart(2, '0')
  return `${dos(d.getDate())}/${dos(d.getMonth() + 1)}/${d.getFullYear()} ${dos(d.getHours())}:${dos(d.getMinutes())}`
}

export const ESTADOS_DOCUMENTO = {
  VIGENTE: { etiqueta: 'Vigente', color: 'positive', icono: 'check_circle' },
  PROXIMO_A_VENCER: { etiqueta: 'Próximo a vencer', color: 'warning', icono: 'schedule' },
  VENCIDO: { etiqueta: 'Vencido', color: 'negative', icono: 'error' }
}

export const OPCIONES_ESTADO = Object.entries(ESTADOS_DOCUMENTO)
  .map(([value, { etiqueta }]) => ({ value, label: etiqueta }))

export const ROLES = {
  ADM: 'Administrador',
  SEG: 'Personal de seguros',
  SUPER: 'Supervisor'
}

export const OPCIONES_ROL = Object.entries(ROLES).map(([value, label]) => ({ value, label }))

export const EVENTOS_HISTORIAL = {
  REGISTRO: 'Registro',
  CAMBIO_ESTADO: 'Cambio de estado',
  RENOVACION: 'Renovación',
  REASIGNACION: 'Reasignación',
  MODIFICACION: 'Modificación',
  DIGITALIZACION: 'Digitalización'
}

/** Tamaño legible: 2,4 MB · 350 KB. */
export function tamanoArchivo (bytes) {
  if (bytes == null) return ''
  if (bytes >= 1048576) return `${(bytes / 1048576).toLocaleString('es', { maximumFractionDigits: 1 })} MB`
  return `${Math.max(1, Math.round(bytes / 1024))} KB`
}

export const CAMPOS_DOCUMENTO = {
  codigo: 'Código',
  nombre: 'Nombre',
  tipo_documento_id: 'Tipo de documento',
  cliente_id: 'Cliente',
  numero_poliza: 'Número de póliza',
  fecha_vigencia: 'Fecha de vigencia',
  fecha_vencimiento: 'Fecha de vencimiento',
  observaciones: 'Observaciones'
}

export function etiquetaEstado (estado) {
  return ESTADOS_DOCUMENTO[estado]?.etiqueta ?? estado
}

export function textoDias (dias) {
  if (dias === null || dias === undefined) return '—'
  if (dias < 0) return `Vencido hace ${Math.abs(dias)} día${Math.abs(dias) === 1 ? '' : 's'}`
  if (dias === 0) return 'Vence hoy'
  return `${dias} día${dias === 1 ? '' : 's'}`
}
