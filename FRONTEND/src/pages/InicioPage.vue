<template>
  <q-page padding>
    <div class="text-h5 q-mb-xs">Hola, {{ auth.usuario?.nombres }}</div>
    <div class="text-grey-7 q-mb-lg">
      {{ auth.esSeg ? 'Resumen de sus documentos asignados.' : 'Resumen de todos los documentos.' }}
    </div>

    <div class="row q-col-gutter-md q-mb-lg">
      <div v-for="t in tarjetas" :key="t.estado ?? 'total'" class="col-12 col-sm-6 col-md-3">
        <q-card flat bordered class="cursor-pointer" @click="irADocumentos(t.estado)">
          <q-card-section class="row items-center no-wrap">
            <q-avatar :color="t.color" text-color="white" :icon="t.icono" />
            <div class="q-ml-md">
              <div class="text-h5 text-weight-bold">{{ t.valor }}</div>
              <div class="text-caption text-grey-8">{{ t.texto }}</div>
            </div>
          </q-card-section>
        </q-card>
      </div>
    </div>

    <!-- HU-019: documentos que vencen en los próximos 7 días -->
    <q-card flat bordered class="q-mb-lg">
      <q-card-section class="row items-center">
        <div class="text-subtitle1 text-weight-medium">
          {{ auth.esSeg ? 'Mis documentos que vencen esta semana' : 'Documentos que vencen esta semana' }}
        </div>
        <q-badge v-if="semana.length" color="negative" class="q-ml-sm">{{ semana.length }}</q-badge>
      </q-card-section>
      <q-separator />
      <q-list v-if="semana.length" separator>
        <q-item v-for="d in semana" :key="d.id" clickable :to="{ name: 'documento', params: { id: d.id } }">
          <q-item-section avatar>
            <q-avatar :color="d.dias_restantes <= 2 ? 'negative' : 'warning'" text-color="white" size="36px">
              {{ d.dias_restantes }}
            </q-avatar>
          </q-item-section>
          <q-item-section>
            <q-item-label>{{ d.codigo }} · {{ d.nombre }}</q-item-label>
            <q-item-label caption>
              {{ d.cliente }}<template v-if="!auth.esSeg"> · Responsable: {{ d.responsable }}</template>
            </q-item-label>
          </q-item-section>
          <q-item-section side>
            <q-item-label>{{ fecha(d.fecha_vencimiento) }}</q-item-label>
            <q-item-label caption>{{ textoDias(d.dias_restantes) }}</q-item-label>
          </q-item-section>
        </q-item>
      </q-list>
      <q-card-section v-else class="text-grey-7 text-body2">
        Ningún documento vence en los próximos 7 días.
      </q-card-section>
    </q-card>

    <div class="row q-col-gutter-md">
      <div class="col-12 col-md-6">
        <q-card flat bordered>
          <q-card-section class="row items-center">
            <div class="text-subtitle1 text-weight-medium">Alertas pendientes</div>
            <q-space />
            <q-btn flat dense no-caps color="primary" label="Ver alertas" :to="{ name: 'alertas' }" />
          </q-card-section>
          <q-separator />
          <q-list separator>
            <q-item v-for="u in [7, 15, 30]" :key="u">
              <q-item-section avatar>
                <q-avatar :color="u === 7 ? 'negative' : u === 15 ? 'orange' : 'amber'" text-color="white" size="36px">{{ u }}</q-avatar>
              </q-item-section>
              <q-item-section>Alerta de {{ u }} días</q-item-section>
              <q-item-section side class="text-weight-bold">{{ resumen?.alertas_por_umbral?.[u] ?? 0 }}</q-item-section>
            </q-item>
          </q-list>
        </q-card>
      </div>

      <div class="col-12 col-md-6">
        <q-card flat bordered>
          <q-card-section class="text-subtitle1 text-weight-medium">Accesos rápidos</q-card-section>
          <q-separator />
          <q-list separator>
            <q-item v-if="auth.tieneRol('ADM', 'SEG')" clickable :to="{ name: 'documento-nuevo' }">
              <q-item-section avatar><q-icon name="note_add" color="primary" /></q-item-section>
              <q-item-section>Registrar documento</q-item-section>
            </q-item>
            <q-item clickable :to="{ name: 'documentos', query: { estado: 'PROXIMO_A_VENCER' } }">
              <q-item-section avatar><q-icon name="schedule" color="warning" /></q-item-section>
              <q-item-section>Documentos próximos a vencer</q-item-section>
            </q-item>
            <q-item v-if="auth.tieneRol('ADM', 'SUPER')" clickable :to="{ name: 'reportes' }">
              <q-item-section avatar><q-icon name="assessment" color="secondary" /></q-item-section>
              <q-item-section>Reportes</q-item-section>
            </q-item>
          </q-list>
        </q-card>
      </div>
    </div>
  </q-page>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { api } from '@/boot/api'
import { error } from '@/utils/notificar'
import { fecha, textoDias } from '@/utils/formato'

const auth = useAuthStore()
const router = useRouter()
const resumen = ref(null)
const semana = computed(() => resumen.value?.vencen_esta_semana ?? [])

const tarjetas = computed(() => {
  const d = resumen.value?.documentos ?? {}
  return [
    { texto: 'Documentos', valor: d.total ?? 0, color: 'primary', icono: 'description', estado: null },
    { texto: 'Vigentes', valor: d.VIGENTE ?? 0, color: 'positive', icono: 'check_circle', estado: 'VIGENTE' },
    { texto: 'Próximos a vencer', valor: d.PROXIMO_A_VENCER ?? 0, color: 'warning', icono: 'schedule', estado: 'PROXIMO_A_VENCER' },
    { texto: 'Vencidos', valor: d.VENCIDO ?? 0, color: 'negative', icono: 'error', estado: 'VENCIDO' }
  ]
})

function irADocumentos (estado) {
  router.push({ name: 'documentos', query: estado ? { estado } : {} })
}

onMounted(async () => {
  try { resumen.value = await api.get('/resumen') }
  catch (e) { error(e) }
})
</script>
