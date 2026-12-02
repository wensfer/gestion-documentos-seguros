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
            <q-btn flat round dense icon="visibility" aria-label="Ver" @click="ver(a)"><q-tooltip>Ver</q-tooltip></q-btn>
            <q-btn flat round dense icon="download" aria-label="Descargar" @click="descargar(a)"><q-tooltip>Descargar</q-tooltip></q-btn>
          </div>
        </q-item-section>
      </q-item>
    </q-list>
    <q-card-section v-else class="text-grey-7 text-body2">
      Este documento aún no tiene copias digitales.
    </q-card-section>
  </q-card>
</template>

<script setup>
import { onMounted, ref } from 'vue'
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

async function ver (a) {
  try {
    const url = URL.createObjectURL(await obtener(a))
    window.open(url, '_blank', 'noopener')
    setTimeout(() => URL.revokeObjectURL(url), 60000)
  }
  catch (e) { error(e) }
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
</script>
