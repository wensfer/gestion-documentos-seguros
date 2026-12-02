import { defineRouter } from '#q-app'
import { createRouter, createMemoryHistory, createWebHistory, createWebHashHistory } from 'vue-router'
import routes from './routes.js'
import { useAuthStore } from '@/stores/auth'

export default defineRouter(function ({ store }) {
  const createHistory = import.meta.env.QUASAR_SERVER
    ? createMemoryHistory
    : (import.meta.env.QUASAR_VUE_ROUTER_MODE === 'history' ? createWebHistory : createWebHashHistory)

  const Router = createRouter({
    scrollBehavior: () => ({ left: 0, top: 0 }),
    routes,
    history: createHistory(import.meta.env.QUASAR_VUE_ROUTER_BASE)
  })

  // Protección de rutas por sesión y rol (HU-012).
  Router.beforeEach(async (to) => {
    const auth = useAuthStore(store)
    await auth.cargarUsuario()

    if (to.meta.publica) {
      return to.name === 'login' && auth.autenticado ? { name: 'inicio' } : true
    }

    if (!auth.autenticado) {
      return { name: 'login', query: { redirigir: to.fullPath } }
    }

    const roles = to.matched.flatMap((r) => r.meta.roles ?? [])
    if (roles.length && !auth.tieneRol(...roles)) {
      return { name: 'inicio' }
    }

    return true
  })

  return Router
})
