import { defineStore } from 'pinia'
import { api, guardarToken, obtenerToken } from '@/boot/api'

/*
 * Sesión del usuario (HU-012). Los permisos de la interfaz solo ocultan
 * opciones: la API vuelve a validarlos siempre (RNF-02).
 */
export const useAuthStore = defineStore('auth', {
  state: () => ({
    usuario: null,
    cargado: false
  }),

  getters: {
    autenticado: (state) => state.usuario !== null,
    rol: (state) => state.usuario?.rol ?? null,
    esAdm: (state) => state.usuario?.rol === 'ADM',
    esSeg: (state) => state.usuario?.rol === 'SEG',
    esSuper: (state) => state.usuario?.rol === 'SUPER'
  },

  actions: {
    tieneRol (...roles) {
      return roles.includes(this.rol)
    },

    async iniciarSesion (email, password) {
      const { token, usuario } = await api.post('/login', { email, password })
      guardarToken(token)
      this.usuario = usuario
      this.cargado = true
    },

    async cargarUsuario () {
      if (this.cargado) return
      if (!obtenerToken()) {
        this.cargado = true
        return
      }
      try {
        const { data } = await api.get('/me')
        this.usuario = data
      }
      catch {
        guardarToken(null)
        this.usuario = null
      }
      this.cargado = true
    },

    async cerrarSesion () {
      try { await api.post('/logout') }
      catch { /* la sesión puede haber expirado ya */ }
      guardarToken(null)
      this.usuario = null
    },

    /** Cierra todas las sesiones del usuario (HU-022 RN-02). Si falla, la sesión sigue abierta y se avisa. */
    async cerrarTodasLasSesiones () {
      await api.post('/logout/todas')
      guardarToken(null)
      this.usuario = null
    }
  }
})
