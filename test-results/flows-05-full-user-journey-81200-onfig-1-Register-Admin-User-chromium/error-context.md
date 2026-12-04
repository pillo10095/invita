# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: flows\05-full-user-journey.spec.ts >> Full User Journey - Admin, Client, Purchase & Invitation Config >> 1. Register Admin User
- Location: tests\flows\05-full-user-journey.spec.ts:8:3

# Error details

```
Error: expect(received).toBe(expected) // Object.is equality

Expected: true
Received: false
```

# Test source

```ts
  1   | import { test, expect, request } from '@playwright/test';
  2   | 
  3   | test.describe.configure({ retries: 0 });
  4   | test.describe.configure({ mode: 'serial' });
  5   | 
  6   | test.describe('Full User Journey - Admin, Client, Purchase & Invitation Config', () => {
  7   |   
  8   |   test('1. Register Admin User', async ({ page }) => {
  9   |     await page.goto('/registro.php', { waitUntil: 'domcontentloaded' });
  10  |     
  11  |     // Open register modal first
  12  |     await page.click('a[href="#register"], a:has-text("Regístrate"), a:has-text("Registrarse")');
  13  |     await page.waitForTimeout(500);
  14  |     
  15  |     // Force modal visibility via JS
  16  |     await page.evaluate(() => {
  17  |       const modal = document.getElementById('auth-modal');
  18  |       if (modal) {
  19  |         modal.classList.remove('hidden');
  20  |         modal.classList.add('flex');
  21  |       }
  22  |       const loginForm = document.getElementById('form-login');
  23  |       if (loginForm) loginForm.style.display = 'none';
  24  |       const registerForm = document.getElementById('form-register');
  25  |       if (registerForm) registerForm.style.display = 'block';
  26  |     });
  27  |     
  28  |     await page.waitForSelector('#form-register input[name="nombre"]', { timeout: 10000, state: 'visible' });
  29  |     
  30  |     // Fill register form specifically (target register form inputs)
  31  |     // Fill register form specifically (target register form inputs)
  32  |     await page.fill('#form-register input[name="nombre"]', 'Admin Test');
  33  |     await page.fill('#form-register input[name="email"]', 'admin_test@test.com');
  34  |     await page.fill('#form-register input[name="password"]', 'AdminPass123!');
  35  |     // Note: No password_confirm field in the form
  36  |     
  37  |     // Click submit button via JavaScript and wait for navigation
  38  |     await Promise.all([
  39  |       page.waitForNavigation({ waitUntil: 'networkidle', timeout: 15000 }).catch(() => {}),
  40  |       page.evaluate(() => {
  41  |         const btn = document.querySelector('#form-register button[type="submit"]');
  42  |         if (btn) btn.click();
  43  |       })
  44  |     ]);
  45  |     
  46  |     // Wait for response
  47  |     await page.waitForTimeout(3000);
  48  |     
  49  |     // Check for PHP errors in page content
  50  |     const pageContent = await page.content();
  51  |     console.log('Page contains "error":', pageContent.toLowerCase().includes('error'));
  52  |     console.log('Page contains "success":', pageContent.toLowerCase().includes('success'));
  53  |     console.log('Page contains "exitoso":', pageContent.includes('exitoso'));
  54  |     console.log('Page contains "exitosamente":', pageContent.includes('exitosamente'));
  55  |     console.log('Page contains "redirigiendo":', pageContent.includes('redirigiendo'));
  56  |     console.log('Page contains "Cuenta":', pageContent.includes('Cuenta'));
  57  |     console.log('Current URL:', page.url());
  58  |     
  59  |     // Check for PHP errors in page content
  60  |     const phpErrors = await page.evaluate(() => {
  61  |       const scripts = document.querySelectorAll('script');
  62  |       let errors = [];
  63  |       scripts.forEach(s => {
  64  |         if (s.textContent.includes('Fatal error') || s.textContent.includes('Warning') || s.textContent.includes('Notice')) {
  65  |           errors.push(s.textContent.substring(0, 200));
  66  |         }
  67  |       });
  68  |       return errors;
  69  |     });
  70  |     console.log('PHP Errors in scripts:', phpErrors);
  71  |     
  72  |     // Check for any form validation errors
  73  |     const formErrors = await page.locator('.text-red, .text-red-500, .text-red-600, .alert-danger, .alert-error, [class*="error"]').allTextContents();
  74  |     console.log('Form errors:', formErrors);
  75  |     
  76  |     // Check for success message or redirect
  77  |     const successVisible = await page.locator('text=Bienvenido, Admin Test, text=Registro exitoso, text=Registro completado').first().isVisible({ timeout: 10000 }).catch(() => false);
  78  |     const redirected = page.url().includes('/admin/') || page.url().includes('/cliente/');
  79  |     
> 80  |     expect(successVisible || redirected).toBe(true);
      |                                          ^ Error: expect(received).toBe(expected) // Object.is equality
  81  |   });
  82  | 
  83  |   test('2. Register Client User', async ({ page }) => {
  84  |     
  85  |     // Open register modal first
  86  |     await page.click('a[href="#register"], a:has-text("Regístrate"), a:has-text("Registrarse")');
  87  |     await page.waitForTimeout(500);
  88  |     
  89  |     // Force modal visibility via JS
  90  |     await page.evaluate(() => {
  91  |       const modal = document.getElementById('auth-modal');
  92  |       if (modal) {
  93  |         modal.classList.remove('hidden');
  94  |         modal.classList.add('flex');
  95  |       }
  96  |       const loginForm = document.getElementById('form-login');
  97  |       if (loginForm) loginForm.style.display = 'none';
  98  |       const registerForm = document.getElementById('form-register');
  99  |       if (registerForm) registerForm.style.display = 'block';
  100 |     });
  101 |     
  102 |     await page.waitForSelector('#form-register input[name="nombre"]', { timeout: 10000, state: 'visible' });
  103 |     
  104 |     // Fill register form specifically
  105 |     await page.fill('#form-register input[name="nombre"]', 'Cliente Test');
  106 |     await page.fill('#form-register input[name="email"]', 'client_test@test.com');
  107 |     await page.fill('#form-register input[name="password"]', 'TestPass123!');
  108 |     // Note: No password_confirm field in the form
  109 |     
  110 |     // Click submit button via JavaScript and wait for navigation
  111 |     await Promise.all([
  112 |       page.waitForNavigation({ waitUntil: 'networkidle', timeout: 15000 }).catch(() => {}),
  113 |       page.evaluate(() => {
  114 |         const btn = document.querySelector('#form-register button[type="submit"]');
  115 |         if (btn) btn.click();
  116 |       })
  117 |     ]);
  118 |     
  119 |     // Wait for redirect
  120 |     await page.waitForTimeout(3000);
  121 |     
  122 |     // Check for success message or redirect
  123 |     const successVisible = await page.locator('text=Bienvenido, Cliente Test, text=Registro exitoso, text=Registro completado').first().isVisible({ timeout: 10000 }).catch(() => false);
  124 |     const redirected = page.url().includes('/admin/') || page.url().includes('/cliente/');
  125 |     
  126 |     expect(successVisible || redirected).toBe(true);
  127 |   });
  128 | 
  129 |   test('3. Client Logs In and Views Catalog', async ({ page }) => {
  130 |     await page.goto('/login.php', { waitUntil: 'domcontentloaded' });
  131 |     
  132 |     // Open login modal first
  133 |     await page.click('a[href="#login"], a:has-text("Iniciar sesión")');
  134 |     await page.waitForTimeout(500);
  135 |     
  136 |     // Force modal visibility via JS
  137 |     await page.evaluate(() => {
  138 |       const modal = document.getElementById('auth-modal');
  139 |       if (modal) {
  140 |         modal.classList.remove('hidden');
  141 |         modal.classList.add('flex');
  142 |       }
  143 |       const loginForm = document.getElementById('form-login');
  144 |       if (loginForm) loginForm.style.display = 'block';
  145 |       const registerForm = document.getElementById('form-register');
  146 |       if (registerForm) registerForm.style.display = 'none';
  147 |     });
  148 |     
  149 |     await page.fill('#form-login input[name="email"]', 'client_test@test.com');
  150 |     await page.fill('#form-login input[name="password"]', 'TestPass123!');
  151 |     await page.click('#form-login button[type="submit"]');
  152 |     
  153 |     await expect(page.locator('text=Mis Invitaciones')).toBeVisible({ timeout: 10000 });
  154 |     
  155 |     // Navigate to catalog
  156 |     await page.goto('/', { waitUntil: 'domcontentloaded' });
  157 |     await expect(page.locator('article.bg-white.rounded-xl').first()).toBeVisible({ timeout: 10000 });
  158 |   });
  159 | 
  160 |   test('4. Client Purchases Plantilla', async ({ page }) => {
  161 |     // Go to plantilla detail page
  162 |     await page.goto('/plantilla/boda-clasica-elegante', { waitUntil: 'domcontentloaded' });
  163 |     
  164 |     await expect(page.locator('text=Comprar')).toBeVisible({ timeout: 10000 });
  165 |     
  166 |     // Click buy button
  167 |     await page.click('button:text("Comprar")');
  168 |     
  169 |     // Should show checkout or redirect
  170 |     await page.waitForTimeout(2000);
  171 |     
  172 |     // Verify we're on some checkout/payment page
  173 |     const currentUrl = page.url();
  174 |     expect(currentUrl).toMatch(/checkout|pagar|mercadopago|comprar/);
  175 |   });
  176 | 
  177 |   test('5. Simulate Payment Webhook (Backend)', async ({ request }) => {
  178 |     const webhookPayload = {
  179 |       type: 'payment',
  180 |       data: {
```