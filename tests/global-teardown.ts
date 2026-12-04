export default async function globalTeardown() {
  const server = (global as any).__PLAYWRIGHT_SERVER__;
  if (server) {
    server.kill();
  }
}