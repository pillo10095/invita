import { Page } from '@playwright/test';

export class LoginModal {
  readonly page: Page;

  constructor(page: Page) {
    this.page = page;
  }

  async open() {
    await this.page.click('a[href="#login"], a[href="#register"]');
    await this.page.locator('#auth-modal').waitFor({ state: 'visible' });
  }

  async login(email: string, password: string) {
    await this.page.fill('#form-login input[name="email"]', email);
    await this.page.fill('#form-login input[name="password"]', password);
    await this.page.click('#form-login button[type="submit"]');
    await this.page.waitForURL(/\/cliente\/panel\.php|\/admin\/dashboard\.php/);
  }

  async register(userData: { email: string; password: string; nombre: string }) {
    await this.page.click('#switch-register');
    await this.page.fill('#form-register input[name="nombre"]', userData.nombre);
    await this.page.fill('#form-register input[name="email"]', userData.email);
    await this.page.fill('#form-register input[name="password"]', userData.password);
    await this.page.click('#form-register button[type="submit"]');
    await this.page.waitForURL('/cliente/panel.php');
  }

  async close() {
    await this.page.click('#close-modal');
    await this.page.locator('#auth-modal').waitFor({ state: 'hidden' });
  }
}