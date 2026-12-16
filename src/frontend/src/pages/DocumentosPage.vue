<template>
  <q-page padding>
    <div class="row items-center q-mb-md">
      <div>
        <div class="text-h5">Documentos</div>
        <div class="text-caption text-grey-7">
          {{ auth.esSeg ? 'Sus documentos asignados' : 'Todos los documentos' }} · el estado se calcula al consultar
        </div>
      </div>
      <q-space />
      <q-btn
        v-if="auth.tieneRol('ADM', 'SEG')"
        color="primary" unelevated icon="note_add" label="Registrar documento"
        :to="{ name: 'documento-nuevo' }"
      />
    </div>

    <q-card flat bordered class="q-mb-md">
      <q-card-section>
        <FiltrosDocumentos v-model="filtros" :catalogos="catalogos" />
      </q-card-section>
    </q-card>

    <q-table
      v-model:pagination="paginacion"
      flat bordered
      row-key="id"
      :rows="filas"
      :columns="columnas"
      :loading="cargando"
      :rows-per-page-options="[10, 25, 50, 100]"
      no-data-label="No se encontraron documentos"
      loading-label="Cargando…"
      rows-per-page-label="Filas por página"
      binary-state-sort
      @request="alPaginar"
      @row-click="(_, fila) => router.push({ name: 'documento', params: { id: fila.id } })"
    >
      <template #body-cell-estado="props">
        <q-td :props="props"><EstadoChip :estado="props.value" /></q-td>
      </template>
      <template #body-cell-dias="props">
        <q-td :props="props" :class="props.row.dias_restantes < 0 ? 'text-negative' : ''">
          {{ textoDias(props.value) }}
        </q-td>
      </template>
    </q-table>
  </q-page>
</template>

<script setup>
import { onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { api } from '@/boot/api'
import { error } from '@/utils/notificar'
import { fecha, textoDias } from '@/utils/formato'
import { useCatalogos } from '@/utils/catalogos'
import EstadoChip from '@/components/EstadoChip.vue'
import FiltrosDocumentos from '@/components/FiltrosDocumentos.vue'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const { catalogos, cargar: cargarCatalogos } = useCatalogos()

const filtros = ref({
  buscar: route.query.buscar ?? '', tipo_documento_id: null, estado: route.query.estado ?? null,
  cliente_id: route.query.cliente_id ? Number(route.query.cliente_id) : null,
  responsable_id: null, desde: null, hasta: null
})
const filas = ref([])
const cargando = ref(false)
const paginacion = reactive({ page: 1, rowsPerPage: 25, rowsNumber: 0 })

const columnas = [
  { name: 'codigo', label: 'Código', field: 'codigo', align: 'left' },
  { name: 'nombre', label: 'Nombre', field: 'nombre', align: 'left' },
  { name: 'tipo', label: 'Tipo', field: r => r.tipo_documento?.nombre, align: 'left' },
  { name: 'cliente', label: 'Cliente', field: r => r.cliente?.nombre_razon_social, align: 'left' },
  { name: 'responsable', label: 'Responsable', field: r => r.responsable?.nombre_completo, align: 'left' },
  { name: 'vencimiento', label: 'Vencimiento', field: 'fecha_vencimiento', format: fecha, align: 'left' },
  { name: 'dias', label: 'Días restantes', field: 'dias_restantes', align: 'left' },
  { name: 'estado', label: 'Estado', field: 'estado', align: 'left' }
]

async function cargar () {
  if (filtros.value.desde && filtros.value.hasta && filtros.value.desde > filtros.value.hasta) return
  cargando.value = true
  try {
    const r = await api.get('/documentos', { ...filtros.value, page: paginacion.page, por_pagina: paginacion.rowsPerPage })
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

// Búsqueda rápida desde la barra superior estando ya en esta página.
watch(() => route.query.buscar, (texto) => {
  if (texto !== undefined) filtros.value.buscar = texto
})

onMounted(async () => {
  try { await cargarCatalogos() }
  catch (e) { error(e) }
  cargar()
})
</script>
