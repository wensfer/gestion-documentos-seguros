<template>
  <q-chip
    dense
    square
    :color="info.color"
    text-color="white"
    :icon="info.icono"
    class="q-ma-none"
  >
    {{ info.etiqueta }}
  </q-chip>
</template>

<script setup>
import { computed } from 'vue'
import { ESTADOS_DOCUMENTO } from '@/utils/formato'

const props = defineProps({
  estado: { type: String, required: true }
})

const info = computed(() => ESTADOS_DOCUMENTO[props.estado] ?? { etiqueta: props.estado, color: 'grey', icono: 'help' })
</script>
