import { chromium } from '@playwright/test';

process.env.TMPDIR = 'C:\\Users\\migue\\playwright-temp';
process.env.TEMP = 'C:\\Users\\migue\\playwright-temp';
process.env.TMP = 'C:\\Users\\migue\\playwright-temp';

async function debugEditor() {
  const browser = await chromium.launch({
    headless: true,
    args: ['--no-sandbox', '--disable-dev-shm-usage', '--disable-gpu']
  });
  
  const context = await browser.newContext({
    baseURL: 'http://localhost:8000'
  });
  
  const page = await context.newPage();
  
  try {
    // Register a client user first
    console.log('Registering client user...');
    await page.goto('/registro.php', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(1000);
    
    const timestamp = Date.now();
    await page.fill('#nombre', 'Test');
    await page.fill('#apellido_paterno', 'User');
    await page.fill('#apellido_materno', 'Test');
    await page.fill('#email', `client_${timestamp}@test.com`);
    await page.fill('#password', 'TestPass123!');
    await page.fill('#password_confirm', 'TestPass123!');
    await page.fill('#celular', '5512345678');
    await page.check('#terminos');
    
    await page.click('button[type="submit"]');
    await page.waitForTimeout(5000);
    
    console.log('After registration URL:', page.url());
    
    // Now log in
    console.log('Logging in...');
    await page.goto('/login.php', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(1000);
    await page.fill('input[name="email"]', `client_${timestamp}@test.com`);
    await page.fill('input[name="password"]', 'TestPass123!');
    await page.click('button[type="submit"]');
    await page.waitForTimeout(3000);
    
    console.log('After login URL:', page.url());
    
    // Go to editor
    console.log('Going to editor...');
    await page.goto('/cliente/evento/1/editar.php', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(3000);
    
    console.log('URL:', page.url());
    console.log('Title:', await page.title());
    
    const bodyText = await page.locator('body').innerText();
    console.log('Body preview:', bodyText.substring(0, 2000));
    
  } catch (error) {
    console.error('ERROR:', error.message);
  } finally {
    await browser.close();
  }
}

debugEditor().catch(console.error);