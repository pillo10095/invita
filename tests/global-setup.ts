import { chromium, FullConfig } from '@playwright/test';

export default async function globalSetup(config: FullConfig) {
  // Set custom temp directory to avoid WinSAT permission issues
  process.env.TMPDIR = 'C:\\Users\\migue\\playwright-temp';
  process.env.TEMP = 'C:\\Users\\migue\\playwright-temp';
  process.env.TMP = 'C:\\Users\\migue\\playwright-temp';
  
  // Start the PHP server if not running
  const { spawn } = require('child_process');
  const server = spawn('php', ['-S', 'localhost:8000', '-t', 'public', 'router.php'], {
    detached: true,
    stdio: 'ignore'
  });
  
  // Store server reference for teardown
  (global as any).__PLAYWRIGHT_SERVER__ = server;
  
  // Wait for server to be ready
  await new Promise(resolve => setTimeout(resolve, 3000));
}