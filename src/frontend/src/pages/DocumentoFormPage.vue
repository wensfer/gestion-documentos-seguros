<template>
  <q-page padding>
    <div class="row items-center q-mb-md">
      <q-btn flat round icon="arrow_back" aria-label="Volver" @click="router.back()" />
      <div class="text-h5 q-ml-sm">{{ editando ? 'Modificar documento' : 'Registrar documento' }}</div>
    </div>

    <q-banner v-if="editando" class="bg-blue-1 q-mb-md" rounded>
      La modificación corrige datos registrados por error y queda en el historial. Si cambia la fecha de
      vencimiento, se invalidan las alertas pendientes y se vuelven a generar. Para un nuevo periodo de
      vigencia use <b>Renovar</b>.
    </q-banner>

    <q-card flat bordered style="max-width: 900px">
      <q-form @submit.prevent="guardar">
        <q-card-section class="row q-col-gutter-md">
          <q-input v-model="form.codigo" class="col-12 col-sm-4" outlined label="Código *" :error="!!errores.codigo" :error-message="errores.codigo" />
          <q-input v-model="form.nombre" class="col-12 col-sm-8" outlined label="Nombre del documento *" :error="!!errores.nombre" :error-message="errores.nombre" />

          <q-select
            v-model="form.tipo_documento_id" class="col-12 col-sm-6" outlined emit-value map-options
            label="Tipo de documento *" :options="opcionesTipos"
            :error="!!errores.tipo_documento_id" :error-message="errores.tipo_documento_id"
          />
          <q-select
            v-model="form.cliente_id" class="col-12 col-sm-6" outlined emit-value map-options use-input input-debounce="0"
            label="Cliente *" :options="clientesFiltrados" @filter="filtrarClientes"
            :error="!!errores.cliente_id" :error-message="errores.cliente_id"
          />

          <q-input
            v-model="form.numero_poliza" class="col-12 col-sm-4" outlined
            :label="requierePoliza ? 'Número de póliza *' : 'Número de póliza'"
            :error="!!errores.numero_poliza" :error-message="errores.numero_poliza"
          />
          <q-input
            v-model="form.fecha_vigencia" class="col-6 col-sm-4" outlined type="date" stack-label label="Inicio de vigencia *"
            :error="!!errores.fecha_vigencia" :error-message="errores.fecha_vigencia"
          />
          <q-input
            v-model="form.fecha_vencimiento" class="col-6 col-sm-4" outlined type="date" stack-label label="Fecha de vencimiento *"
            :error="!!errores.fecha_vencimiento" :error-message="errores.fecha_vencimiento"
          />

          <q-select
            v-if="auth.esAdm && !editando"
            v-model="form.responsable_id" class="col-12 col-sm-6" outlined emit-value map-options
            label="Responsable (Personal de seguros) *" :options="opcionesResponsables"
            :error="!!errores.responsable_id" :error-message="errores.responsable_id"
          />
          <div v-else-if="!editando" class="col-12 text-caption text-grey-8">
            <q-icon name="info" /> Usted quedará como responsable del documento.
          </div>

          <q-input v-model="form.observaciones" class="col-12" outlined type="textarea" autogrow label="Observaciones" />
        </q-card-section>

        <q-card-actions align="right" class="q-pa-md">
          <q-btn flat label="Cancelar" @click="router.back()" />
          <q-btn type="submit" color="primary" unelevated :label="editando ? 'Guardar cambios' : 'Registrar'" :loading="guardando" />
        </q-card-actions>
      </q-form>
    </q-card>
  </q-page>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { api } from '@/boot/api'
import { error, exito } from '@/utils/notificar'
import { useCatalogos } from '@/utils/catalogos'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const { catalogos, cargar: cargarCatalogos } = useCatalogos()

const editando = computed(() => !!route.params.id)
const guardando = ref(false)
const errores = ref({})
const original = ref(null)
const form = ref({
  codigo: '', nombre: '', tipo_documento_id: null, cliente_id: null, numero_poliza: '',
  fecha_vigencia: '', fecha_vencimiento: '', observaciones: '', responsable_id: null
})

// Solo se ofrecen tipos y clientes activos (HU-003 CA-08); al editar se conserva el actual.
const opcionesTipos = computed(() => catalogos.tipos_documento
  .filter(t => t.estado === 'ACTIVO' || t.id === original.value?.tipo_documento_id)
  .map(t => ({ value: t.id, label: t.nombre })))

const opcionesClientes = computed(() => catalogos.clientes
  .filter(c => c.estado === 'ACTIVO' || c.id === original.value?.cliente_id)
  .map(c => ({ value: c.id, label: `${c.nombre_razon_social} (${c.ci_nit})` })))
const textoCliente = ref('')
const clientesFiltrados = computed(() => opcionesClientes.value.filter(o => o.label.toLowerCase().includes(textoCliente.value)))
function filtrarClientes (texto, actualizar) {
  actualizar(() => { textoCliente.value = texto.toLowerCase() })
}

const opcionesResponsables = computed(() => catalogos.responsables
  .filter(r => r.estado === 'ACTIVO')
  .map(r => ({ value: r.id, label: r.nombre_completo })))

const requierePoliza = computed(() => catalogos.tipos_documento
  .find(t => t.id === form.value.tipo_documento_id)?.requiere_numero_poliza ?? false)

async function guardar () {
  guardando.value = true
  errores.value = {}
  try {
    const datos = { ...form.value }
    if (!auth.esAdm || editando.value) delete datos.responsable_id
    const r = editando.value
      ? await api.put(`/documentos/${route.params.id}`, datos)
      : await api.post('/documentos', datos)
    exito(editando.value ? 'Documento modificado.' : 'Documento registrado.')
    router.replace({ name: 'documento', params: { id: r.data.id } })
  }
  catch (e) {
    errores.value = e.erroresPorCampo?.() ?? {}
    error(e)
  }
  finally {
    guardando.value = false
  }
}

onMounted(async () => {
  try {
    await cargarCatalogos()
    if (editando.value) {
      const { data } = await api.get(`/documentos/${route.params.id}`)
      original.value = data
      for (const campo of Object.keys(form.value)) {
        if (campo in data) form.value[campo] = data[campo] ?? ''
      }
    }
  }
  catch (e) {
    error(e)
    router.replace({ name: 'documentos' })
  }
})
</script>
