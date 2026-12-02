/*
 * Rutas de la SPA. meta.roles aplica la matriz RBAC 3.2 en la interfaz; la API
 * vuelve a validarla en cada operación (NFR-002).
 */
const TODOS = ['ADM', 'SEG', 'SUPER']

const routes = [
  {
    path: '/login',
    name: 'login',
    component: () => import('@/pages/LoginPage.vue'),
    meta: { publica: true }
  },
  {
    path: '/',
    component: () => import('@/layouts/MainLayout.vue'),
    children: [
      { path: '', name: 'inicio', component: () => import('@/pages/InicioPage.vue'), meta: { roles: TODOS } },

      // Gestión de documentos y consultas (HU-003…006, 009, 010, 013, 015)
      { path: 'documentos', name: 'documentos', component: () => import('@/pages/DocumentosPage.vue'), meta: { roles: TODOS } },
      { path: 'documentos/nuevo', name: 'documento-nuevo', component: () => import('@/pages/DocumentoFormPage.vue'), meta: { roles: ['ADM', 'SEG'] } },
      { path: 'documentos/:id', name: 'documento', component: () => import('@/pages/DocumentoDetallePage.vue'), meta: { roles: TODOS } },
      { path: 'documentos/:id/editar', name: 'documento-editar', component: () => import('@/pages/DocumentoFormPage.vue'), meta: { roles: ['ADM', 'SEG'] } },

      // Alertas (HU-008) y reportes (HU-011)
      { path: 'alertas', name: 'alertas', component: () => import('@/pages/AlertasPage.vue'), meta: { roles: TODOS } },
      { path: 'reportes', name: 'reportes', component: () => import('@/pages/ReportesPage.vue'), meta: { roles: ['ADM', 'SUPER'] } },

      // Administración (HU-001, 002, 013 masiva, 014, 016)
      { path: 'usuarios', name: 'usuarios', component: () => import('@/pages/UsuariosPage.vue'), meta: { roles: ['ADM'] } },
      { path: 'clientes', name: 'clientes', component: () => import('@/pages/ClientesPage.vue'), meta: { roles: ['ADM'] } },
      { path: 'tipos-documento', name: 'tipos-documento', component: () => import('@/pages/TiposDocumentoPage.vue'), meta: { roles: ['ADM'] } },

      { path: 'perfil', name: 'perfil', component: () => import('@/pages/PerfilPage.vue'), meta: { roles: TODOS } }
    ]
  },
  {
    path: '/:catchAll(.*)*',
    component: () => import('@/pages/ErrorNotFound.vue'),
    meta: { publica: true }
  }
]

export default routes
