import { Page, Locator } from '@playwright/test';

export class ClientPanel {
  readonly page: Page;
  readonly tabMisEventos: Locator;
  readonly tabNuevoEvento: Locator;
  readonly eventosList: Locator;
  readonly statsCards: Locator;

  constructor(page: Page) {
    this.page = page;
    this.tabMisEventos = page.locator('[data-tab="mis-eventos"]');
    this.tabNuevoEvento = page.locator('[data-tab="nuevo-evento"]');
    this.eventosList = page.locator('#eventos-list article');
    this.statsCards = page.locator('.grid.grid-cols-2 .font-heading');
  }

  async goto() {
    await this.page.goto('/cliente/panel.php');
    await this.page.waitForLoadState('networkidle');
  }

  async switchToTab(tab: 'mis-eventos' | 'nuevo-evento') {
    await this.page.click(`[data-tab="${tab}"]`);
    await this.page.waitForTimeout(200);
  }

  async getEventCount() {
    return await this.eventosList.count();
  }

  async getEventCard(slug: string) {
    return this.page.locator(`#eventos-list article:has-text("${slug}")`);
  }

  async clickEditar(slug: string) {
    await this.getEventCard(slug).locator('button:has-text("Editar")').click();
  }

  async clickVer(slug: string) {
    await this.getEventCard(slug).locator('a:has-text("Ver")').click();
  }

  async clickInvitados(slug: string) {
    await this.getEventCard(slug).locator('a:has-text("Invitados")').click();
  }

  async clickAlbum(slug: string) {
    await this.getEventCard(slug).locator('a:has-text("Álbum")').click();
  }

  async clickPublicar(slug: string) {
    await this.getEventCard(slug).locator('button:has-text("Publicar")').click();
    await this.page.waitForTimeout(500);
  }

  async clickCopiarUrl(slug: string) {
    await this.getEventCard(slug).locator('button:has-text("Copiar link")').click();
  }
}