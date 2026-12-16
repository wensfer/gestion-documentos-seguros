<template>
  <q-page padding>
    <div class="row items-center q-mb-md">
      <div>
        <div class="text-h5">Tipos de documento</div>
        <div class="text-caption text-grey-8">Un tipo inactivo no aparece para nuevos registros; los documentos existentes lo conservan.</div>
      </div>
      <q-space />
      <q-btn unelevated color="primary" icon="add" label="Nuevo tipo" @click="abrir()" />
    </div>

    <q-table flat bordered row-key="id" :rows="filas" :columns="columnas" :loading="cargando"
      no-data-label="No hay tipos de documento" :pagination="{ rowsPerPage: 0 }" hide-pagination>
      <template #body-cell-poliza="props">
        <q-td :props="props"><q-icon :name="props.value ? 'check' : 'remove'" :color="props.value ? 'positive' : 'grey'" /></q-td>
      </template>
      <template #body-cell-estado="props">
        <q-td :props="props">
          <q-badge :color="props.value === 'ACTIVO' ? 'positive' : 'grey'">{{ props.value === 'ACTIVO' ? 'Activo' : 'Inactivo' }}</q-badge>
        </q-td>
      </template>
      <template #body-cell-acciones="props">
        <q-td :props="props" class="q-gutter-x-xs">
          <q-btn flat round dense icon="edit" @click="abrir(props.row)" aria-label="Editar"><q-tooltip>Editar</q-tooltip></q-btn>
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
      <q-card style="width: 440px; max-width: 95vw">
        <q-form @submit.prevent="guardar">
          <q-card-section class="text-h6">{{ form.id ? 'Editar tipo' : 'Nuevo tipo de documento' }}</q-card-section>
          <q-card-section class="q-pt-none">
            <q-input v-model="form.nombre" outlined label="Nombre *" :error="!!err.nombre" :error-message="err.nombre" />
            <q-toggle v-model="form.requiere_numero_poliza" label="Requiere número de póliza" />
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
import { onMounted, ref } from 'vue'
import { api } from '@/boot/api'
import { error, exito } from '@/utils/notificar'

const filas = ref([])
const cargando = ref(false)
const guardando = ref(false)
const dlg = ref(false)
const form = ref({})
const err = ref({})

const columnas = [
  { name: 'nombre', label: 'Nombre', field: 'nombre', align: 'left' },
  { name: 'poliza', label: 'Requiere número de póliza', field: 'requiere_numero_poliza', align: 'center' },
  { name: 'docs', label: 'Documentos', field: 'documentos_count', align: 'center' },
  { name: 'estado', label: 'Estado', field: 'estado', align: 'left' },
  { name: 'acciones', label: '', field: 'id', align: 'right' }
]

async function cargar () {
  cargando.value = true
  try { filas.value = (await api.get('/tipos-documento')).data }
  catch (e) { error(e) }
  finally { cargando.value = false }
}

function abrir (t = null) {
  form.value = t ? { id: t.id, nombre: t.nombre, requiere_numero_poliza: t.requiere_numero_poliza } : { nombre: '', requiere_numero_poliza: false }
  err.value = {}
  dlg.value = true
}

async function guardar () {
  guardando.value = true
  err.value = {}
  try {
    const { id, ...datos } = form.value
    if (id) await api.put(`/tipos-documento/${id}`, datos)
    else await api.post('/tipos-documento', datos)
    exito('Tipo de documento guardado.')
    dlg.value = false
    cargar()
  }
  catch (e) {
    err.value = e.erroresPorCampo?.() ?? {}
    error(e)
  }
  finally { guardando.value = false }
}

async function cambiarEstado (t, accion) {
  try {
    await api.patch(`/tipos-documento/${t.id}/${accion}`)
    exito(accion === 'desactivar' ? 'Tipo desactivado.' : 'Tipo activado.')
    cargar()
  }
  catch (e) { error(e) }
}

onMounted(cargar)
</script>
