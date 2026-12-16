<template>
  <q-page padding>
    <div v-if="doc">
      <q-card flat bordered class="cabecera-doc q-mb-md" :class="`cabecera-doc--${colorEstado}`">
        <q-card-section class="row items-center q-col-gutter-md">
          <div class="col-12 col-md row items-center no-wrap">
            <q-btn flat round icon="arrow_back" aria-label="Volver" class="q-mr-sm" @click="router.push({ name: 'documentos' })" />
            <div class="doc-icono flex flex-center q-mr-md gt-xs"><q-icon name="description" size="26px" /></div>
            <div class="col">
              <div class="row items-center q-gutter-sm">
                <span class="doc-codigo">{{ doc.codigo }}</span>
                <EstadoChip :estado="doc.estado" />
              </div>
              <div class="doc-nombre">{{ doc.nombre }}</div>
              <div class="text-caption text-grey-8">{{ doc.tipo_documento?.nombre }} · {{ doc.cliente?.nombre_razon_social }}</div>
            </div>
          </div>
          <div class="col-12 col-md-auto row q-gutter-sm justify-end">
            <q-btn v-if="auth.esAdm" outline no-caps color="secondary" icon="swap_horiz" label="Reasignar" @click="abrirReasignacion" />
            <q-btn v-if="puedeGestionar" outline no-caps color="primary" icon="edit" label="Modificar" :to="{ name: 'documento-editar', params: { id: doc.id } }" />
            <q-btn v-if="puedeGestionar" unelevated no-caps color="primary" icon="autorenew" label="Renovar" @click="abrirRenovacion" />
          </div>
        </q-card-section>
      </q-card>

      <div class="row q-col-gutter-md">
        <div class="col-12 col-md-5">
          <q-card flat bordered>
            <q-card-section class="row items-center">
              <q-icon name="info_outline" color="primary" size="22px" class="q-mr-sm" />
              <div class="text-subtitle1 text-weight-medium">Datos del documento</div>
            </q-card-section>
            <q-separator />
            <q-card-section>
              <div class="vencimiento row items-center no-wrap" :class="`vencimiento--${colorEstado}`">
                <q-icon name="event" size="28px" />
                <div class="q-ml-md col">
                  <div class="text-caption">Vence el {{ fecha(doc.fecha_vencimiento) }}</div>
                  <div class="vencimiento-dias">{{ textoDias(doc.dias_restantes) }}</div>
                </div>
              </div>
            </q-card-section>
            <q-list dense class="q-pb-sm">
              <q-item v-for="d in datos" :key="d.etiqueta" class="dato">
                <q-item-section class="dato-etiqueta">{{ d.etiqueta }}</q-item-section>
                <q-item-section side class="dato-valor text-right">{{ d.valor }}</q-item-section>
              </q-item>
            </q-list>
            <q-card-section v-if="doc.observaciones" class="text-body2">
              <div class="text-grey-8 q-mb-xs">Observaciones</div>
              <!-- Cambio de demostración: mostrar observaciones con formato HTML (inseguro, XSS almacenado) -->
              <div v-html="doc.observaciones" />
            </q-card-section>
          </q-card>

          <ArchivosDocumento :documento-id="doc.id" :puede-subir="puedeGestionar" class="q-mt-md" @subido="cargarHistorial" />
        </div>

        <div class="col-12 col-md-7">
          <q-card flat bordered>
            <q-card-section class="row items-center">
              <q-icon name="history" color="primary" size="22px" class="q-mr-sm" />
              <div class="text-subtitle1 text-weight-medium">Historial</div>
              <q-space />
              <span class="text-caption text-grey-8">{{ historial.length }} eventos</span>
            </q-card-section>
            <q-separator />
            <q-card-section>
              <q-timeline color="primary" layout="dense">
                <q-timeline-entry
                  v-for="ev in historial"
                  :key="ev.id"
                  :title="EVENTOS_HISTORIAL[ev.evento] ?? ev.evento"
                  :subtitle="`${fechaHora(ev.created_at)} · ${ev.usuario}`"
                  :icon="iconoEvento(ev.evento)"
                  :color="colorEvento(ev.evento)"
                >
                  <div v-if="ev.estado_anterior || ev.estado_nuevo" class="text-body2">
                    Estado: {{ ev.estado_anterior ? etiquetaEstado(ev.estado_anterior) : '—' }}
                    → {{ ev.estado_nuevo ? etiquetaEstado(ev.estado_nuevo) : '—' }}
                  </div>
                  <div v-if="ev.evento === 'REASIGNACION'" class="text-body2">
                    Responsable: {{ ev.responsable_anterior }} → {{ ev.responsable_nuevo }}
                    <span v-if="ev.detalle?.motivo"> · Motivo: {{ ev.detalle.motivo }}</span>
                  </div>
                  <div v-if="ev.renovacion" class="text-body2">
                    Vigencia {{ fecha(ev.renovacion.fecha_vigencia_anterior) }} – {{ fecha(ev.renovacion.fecha_vencimiento_anterior) }}
                    → {{ fecha(ev.renovacion.fecha_vigencia_nueva) }} – {{ fecha(ev.renovacion.fecha_vencimiento_nueva) }}
                    <div v-if="ev.renovacion.observaciones" class="text-grey-8">{{ ev.renovacion.observaciones }}</div>
                  </div>
                  <ul v-if="ev.detalle?.campos" class="q-my-xs q-pl-md text-body2">
                    <li v-for="c in ev.detalle.campos" :key="c.campo">
                      {{ CAMPOS_DOCUMENTO[c.campo] ?? c.campo }}: {{ valorCampo(c.campo, c.anterior) }} → {{ valorCampo(c.campo, c.nuevo) }}
                    </li>
                  </ul>
                  <div v-if="ev.detalle?.alertas_invalidadas?.length" class="text-caption text-grey-8">
                    Alertas invalidadas: {{ ev.detalle.alertas_invalidadas.length }}
                  </div>
                  <div v-if="ev.evento === 'DIGITALIZACION'" class="text-body2">
                    Archivo: {{ ev.detalle?.nombre }}
                  </div>
                  <div v-if="ev.detalle?.alertas_transferidas?.length" class="text-caption text-grey-8">
                    Alertas pendientes transferidas: {{ ev.detalle.alertas_transferidas.length }}
                  </div>
                </q-timeline-entry>
              </q-timeline>
            </q-card-section>
          </q-card>
        </div>
      </div>
    </div>

    <div v-else-if="cargando" class="flex flex-center q-pa-xl"><q-spinner size="40px" color="primary" /></div>

    <!-- Renovación (HU-009) -->
    <q-dialog v-model="dlgRenovar">
      <q-card style="width: 480px; max-width: 95vw">
        <q-form @submit.prevent="renovar">
          <q-card-section class="text-h6">Renovar documento</q-card-section>
          <q-card-section class="q-pt-none">
            <div class="text-body2 text-grey-8 q-mb-md">
              Vigencia actual: {{ fecha(doc?.fecha_vigencia) }} – {{ fecha(doc?.fecha_vencimiento) }}.
              El nuevo vencimiento debe ser posterior al actual. Las fechas anteriores se conservan.
            </div>
            <q-input v-model="renovacion.fecha_vigencia" outlined type="date" stack-label label="Nueva vigencia *" class="q-mb-sm"
              :error="!!erroresRen.fecha_vigencia" :error-message="erroresRen.fecha_vigencia" />
            <q-input v-model="renovacion.fecha_vencimiento" outlined type="date" stack-label label="Nuevo vencimiento *" class="q-mb-sm"
              :error="!!erroresRen.fecha_vencimiento" :error-message="erroresRen.fecha_vencimiento" />
            <q-input v-model="renovacion.observaciones" outlined type="textarea" autogrow label="Observaciones" />
          </q-card-section>
          <q-card-actions align="right">
            <q-btn v-close-popup flat label="Cancelar" />
            <q-btn type="submit" color="primary" unelevated label="Renovar" :loading="enviando" />
          </q-card-actions>
        </q-form>
      </q-card>
    </q-dialog>

    <!-- Reasignación (HU-013) -->
    <q-dialog v-model="dlgReasignar">
      <q-card style="width: 480px; max-width: 95vw">
        <q-form @submit.prevent="reasignar">
          <q-card-section class="text-h6">Reasignar responsable</q-card-section>
          <q-card-section class="q-pt-none">
            <div class="text-body2 text-grey-8 q-mb-md">
              Responsable actual: <b>{{ doc?.responsable?.nombre_completo }}</b>. Las alertas pendientes pasarán al nuevo responsable.
            </div>
            <q-select v-model="reasignacion.responsable_id" outlined emit-value map-options label="Nuevo responsable *"
              :options="opcionesResponsables" class="q-mb-sm" />
            <q-input v-model="reasignacion.motivo" outlined label="Motivo" />
          </q-card-section>
          <q-card-actions align="right">
            <q-btn v-close-popup flat label="Cancelar" />
            <q-btn type="submit" color="primary" unelevated label="Reasignar" :loading="enviando" :disable="!reasignacion.responsable_id" />
          </q-card-actions>
        </q-form>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { api } from '@/boot/api'
import { error, exito } from '@/utils/notificar'
import { CAMPOS_DOCUMENTO, EVENTOS_HISTORIAL, etiquetaEstado, fecha, fechaHora, textoDias } from '@/utils/formato'
import { useCatalogos } from '@/utils/catalogos'
import EstadoChip from '@/components/EstadoChip.vue'
import ArchivosDocumento from '@/components/ArchivosDocumento.vue'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const { catalogos, cargar: cargarCatalogos } = useCatalogos()

const doc = ref(null)
const historial = ref([])
const cargando = ref(true)
const enviando = ref(false)

const dlgRenovar = ref(false)
const renovacion = ref({})
const erroresRen = ref({})
const dlgReasignar = ref(false)
const reasignacion = ref({})

// SEG solo gestiona sus documentos asignados; ADM cualquiera; SUPER solo consulta (3.2).
const puedeGestionar = computed(() => auth.esAdm || (auth.esSeg && doc.value?.responsable_id === auth.usuario?.id))

const datos = computed(() => doc.value ? [
  { etiqueta: 'Número de póliza', valor: doc.value.numero_poliza || '—' },
  { etiqueta: 'Inicio de vigencia', valor: fecha(doc.value.fecha_vigencia) },
  { etiqueta: 'Fecha de vencimiento', valor: fecha(doc.value.fecha_vencimiento) },
  { etiqueta: 'Días restantes', valor: textoDias(doc.value.dias_restantes) },
  { etiqueta: 'Cliente', valor: `${doc.value.cliente?.nombre_razon_social} (${doc.value.cliente?.ci_nit})` },
  { etiqueta: 'Responsable', valor: doc.value.responsable?.nombre_completo },
  { etiqueta: 'Registrado por', valor: doc.value.registrado_por?.nombre_completo },
  { etiqueta: 'Fecha de registro', valor: fechaHora(doc.value.created_at) }
] : [])

const opcionesResponsables = computed(() => catalogos.responsables
  .filter(r => r.estado === 'ACTIVO' && r.id !== doc.value?.responsable_id)
  .map(r => ({ value: r.id, label: r.nombre_completo })))

const colorEstado = computed(() => ({ VIGENTE: 'positive', PROXIMO_A_VENCER: 'warning', VENCIDO: 'negative' })[doc.value?.estado] ?? 'grey')

function colorEvento (evento) {
  return { REGISTRO: 'primary', CAMBIO_ESTADO: 'warning', RENOVACION: 'positive', REASIGNACION: 'secondary', MODIFICACION: 'accent', DIGITALIZACION: 'info' }[evento] ?? 'primary'
}

function iconoEvento (evento) {
  return { REGISTRO: 'add_circle', CAMBIO_ESTADO: 'sync', RENOVACION: 'autorenew', REASIGNACION: 'swap_horiz', MODIFICACION: 'edit', DIGITALIZACION: 'cloud_upload' }[evento]
}

function valorCampo (campo, valor) {
  if (valor === null || valor === '') return '—'
  if (campo.startsWith('fecha_')) return fecha(valor)
  if (campo === 'tipo_documento_id') return catalogos.tipos_documento.find(t => t.id === valor)?.nombre ?? valor
  if (campo === 'cliente_id') return catalogos.clientes.find(c => c.id === valor)?.nombre_razon_social ?? valor
  return valor
}

async function cargar () {
  cargando.value = true
  try {
    const [d, h] = await Promise.all([
      api.get(`/documentos/${route.params.id}`),
      api.get(`/documentos/${route.params.id}/historial`)
    ])
    doc.value = d.data
    historial.value = h.data
  }
  catch (e) {
    error(e)
    router.replace({ name: 'documentos' })
  }
  finally { cargando.value = false }
}

async function cargarHistorial () {
  try { historial.value = (await api.get(`/documentos/${doc.value.id}/historial`)).data }
  catch (e) { error(e) }
}

function abrirRenovacion () {
  renovacion.value = { fecha_vigencia: doc.value.fecha_vencimiento, fecha_vencimiento: '', observaciones: '' }
  erroresRen.value = {}
  dlgRenovar.value = true
}

async function renovar () {
  enviando.value = true
  erroresRen.value = {}
  try {
    await api.post(`/documentos/${doc.value.id}/renovaciones`, renovacion.value)
    exito('Renovación registrada.')
    dlgRenovar.value = false
    await cargar()
  }
  catch (e) {
    erroresRen.value = e.erroresPorCampo?.() ?? {}
    error(e)
  }
  finally { enviando.value = false }
}

function abrirReasignacion () {
  reasignacion.value = { responsable_id: null, motivo: '' }
  dlgReasignar.value = true
}

async function reasignar () {
  enviando.value = true
  try {
    await api.patch(`/documentos/${doc.value.id}/responsable`, reasignacion.value)
    exito('Responsable reasignado.')
    dlgReasignar.value = false
    await cargar()
  }
  catch (e) { error(e) }
  finally { enviando.value = false }
}

onMounted(async () => {
  try { await cargarCatalogos() }
  catch (e) { error(e) }
  await cargar()
})
</script>

<style scoped>
.cabecera-doc {
  border-left: 5px solid var(--borde-estado);
}

.cabecera-doc--positive { --borde-estado: #16a34a; }
.cabecera-doc--warning { --borde-estado: #d97706; }
.cabecera-doc--negative { --borde-estado: #dc2626; }
.cabecera-doc--grey { --borde-estado: #94a3b8; }

.doc-icono {
  width: 52px;
  height: 52px;
  border-radius: 14px;
  color: #1e40af;
  background: #dbeafe;
}

.doc-codigo {
  font-family: ui-monospace, 'Cascadia Code', Consolas, monospace;
  font-size: 0.85rem;
  font-weight: 600;
  color: #1e40af;
  background: #eff6ff;
  padding: 2px 8px;
  border-radius: 6px;
}

.doc-nombre {
  font-size: 1.4rem;
  font-weight: 700;
  letter-spacing: -0.02em;
  line-height: 1.3;
  margin-top: 4px;
}

.vencimiento {
  padding: 14px 16px;
  border-radius: 12px;
}

.vencimiento--positive { background: #f0fdf4; color: #15803d; }
.vencimiento--warning { background: #fffbeb; color: #b45309; }
.vencimiento--negative { background: #fef2f2; color: #b91c1c; }
.vencimiento--grey { background: #f8fafc; color: #475569; }

.vencimiento-dias {
  font-size: 1.25rem;
  font-weight: 700;
  letter-spacing: -0.01em;
}

.dato {
  min-height: 38px;
}

.dato + .dato {
  border-top: 1px dashed var(--app-border);
}

.dato-etiqueta {
  color: var(--app-muted);
  font-size: 0.85rem;
}

.dato-valor {
  color: var(--app-text);
  font-weight: 500;
}
</style>
