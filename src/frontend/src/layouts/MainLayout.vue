<template>
  <q-layout view="lHh Lpr lFf">
    <q-header class="app-header text-dark">
      <q-toolbar class="q-px-md">
        <q-btn flat dense round icon="menu" aria-label="Menú" class="lt-md q-mr-sm" @click="menuAbierto = !menuAbierto" />
        <div class="column gt-xs">
          <div class="text-caption text-grey-6 header-sub">{{ saludo }}</div>
          <div class="text-subtitle1 text-weight-bold header-titulo">{{ tituloPagina }}</div>
        </div>
        <q-space />

        <!-- Búsqueda rápida (HU-005 CA-09): póliza, código, nombre o cliente -->
        <q-input
          v-model="busqueda"
          dense standout="bg-white" clearable
          class="gt-xs q-mr-md busqueda-rapida"
          placeholder="Buscar póliza o cliente…"
          aria-label="Búsqueda rápida de documentos"
          @keyup.enter="buscar"
          @clear="busqueda = ''"
        >
          <template #prepend><q-icon name="search" class="cursor-pointer" @click="buscar" /></template>
        </q-input>

        <q-btn flat round icon="notifications_none" class="btn-icono" :to="{ name: 'alertas' }" aria-label="Alertas">
          <q-badge v-if="alertasPendientes > 0" color="negative" floating rounded>{{ alertasPendientes }}</q-badge>
        </q-btn>

        <q-separator vertical inset class="q-mx-md gt-xs" />

        <q-btn-dropdown flat no-caps dense class="q-pl-xs" :dropdown-icon="ICONO_DESPLEGAR" :aria-label="`${iniciales} ${auth.usuario?.nombre_completo ?? ''} ${ROLES[auth.rol] ?? ''}`.trim()">
          <template #label>
            <q-avatar size="36px" class="avatar-usuario">{{ iniciales }}</q-avatar>{{ ' ' }}
            <div class="column items-start gt-xs q-ml-sm text-left">
              <span class="text-body2 text-weight-medium">{{ auth.usuario?.nombre_completo }}</span>{{ ' ' }}
              <span class="text-caption text-grey-8">{{ ROLES[auth.rol] }}</span>
            </div>
          </template>
          <q-list style="min-width: 220px" class="q-py-sm">
            <q-item v-close-popup clickable :to="{ name: 'perfil' }">
              <q-item-section avatar><q-icon name="lock_reset" /></q-item-section>
              <q-item-section>Cambiar contraseña</q-item-section>
            </q-item>
            <q-separator spaced />
            <q-item v-close-popup clickable class="text-negative" @click="salir">
              <q-item-section avatar><q-icon name="logout" /></q-item-section>
              <q-item-section>Cerrar sesión</q-item-section>
            </q-item>
          </q-list>
        </q-btn-dropdown>
      </q-toolbar>
    </q-header>

    <q-drawer v-model="menuAbierto" show-if-above :width="260" class="app-drawer">
      <div class="column full-height no-wrap">
        <div class="marca row items-center no-wrap">
          <div class="marca-logo flex flex-center">
            <q-icon name="verified_user" size="24px" color="white" />
          </div>
          <div class="q-ml-md">
            <div class="marca-nombre">Control Documentario</div>
            <div class="marca-sub">Seguros · Pólizas</div>
          </div>
        </div>

        <q-scroll-area class="col">
          <q-list class="q-px-md q-pb-md" role="navigation" aria-label="Menú principal">
            <template v-for="grupo in menu" :key="grupo.titulo || 'principal'">
              <q-item-label header class="menu-grupo">{{ grupo.titulo || 'Principal' }}</q-item-label>
              <q-item
                v-for="op in grupo.opciones"
                :key="op.ruta"
                v-ripple
                clickable
                :to="{ name: op.ruta }"
                :exact="op.ruta === 'inicio'"
                class="menu-item"
                active-class="menu-activo"
              >
                <q-item-section avatar><q-icon :name="op.icono" size="20px" /></q-item-section>
                <q-item-section>{{ op.texto }}</q-item-section>
                <q-item-section v-if="op.ruta === 'alertas' && alertasPendientes > 0" side>
                  <q-badge color="negative" rounded>{{ alertasPendientes }}</q-badge>
                </q-item-section>
              </q-item>
            </template>
          </q-list>
        </q-scroll-area>

        <div class="pie-drawer row items-center no-wrap">
          <q-icon name="shield" size="18px" class="q-mr-sm" />
          <div class="text-caption">Acceso solo para personal autorizado</div>
        </div>
      </div>
    </q-drawer>

    <q-page-container>
      <router-view v-slot="{ Component }" @alertas-cambiaron="cargarResumen">
        <transition name="pagina" mode="out-in">
          <component :is="Component" :key="route.name" />
        </transition>
      </router-view>
    </q-page-container>
  </q-layout>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { api } from '@/boot/api'
import { ROLES } from '@/utils/formato'

// Flecha del menú de usuario como SVG (material "expand_more"): la ligadura de texto
// "expand_more" del ícono de fuente se leía como parte del nombre accesible (axe, QA-01).
const ICONO_DESPLEGAR = 'M16.59 8.59 12 13.17 7.41 8.59 6 10l6 6 6-6z|0 0 24 24'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()
const menuAbierto = ref(false)
const alertasPendientes = ref(0)
const busqueda = ref('')

/** Abre la consulta de documentos con el texto buscado (el filtro "buscar" de la API). */
function buscar () {
  const texto = (busqueda.value ?? '').trim()
  if (!texto) return
  router.push({ name: 'documentos', query: { buscar: texto } })
  busqueda.value = ''
}

// Menú lateral según el rol (PRD 5.1, matriz 3.2).
const OPCIONES = [
  { titulo: '', opciones: [
    { ruta: 'inicio', texto: 'Inicio', icono: 'dashboard', roles: ['ADM', 'SEG', 'SUPER'] },
    { ruta: 'documentos', texto: 'Documentos', icono: 'description', roles: ['ADM', 'SEG', 'SUPER'] },
    { ruta: 'alertas', texto: 'Alertas', icono: 'notifications_active', roles: ['ADM', 'SEG', 'SUPER'] },
    { ruta: 'reportes', texto: 'Reportes', icono: 'assessment', roles: ['ADM', 'SUPER'] }
  ] },
  { titulo: 'Administración', opciones: [
    { ruta: 'usuarios', texto: 'Usuarios', icono: 'manage_accounts', roles: ['ADM'] },
    { ruta: 'clientes', texto: 'Clientes', icono: 'groups', roles: ['ADM'] },
    { ruta: 'tipos-documento', texto: 'Tipos de documento', icono: 'category', roles: ['ADM'] }
  ] }
]

const TITULOS = {
  inicio: 'Panel de inicio',
  documentos: 'Documentos',
  documento: 'Detalle del documento',
  'documento-nuevo': 'Registrar documento',
  'documento-editar': 'Modificar documento',
  alertas: 'Alertas de vencimiento',
  reportes: 'Reportes',
  usuarios: 'Usuarios',
  clientes: 'Clientes',
  'tipos-documento': 'Tipos de documento',
  perfil: 'Mi cuenta'
}

const tituloPagina = computed(() => TITULOS[route.name] ?? 'Gestión de documentos de seguros')

const saludo = computed(() => {
  const h = new Date().getHours()
  const parte = h < 12 ? 'Buenos días' : h < 19 ? 'Buenas tardes' : 'Buenas noches'
  return `${parte}, ${auth.usuario?.nombres ?? ''}`.trim()
})

const iniciales = computed(() => (auth.usuario?.nombre_completo ?? '?')
  .split(/\s+/).filter(Boolean).slice(0, 2).map((p) => p[0]).join('').toUpperCase())

const menu = computed(() => OPCIONES
  .map((g) => ({ ...g, opciones: g.opciones.filter((o) => auth.tieneRol(...o.roles)) }))
  .filter((g) => g.opciones.length))

async function cargarResumen () {
  try {
    const resumen = await api.get('/resumen')
    alertasPendientes.value = resumen.alertas_pendientes
  }
  catch { /* el contador es informativo */ }
}

async function salir () {
  await auth.cerrarSesion()
  router.replace({ name: 'login' })
}

onMounted(cargarResumen)
watch(() => route.fullPath, cargarResumen)
</script>

<style scoped>
/* ---- Cabecera ---- */
.app-header {
  background: rgba(255, 255, 255, 0.85);
  backdrop-filter: saturate(180%) blur(12px);
  border-bottom: 1px solid var(--app-border);
}

.app-header .q-toolbar {
  min-height: 64px;
}

.header-sub {
  line-height: 1.1;
}

.header-titulo {
  line-height: 1.3;
  letter-spacing: -0.01em;
}

.busqueda-rapida {
  width: 300px;
}

.busqueda-rapida :deep(.q-field__control) {
  background: #f1f5f9;
  border-radius: 10px;
  box-shadow: none;
}

.btn-icono {
  color: #475569;
}

.avatar-usuario {
  background: var(--app-gradient);
  color: #fff;
  font-size: 14px;
  font-weight: 700;
}

/* ---- Menú lateral ---- */
.app-drawer {
  background: linear-gradient(180deg, #0f172a 0%, #172554 100%);
  color: #cbd5e1;
}

.marca {
  padding: 20px 20px 16px;
}

.marca-logo {
  width: 42px;
  height: 42px;
  border-radius: 12px;
  background: var(--app-gradient);
  box-shadow: 0 6px 16px -4px rgba(13, 148, 136, 0.6);
}

.marca-nombre {
  color: #fff;
  font-weight: 700;
  font-size: 1rem;
  letter-spacing: -0.01em;
}

.marca-sub {
  font-size: 0.75rem;
  color: #94a3b8;
}

.menu-grupo {
  color: #94a3b8;
  font-size: 0.68rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.1em;
  padding: 20px 12px 8px;
}

.menu-item {
  border-radius: 10px;
  margin-bottom: 2px;
  min-height: 44px;
  color: #cbd5e1;
  font-size: 0.9rem;
  transition: background-color 0.15s ease, color 0.15s ease;
}

.menu-item :deep(.q-item__section--avatar) {
  min-width: 36px;
  color: #94a3b8;
}

.menu-item:hover {
  background: rgba(255, 255, 255, 0.06);
  color: #fff;
}

.menu-activo {
  background: linear-gradient(90deg, rgba(59, 130, 246, 0.35), rgba(13, 148, 136, 0.2));
  color: #fff;
  font-weight: 600;
  box-shadow: inset 3px 0 0 #2dd4bf;
}

.menu-activo :deep(.q-item__section--avatar) {
  color: #5eead4;
}

.pie-drawer {
  padding: 14px 20px;
  border-top: 1px solid rgba(148, 163, 184, 0.15);
  color: #64748b;
}

/* ---- Transición entre páginas ---- */
.pagina-enter-active,
.pagina-leave-active {
  transition: opacity 0.18s ease, transform 0.18s ease;
}

.pagina-enter-from {
  opacity: 0;
  transform: translateY(6px);
}

.pagina-leave-to {
  opacity: 0;
}
</style>
