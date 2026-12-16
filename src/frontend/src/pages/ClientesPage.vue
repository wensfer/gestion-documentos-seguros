<template>
  <q-page padding>
    <div class="row items-center q-mb-md">
      <div class="text-h5">Clientes</div>
      <q-space />
      <q-btn unelevated color="primary" icon="person_add" label="Nuevo cliente" @click="abrir()" />
    </div>

    <div class="row q-col-gutter-sm q-mb-md">
      <q-input v-model="filtros.buscar" class="col-12 col-sm-4" dense outlined clearable debounce="400" label="Buscar nombre o CI/NIT">
        <template #prepend><q-icon name="search" /></template>
      </q-input>
      <q-select v-model="filtros.tipo_cliente" class="col-6 col-sm-2" dense outlined clearable emit-value map-options label="Tipo" :options="TIPOS" />
      <q-select v-model="filtros.estado" class="col-6 col-sm-2" dense outlined clearable emit-value map-options label="Estado"
        :options="[{ value: 'ACTIVO', label: 'Activo' }, { value: 'INACTIVO', label: 'Inactivo' }]" />
    </div>

    <q-table flat bordered row-key="id" :rows="filas" :columns="columnas" :loading="cargando"
      no-data-label="No hay clientes" rows-per-page-label="Filas por página" :rows-per-page-options="[10, 25, 50, 0]">
      <template #body-cell-estado="props">
        <q-td :props="props">
          <q-badge :color="props.value === 'ACTIVO' ? 'positive' : 'grey'">{{ props.value === 'ACTIVO' ? 'Activo' : 'Inactivo' }}</q-badge>
        </q-td>
      </template>
      <template #body-cell-acciones="props">
        <q-td :props="props" class="q-gutter-x-xs">
          <q-btn flat round dense icon="edit" @click="abrir(props.row)" aria-label="Editar"><q-tooltip>Editar</q-tooltip></q-btn>
          <q-btn flat round dense icon="description" :to="{ name: 'documentos', query: { cliente_id: props.row.id } }" aria-label="Ver documentos">
            <q-tooltip>Ver documentos</q-tooltip>
          </q-btn>
          <q-btn v-if="props.row.estado === 'ACTIVO'" flat round dense icon="block" color="negative" @click="cambiarEstado(props.row, 'desactivar')" aria-label="Desactivar">
            <q-tooltip>Desactivar</q-tooltip>
          </q-btn>
          <q-btn v-else flat round dense icon="check_circle" color="positive" @click="cambiarEstado(props.row, 'activar')" aria-label="Activar">
            <q-tooltip>Activar</q-tooltip>
          </q-btn>
        </q-td>
      </template>
    </q-table>

    <q-dialog v-model="dlg" persistent>
      <q-card style="width: 560px; max-width: 95vw">
        <q-form @submit.prevent="guardar">
          <q-card-section class="text-h6">{{ form.id ? 'Editar cliente' : 'Nuevo cliente' }}</q-card-section>
          <q-card-section class="row q-col-gutter-sm q-pt-none">
            <q-option-group v-model="form.tipo_cliente" class="col-12" inline :options="TIPOS" />
            <q-input v-model="form.nombre_razon_social" class="col-12" outlined
              :label="form.tipo_cliente === 'JURIDICO' ? 'Razón social *' : 'Nombre completo *'"
              :error="!!err.nombre_razon_social" :error-message="err.nombre_razon_social" />
            <q-input v-model="form.ci_nit" class="col-6" outlined :label="form.tipo_cliente === 'JURIDICO' ? 'NIT *' : 'CI *'"
              :error="!!err.ci_nit" :error-message="err.ci_nit" />
            <q-input v-model="form.telefono" class="col-6" outlined label="Teléfono" :error="!!err.telefono" :error-message="err.telefono" />
            <q-input v-model="form.email" class="col-12" outlined type="email" label="Correo electrónico" :error="!!err.email" :error-message="err.email" />
            <q-input v-model="form.direccion" class="col-12" outlined label="Dirección" :error="!!err.direccion" :error-message="err.direccion" />
          </q-card-section>
          <q-card-actions align="right">
            <q-btn v-close-popup flat label="Cancelar" />
            <q-btn type="submit" color="primary" unelevated label="Guardar" :loading="guardando" />
          </q-card-actions>
        </q-form>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { onMounted, ref, watch } from 'vue'
import { useQuasar } from 'quasar'
import { api } from '@/boot/api'
import { error, exito } from '@/utils/notificar'

const TIPOS = [{ value: 'NATURAL', label: 'Persona natural' }, { value: 'JURIDICO', label: 'Persona jurídica' }]

const $q = useQuasar()
const filtros = ref({ buscar: '', tipo_cliente: null, estado: null })
const filas = ref([])
const cargando = ref(false)
const guardando = ref(false)
const dlg = ref(false)
const form = ref({})
const err = ref({})

const columnas = [
  { name: 'nombre', label: 'Nombre / razón social', field: 'nombre_razon_social', align: 'left', sortable: true },
  { name: 'tipo', label: 'Tipo', field: 'tipo_cliente', format: t => (t === 'JURIDICO' ? 'Jurídico' : 'Natural'), align: 'left' },
  { name: 'ci_nit', label: 'CI / NIT', field: 'ci_nit', align: 'left' },
  { name: 'contacto', label: 'Contacto', field: r => [r.email, r.telefono].filter(Boolean).join(' · ') || '—', align: 'left' },
  { name: 'docs', label: 'Documentos', field: 'documentos_count', align: 'center' },
  { name: 'estado', label: 'Estado', field: 'estado', align: 'left' },
  { name: 'acciones', label: '', field: 'id', align: 'right' }
]

async function cargar () {
  cargando.value = true
  try { filas.value = (await api.get('/clientes', filtros.value)).data }
  catch (e) { error(e) }
  finally { cargando.value = false }
}

function abrir (c = null) {
  form.value = c
    ? { id: c.id, tipo_cliente: c.tipo_cliente, nombre_razon_social: c.nombre_razon_social, ci_nit: c.ci_nit, email: c.email ?? '', telefono: c.telefono ?? '', direccion: c.direccion ?? '' }
    : { tipo_cliente: 'NATURAL', nombre_razon_social: '', ci_nit: '', email: '', telefono: '', direccion: '' }
  err.value = {}
  dlg.value = true
}

async function guardar () {
  guardando.value = true
  err.value = {}
  try {
    const { id, ...datos } = form.value
    if (id) await api.put(`/clientes/${id}`, datos)
    else await api.post('/clientes', datos)
    exito(id ? 'Cliente actualizado.' : 'Cliente registrado.')
    dlg.value = false
    cargar()
  }
  catch (e) {
    err.value = e.erroresPorCampo?.() ?? {}
    error(e)
  }
  finally { guardando.value = false }
}

function cambiarEstado (c, accion) {
  $q.dialog({
    title: accion === 'desactivar' ? 'Desactivar cliente' : 'Activar cliente',
    message: accion === 'desactivar'
      ? `${c.nombre_razon_social} no aparecerá para nuevos documentos. Sus documentos existentes se conservan.`
      : `${c.nombre_razon_social} volverá a estar disponible para nuevos documentos.`,
    cancel: { flat: true, label: 'Cancelar' },
    ok: { unelevated: true, color: accion === 'desactivar' ? 'negative' : 'positive', label: 'Confirmar' }
  }).onOk(async () => {
    try {
      await api.patch(`/clientes/${c.id}/${accion}`)
      exito(accion === 'desactivar' ? 'Cliente desactivado.' : 'Cliente activado.')
      cargar()
    }
    catch (e) { error(e) }
  })
}

watch(filtros, cargar, { deep: true })
onMounted(cargar)
</script>
