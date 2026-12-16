// Pruebas extremo a extremo (E2E) de los flujos críticos (Proyecto Final 3.4 b).
// Requieren el sistema levantado con los datos de DemoSeeder:
//   - Docker:  docker compose up  → E2E_BASE_URL=http://localhost:8080
//   - Local:   php artisan serve + quasar dev → E2E_BASE_URL=http://localhost:9000 (por defecto)
// La contraseña de los usuarios de demostración llega por E2E_PASSWORD (nunca en el código).
import { defineConfig } from '@playwright/test'

export default defineConfig({
  testDir: '.',
  timeout: 60_000,
  expect: { timeout: 10_000 },
  retries: process.env.CI ? 1 : 0,
  workers: 1,
  reporter: [['list'], ['html', { outputFolder: '../../reports/e2e', open: 'never' }], ['json', { outputFile: '../../reports/e2e/resultados.json' }]],
  use: {
    baseURL: process.env.E2E_BASE_URL || 'http://localhost:9000',
    channel: process.env.E2E_CHANNEL || undefined,
    locale: 'es-BO',
    screenshot: 'only-on-failure',
    trace: 'retain-on-failure',
  },
})
