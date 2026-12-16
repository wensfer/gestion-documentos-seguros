<template>
  <q-page padding>
    <div class="text-h5 q-mb-md">Cambiar contraseña</div>
    <q-card flat bordered style="max-width: 460px">
      <q-form @submit.prevent="guardar">
        <q-card-section class="q-gutter-y-sm">
          <q-input v-model="form.password_actual" outlined type="password" autocomplete="current-password" label="Contraseña actual *"
            :error="!!err.password_actual" :error-message="err.password_actual" />
          <q-input v-model="form.password" outlined type="password" autocomplete="new-password" label="Nueva contraseña *"
            hint="Mínimo 8 caracteres, con letras y números" :error="!!err.password" :error-message="err.password" />
          <q-input v-model="form.password_confirmation" outlined type="password" autocomplete="new-password" label="Repetir nueva contraseña *" />
        </q-card-section>
        <q-card-actions align="right" class="q-pa-md">
          <q-btn type="submit" color="primary" unelevated label="Guardar" :loading="guardando" />
        </q-card-actions>
      </q-form>
    </q-card>

    <!-- HU-022: cerrar todas las sesiones propias -->
    <div class="text-h5 q-mt-lg q-mb-md">Sesiones</div>
    <q-card flat bordered style="max-width: 460px">
      <q-card-section>
        Cierre su sesión en todos los equipos, incluido este, si cree que alguien más está usando su cuenta.
        Al cambiar la contraseña se cierran solo las demás sesiones.
      </q-card-section>
      <q-card-actions align="right" class="q-pa-md">
        <q-btn color="negative" outline label="Cerrar todas las sesiones" :loading="cerrando" @click="cerrarTodas" />
      </q-card-actions>
    </q-card>
  </q-page>
</template>

<script setup>
import { ref } from 'vue'
import { useQuasar } from 'quasar'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { api } from '@/boot/api'
import { error, exito } from '@/utils/notificar'

const $q = useQuasar()
const router = useRouter()
const auth = useAuthStore()

const vacio = () => ({ password_actual: '', password: '', password_confirmation: '' })
const form = ref(vacio())
const err = ref({})
const guardando = ref(false)

async function guardar () {
  guardando.value = true
  err.value = {}
  try {
    await api.put('/me/password', form.value)
    exito('Contraseña actualizada. Se cerraron sus demás sesiones.')
    form.value = vacio()
  }
  catch (e) {
    err.value = e.erroresPorCampo?.() ?? {}
    error(e)
  }
  finally { guardando.value = false }
}

const cerrando = ref(false)

function cerrarTodas () {
  $q.dialog({
    title: 'Cerrar todas las sesiones',
    message: 'Se cerrará su sesión en todos los equipos, incluido este, y deberá volver a iniciar sesión.',
    cancel: { flat: true, label: 'Cancelar' },
    ok: { unelevated: true, color: 'negative', label: 'Confirmar' }
  }).onOk(async () => {
    cerrando.value = true
    try {
      await auth.cerrarTodasLasSesiones()
      exito('Se cerraron todas sus sesiones.')
      router.replace({ name: 'login' })
    }
    catch (e) { error(e) }
    finally { cerrando.value = false }
  })
}
</script>
