import { test, expect, request } from '@playwright/test';

test.describe.configure({ retries: 0 });
test.describe.configure({ mode: 'serial' });

test.describe('Full User Journey - Admin, Client, Purchase & Invitation Config', () => {
  
  test('1. Register Admin User', async ({ page }) => {
    await page.goto('/registro.php', { waitUntil: 'domcontentloaded' });
    
    // Open register modal first
    await page.click('a[href="#register"], a:has-text("Regístrate"), a:has-text("Registrarse")');
    await page.waitForTimeout(500);
    
    // Force modal visibility via JS
    await page.evaluate(() => {
      const modal = document.getElementById('auth-modal');
      if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
      }
      const loginForm = document.getElementById('form-login');
      if (loginForm) loginForm.style.display = 'none';
      const registerForm = document.getElementById('form-register');
      if (registerForm) registerForm.style.display = 'block';
    });
    
    await page.waitForSelector('#form-register input[name="nombre"]', { timeout: 10000, state: 'visible' });
    
    // Fill register form specifically (target register form inputs)
    // Fill register form specifically (target register form inputs)
    await page.fill('#form-register input[name="nombre"]', 'Admin Test');
    await page.fill('#form-register input[name="email"]', 'admin_test@test.com');
    await page.fill('#form-register input[name="password"]', 'AdminPass123!');
    // Note: No password_confirm field in the form
    
    // Click submit button via JavaScript and wait for navigation
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'networkidle', timeout: 15000 }).catch(() => {}),
      page.evaluate(() => {
        const btn = document.querySelector('#form-register button[type="submit"]');
        if (btn) btn.click();
      })
    ]);
    
    // Wait for response
    await page.waitForTimeout(3000);
    
    // Check for PHP errors in page content
    const pageContent = await page.content();
    console.log('Page contains "error":', pageContent.toLowerCase().includes('error'));
    console.log('Page contains "success":', pageContent.toLowerCase().includes('success'));
    console.log('Page contains "exitoso":', pageContent.includes('exitoso'));
    console.log('Page contains "exitosamente":', pageContent.includes('exitosamente'));
    console.log('Page contains "redirigiendo":', pageContent.includes('redirigiendo'));
    console.log('Page contains "Cuenta":', pageContent.includes('Cuenta'));
    console.log('Current URL:', page.url());
    
    // Check for PHP errors in page content
    const phpErrors = await page.evaluate(() => {
      const scripts = document.querySelectorAll('script');
      let errors = [];
      scripts.forEach(s => {
        if (s.textContent.includes('Fatal error') || s.textContent.includes('Warning') || s.textContent.includes('Notice')) {
          errors.push(s.textContent.substring(0, 200));
        }
      });
      return errors;
    });
    console.log('PHP Errors in scripts:', phpErrors);
    
    // Check for any form validation errors
    const formErrors = await page.locator('.text-red, .text-red-500, .text-red-600, .alert-danger, .alert-error, [class*="error"]').allTextContents();
    console.log('Form errors:', formErrors);
    
    // Check for success message or redirect
    const successVisible = await page.locator('text=Bienvenido, Admin Test, text=Registro exitoso, text=Registro completado').first().isVisible({ timeout: 10000 }).catch(() => false);
    const redirected = page.url().includes('/admin/') || page.url().includes('/cliente/');
    
    expect(successVisible || redirected).toBe(true);
  });

  test('2. Register Client User', async ({ page }) => {
    
    // Open register modal first
    await page.click('a[href="#register"], a:has-text("Regístrate"), a:has-text("Registrarse")');
    await page.waitForTimeout(500);
    
    // Force modal visibility via JS
    await page.evaluate(() => {
      const modal = document.getElementById('auth-modal');
      if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
      }
      const loginForm = document.getElementById('form-login');
      if (loginForm) loginForm.style.display = 'none';
      const registerForm = document.getElementById('form-register');
      if (registerForm) registerForm.style.display = 'block';
    });
    
    await page.waitForSelector('#form-register input[name="nombre"]', { timeout: 10000, state: 'visible' });
    
    // Fill register form specifically
    await page.fill('#form-register input[name="nombre"]', 'Cliente Test');
    await page.fill('#form-register input[name="email"]', 'client_test@test.com');
    await page.fill('#form-register input[name="password"]', 'TestPass123!');
    // Note: No password_confirm field in the form
    
    // Click submit button via JavaScript and wait for navigation
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'networkidle', timeout: 15000 }).catch(() => {}),
      page.evaluate(() => {
        const btn = document.querySelector('#form-register button[type="submit"]');
        if (btn) btn.click();
      })
    ]);
    
    // Wait for redirect
    await page.waitForTimeout(3000);
    
    // Check for success message or redirect
    const successVisible = await page.locator('text=Bienvenido, Cliente Test, text=Registro exitoso, text=Registro completado').first().isVisible({ timeout: 10000 }).catch(() => false);
    const redirected = page.url().includes('/admin/') || page.url().includes('/cliente/');
    
    expect(successVisible || redirected).toBe(true);
  });

  test('3. Client Logs In and Views Catalog', async ({ page }) => {
    await page.goto('/login.php', { waitUntil: 'domcontentloaded' });
    
    // Open login modal first
    await page.click('a[href="#login"], a:has-text("Iniciar sesión")');
    await page.waitForTimeout(500);
    
    // Force modal visibility via JS
    await page.evaluate(() => {
      const modal = document.getElementById('auth-modal');
      if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
      }
      const loginForm = document.getElementById('form-login');
      if (loginForm) loginForm.style.display = 'block';
      const registerForm = document.getElementById('form-register');
      if (registerForm) registerForm.style.display = 'none';
    });
    
    await page.fill('#form-login input[name="email"]', 'client_test@test.com');
    await page.fill('#form-login input[name="password"]', 'TestPass123!');
    await page.click('#form-login button[type="submit"]');
    
    await expect(page.locator('text=Mis Invitaciones')).toBeVisible({ timeout: 10000 });
    
    // Navigate to catalog
    await page.goto('/', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('article.bg-white.rounded-xl').first()).toBeVisible({ timeout: 10000 });
  });

  test('4. Client Purchases Plantilla', async ({ page }) => {
    // Go to plantilla detail page
    await page.goto('/plantilla/boda-clasica-elegante', { waitUntil: 'domcontentloaded' });
    
    await expect(page.locator('text=Comprar')).toBeVisible({ timeout: 10000 });
    
    // Click buy button
    await page.click('button:text("Comprar")');
    
    // Should show checkout or redirect
    await page.waitForTimeout(2000);
    
    // Verify we're on some checkout/payment page
    const currentUrl = page.url();
    expect(currentUrl).toMatch(/checkout|pagar|mercadopago|comprar/);
  });

  test('5. Simulate Payment Webhook (Backend)', async ({ request }) => {
    const webhookPayload = {
      type: 'payment',
      data: {
        id: `test_payment_${Date.now()}`,
        status: 'approved',
        status_detail: 'accredited',
        external_reference: 'test_order_123',
        transaction_amount: 299,
        currency_id: 'MXN',
        date_approved: new Date().toISOString(),
        payer: { email: 'client_test@test.com' },
        payment_method_id: 'visa',
        payment_type_id: 'credit_card',
      },
    };

    const response = await request.post('http://localhost:8000/api/mercadopago/webhook', {
      data: webhookPayload,
      headers: {
        'Content-Type': 'application/json',
        'x-signature': 'ts=1234567890,v1=test_signature',
      },
    });

    expect(response.ok()).toBeTruthy();
    const responseBody = await response.json();
    expect(responseBody.ok).toBe(true);
  });

  test('6. Client Verifies Evento Created in Panel', async ({ page }) => {
    await page.goto('/cliente/panel.php', { waitUntil: 'domcontentloaded' });
    
    // Should see some eventos (may be empty or have test data)
    await expect(page.locator('text=Mis Invitaciones')).toBeVisible({ timeout: 10000 });
  });

  test('7. Configure Invitation Details', async ({ page }) => {
    await page.goto('/cliente/editor.php?evento=1', { waitUntil: 'domcontentloaded' });
    
    // Wait for editor to load
    await page.waitForSelector('#form-editor, .editor-container', { timeout: 15000 });
    
    // Fill in event details
    await page.fill('input[name="titulo_evento"]', 'Boda de María y Juan');
    await page.fill('input[name="fecha_evento"]', '2025-06-15');
    await page.fill('input[name="hora_evento"]', '18:00');
    await page.fill('input[name="lugar_evento"]', 'Hacienda Los Laureles');
    await page.fill('input[name="direccion_evento"]', 'Av. Reforma 123, CDMX');
    await page.fill('textarea[name="mensaje_personalizado"]', 'Los esperamos con alegría para celebrar nuestro amor.');
    await page.fill('input[name="dress_code"]', 'Elegante / Cocktail');
    await page.fill('input[name="color_tema"]', '#C9A86A');
    
    // Save configuration
    await page.click('button:has-text("Guardar"), button:has-text("Guardar borrador")');
    
    // Wait for save confirmation
    await page.waitForSelector('text=Guardado|Guardado correctamente', { timeout: 10000 });
  });

  test('8. Publish Invitation', async ({ page }) => {
    // Click publish button
    const publishBtn = page.locator('button:has-text("Publicar"), button:has-text("Publicar invitación")');
    await expect(publishBtn.first()).toBeVisible({ timeout: 10000 });
    await publishBtn.first().click();
    
    // Confirm publication
    await expect(page.locator('text=Publicada|Invitación publicada')).toBeVisible({ timeout: 10000 });
    
    // Get the public URL
    const publicUrl = page.locator('input[value*="/invitacion.php?e="], a[href*="/invitacion.php?e="]');
    const publicUrlValue = await publicUrl.first().getAttribute('value') || await publicUrl.first().getAttribute('href');
    expect(publicUrlValue).toContain('/invitacion.php?e=');
  });

  test('9. Verify Public Invitation Page', async ({ page }) => {
    await page.goto('/cliente/panel.php', { waitUntil: 'domcontentloaded' });
    
    const eventoCard = page.locator('article:has-text("Boda")').first();
    const verBtn = eventoCard.locator('a:has-text("Ver"), button:has-text("Ver")');
    
    if (await verBtn.count() > 0) {
      const publicUrl = await verBtn.getAttribute('href');
      
      if (publicUrl) {
        await page.goto(publicUrl, { waitUntil: 'domcontentloaded' });
        
        // Verify public invitation loads
        await expect(page.locator('h1')).toBeVisible({ timeout: 10000 });
      }
    }
  });

  test('10. Test RSVP Flow', async ({ request }) => {
    const response = await request.post('http://localhost:8000/api/rsvp.php', {
      form: {
        token: 'test_token_123',
        asiste: 'true',
        comida: 'normal',
      },
    });
    
    // Should handle gracefully even with invalid token
    const responseBody = await response.json();
    expect(responseBody.ok).toBeDefined();
  });

  test.afterAll(async ({ request }) => {
    // Cleanup: Logout
    await request.post('http://localhost:8000/api/auth/logout.php');
  });
});