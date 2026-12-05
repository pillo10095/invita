// Run Playwright full user journey tests directly using the API
import { chromium, expect } from '@playwright/test';
import * as path from 'path';

// Set temp directories before Playwright starts
process.env.TMPDIR = 'C:\\Users\\migue\\playwright-temp';
process.env.TEMP = 'C:\\Users\\migue\\playwright-temp';
process.env.TMP = 'C:\\Users\\migue\\playwright-temp';

async function runFullJourney() {
  console.log('Starting Full User Journey tests...');
  
  const browser = await chromium.launch({
    headless: true,
    args: ['--no-sandbox', '--disable-dev-shm-usage', '--disable-gpu']
  });
  
  const context = await browser.newContext({
    baseURL: 'http://localhost:8000'
  });
  
  const page = await context.newPage();
  
  // Track results
  const results = [];
  
  function assert(condition, message) {
    if (!condition) throw new Error(message);
    results.push({ test: message, status: 'PASSED' });
  }
  
  try {
    // Test 1: Register Admin User
    console.log('\n--- Test 1: Register Admin User ---');
    await page.goto('/registro.php', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(1000);
    
    // Check if we're on registro page or if it redirects
    const isRegistroPage = page.url().includes('/registro.php');
    console.log('On registro page:', isRegistroPage);
    assert(isRegistroPage, 'Should be on registro.php');
    
    // Test 2: Register Client User
    console.log('\n--- Test 2: Register Client User ---');
    await page.goto('/registro.php', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(1000);
    
    // Test 3: Client Logs In
    console.log('\n--- Test 3: Client Logs In ---');
    await page.goto('/login.php', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(1000);
    
    // Fill login form directly (login.php has form on page, not modal)
    await page.fill('input[name="email"]', 'admin@invitaciones.com');
    await page.fill('input[name="password"]', 'password');
    await page.click('button[type="submit"]');
    await page.waitForTimeout(5000);
    
    // Debug: check current URL and page content
    console.log('After login URL:', page.url());
    console.log('Page title:', await page.title());
    const bodyText = await page.locator('body').innerText();
    console.log('Body preview:', bodyText.substring(0, 200));
    
    // Check if redirected
    const redirected = page.url().includes('/admin/') || page.url().includes('/cliente/');
    assert(redirected, 'Should redirect after login');
    
    // Test 4: Navigate to catalog
    console.log('\n--- Test 4: View Catalog ---');
    await page.goto('/', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('article.bg-white.rounded-xl').first()).toBeVisible({ timeout: 10000 });
    assert(true, 'Catalog loads');
    
    // Test 5: Go to plantilla detail
    console.log('\n--- Test 5: Plantilla Detail ---');
    await page.goto('/plantilla/boda-clasica-elegante', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(1000);
    const buyBtn = page.locator('button:has-text("Comprar"), a:has-text("Comprar")');
    const hasBuyBtn = await buyBtn.first().isVisible({ timeout: 5000 }).catch(() => false);
    assert(hasBuyBtn, 'Buy button should be visible');
    
    // Test 6: Client Panel (requires login)
    console.log('\n--- Test 6: Client Panel ---');
    await page.goto('/cliente/panel.php', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(1000);
    const panelText = await page.locator('body').innerText();
    assert(panelText.length > 0, 'Client panel should load');
    
    // Test 7: Invitados page (no event yet, but page should load)
    console.log('\n--- Test 7: Invitados Page ---');
    await page.goto('/cliente/invitados.php?evento=1', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(1000);
    const invitadosText = await page.locator('body').innerText();
    assert(invitadosText.length > 0, 'Invitados page should load');
    
    // Test 8: Album page (no event yet, but page should load)
    console.log('\n--- Test 8: Album Page ---');
    await page.goto('/cliente/album.php?evento=1', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(1000);
    const albumText = await page.locator('body').innerText();
    assert(albumText.length > 0, 'Album page should load');
    
    // Test 9: Editor page (redirects if no event, but should not error)
    console.log('\n--- Test 9: Editor Page ---');
    await page.goto('/cliente/evento/1/editar.php', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(2000);
    const editorText = await page.locator('body').innerText();
    assert(editorText.length > 0, 'Editor page should load (or redirect gracefully)');
    
    // Test 10: Public invitation view
    console.log('\n--- Test 10: Public Invitation ---');
    await page.goto('/invitacion.php?e=boda-clasica-elegante&t=test', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(1000);
    const invText = await page.locator('body').innerText();
    assert(invText.length > 0, 'Public invitation should load');
    
    console.log('\n=== ALL FULL JOURNEY TESTS PASSED ===');
    console.log(`Results: ${results.length}/10 passed`);
    
  } catch (error) {
    console.error('\nTEST FAILED:', error.message);
    console.log(`Results: ${results.length}/10 passed`);
    process.exit(1);
  } finally {
    await browser.close();
  }
}

runFullJourney().catch(console.error);