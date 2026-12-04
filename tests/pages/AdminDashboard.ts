import { Page, Locator } from '@playwright/test';

export class AdminDashboard {
  readonly page: Page;
  readonly plantillasLink: Locator;
  readonly ordenesLink: Locator;
  readonly kpiCards: Locator;
  readonly ordenesTable: Locator;

  constructor(page: Page) {
    this.page = page;
    this.plantillasLink = page.locator('a[href="/admin/plantillas.php"]');
    this.ordenesLink = page.locator('a[href="/admin/ordenes.php"]');
    this.kpiCards = page.locator('.grid.grid-cols-2 .font-heading');
    this.ordenesTable = page.locator('#ordenes-body tr');
  }

  async goto() {
    await this.page.goto('/admin/dashboard.php');
    await this.page.waitForLoadState('networkidle');
  }

  async gotoPlantillas() {
    await this.plantillasLink.click();
    await this.page.waitForURL('/admin/plantillas.php');
  }

  async gotoOrdenes() {
    await this.ordenesLink.click();
    await this.page.waitForURL('/admin/ordenes.php');
  }

  async getKPIValue(label: string) {
    const card = this.page.locator(`.grid.grid-cols-2 >> text=${label}`).locator('..');
    return await card.locator('.font-heading').textContent();
  }
}

export class AdminPlantillas {
  readonly page: Page;
  readonly newButton: Locator;
  readonly tableRows: Locator;
  readonly modal: Locator;

  constructor(page: Page) {
    this.page = page;
    this.newButton = page.locator('button:has-text("Nueva plantilla")');
    this.tableRows = page.locator('#plantillas-body tr');
    this.modal = page.locator('#modal-plantilla');
  }

  async createTemplate(data: {
    nombre: string;
    slug: string;
    categoria: string;
    precio: string;
    html_template: string;
    css_variables: string;
  }) {
    await this.newButton.click();
    await this.modal.waitFor({ state: 'visible' });
    
    await this.page.fill('#p-nombre', data.nombre);
    await this.page.fill('#p-slug', data.slug);
    await this.page.selectOption('#p-categoria', data.categoria);
    await this.page.fill('#p-precio', data.precio);
    await this.page.fill('#p-html', data.html_template);
    await this.page.fill('#p-css', data.css_variables);
    await this.page.fill('#p-placeholders', '["titulo","fecha","lugar"]');
    await this.page.fill('#p-schema', JSON.stringify({ version: '1.0', sections: [] }));
    
    await this.page.click('#form-plantilla button[type="submit"]');
    await this.modal.waitFor({ state: 'hidden' });
  }

  async editTemplate(slug: string, updates: Partial<{ nombre: string; precio: string }>) {
    const row = this.page.locator(`#plantillas-body tr:has-text("${slug}")`);
    await row.locator('button:has-text("Editar")').click();
    await this.modal.waitFor({ state: 'visible' });
    
    if (updates.nombre) await this.page.fill('#p-nombre', updates.nombre);
    if (updates.precio) await this.page.fill('#p-precio', updates.precio);
    
    await this.page.click('#form-plantilla button[type="submit"]');
    await this.modal.waitFor({ state: 'hidden' });
  }

  async toggleActive(slug: string, active: boolean) {
    const row = this.page.locator(`#plantillas-body tr:has-text("${slug}")`);
    const checkbox = row.locator('input[type="checkbox"]');
    if (await checkbox.isChecked() !== active) {
      await checkbox.click();
      await this.page.waitForTimeout(500);
    }
  }

  async deleteTemplate(slug: string) {
    const row = this.page.locator(`#plantillas-body tr:has-text("${slug}")`);
    await row.locator('button:has-text("Eliminar")').click();
    await this.page.waitForTimeout(500);
  }
}