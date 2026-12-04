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
    
    // Check modal before evaluate
    console.log('Before evaluate:');
    const beforeCount = await page.locator('#auth-modal').count();
    console.log('  Modal count:', beforeCount);
    if (beforeCount > 0) {
      const beforeClasses = await page.locator('#auth-modal').first().getAttribute('class');
      console.log('  Modal classes:', beforeClasses);
    }
    
    // Run evaluate
    await page.evaluate(() => {
      const modal = document.getElementById('auth-modal');
      if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.style.display = 'flex';
        modal.style.visibility = 'visible';
        modal.style.opacity = '1';
      }
      const loginForm = document.getElementById('form-login');
      if (loginForm) {
        loginForm.style.display = 'block';
        loginForm.style.visibility = 'visible';
      }
      const registerForm = document.getElementById('form-register');
      if (registerForm) {
        registerForm.style.display = 'none';
      }
    });
    
    await page.waitForTimeout(500);
    
    // Check modal after evaluate
    console.log('After evaluate:');
    const afterCount = await page.locator('#auth-modal').count();
    console.log('  Modal count:', afterCount);
    if (afterCount > 0) {
      const afterClasses = await page.locator('#auth-modal').first().getAttribute('class');
      console.log('  Modal classes:', afterClasses);
      const isVisible = await page.locator('#auth-modal').first().isVisible();
      console.log('  Modal visible:', isVisible);
      
      // Check computed style
      const styles = await page.locator('#auth-modal').first().evaluate(el => {
        const computed = window.getComputedStyle(el);
        return {
          display: computed.display,
          visibility: computed.visibility,
          opacity: computed.opacity,
          className: el.className
        };
      });
      console.log('  Computed styles:', styles);
    }
    
  } catch (error) {
    console.error('ERROR:', error.message);
  } finally {
    await browser.close();
  }
}

debugModal().catch(console.error);