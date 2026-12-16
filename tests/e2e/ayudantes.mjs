import { expect } from '@playwright/test'

export const CLAVE = process.env.E2E_PASSWORD || ''
export const USUARIOS = {
  adm: 'demo.adm@aseguradora.local',
  seg: 'demo.seg@aseguradora.local',
  super: 'demo.super@aseguradora.local',
}

if (!CLAVE) {
  throw new Error('Defina E2E_PASSWORD (la misma DEMO_PASSWORD con la que se cargó DemoSeeder).')
}

/** Inicia sesión desde la pantalla de login y espera el panel de inicio. */
export async function iniciarSesion (page, correo, clave = CLAVE) {
  await page.goto('/login')
  await page.getByLabel('Correo electrónico').fill(correo)
  await page.getByLabel('Contraseña', { exact: true }).fill(clave)
  await page.getByRole('button', { name: /ingresar|iniciar sesión/i }).click()
}

export async function sesionIniciada (page, correo) {
  await iniciarSesion(page, correo)
  await expect(page).not.toHaveURL(/login/)
}

/** Abre un QSelect por su etiqueta y elige la primera opción (o la que coincida). */
export async function elegirPrimeraOpcion (page, etiqueta, texto) {
  const campo = page.getByLabel(etiqueta, { exact: true })
  await campo.click()
  // QSelect con "use-input": escribir filtra las opciones.
  if (texto && typeof texto === 'string') await campo.pressSequentially(texto)
  const opciones = page.locator('.q-menu [role="option"]')
  await expect(opciones.first()).toBeVisible()
  await (texto ? opciones.filter({ hasText: texto }).first() : opciones.first()).click()
  await expect(page.locator('.q-menu')).toHaveCount(0) // el menú se cerró: la opción quedó elegida
}
