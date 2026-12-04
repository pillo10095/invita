import { chromium } from '@playwright/test';

process.env.TMPDIR = 'C:\\Users\\migue\\playwright-temp';
process.env.TEMP = 'C:\\Users\\migue\\playwright-temp';
process.env.TMP = 'C:\\Users\\migue\\playwright-temp';

async function debugPlantilla() {
  const browser = await chromium.launch({
    headless: true,
    args: ['--no-sandbox', '--disable-dev-shm-usage', '--disable-gpu']
  });
  
  const context = await browser.newContext({
    baseURL: 'http://localhost:8000'
  });
  
  const page = await context.newPage();
  
  try {
    // Login first
    await page.goto('/login.php', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(1000);
    await page.fill('input[name="email"]', 'admin@invitaciones.com');
    await page.fill('input[name="password"]', 'password');
    await page.click('button[type="submit"]');
    await page.waitForTimeout(3000);
    
    // Go to plantilla detail
    await page.goto('/plantilla/boda-clasica-elegante', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(2000);
    
    console.log('URL:', page.url());
    console.log('Title:', await page.title());
    
    const bodyText = await page.locator('body').innerText();
    console.log('Body preview:', bodyText.substring(0, 1000));
    
    // Check for buy button
    const buttons = await page.locator('button, a').all();
    for (let i = 0; i < buttons.length; i++) {
      const btn = buttons[i];
      const text = await btn.innerText().catch(() => '');
      if (text.toLowerCase().includes('comprar') || text.toLowerCase().includes('buy') || text.toLowerCase().includes('precio')) {
        console.log(`Button ${i}: "${text}"`);
      }
    }
    
  } catch (error) {
    console.error('ERROR:', error.message);
  } finally {
    await browser.close();
  }
}

debugPlantilla().catch(console.error);