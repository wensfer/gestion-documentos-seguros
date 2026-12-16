import { reactive } from 'vue'
import { api } from '@/boot/api'

/*
 * Listas de selección (tipos de documento, clientes y responsables) que
 * devuelve /api/catalogos según el rol. Se recargan al llamar a cargar().
 */
export function useCatalogos () {
  const catalogos = reactive({ tipos_documento: [], clientes: [], responsables: [] })

  async function cargar () {
    Object.assign(catalogos, await api.get('/catalogos'))
  }

  return { catalogos, cargar }
}
