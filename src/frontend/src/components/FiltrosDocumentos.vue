<template>
  <div class="row q-col-gutter-sm items-start">
    <q-input
      v-if="conBusqueda"
      v-model="modelo.buscar"
      class="col-12 col-md-3"
      dense outlined clearable debounce="400"
      label="Buscar código, póliza o cliente"
    >
      <template #prepend><q-icon name="search" /></template>
    </q-input>
    <q-select
      v-model="modelo.tipo_documento_id"
      class="col-6 col-md-2"
      dense outlined clearable emit-value map-options
      label="Tipo"
      :options="catalogos.tipos_documento.map(t => ({ value: t.id, label: t.nombre }))"
    />
    <q-select
      v-if="conEstado"
      v-model="modelo.estado"
      class="col-6 col-md-2"
      dense outlined clearable emit-value map-options
      label="Estado"
      :options="OPCIONES_ESTADO"
    />
    <q-select
      v-model="modelo.cliente_id"
      class="col-6 col-md-2"
      dense outlined clearable emit-value map-options use-input input-debounce="0"
      label="Cliente"
      :options="clientesFiltrados"
      @filter="filtrarClientes"
    />
    <q-select
      v-if="catalogos.responsables.length"
      v-model="modelo.responsable_id"
      class="col-6 col-md-2"
      dense outlined clearable emit-value map-options
      label="Responsable"
      :options="catalogos.responsables.map(r => ({ value: r.id, label: r.nombre_completo }))"
    />
    <q-input
      v-model="modelo.desde"
      class="col-6 col-md-auto"
      dense outlined clearable type="date" stack-label
      :label="etiquetaDesde"
    />
    <q-input
      v-model="modelo.hasta"
      class="col-6 col-md-auto"
      dense outlined clearable type="date" stack-label
      :label="etiquetaHasta"
      :error="rangoInvalido"
      error-message="Rango no válido"
    />
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { OPCIONES_ESTADO } from '@/utils/formato'

/*
 * Filtros de consulta y reportes (HU-005 RN-01, HU-011): tipo, estado, cliente,
 * responsable y rango de fechas de vencimiento.
 */
const modelo = defineModel({ type: Object, required: true })

const props = defineProps({
  catalogos: { type: Object, required: true },
  conEstado: { type: Boolean, default: true },
  conBusqueda: { type: Boolean, default: true },
  etiquetaDesde: { type: String, default: 'Vence desde' },
  etiquetaHasta: { type: String, default: 'Vence hasta' }
})

const opcionesClientes = computed(() => props.catalogos.clientes
  .map(c => ({ value: c.id, label: c.nombre_razon_social })))
const textoCliente = ref('')
const clientesFiltrados = computed(() => opcionesClientes.value
  .filter(o => o.label.toLowerCase().includes(textoCliente.value)))

function filtrarClientes (texto, actualizar) {
  actualizar(() => { textoCliente.value = texto.toLowerCase() })
}

const rangoInvalido = computed(() => !!(modelo.value.desde && modelo.value.hasta && modelo.value.desde > modelo.value.hasta))
</script>
