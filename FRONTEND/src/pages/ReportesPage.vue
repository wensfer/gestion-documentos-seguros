<template>
  <q-page padding>
    <div class="text-h5">Reportes</div>
    <div class="text-caption text-grey-7 q-mb-md">
      Visualización en pantalla con los estados actualizados al generar. La exportación a Excel/PDF no forma parte de esta versión.
    </div>

    <q-card flat bordered class="q-mb-md">
      <q-card-section class="q-gutter-y-md">
        <q-tabs v-model="tipo" dense no-caps align="left" active-color="primary" indicator-color="primary" class="text-grey-8">
          <q-tab v-for="(titulo, clave) in TIPOS" :key="clave" :name="clave" :label="titulo" />
        </q-tabs>
        <FiltrosDocumentos
          v-model="filtros"
          :catalogos="catalogos"
          :con-estado="tipo === 'general' || tipo === 'por_responsable' || tipo === 'por_cliente'"
          :etiqueta-desde="tipo === 'renovaciones' ? 'Renovado desde' : 'Vence desde'"
          :etiqueta-hasta="tipo === 'renovaciones' ? 'Renovado hasta' : 'Vence hasta'"
        />
      </q-card-section>
    </q-card>

    <div v-if="cargando" class="flex flex-center q-pa-xl"><q-spinner size="40px" color="primary" /></div>

    <template v-else-if="reporte">
      <div class="row items-center q-mb-sm q-gutter-sm">
        <div class="text-h6">{{ reporte.titulo }}</div>
        <q-badge color="primary" class="text-body2">{{ reporte.total }} registros</q-badge>
        <template v-if="reporte.por_estado">
          <q-badge v-for="(n, est) in reporte.por_estado" :key="est" :color="ESTADOS_DOCUMENTO[est].color" class="text-body2">
            {{ ESTADOS_DOCUMENTO[est].etiqueta }}: {{ n }}
          </q-badge>
        </template>
        <q-space />
        <span class="text-caption text-grey-7">Generado: {{ fechaHora(reporte.generado_en) }}</span>
        <q-btn flat dense icon="print" label="Imprimir" no-caps @click="imprimir" />
      </div>

      <div v-if="reporte.total === 0" class="text-grey-7 q-pa-lg text-center bg-grey-1 rounded-borders">
        No hay documentos para los criterios seleccionados.
      </div>

      <q-table
        v-else-if="reporte.renovaciones"
        flat bordered row-key="id" :rows="reporte.renovaciones" :columns="columnasRenovacion"
        :pagination="{ rowsPerPage: 0 }" hide-pagination
      />

      <q-table
        v-else-if="reporte.documentos"
        flat bordered row-key="id" :rows="reporte.documentos" :columns="columnasDocumento"
        :pagination="{ rowsPerPage: 0 }" hide-pagination
      >
        <template #body-cell-estado="props"><q-td :props="props"><EstadoChip :estado="props.value" /></q-td></template>
      </q-table>

      <template v-else>
        <q-card v-for="g in reporte.grupos" :key="g.id" flat bordered class="q-mb-md">
          <q-card-section class="row items-center q-gutter-sm">
            <div class="text-subtitle1 text-weight-medium">{{ g.nombre }}</div>
            <q-badge color="primary">{{ g.total }}</q-badge>
            <q-badge v-for="(n, est) in g.por_estado" :key="est" outline :color="ESTADOS_DOCUMENTO[est].color">
              {{ ESTADOS_DOCUMENTO[est].etiqueta }}: {{ n }}
            </q-badge>
          </q-card-section>
          <q-table
            flat row-key="id" :rows="g.documentos" :columns="columnasDocumento"
            :pagination="{ rowsPerPage: 0 }" hide-pagination dense
          >
            <template #body-cell-estado="props"><q-td :props="props"><EstadoChip :estado="props.value" /></q-td></template>
          </q-table>
        </q-card>
      </template>
    </template>
  </q-page>
</template>

<script setup>
import { onMounted, ref, watch } from 'vue'
import { api } from '@/boot/api'
import { error } from '@/utils/notificar'
import { ESTADOS_DOCUMENTO, fecha, fechaHora, textoDias } from '@/utils/formato'
import { useCatalogos } from '@/utils/catalogos'
import EstadoChip from '@/components/EstadoChip.vue'
import FiltrosDocumentos from '@/components/FiltrosDocumentos.vue'

// Los siete reportes del PRD 6.5 (HU-011).
const TIPOS = {
  general: 'General',
  vigentes: 'Vigentes',
  proximos: 'Próximos a vencer',
  vencidos: 'Vencidos',
  renovaciones: 'Renovaciones',
  por_responsable: 'Por responsable',
  por_cliente: 'Por cliente'
}

const { catalogos, cargar: cargarCatalogos } = useCatalogos()
const tipo = ref('general')
const filtros = ref({ buscar: '', tipo_documento_id: null, estado: null, cliente_id: null, responsable_id: null, desde: null, hasta: null })
const reporte = ref(null)
const cargando = ref(false)

const columnasDocumento = [
  { name: 'codigo', label: 'Código', field: 'codigo', align: 'left' },
  { name: 'nombre', label: 'Nombre', field: 'nombre', align: 'left' },
  { name: 'tipo', label: 'Tipo', field: r => r.tipo_documento?.nombre, align: 'left' },
  { name: 'cliente', label: 'Cliente', field: r => r.cliente?.nombre_razon_social, align: 'left' },
  { name: 'responsable', label: 'Responsable', field: r => r.responsable?.nombre_completo, align: 'left' },
  { name: 'vigencia', label: 'Vigencia', field: 'fecha_vigencia', format: fecha, align: 'left' },
  { name: 'vencimiento', label: 'Vencimiento', field: 'fecha_vencimiento', format: fecha, align: 'left' },
  { name: 'dias', label: 'Días restantes', field: 'dias_restantes', format: textoDias, align: 'left' },
  { name: 'estado', label: 'Estado', field: 'estado', align: 'left' }
]

const columnasRenovacion = [
  { name: 'fecha', label: 'Fecha de renovación', field: 'created_at', format: fechaHora, align: 'left' },
  { name: 'documento', label: 'Documento', field: r => `${r.documento?.codigo} · ${r.documento?.nombre}`, align: 'left' },
  { name: 'anterior', label: 'Periodo anterior', field: r => `${fecha(r.fecha_vigencia_anterior)} – ${fecha(r.fecha_vencimiento_anterior)}`, align: 'left' },
  { name: 'nuevo', label: 'Periodo nuevo', field: r => `${fecha(r.fecha_vigencia_nueva)} – ${fecha(r.fecha_vencimiento_nueva)}`, align: 'left' },
  { name: 'usuario', label: 'Usuario', field: 'usuario', align: 'left' },
  { name: 'obs', label: 'Observaciones', field: 'observaciones', align: 'left' }
]

async function cargar () {
  const f = filtros.value
  if (f.desde && f.hasta && f.desde > f.hasta) return
  cargando.value = true
  try {
    const params = { ...f }
    if (['vigentes', 'proximos', 'vencidos', 'renovaciones'].includes(tipo.value)) delete params.estado
    reporte.value = await api.get(`/reportes/${tipo.value}`, params)
  }
  catch (e) { error(e) }
  finally { cargando.value = false }
}

function imprimir () {
  window.print()
}

watch([tipo, filtros], cargar, { deep: true })

onMounted(async () => {
  try { await cargarCatalogos() }
  catch (e) { error(e) }
  cargar()
})
</script>
