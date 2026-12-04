import { chromium } from '@playwright/test';

process.env.TMPDIR = 'C:\\Users\\migue\\playwright-temp';
process.env.TEMP = 'C:\\Users\\migue\\playwright-temp';
process.env.TMP = 'C:\\Users\\migue\\playwright-temp';

async function debugModal() {
  const browser = await chromium.launch({
    headless: true,
    args: ['--no-sandbox', '--disable-dev-shm-usage', '--disable-gpu']
  });
  
  const context = await browser.newContext({
    baseURL: 'http://localhost:8000'
  });
  
  const page = await context.newPage();
  
  try {
    await page.goto('/', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(2000);
    
    // Check if auth-modal exists
    const modalExists = await page.locator('#auth-modal').count();
    console.log('Modal count:', modalExists);
    
    if (modalExists > 0) {
      const modalClasses = await page.locator('#auth-modal').first().getAttribute('class');
      console.log('Modal classes:', modalClasses);
      
      const modalStyle = await page.locator('#auth-modal').first().getAttribute('style');
      console.log('Modal style:', modalStyle);
      
      // Check inner HTML
      const modalHTML = await page.locator('#auth-modal').first().innerHTML();
      console.log('Modal HTML length:', modalHTML.length);
    }
    
    // Get all IDs in the page
    const allIds = await page.evaluate(() => {
      const elements = document.querySelectorAll('[id]');
      return Array.from(elements).map(el => el.id);
    });
    console.log('All IDs on page:', allIds.filter(id => id.includes('auth') || id.includes('form')));
    
  } catch (error) {
    console.error('ERROR:', error.message);
  } finally {
    await browser.close();
  }
}

debugModal().catch(console.error);