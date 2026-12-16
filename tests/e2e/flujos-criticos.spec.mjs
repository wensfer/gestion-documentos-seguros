// Flujos críticos de punta a punta: navegador → SPA → API → PostgreSQL.
import { test, expect } from '@playwright/test'
import { elegirPrimeraOpcion, iniciarSesion, sesionIniciada, USUARIOS } from './ayudantes.mjs'

test.describe('HU-012 Inicio de sesión', () => {
  test('E2E-01 el Administrador inicia sesión y ve el panel de inicio', async ({ page }) => {
    await sesionIniciada(page, USUARIOS.adm)
    await expect(page.getByText('Hola, Marta')).toBeVisible()
  })

  test('E2E-02 credenciales incorrectas muestran un mensaje que no revela qué dato falló', async ({ page }) => {
    await iniciarSesion(page, USUARIOS.seg, 'ClaveIncorrecta1')
    await expect(page.getByRole('alert')).toContainText('Credenciales incorrectas')
    await expect(page).toHaveURL(/login/)
  })
})

test.describe('HU-003 Registro de documento', () => {
  test('E2E-03 el Personal de seguros registra una póliza y queda como responsable', async ({ page }) => {
    const codigo = `E2E-${Date.now()}`
    await sesionIniciada(page, USUARIOS.seg)

    await page.goto('/documentos/nuevo')
    await page.waitForLoadState('networkidle') // catálogos de tipos y clientes
    await page.getByLabel('Código *').fill(codigo)
    await page.getByLabel('Nombre del documento *').fill('Póliza de prueba E2E')

    await elegirPrimeraOpcion(page, 'Tipo de documento *', /póliza/i)
    await elegirPrimeraOpcion(page, 'Cliente *', 'Cliente Demo 1')

    await page.getByLabel(/Número de póliza/).fill(`POL-${codigo}`)
    // Fechas distintas en cada ejecución: RN-09 rechaza otro documento del mismo tipo, cliente y fechas.
    const vencimiento = new Date(Date.UTC(2028, 0, 1) + (Date.now() % 3000) * 86_400_000).toISOString().slice(0, 10)
    await page.getByLabel('Inicio de vigencia *').fill('2026-01-01')
    await page.getByLabel('Fecha de vencimiento *').fill(vencimiento)
    await page.getByRole('button', { name: 'Registrar' }).click()

    await expect(page).toHaveURL(/\/documentos\/\d+$/)
    await expect(page.getByText(codigo).first()).toBeVisible()
  })
})

test.describe('HU-012 Autorización por rol', () => {
  test('E2E-04 el Personal de seguros no entra a la gestión de usuarios', async ({ page }) => {
    await sesionIniciada(page, USUARIOS.seg)
    await page.goto('/usuarios')
    await expect(page).not.toHaveURL(/usuarios/)
  })

  test('E2E-05 el Supervisor consulta documentos pero no ve "Registrar documento"', async ({ page }) => {
    await sesionIniciada(page, USUARIOS.super)
    await page.goto('/documentos')
    await expect(page.getByText('DEMO-').first()).toBeVisible()
    await expect(page.getByRole('button', { name: 'Registrar documento' })).toHaveCount(0)
  })

  test('E2E-06 sin sesión, cualquier ruta privada vuelve al login', async ({ page }) => {
    await page.goto('/reportes')
    await expect(page).toHaveURL(/login/)
  })
})

test.describe('HU-005 Búsqueda rápida', () => {
  test('E2E-07 buscar por código encuentra el documento', async ({ page }) => {
    await sesionIniciada(page, USUARIOS.adm)
    await page.goto('/documentos')
    await page.getByLabel('Buscar código, póliza o cliente').fill('DEMO-00002')
    await expect(page.getByText('DEMO-00002').first()).toBeVisible()
  })
})
