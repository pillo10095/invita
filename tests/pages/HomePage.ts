import { Page, Locator } from '@playwright/test';

export class HomePage {
  readonly page: Page;
  readonly categoryFilters: Locator;
  readonly templateCards: Locator;
  readonly buyButtons: Locator;

  constructor(page: Page) {
    this.page = page;
    this.categoryFilters = page.locator('.cat-btn');
    this.templateCards = page.locator('.plantilla-card');
    this.buyButtons = page.locator('button:has-text("Comprar")');
  }

  async goto() {
    await this.page.goto('/');
    await this.page.waitForLoadState('networkidle');
  }

  async filterByCategory(category: string) {
    await this.page.click(`.cat-btn[data-cat="${category}"]`);
    await this.page.waitForTimeout(300);
  }

  async buyTemplate(templateName: string) {
    const card = this.page.locator(`.plantilla-card:has(h3:has-text("${templateName}"))`);
    await card.locator('button:has-text("Comprar")').click();
  }

  async getVisibleTemplates() {
    return await this.templateCards.filter({ visible: true }).count();
  }
}