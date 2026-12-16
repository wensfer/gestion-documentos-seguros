<template>
  <q-card flat bordered>
    <q-card-section class="row items-center">
      <div class="text-subtitle1 text-weight-medium">Documentos digitalizados</div>
      <q-badge v-if="archivos.length" color="primary" class="q-ml-sm">{{ archivos.length }}</q-badge>
    </q-card-section>
    <q-separator />

    <!-- Subida: ADM o SEG responsable (HU-017) -->
    <q-card-section v-if="puedeSubir" class="q-gutter-sm">
      <q-file
        v-model="archivo"
        outlined dense clearable
        label="Archivo PDF, JPG o PNG (máx. 10 MB)"
        accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
        :max-file-size="TAMANO_MAXIMO"
        :error="!!errores.archivo" :error-message="errores.archivo"
        @rejected="rechazado"
      >
        <template #prepend><q-icon name="attach_file" /></template>
      </q-file>
      <q-input v-model="descripcion" outlined dense maxlength="255" label="Descripción (opcional)" placeholder="Ej.: Póliza firmada por el cliente" />
      <div class="row justify-end">
        <q-btn unelevated color="primary" icon="cloud_upload" label="Digitalizar" :disable="!archivo" :loading="subiendo" @click="subir" />
      </div>
    </q-card-section>
    <q-separator v-if="puedeSubir" />

    <q-list v-if="archivos.length" separator>
      <q-item v-for="a in archivos" :key="a.id">
        <q-item-section avatar>
          <q-icon :name="a.tipo_mime === 'application/pdf' ? 'picture_as_pdf' : 'image'" :color="a.tipo_mime === 'application/pdf' ? 'negative' : 'primary'" size="28px" />
        </q-item-section>
        <q-item-section>
          <q-item-label class="ellipsis">{{ a.nombre_original }}</q-item-label>
          <q-item-label v-if="a.descripcion" caption>{{ a.descripcion }}</q-item-label>
          <q-item-label caption>{{ tamanoArchivo(a.tamano_bytes) }} · {{ fechaHora(a.created_at) }} · {{ a.usuario }}</q-item-label>
        </q-item-section>
        <q-item-section side>
          <div class="row no-wrap">
            <q-btn flat round dense icon="visibility" aria-label="Vista previa" @click="ver(a)"><q-tooltip>Vista previa</q-tooltip></q-btn>
            <q-btn flat round dense icon="download" aria-label="Descargar" @click="descargar(a)"><q-tooltip>Descargar</q-tooltip></q-btn>
          </div>
        </q-item-section>
      </q-item>
    </q-list>
    <q-card-section v-else class="text-grey-7 text-body2">
      Este documento aún no tiene copias digitales.
    </q-card-section>

    <!-- Vista previa en la misma pantalla (HU-017 CA-09), sin descargar el archivo -->
    <q-dialog v-model="previa.abierta" maximized transition-show="fade" transition-hide="fade" @hide="cerrarPrevia">
      <q-card class="column no-wrap">
        <q-card-section class="row items-center q-py-sm">
          <q-icon :name="previa.archivo?.tipo_mime === 'application/pdf' ? 'picture_as_pdf' : 'image'" size="24px" class="q-mr-sm" />
          <div class="text-subtitle1 ellipsis">{{ previa.archivo?.nombre_original }}</div>
          <q-space />
          <q-btn flat no-caps icon="download" label="Descargar" @click="descargar(previa.archivo)" />
          <q-btn v-close-popup flat round dense icon="close" aria-label="Cerrar" />
        </q-card-section>
        <q-separator />
        <q-card-section class="col q-pa-none flex flex-center bg-grey-3">
          <q-spinner v-if="!previa.url" size="40px" color="primary" />
          <iframe
            v-else-if="previa.archivo?.tipo_mime === 'application/pdf'"
            :src="previa.url" :title="previa.archivo?.nombre_original"
            class="vista-previa"
          />
          <img v-else :src="previa.url" :alt="previa.archivo?.nombre_original" class="vista-previa-imagen">
        </q-card-section>
      </q-card>
    </q-dialog>
  </q-card>
</template>

<script setup>
import { onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { api } from '@/boot/api'
import { error, exito } from '@/utils/notificar'
import { fechaHora, tamanoArchivo } from '@/utils/formato'

/*
 * HU-017 — Digitalización de documentos (RF-17, SOL-16). Lista las copias
 * digitales del documento, permite verlas y descargarlas (con la sesión del
 * usuario) y, si corresponde, subir una nueva. No se eliminan (RN-14).
 */
const props = defineProps({
  documentoId: { type: Number, required: true },
  puedeSubir: { type: Boolean, default: false }
})
const emit = defineEmits(['subido'])

const TAMANO_MAXIMO = 10 * 1024 * 1024
const archivos = ref([])
const archivo = ref(null)
const descripcion = ref('')
const errores = ref({})
const subiendo = ref(false)
const previa = reactive({ abierta: false, archivo: null, url: null })

async function cargar () {
  try { archivos.value = (await api.get(`/documentos/${props.documentoId}/archivos`)).data }
  catch (e) { error(e) }
}

function rechazado () {
  errores.value = { archivo: 'El archivo debe ser PDF, JPG o PNG y no superar los 10 MB.' }
}

async function subir () {
  const formulario = new FormData()
  formulario.append('archivo', archivo.value)
  if (descripcion.value) formulario.append('descripcion', descripcion.value)

  subiendo.value = true
  errores.value = {}
  try {
    await api.subir(`/documentos/${props.documentoId}/archivos`, formulario)
    exito('Documento digitalizado.')
    archivo.value = null
    descripcion.value = ''
    await cargar()
    emit('subido')
  }
  catch (e) {
    errores.value = e.erroresPorCampo?.() ?? {}
    error(e)
  }
  finally { subiendo.value = false }
}

async function obtener (a) {
  return api.blob(`/archivos/${a.id}/descarga`)
}

/** Vista previa: GET /archivos/{id}/vista (inline) con la sesión del usuario. */
async function ver (a) {
  cerrarPrevia()
  previa.archivo = a
  previa.abierta = true
  try { previa.url = URL.createObjectURL(await api.blob(`/archivos/${a.id}/vista`)) }
  catch (e) {
    previa.abierta = false
    error(e)
  }
}

function cerrarPrevia () {
  if (previa.url) URL.revokeObjectURL(previa.url)
  previa.url = null
}

async function descargar (a) {
  try {
    const url = URL.createObjectURL(await obtener(a))
    const enlace = document.createElement('a')
    enlace.href = url
    enlace.download = a.nombre_original
    enlace.click()
    URL.revokeObjectURL(url)
  }
  catch (e) { error(e) }
}

onMounted(cargar)
onBeforeUnmount(cerrarPrevia)
</script>

<style scoped>
.vista-previa {
  width: 100%;
  height: 100%;
  border: 0;
  background: white;
}

.vista-previa-imagen {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
}
</style>
