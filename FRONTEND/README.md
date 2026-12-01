# Frontend — SPA (Vue 3 + Quasar)

Interfaz del sistema de gestión y seguimiento de documentos de seguros (PRD v0.8). Consume la API REST de `../BACKEND`.

## Puesta en marcha

```bash
npm install
npx quasar dev                                   # usa la API en http://localhost:8000/api
API_URL=http://otro-servidor/api npx quasar dev  # otra URL de API
npx quasar build                                 # genera dist/spa
```

Con `vueRouterMode: 'history'`, el servidor web (Apache) debe redirigir a `index.html` las rutas que no sean archivos.

## Pantallas

| Ruta | Pantalla | Roles |
|---|---|---|
| `/login` | Inicio de sesión | — |
| `/` | Resumen por estado y alertas pendientes | todos |
| `/documentos` | Consulta con filtros (tipo, estado, cliente, responsable, vencimiento) | todos (SEG: asignados) |
| `/documentos/nuevo`, `/documentos/:id/editar` | Registro y modificación | ADM, SEG |
| `/documentos/:id` | Detalle, historial, renovación, reasignación y **documentos digitalizados** (subir, ver, descargar) | todos; acciones según rol |
| `/alertas` | Panel de alertas 30/15/7 | todos (SEG: propias) |
| `/reportes` | Los 7 reportes del PRD 6.5 (en pantalla e impresión) | ADM, SUPER |
| `/usuarios`, `/clientes`, `/tipos-documento` | Administración y reasignación masiva | ADM |
| `/perfil` | Cambio de contraseña | todos |

El menú y los botones dependen del rol, pero los permisos los valida siempre la API (RNF-02).

## Estructura

- `src/boot/api.js`: cliente `fetch` con el token y el manejo de la sesión expirada.
- `src/stores/auth.js`: sesión y rol del usuario.
- `src/router`: rutas y protección por rol (`meta.roles`).
- `src/pages`, `src/components`, `src/utils`: pantallas, componentes y formatos (fechas DD/MM/AAAA, estados).
