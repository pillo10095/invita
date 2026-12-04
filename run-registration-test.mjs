// Test registration form specifically - full flow with details
import { chromium, expect } from '@playwright/test';

// Set temp directories
process.env.TMPDIR = 'C:\\Users\\migue\\playwright-temp';
process.env.TEMP = 'C:\\Users\\migue\\playwright-temp';
process.env.TMP = 'C:\\Users\\migue\\playwright-temp';

async function runRegistrationTest() {
  console.log('Testing registration form...');
  
  const browser = await chromium.launch({
    headless: true,
    args: ['--no-sandbox', '--disable-dev-shm-usage', '--disable-gpu']
  });
  
  const context = await browser.newContext({
    baseURL: 'http://localhost:8000'
  });
  
  const page = await context.newPage();
  
  try {
    // Go to registro.php
    await page.goto('/registro.php', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(2000);
    
    console.log('Page URL:', page.url());
    console.log('Page title:', await page.title());
    
    // Fill form using IDs
    const timestamp = Date.now();
    await page.fill('#nombre', 'Test');
    await page.fill('#apellido_paterno', 'User');
    await page.fill('#apellido_materno', 'Test');
    await page.fill('#email', `test_${timestamp}@test.com`);
    await page.fill('#password', 'TestPass123!');
    await page.fill('#password_confirm', 'TestPass123!');
    await page.fill('#celular', '5512345678');
    await page.check('#terminos');
    
    console.log('Filled form, submitting...');
    await page.click('button[type="submit"]');
    await page.waitForTimeout(5000);
    
    console.log('After submit URL:', page.url());
    console.log('After submit title:', await page.title());
    
    const bodyText = await page.locator('body').innerText();
    console.log('Body text preview:', bodyText.substring(0, 500));
    console.log('Body contains success:', bodyText.includes('exitoso') || bodyText.includes('Bienvenido') || bodyText.includes('redirigiendo') || bodyText.includes('Cuenta creada'));
    console.log('Body contains error:', bodyText.toLowerCase().includes('error'));
    
    // Check if redirected
    const redirected = page.url().includes('/admin/') || page.url().includes('/cliente/') || page.url().includes('/login.php');
    console.log('Redirected:', redirected);
    
    if (redirected) {
      console.log('\n✅ REGISTRATION TEST PASSED - Form submits and redirects correctly');
    } else {
      console.log('\n⚠️ REGISTRATION TEST - Form submitted but no redirect detected');
    }
    
  } catch (error) {
    console.error('ERROR:', error.message);
  } finally {
    await browser.close();
  }
}

runRegistrationTest().catch(console.error);