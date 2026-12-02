<template>
  <q-layout>
    <q-page-container>
      <q-page class="flex flex-center bg-grey-2">
        <q-card class="login-card q-pa-md" flat bordered>
          <q-card-section class="text-center">
            <q-icon name="shield" color="primary" size="48px" />
            <div class="text-h6 q-mt-sm">Gestión de documentos de seguros</div>
            <div class="text-caption text-grey-7">Acceso solo para personal autorizado</div>
          </q-card-section>

          <q-banner v-if="route.query.expirada" class="bg-orange-1 text-orange-10 q-mb-md" rounded dense>
            Su sesión expiró. Inicie sesión nuevamente.
          </q-banner>

          <q-form class="q-gutter-md" @submit.prevent="ingresar">
            <q-input
              v-model="email"
              label="Correo electrónico"
              type="email"
              outlined
              autocomplete="username"
              autofocus
              :rules="[v => !!v || 'Ingrese su correo']"
            />
            <q-input
              v-model="password"
              label="Contraseña"
              :type="verClave ? 'text' : 'password'"
              outlined
              autocomplete="current-password"
              :rules="[v => !!v || 'Ingrese su contraseña']"
            >
              <template #append>
                <q-icon
                  :name="verClave ? 'visibility_off' : 'visibility'"
                  class="cursor-pointer"
                  @click="verClave = !verClave"
                />
              </template>
            </q-input>

            <div v-if="mensaje" class="text-negative text-body2" role="alert">{{ mensaje }}</div>

            <q-btn type="submit" color="primary" label="Iniciar sesión" class="full-width" unelevated :loading="cargando" />
          </q-form>
        </q-card>
      </q-page>
    </q-page-container>
  </q-layout>
</template>

<script setup>
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const email = ref('')
const password = ref('')
const verClave = ref(false)
const cargando = ref(false)
const mensaje = ref('')

async function ingresar () {
  cargando.value = true
  mensaje.value = ''
  try {
    await auth.iniciarSesion(email.value, password.value)
    const destino = typeof route.query.redirigir === 'string' ? route.query.redirigir : '/'
    router.replace(destino)
  }
  catch (e) {
    // El mensaje de la API no revela qué dato es incorrecto (HU-012).
    mensaje.value = e.errores?.email?.[0] || e.message
  }
  finally {
    cargando.value = false
  }
}
</script>

<style scoped>
.login-card {
  width: 100%;
  max-width: 400px;
}
</style>
