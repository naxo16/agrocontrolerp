// @ts-check
const { test, expect } = require('@playwright/test');

const BASE_URL = 'http://localhost:8080';

test.describe('ERP Agrícola - Auditoría Integral E2E (Margen de Error 0%)', () => {

  test('01. Autenticación y Control de Acceso (Admin)', async ({ page }) => {
    const consoleErrors = [];
    page.on('console', msg => {
      if (msg.type() === 'error') consoleErrors.push(msg.text());
    });

    await page.goto(`${BASE_URL}/login`);
    await expect(page).toHaveTitle(/Acceso al Sistema/);

    await page.fill('#login', 'admin');
    await page.fill('#clave', 'Admin2026!');
    await page.click('#btnLogin');

    await page.waitForURL(`${BASE_URL}/`);
    await expect(page.locator('text=Panel General de Cosecha & Faenas')).toBeVisible();
    await expect(page.locator('text=Cosechadores Activos')).toBeVisible();

    expect(consoleErrors).toEqual([]);
  });

  test('02. Módulo Cosecha y Pesaje Diario', async ({ page }) => {
    const consoleErrors = [];
    page.on('console', msg => {
      if (msg.type() === 'error') consoleErrors.push(msg.text());
    });

    // Login previo
    await page.goto(`${BASE_URL}/login`);
    await page.fill('#login', 'admin');
    await page.fill('#clave', 'Admin2026!');
    await page.click('#btnLogin');
    await page.waitForURL(`${BASE_URL}/`);

    // Navegar a Cosecha
    await page.goto(`${BASE_URL}/cosecha/registro`);
    await expect(page.locator('text=Registro Diario de Cosecha')).toBeVisible();

    // Validar elementos del formulario
    await expect(page.locator('#trabajador_id')).toBeVisible();
    await expect(page.locator('#inputNombreFundo')).toBeVisible();
    await expect(page.locator('#kilos')).toBeVisible();

    expect(consoleErrors).toEqual([]);
  });

  test('03. Maestros de Infraestructura (Trabajadores, Choferes, Cuadrillas, Furgones)', async ({ page }) => {
    const consoleErrors = [];
    page.on('console', msg => {
      if (msg.type() === 'error') consoleErrors.push(msg.text());
    });

    await page.goto(`${BASE_URL}/login`);
    await page.fill('#login', 'admin');
    await page.fill('#clave', 'Admin2026!');
    await page.click('#btnLogin');

    // Trabajadores
    await page.goto(`${BASE_URL}/maestros/trabajadores`);
    await expect(page.locator('h3:has-text("Maestro de Trabajadores")')).toBeVisible();

    // Choferes
    await page.goto(`${BASE_URL}/maestros/choferes`);
    await expect(page.locator('h3:has-text("Maestro de Choferes")')).toBeVisible();

    // Furgones
    await page.goto(`${BASE_URL}/maestros/furgones`);
    await expect(page.locator('h3:has-text("Maestro de Furgones")')).toBeVisible();

    // Cuadrillas
    await page.goto(`${BASE_URL}/maestros/cuadrillas`);
    await expect(page.locator('h3:has-text("Maestro de Cuadrillas")')).toBeVisible();

    expect(consoleErrors).toEqual([]);
  });

  test('04. Liquidaciones y Matriz Mensual', async ({ page }) => {
    const consoleErrors = [];
    page.on('console', msg => {
      if (msg.type() === 'error') consoleErrors.push(msg.text());
    });

    await page.goto(`${BASE_URL}/login`);
    await page.fill('#login', 'admin');
    await page.fill('#clave', 'Admin2026!');
    await page.click('#btnLogin');

    // Liquidaciones
    await page.goto(`${BASE_URL}/liquidacion`);
    await expect(page.locator('h3:has-text("Consolidado de Liquidaciones")')).toBeVisible();

    // Matriz Mensual
    await page.goto(`${BASE_URL}/matriz`);
    await expect(page.locator('h3:has-text("Matriz")').first()).toBeVisible();

    expect(consoleErrors).toEqual([]);
  });

  test('05. Consola Administrativa y Auditoría', async ({ page }) => {
    const consoleErrors = [];
    page.on('console', msg => {
      if (msg.type() === 'error') consoleErrors.push(msg.text());
    });

    await page.goto(`${BASE_URL}/login`);
    await page.fill('#login', 'admin');
    await page.fill('#clave', 'Admin2026!');
    await page.click('#btnLogin');

    // Usuarios
    await page.goto(`${BASE_URL}/admin/usuarios`);
    await expect(page.locator('h3:has-text("Gestión de Cuentas")')).toBeVisible();

    // Auditoría
    await page.goto(`${BASE_URL}/admin/auditoria`);
    await expect(page.locator('h3:has-text("Auditoría")').first()).toBeVisible();

    expect(consoleErrors).toEqual([]);
  });

  test('06. Verificación Visual Responsive (Sin Desbordamientos)', async ({ page }) => {
    const viewports = [
      { width: 1920, height: 1080, name: 'Desktop Full HD' },
      { width: 1366, height: 768, name: 'Laptop' },
      { width: 768, height: 1024, name: 'Tablet' },
      { width: 375, height: 667, name: 'Mobile' }
    ];

    await page.goto(`${BASE_URL}/login`);
    await page.fill('#login', 'admin');
    await page.fill('#clave', 'Admin2026!');
    await page.click('#btnLogin');

    for (const vp of viewports) {
      await page.setViewportSize({ width: vp.width, height: vp.height });
      await page.goto(`${BASE_URL}/`);
      const hasOverflow = await page.evaluate(() => {
        return document.documentElement.scrollWidth > document.documentElement.clientWidth;
      });
      expect(hasOverflow, `Overflow detectado en viewport ${vp.name}`).toBe(false);
    }
  });

});
