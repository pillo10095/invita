import { chromium } from '@playwright/test';

process.env.TMPDIR = 'C:\\Users\\migue\\playwright-temp';
process.env.TEMP = 'C:\\Users\\migue\\playwright-temp';
process.env.TMP = 'C:\\Users\\migue\\playwright-temp';

async function debugLogin() {
  const browser = await chromium.launch({
    headless: true,
    args: ['--no-sandbox', '--disable-dev-shm-usage', '--disable-gpu']
  });
  
  const context = await browser.newContext({
    baseURL: 'http://localhost:8000'
  });
  
  const page = await context.newPage();
  
  try {
    await page.goto('/login.php', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(1000);
    
    // Check page content
    const bodyText = await page.locator('body').innerText();
    console.log('Page text preview:', bodyText.substring(0, 500));
    
    // Check form
    const form = await page.locator('form').count();
    console.log('Form count:', form);
    
    // Fill and submit
    await page.fill('input[name="email"]', 'admin@invitaciones.com');
    await page.fill('input[name="password"]', 'admin123');
    await page.click('button[type="submit"]');
    await page.waitForTimeout(3000);
    
    console.log('After submit URL:', page.url());
    console.log('After submit title:', await page.title());
    
    const afterBody = await page.locator('body').innerText();
    console.log('After body preview:', afterBody.substring(0, 500));
    
  } catch (error) {
    console.error('ERROR:', error.message);
  } finally {
    await browser.close();
  }
}

debugLogin().catch(console.error);