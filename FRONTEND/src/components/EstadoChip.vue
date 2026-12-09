<template>
  <span class="estado-chip" :class="`estado-chip--${info.color}`">
    <span class="estado-punto" />
    {{ info.etiqueta }}
  </span>
</template>

<script setup>
import { computed } from 'vue'
import { ESTADOS_DOCUMENTO } from '@/utils/formato'

const props = defineProps({
  estado: { type: String, required: true }
})

const info = computed(() => ESTADOS_DOCUMENTO[props.estado] ?? { etiqueta: props.estado, color: 'grey', icono: 'help' })
</script>

<style scoped>
.estado-chip {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 3px 10px;
  border-radius: 999px;
  font-size: 0.78rem;
  font-weight: 600;
  line-height: 1.5;
  white-space: nowrap;
  border: 1px solid transparent;
}

.estado-punto {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: currentColor;
}

.estado-chip--positive { color: #15803d; background: #dcfce7; border-color: #bbf7d0; }
.estado-chip--warning { color: #b45309; background: #fef3c7; border-color: #fde68a; }
.estado-chip--negative { color: #b91c1c; background: #fee2e2; border-color: #fecaca; }
.estado-chip--grey { color: #475569; background: #f1f5f9; border-color: #e2e8f0; }

.estado-chip--negative .estado-punto {
  animation: latido 1.6s ease-in-out infinite;
}

@keyframes latido {
  50% { opacity: 0.35; }
}
</style>
