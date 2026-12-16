<template>
  <q-page padding class="inicio">
    <!-- Bienvenida -->
    <div class="bienvenida q-mb-lg">
      <div class="row items-center q-col-gutter-md">
        <div class="col-12 col-md">
          <div class="text-overline bienvenida-fecha">{{ hoy }}</div>
          <div class="bienvenida-titulo">Hola, {{ auth.usuario?.nombres }} 👋</div>
          <div class="bienvenida-texto q-mt-xs">
            {{ auth.esSeg ? 'Este es el resumen de sus documentos asignados.' : 'Este es el resumen de todos los documentos.' }}
            <template v-if="semana.length"> Tiene <b>{{ semana.length }}</b> {{ semana.length === 1 ? 'documento que vence' : 'documentos que vencen' }} esta semana.</template>
          </div>
        </div>
        <div class="col-12 col-md-auto row q-gutter-sm">
          <q-btn
            v-if="auth.tieneRol('ADM', 'SEG')"
            unelevated no-caps color="white" text-color="primary" icon="note_add" label="Registrar documento"
            :to="{ name: 'documento-nuevo' }"
          />
          <q-btn outline no-caps color="white" icon="notifications_active" label="Ver alertas" :to="{ name: 'alertas' }" />
        </div>
      </div>
      <div class="bienvenida-circulo" />
    </div>

    <!-- Indicadores -->
    <div class="row q-col-gutter-md q-mb-lg">
      <div v-for="t in tarjetas" :key="t.estado ?? 'total'" class="col-12 col-sm-6 col-md-3">
        <q-card
          flat bordered class="kpi card-hover cursor-pointer" :class="`kpi--${t.color}`"
          role="button" tabindex="0"
          @click="irADocumentos(t.estado)" @keyup.enter="irADocumentos(t.estado)"
        >
          <q-card-section>
            <div class="row items-start no-wrap">
              <div class="col">
                <div class="kpi-etiqueta">{{ t.texto }}</div>
                <div class="kpi-valor">{{ t.valor }}</div>
              </div>
              <div class="kpi-icono flex flex-center"><q-icon :name="t.icono" size="22px" /></div>
            </div>
            <q-linear-progress
              class="q-mt-md" rounded size="6px" :color="t.color" track-color="grey-3"
              :value="total ? t.valor / total : 0" :aria-label="`${t.titulo}: proporción del total`"
            />
            <div class="kpi-pie q-mt-sm">
              {{ t.estado ? `${porcentaje(t.valor)} del total` : 'Ver todos los documentos' }}
              <q-icon name="arrow_forward" size="14px" class="q-ml-xs" />
            </div>
          </q-card-section>
        </q-card>
      </div>
    </div>

    <!-- HU-019: documentos que vencen en los próximos 7 días -->
    <q-card flat bordered class="q-mb-lg">
      <q-card-section class="row items-center">
        <q-icon name="event_busy" color="negative" size="22px" class="q-mr-sm" />
        <div class="text-subtitle1 text-weight-medium">
          {{ auth.esSeg ? 'Mis documentos que vencen esta semana' : 'Documentos que vencen esta semana' }}
        </div>
        <q-badge v-if="semana.length" color="negative" class="q-ml-sm">{{ semana.length }}</q-badge>
      </q-card-section>
      <q-separator />
      <q-list v-if="semana.length" separator role="group" aria-label="Mis documentos que vencen esta semana">
        <q-item v-for="d in semana" :key="d.id" clickable :to="{ name: 'documento', params: { id: d.id } }">
          <q-item-section avatar>
            <div class="dias-badge column flex-center" :class="d.dias_restantes <= 2 ? 'dias-badge--critico' : 'dias-badge--aviso'">
              <div class="dias-num">{{ d.dias_restantes }}</div>
              <div class="dias-txt">{{ d.dias_restantes === 1 ? 'día' : 'días' }}</div>
            </div>
          </q-item-section>
          <q-item-section>
            <q-item-label class="text-weight-medium">{{ d.codigo }} · {{ d.nombre }}</q-item-label>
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
      <q-card-section v-else class="vacio column flex-center text-center">
        <q-icon name="task_alt" size="40px" color="positive" />
        <div class="text-body2 text-grey-8 q-mt-sm">Ningún documento vence en los próximos 7 días.</div>
      </q-card-section>
    </q-card>

    <div class="row q-col-gutter-md">
      <div class="col-12 col-md-6">
        <q-card flat bordered>
          <q-card-section class="row items-center">
            <q-icon name="notifications_active" color="warning" size="22px" class="q-mr-sm" />
            <div class="text-subtitle1 text-weight-medium">Alertas pendientes</div>
            <q-space />
            <q-btn flat dense no-caps color="primary" label="Ver alertas" :to="{ name: 'alertas' }" />
          </q-card-section>
          <q-separator />
          <q-list separator role="group" aria-label="Alertas por umbral">
            <q-item v-for="u in [7, 15, 30]" :key="u">
              <q-item-section avatar>
                <div class="dias-badge column flex-center" :class="u === 7 ? 'dias-badge--critico' : u === 15 ? 'dias-badge--aviso' : 'dias-badge--info'">
                  <div class="dias-num">{{ u }}</div>
                  <div class="dias-txt">días</div>
                </div>
              </q-item-section>
              <q-item-section>Alerta de {{ u }} días</q-item-section>
              <q-item-section side>
                <q-badge rounded :color="(resumen?.alertas_por_umbral?.[u] ?? 0) ? 'primary' : 'grey-5'" class="text-weight-bold q-px-sm">
                  {{ resumen?.alertas_por_umbral?.[u] ?? 0 }}
                </q-badge>
              </q-item-section>
            </q-item>
          </q-list>
        </q-card>
      </div>

      <div class="col-12 col-md-6">
        <q-card flat bordered>
          <q-card-section class="row items-center">
            <q-icon name="bolt" color="primary" size="22px" class="q-mr-sm" />
            <div class="text-subtitle1 text-weight-medium">Accesos rápidos</div>
          </q-card-section>
          <q-separator />
          <q-list separator role="group" aria-label="Accesos rápidos">
            <q-item v-if="auth.tieneRol('ADM', 'SEG')" clickable :to="{ name: 'documento-nuevo' }">
              <q-item-section avatar><div class="acceso-icono flex flex-center text-primary"><q-icon name="note_add" /></div></q-item-section>
              <q-item-section>Registrar documento</q-item-section>
              <q-item-section side><q-icon name="chevron_right" /></q-item-section>
            </q-item>
            <q-item clickable :to="{ name: 'documentos', query: { estado: 'PROXIMO_A_VENCER' } }">
              <q-item-section avatar><div class="acceso-icono flex flex-center text-warning"><q-icon name="schedule" /></div></q-item-section>
              <q-item-section>Documentos próximos a vencer</q-item-section>
              <q-item-section side><q-icon name="chevron_right" /></q-item-section>
            </q-item>
            <q-item v-if="auth.tieneRol('ADM', 'SUPER')" clickable :to="{ name: 'reportes' }">
              <q-item-section avatar><div class="acceso-icono flex flex-center text-secondary"><q-icon name="assessment" /></div></q-item-section>
              <q-item-section>Reportes</q-item-section>
              <q-item-section side><q-icon name="chevron_right" /></q-item-section>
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

const total = computed(() => resumen.value?.documentos?.total ?? 0)

const hoy = new Date().toLocaleDateString('es', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })

function porcentaje (valor) {
  return total.value ? `${Math.round((valor / total.value) * 100)} %` : '0 %'
}

function irADocumentos (estado) {
  router.push({ name: 'documentos', query: estado ? { estado } : {} })
}

onMounted(async () => {
  try { resumen.value = await api.get('/resumen') }
  catch (e) { error(e) }
})
</script>

<style scoped>
/* ---- Bienvenida ---- */
.bienvenida {
  position: relative;
  overflow: hidden;
  padding: 28px 32px;
  border-radius: 16px;
  color: #fff;
  background: var(--app-gradient);
  box-shadow: 0 12px 30px -12px rgba(30, 64, 175, 0.55);
}

.bienvenida > .row {
  position: relative;
  z-index: 1;
}

.bienvenida-fecha {
  color: #bfdbfe;
  line-height: 1.6;
}

.bienvenida-titulo {
  font-size: 1.75rem;
  font-weight: 700;
  letter-spacing: -0.02em;
}

.bienvenida-texto {
  color: #e0e7ff;
  max-width: 560px;
}

.bienvenida-circulo {
  position: absolute;
  width: 320px;
  height: 320px;
  right: -80px;
  top: -140px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(255, 255, 255, 0.18), transparent 70%);
  pointer-events: none;
}

/* ---- Indicadores ---- */
.kpi {
  position: relative;
  overflow: hidden;
  border-radius: 14px;
}

.kpi::before {
  content: '';
  position: absolute;
  inset: 0 0 auto 0;
  height: 4px;
  background: var(--kpi-color);
}

.kpi--primary { --kpi-color: #1e40af; --kpi-fondo: #dbeafe; }
.kpi--positive { --kpi-color: #16a34a; --kpi-fondo: #dcfce7; }
.kpi--warning { --kpi-color: #d97706; --kpi-fondo: #fef3c7; }
.kpi--negative { --kpi-color: #dc2626; --kpi-fondo: #fee2e2; }

.kpi-etiqueta {
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--app-muted);
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.kpi-valor {
  font-size: 2.1rem;
  font-weight: 700;
  line-height: 1.2;
  letter-spacing: -0.03em;
  margin-top: 4px;
}

.kpi-icono {
  width: 46px;
  height: 46px;
  border-radius: 12px;
  color: var(--kpi-color);
  background: var(--kpi-fondo);
}

.kpi-pie {
  display: flex;
  align-items: center;
  font-size: 0.78rem;
  color: var(--app-muted);
}

.kpi:hover .kpi-pie {
  color: var(--kpi-color);
}

/* ---- Listas ---- */
.dias-badge {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  line-height: 1;
}

.dias-num {
  font-size: 1.05rem;
  font-weight: 700;
}

.dias-txt {
  font-size: 0.6rem;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  margin-top: 2px;
}

.dias-badge--critico { background: #fee2e2; color: #b91c1c; }
.dias-badge--aviso { background: #ffedd5; color: #c2410c; }
.dias-badge--info { background: #fef9c3; color: #a16207; }

.acceso-icono {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  background: #f1f5f9;
  font-size: 20px;
}

.vacio {
  padding: 32px 16px;
}
</style>
