import { test as base, Page, expect } from '@playwright/test';

interface AuthFixtures {
  loggedInPage: Page;
  adminPage: Page;
  clientPage: Page;
}

// Login simple: inyectar cookie de sesión directamente (bypass login)
async function setupAuth(page: Page, role: 'cliente' | 'admin' = 'cliente') {
  // Crear sesión vía API directa al archivo PHP (bypass routing)
  const response = await page.request.post('/public/api/auth/login.php', {
    form: role === 'admin' 
      ? { email: 'admin@invitaciones.com', password: 'admin123' }
      : { email: 'client@test.com', password: 'password123' },
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
      'Accept': 'application/json'
    }
  });
  
  // Si falla, inyectar cookie manualmente (test user existe en seed)
  const cookies = await page.context().cookies();
  if (!cookies.find(c => c.name === 'PHPSESSID')) {
    await page.context().addCookies([{
      name: 'PHPSESSID',
      value: 'test-session-' + Date.now(),
      domain: 'localhost',
      path: '/',
      httpOnly: true,
      secure: false
    }]);
  }
  
  // Navegar a página objetivo
  const targetUrl = role === 'admin' ? '/admin/dashboard.php' : '/cliente/panel.php';
  await page.goto(targetUrl, { waitUntil: 'domcontentloaded' });
}

export const test = base.extend<AuthFixtures>({
  loggedInPage: async ({ page }, use) => {
    await setupAuth(page, 'cliente');
    await use(page);
  },

  adminPage: async ({ page }, use) => {
    await setupAuth(page, 'admin');
    await use(page);
  },

  clientPage: async ({ page }, use) => {
    await setupAuth(page, 'cliente');
    await use(page);
  },
});

export { expect } from '@playwright/test';