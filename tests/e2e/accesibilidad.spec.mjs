// Usabilidad / accesibilidad (ISO/IEC 25010): sin violaciones graves de WCAG 2.1 A/AA (axe-core).
import { test, expect } from '@playwright/test'
import AxeBuilder from '@axe-core/playwright'
import { sesionIniciada, USUARIOS } from './ayudantes.mjs'

async function violacionesGraves (page) {
  const resultado = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze()
  return resultado.violations
    .filter((v) => ['serious', 'critical'].includes(v.impact))
    .map((v) => `${v.id} (${v.impact}): ${v.help} → ${v.nodes.length} elemento(s)`)
}

test('A11Y-01 pantalla de inicio de sesión', async ({ page }) => {
  await page.goto('/login')
  await expect(page.getByText('Iniciar sesión').first()).toBeVisible()
  expect(await violacionesGraves(page)).toEqual([])
})

for (const [nombre, ruta] of [['panel de inicio', '/'], ['lista de documentos', '/documentos'], ['alertas', '/alertas']]) {
  test(`A11Y ${nombre}`, async ({ page }) => {
    await sesionIniciada(page, USUARIOS.adm)
    await page.goto(ruta)
    await page.waitForLoadState('networkidle')
    expect(await violacionesGraves(page)).toEqual([])
  })
}
