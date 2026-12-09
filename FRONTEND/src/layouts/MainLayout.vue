<template>
  <q-layout view="lHh Lpr lFf">
    <q-header bordered class="bg-white text-dark">
      <q-toolbar>
        <q-btn flat dense round icon="menu" aria-label="Menú" @click="menuAbierto = !menuAbierto" />
        <q-toolbar-title class="text-subtitle1 text-weight-medium">
          Gestión de documentos de seguros
        </q-toolbar-title>

        <!-- Búsqueda rápida (HU-005 CA-09): póliza, código, nombre o cliente -->
        <q-input
          v-model="busqueda"
          dense outlined clearable
          class="gt-xs q-mr-sm busqueda-rapida"
          placeholder="Buscar póliza o cliente"
          aria-label="Búsqueda rápida de documentos"
          @keyup.enter="buscar"
          @clear="busqueda = ''"
        >
          <template #prepend><q-icon name="search" class="cursor-pointer" @click="buscar" /></template>
        </q-input>

        <q-btn flat round dense icon="notifications" :to="{ name: 'alertas' }" aria-label="Alertas">
          <q-badge v-if="alertasPendientes > 0" color="negative" floating>{{ alertasPendientes }}</q-badge>
        </q-btn>

        <q-btn-dropdown flat no-caps class="q-ml-sm">
          <template #label>
            <div class="column items-end gt-xs">
              <span class="text-body2">{{ auth.usuario?.nombre_completo }}</span>
              <span class="text-caption text-grey-7">{{ ROLES[auth.rol] }}</span>
            </div>
            <q-icon name="account_circle" size="28px" class="q-ml-sm" />
          </template>
          <q-list style="min-width: 200px">
            <q-item v-close-popup clickable :to="{ name: 'perfil' }">
              <q-item-section avatar><q-icon name="lock_reset" /></q-item-section>
              <q-item-section>Cambiar contraseña</q-item-section>
            </q-item>
            <q-item v-close-popup clickable @click="salir">
              <q-item-section avatar><q-icon name="logout" /></q-item-section>
              <q-item-section>Cerrar sesión</q-item-section>
            </q-item>
          </q-list>
        </q-btn-dropdown>
      </q-toolbar>
    </q-header>

    <q-drawer v-model="menuAbierto" show-if-above bordered :width="250" class="bg-grey-1">
      <div class="q-pa-md row items-center no-wrap">
        <q-icon name="shield" color="primary" size="32px" />
        <div class="q-ml-sm text-weight-bold text-primary">Seguimiento documental</div>
      </div>
      <q-separator />

      <q-list padding>
        <template v-for="grupo in menu" :key="grupo.titulo">
          <q-item-label v-if="grupo.titulo" header class="text-uppercase text-caption">{{ grupo.titulo }}</q-item-label>
          <q-item
            v-for="op in grupo.opciones"
            :key="op.ruta"
            v-ripple
            clickable
            :to="{ name: op.ruta }"
            :exact="op.ruta === 'inicio'"
            active-class="menu-activo"
          >
            <q-item-section avatar><q-icon :name="op.icono" /></q-item-section>
            <q-item-section>{{ op.texto }}</q-item-section>
          </q-item>
        </template>
      </q-list>
    </q-drawer>

    <q-page-container>
      <router-view @alertas-cambiaron="cargarResumen" />
    </q-page-container>
  </q-layout>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { api } from '@/boot/api'
import { ROLES } from '@/utils/formato'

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
.busqueda-rapida {
  width: 260px;
}

.menu-activo {
  color: var(--q-primary);
  background: rgba(25, 118, 210, 0.08);
  font-weight: 500;
}
</style>
