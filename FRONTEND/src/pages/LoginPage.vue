<template>
  <q-layout>
    <q-page-container>
      <q-page class="login-page row no-wrap">
        <!-- Panel de marca (solo en pantallas medianas o grandes) -->
        <div class="login-hero col-md-6 gt-sm column justify-between">
          <div class="row items-center no-wrap">
            <div class="hero-logo flex flex-center"><q-icon name="verified_user" size="26px" color="white" /></div>
            <div class="q-ml-md text-weight-bold text-subtitle1">Control Documentario</div>
          </div>

          <div>
            <div class="hero-titulo">Sus pólizas y documentos,<br>siempre al día.</div>
            <div class="hero-texto q-mt-md">
              Registre, consulte y renueve documentos de seguros con alertas automáticas
              a los 30, 15 y 7 días de su vencimiento.
            </div>
            <div class="row q-gutter-sm q-mt-lg">
              <div v-for="c in caracteristicas" :key="c.texto" class="hero-pill row items-center no-wrap">
                <q-icon :name="c.icono" size="18px" class="q-mr-xs" />{{ c.texto }}
              </div>
            </div>
          </div>

          <div class="text-caption hero-pie">Gestión y seguimiento de documentos en empresas aseguradoras</div>
          <div class="hero-circulo hero-circulo--1" />
          <div class="hero-circulo hero-circulo--2" />
        </div>

        <!-- Formulario -->
        <div class="col-12 col-md-6 flex flex-center q-pa-lg">
          <div class="login-card">
            <div class="lt-md row items-center no-wrap q-mb-xl">
              <div class="hero-logo flex flex-center"><q-icon name="verified_user" size="26px" color="white" /></div>
              <div class="q-ml-md text-weight-bold text-subtitle1">Control Documentario</div>
            </div>

            <div class="text-h5 text-weight-bold login-titulo">Iniciar sesión</div>
            <div class="text-body2 text-grey-7 q-mt-xs q-mb-lg">Acceso solo para personal autorizado</div>

            <q-banner v-if="route.query.expirada" class="bg-orange-1 text-orange-10 q-mb-md" rounded dense>
              <template #avatar><q-icon name="schedule" color="orange-9" /></template>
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
              >
                <template #prepend><q-icon name="mail_outline" /></template>
              </q-input>
              <q-input
                v-model="password"
                label="Contraseña"
                :type="verClave ? 'text' : 'password'"
                outlined
                autocomplete="current-password"
                :rules="[v => !!v || 'Ingrese su contraseña']"
              >
                <template #prepend><q-icon name="lock_outline" /></template>
                <template #append>
                  <q-icon
                    :name="verClave ? 'visibility_off' : 'visibility'"
                    class="cursor-pointer"
                    @click="verClave = !verClave"
                  />
                </template>
              </q-input>

              <q-banner v-if="mensaje" class="bg-red-1 text-negative" rounded dense role="alert">
                <template #avatar><q-icon name="error_outline" color="negative" /></template>
                {{ mensaje }}
              </q-banner>

              <q-btn
                type="submit" color="primary" label="Ingresar" icon-right="arrow_forward"
                class="full-width boton-ingresar" size="md" unelevated no-caps :loading="cargando"
              />
            </q-form>
          </div>
        </div>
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

const caracteristicas = [
  { icono: 'notifications_active', texto: 'Alertas automáticas' },
  { icono: 'autorenew', texto: 'Renovaciones' },
  { icono: 'insights', texto: 'Reportes' }
]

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
.login-page {
  background: #fff;
}

.login-hero {
  position: relative;
  overflow: hidden;
  padding: 48px 56px;
  color: #fff;
  background: linear-gradient(145deg, #0f172a 0%, #1e3a8a 50%, #0d9488 120%);
}

.hero-logo {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  background: linear-gradient(135deg, #2563eb, #0d9488);
  box-shadow: 0 8px 20px -6px rgba(13, 148, 136, 0.7);
}

.hero-titulo {
  position: relative;
  z-index: 1;
  font-size: 2.5rem;
  line-height: 1.15;
  font-weight: 700;
  letter-spacing: -0.03em;
}

.hero-texto {
  position: relative;
  z-index: 1;
  max-width: 440px;
  font-size: 1rem;
  line-height: 1.6;
  color: #cbd5e1;
}

.hero-pill {
  position: relative;
  z-index: 1;
  padding: 6px 14px;
  border-radius: 999px;
  font-size: 0.82rem;
  background: rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.18);
  backdrop-filter: blur(6px);
}

.hero-pie {
  position: relative;
  z-index: 1;
  color: #94a3b8;
}

.hero-circulo {
  position: absolute;
  border-radius: 50%;
  pointer-events: none;
}

.hero-circulo--1 {
  width: 420px;
  height: 420px;
  right: -140px;
  top: -120px;
  background: radial-gradient(circle, rgba(45, 212, 191, 0.35), transparent 70%);
}

.hero-circulo--2 {
  width: 360px;
  height: 360px;
  left: -120px;
  bottom: -140px;
  background: radial-gradient(circle, rgba(59, 130, 246, 0.35), transparent 70%);
}

.login-card {
  width: 100%;
  max-width: 400px;
}

.login-titulo {
  letter-spacing: -0.02em;
}

.boton-ingresar {
  height: 46px;
  font-size: 0.95rem;
}
</style>
