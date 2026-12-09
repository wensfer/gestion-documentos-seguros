<template>
  <q-page padding>
    <div class="text-h5">Alertas de vencimiento</div>
    <div class="text-caption text-grey-7 q-mb-md">
      {{ auth.esSeg ? 'Alertas de sus documentos asignados.' : 'Alertas de todos los documentos.' }}
      Se generan en la revisión diaria a los 30, 15 y 7 días del vencimiento.
    </div>

    <div class="row q-col-gutter-sm q-mb-md items-center">
      <q-btn-toggle
        v-model="filtros.umbral"
        class="col-auto" unelevated no-caps toggle-color="primary"
        :options="[{ label: 'Todas', value: null }, { label: '30 días', value: 30 }, { label: '15 días', value: 15 }, { label: '7 días', value: 7 }]"
      />
      <q-select
        v-if="catalogos.responsables.length"
        v-model="filtros.responsable_id"
        class="col-12 col-sm-3" dense outlined clearable emit-value map-options label="Destinatario"
        :options="catalogos.responsables.map(r => ({ value: r.id, label: r.nombre_completo }))"
      />
      <q-toggle v-model="filtros.solo_pendientes" class="col-auto" label="Solo pendientes" />
    </div>

    <q-table
      v-model:pagination="paginacion"
      flat bordered row-key="id"
      :rows="filas" :columns="columnas" :loading="cargando"
      :rows-per-page-options="[10, 25, 50]"
      no-data-label="No hay alertas"
      rows-per-page-label="Filas por página"
      @request="alPaginar"
      @row-click="(_, f) => router.push({ name: 'documento', params: { id: f.documento.id } })"
    >
      <template #body-cell-umbral="props">
        <q-td :props="props">
          <q-badge :color="props.value === 7 ? 'negative' : props.value === 15 ? 'orange' : 'amber-8'" class="text-body2">
            {{ props.value }} días
          </q-badge>
        </q-td>
      </template>
      <template #body-cell-estado="props">
        <q-td :props="props">
          <q-badge v-if="props.row.pendiente" color="primary" label="Pendiente" />
          <q-badge v-else-if="props.value === 'INVALIDADA'" color="grey" label="Invalidada" />
          <q-badge v-else outline color="grey-8" label="Ciclo anterior" />
        </q-td>
      </template>
    </q-table>
  </q-page>
</template>

<script setup>
import { onMounted, reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { api } from '@/boot/api'
import { error } from '@/utils/notificar'
import { fecha, fechaHora, textoDias } from '@/utils/formato'
import { useCatalogos } from '@/utils/catalogos'

const auth = useAuthStore()
const router = useRouter()
const { catalogos, cargar: cargarCatalogos } = useCatalogos()

const filtros = ref({ umbral: null, responsable_id: null, solo_pendientes: true })
const filas = ref([])
const cargando = ref(false)
const paginacion = reactive({ page: 1, rowsPerPage: 25, rowsNumber: 0 })

const columnas = [
  { name: 'umbral', label: 'Alerta', field: 'umbral', align: 'left' },
  { name: 'codigo', label: 'Documento', field: r => `${r.documento?.codigo} · ${r.documento?.nombre}`, align: 'left' },
  { name: 'cliente', label: 'Cliente', field: r => r.documento?.cliente, align: 'left' },
  { name: 'vence', label: 'Vencimiento', field: 'fecha_vencimiento_ciclo', format: fecha, align: 'left' },
  { name: 'dias', label: 'Días restantes', field: r => r.documento?.dias_restantes, format: textoDias, align: 'left' },
  { name: 'destinatario', label: 'Destinatario', field: 'destinatario', align: 'left' },
  { name: 'generada', label: 'Generada', field: 'created_at', format: fechaHora, align: 'left' },
  // RF-18: aviso por correo al destinatario
  { name: 'correo', label: 'Correo', field: 'correo_enviado_at', format: v => v ? `Enviado ${fechaHora(v)}` : 'Pendiente', align: 'left' },
  { name: 'estado', label: 'Estado', field: 'estado', align: 'left' }
]

async function cargar () {
  cargando.value = true
  try {
    const r = await api.get('/alertas', {
      ...filtros.value,
      solo_pendientes: filtros.value.solo_pendientes ? 1 : 0,
      page: paginacion.page,
      por_pagina: paginacion.rowsPerPage
    })
    filas.value = r.data
    paginacion.rowsNumber = r.meta.total
  }
  catch (e) { error(e) }
  finally { cargando.value = false }
}

function alPaginar ({ pagination }) {
  paginacion.page = pagination.page
  paginacion.rowsPerPage = pagination.rowsPerPage
  cargar()
}

watch(filtros, () => { paginacion.page = 1; cargar() }, { deep: true })

onMounted(async () => {
  try { await cargarCatalogos() }
  catch (e) { error(e) }
  cargar()
})
</script>
