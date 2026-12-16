<template>
  <q-page padding>
    <div class="row items-center q-mb-md q-gutter-sm">
      <div class="text-h5">Usuarios</div>
      <q-space />
      <q-btn outline color="secondary" icon="swap_horiz" label="Reasignación masiva" @click="abrirMasiva()" />
      <q-btn unelevated color="primary" icon="person_add" label="Nuevo usuario" @click="abrir()" />
    </div>

    <div class="row q-col-gutter-sm q-mb-md">
      <q-input v-model="filtros.buscar" class="col-12 col-sm-4" dense outlined clearable debounce="400" label="Buscar nombre, CI o correo">
        <template #prepend><q-icon name="search" /></template>
      </q-input>
      <q-select v-model="filtros.rol" class="col-6 col-sm-2" dense outlined clearable emit-value map-options label="Rol" :options="OPCIONES_ROL" />
      <q-select v-model="filtros.estado" class="col-6 col-sm-2" dense outlined clearable emit-value map-options label="Estado"
        :options="[{ value: 'ACTIVO', label: 'Activo' }, { value: 'INACTIVO', label: 'Inactivo' }]" />
    </div>

    <q-table flat bordered row-key="id" :rows="filas" :columns="columnas" :loading="cargando"
      no-data-label="No hay usuarios" rows-per-page-label="Filas por página" :rows-per-page-options="[10, 25, 50, 0]">
      <template #body-cell-estado="props">
        <q-td :props="props">
          <q-badge :color="props.value === 'ACTIVO' ? 'positive' : 'grey'">{{ props.value === 'ACTIVO' ? 'Activo' : 'Inactivo' }}</q-badge>
        </q-td>
      </template>
      <template #body-cell-acciones="props">
        <q-td :props="props" class="q-gutter-x-xs">
          <q-btn flat round dense icon="edit" @click="abrir(props.row)" aria-label="Editar"><q-tooltip>Editar</q-tooltip></q-btn>
          <q-btn v-if="props.row.rol === 'SEG' && props.row.documentos_asignados > 0" flat round dense icon="swap_horiz" color="secondary"
            aria-label="Reasignar sus documentos" @click="abrirMasiva(props.row)"><q-tooltip>Reasignar sus documentos</q-tooltip></q-btn>
          <q-btn v-if="props.row.estado === 'ACTIVO'" flat round dense icon="block" color="negative"
            :disable="props.row.id === auth.usuario?.id" @click="cambiarEstado(props.row, 'desactivar')" aria-label="Desactivar">
            <q-tooltip>Desactivar</q-tooltip>
          </q-btn>
          <q-btn v-else flat round dense icon="check_circle" color="positive" @click="cambiarEstado(props.row, 'activar')" aria-label="Activar">
            <q-tooltip>Activar</q-tooltip>
          </q-btn>
        </q-td>
      </template>
    </q-table>

    <!-- Alta y edición (HU-001, HU-016) -->
    <q-dialog v-model="dlg" persistent>
      <q-card style="width: 560px; max-width: 95vw">
        <q-form @submit.prevent="guardar">
          <q-card-section class="text-h6">{{ form.id ? 'Editar usuario' : 'Nuevo usuario' }}</q-card-section>
          <q-card-section class="row q-col-gutter-sm q-pt-none">
            <q-input v-model="form.nombres" class="col-6" outlined label="Nombres *" :error="!!err.nombres" :error-message="err.nombres" />
            <q-input v-model="form.apellidos" class="col-6" outlined label="Apellidos *" :error="!!err.apellidos" :error-message="err.apellidos" />
            <q-input v-model="form.ci" class="col-6" outlined label="Cédula de identidad *" :error="!!err.ci" :error-message="err.ci" />
            <q-input v-model="form.telefono" class="col-6" outlined label="Teléfono" :error="!!err.telefono" :error-message="err.telefono" />
            <q-input v-model="form.email" class="col-12" outlined type="email" label="Correo electrónico *" :error="!!err.email" :error-message="err.email" />
            <q-select v-model="form.rol" class="col-6" outlined emit-value map-options label="Rol *" :options="OPCIONES_ROL" :error="!!err.rol" :error-message="err.rol" />
            <q-input v-model="form.password" class="col-6" outlined type="password" autocomplete="new-password"
              :label="form.id ? 'Nueva contraseña (opcional)' : 'Contraseña *'"
              hint="Mínimo 8 caracteres, con letras y números"
              :error="!!err.password" :error-message="err.password" />
          </q-card-section>
          <q-card-actions align="right">
            <q-btn v-close-popup flat label="Cancelar" />
            <q-btn type="submit" color="primary" unelevated label="Guardar" :loading="guardando" />
          </q-card-actions>
        </q-form>
      </q-card>
    </q-dialog>

    <!-- Reasignación masiva (SOL-13) -->
    <q-dialog v-model="dlgMasiva">
      <q-card style="width: 520px; max-width: 95vw">
        <q-form @submit.prevent="reasignarTodos">
          <q-card-section class="text-h6">Reasignación masiva</q-card-section>
          <q-card-section class="q-pt-none q-gutter-y-sm">
            <div class="text-body2 text-grey-8">
              Pasa todos los documentos de un Personal de seguros a otro activo, con sus alertas pendientes.
              Es necesario antes de desactivar a un usuario con documentos asignados.
            </div>
            <q-select v-model="masiva.origen_id" outlined emit-value map-options label="Desde *" :options="opcionesSeg(false)" />
            <q-select v-model="masiva.responsable_id" outlined emit-value map-options label="Hacia (activo) *"
              :options="opcionesSeg(true).filter(o => o.value !== masiva.origen_id)" />
            <q-input v-model="masiva.motivo" outlined label="Motivo" />
          </q-card-section>
          <q-card-actions align="right">
            <q-btn v-close-popup flat label="Cancelar" />
            <q-btn type="submit" color="primary" unelevated label="Reasignar" :loading="guardando"
              :disable="!masiva.origen_id || !masiva.responsable_id" />
          </q-card-actions>
        </q-form>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { onMounted, ref, watch } from 'vue'
import { useQuasar } from 'quasar'
import { useAuthStore } from '@/stores/auth'
import { api } from '@/boot/api'
import { error, exito } from '@/utils/notificar'
import { OPCIONES_ROL, ROLES, fechaHora } from '@/utils/formato'

const $q = useQuasar()
const auth = useAuthStore()

const filtros = ref({ buscar: '', rol: null, estado: null })
const filas = ref([])
const cargando = ref(false)
const guardando = ref(false)
const dlg = ref(false)
const form = ref({})
const err = ref({})
const dlgMasiva = ref(false)
const masiva = ref({})

const columnas = [
  { name: 'nombre', label: 'Nombre', field: 'nombre_completo', align: 'left', sortable: true },
  { name: 'ci', label: 'CI', field: 'ci', align: 'left' },
  { name: 'email', label: 'Correo', field: 'email', align: 'left' },
  { name: 'rol', label: 'Rol', field: 'rol', format: r => ROLES[r], align: 'left', sortable: true },
  { name: 'docs', label: 'Docs. asignados', field: 'documentos_asignados', align: 'center' },
  { name: 'estado', label: 'Estado', field: 'estado', align: 'left' },
  { name: 'registro', label: 'Registro', field: 'created_at', format: fechaHora, align: 'left' },
  { name: 'acciones', label: '', field: 'id', align: 'right' }
]

async function cargar () {
  cargando.value = true
  try { filas.value = (await api.get('/usuarios', filtros.value)).data }
  catch (e) { error(e) }
  finally { cargando.value = false }
}

function abrir (u = null) {
  form.value = u
    ? { id: u.id, nombres: u.nombres, apellidos: u.apellidos, ci: u.ci, email: u.email, rol: u.rol, telefono: u.telefono ?? '', password: '' }
    : { nombres: '', apellidos: '', ci: '', email: '', rol: 'SEG', telefono: '', password: '' }
  err.value = {}
  dlg.value = true
}

async function guardar () {
  guardando.value = true
  err.value = {}
  try {
    const { id, ...datos } = form.value
    if (id) await api.put(`/usuarios/${id}`, datos)
    else await api.post('/usuarios', datos)
    exito(id ? 'Usuario actualizado.' : 'Usuario registrado como activo.')
    dlg.value = false
    cargar()
  }
  catch (e) {
    err.value = e.erroresPorCampo?.() ?? {}
    error(e)
  }
  finally { guardando.value = false }
}

function cambiarEstado (u, accion) {
  $q.dialog({
    title: accion === 'desactivar' ? 'Desactivar usuario' : 'Activar usuario',
    message: accion === 'desactivar'
      ? `${u.nombre_completo} no podrá iniciar sesión ni ser asignado como responsable.`
      : `${u.nombre_completo} podrá volver a iniciar sesión.`,
    cancel: { flat: true, label: 'Cancelar' },
    ok: { unelevated: true, color: accion === 'desactivar' ? 'negative' : 'positive', label: 'Confirmar' }
  }).onOk(async () => {
    try {
      await api.patch(`/usuarios/${u.id}/${accion}`)
      exito(accion === 'desactivar' ? 'Usuario desactivado.' : 'Usuario activado.')
      cargar()
    }
    catch (e) {
      // Un SEG con documentos debe reasignarlos antes (RN-11): se ofrece hacerlo.
      if (e.codigo === 'DOCUMENTOS_ASIGNADOS') {
        $q.dialog({
          title: 'Documentos asignados',
          message: e.message,
          cancel: { flat: true, label: 'Cerrar' },
          ok: { unelevated: true, color: 'primary', label: 'Reasignar ahora' }
        }).onOk(() => abrirMasiva(u))
      }
      else error(e)
    }
  })
}

// Lista completa de SEG, independiente de los filtros de la tabla.
const personalSeguros = ref([])

function opcionesSeg (soloActivos) {
  return personalSeguros.value
    .filter(u => !soloActivos || u.estado === 'ACTIVO')
    .map(u => ({ value: u.id, label: `${u.nombre_completo} (${u.documentos_asignados ?? 0} docs.)` }))
}

async function abrirMasiva (u = null) {
  try { personalSeguros.value = (await api.get('/usuarios', { rol: 'SEG' })).data }
  catch (e) { error(e); return }
  masiva.value = { origen_id: u?.id ?? null, responsable_id: null, motivo: '' }
  dlgMasiva.value = true
}

async function reasignarTodos () {
  guardando.value = true
  try {
    const r = await api.post('/documentos/reasignacion-masiva', masiva.value)
    exito(r.message)
    dlgMasiva.value = false
    cargar()
  }
  catch (e) { error(e) }
  finally { guardando.value = false }
}

watch(filtros, cargar, { deep: true })
onMounted(cargar)
</script>
