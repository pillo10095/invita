import { spawnSync } from 'child_process';

// Set temp directories before Playwright starts
process.env.TMPDIR = 'C:\\Users\\migue\\playwright-temp';
process.env.TEMP = 'C:\\Users\\migue\\playwright-temp';
process.env.TMP = 'C:\\Users\\migue\\playwright-temp';

// Run playwright test
const result = spawnSync('npx', ['playwright', 'test', 'tests/flows/04-editor-split-screen.spec.ts', '--reporter=line'], {
  stdio: 'inherit',
  env: process.env,
  shell: true
});

process.exit(result.status || 0);