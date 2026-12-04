import { Page, Locator } from '@playwright/test';

export class EditorPage {
  readonly page: Page;
  readonly formFields: Locator;
  readonly previewIframe: Locator;
  readonly saveButton: Locator;
  readonly publishButton: Locator;
  readonly slugInput: Locator;

  constructor(page: Page) {
    this.page = page;
    this.formFields = page.locator('#form-editor input, #form-editor select, #form-editor textarea');
    this.previewIframe = page.locator('#preview-iframe');
    this.saveButton = page.locator('#btn-save');
    this.publishButton = page.locator('#btn-publish');
    this.slugInput = page.locator('#slug-input');
  }

  async goto(eventoId: number) {
    await this.page.goto(`/cliente/editor.php?evento=${eventoId}`);
    await this.page.waitForLoadState('networkidle');
    await this.previewIframe.waitFor({ state: 'attached' });
  }

  async fillField(name: string, value: string) {
    const field = this.page.locator(`[name="${name}"]`);
    await field.waitFor({ state: 'visible' });
    if (await field.evaluate(el => el.tagName === 'SELECT')) {
      await field.selectOption(value);
    } else if (await field.getAttribute('type') === 'checkbox') {
      if (value === 'true' && !(await field.isChecked())) await field.check();
      if (value === 'false' && await field.isChecked()) await field.uncheck();
    } else {
      await field.fill(value);
    }
    await field.dispatchEvent('input');
    await this.page.waitForTimeout(300);
  }

  async setSlug(slug: string) {
    await this.slugInput.fill(slug);
  }

  async save() {
    await this.saveButton.click();
    await this.page.waitForResponse(r => r.url().includes('/guardar') && r.status() === 200);
  }

  async publish() {
    await this.publishButton.click();
    await this.page.waitForResponse(r => r.url().includes('/publicar') && r.status() === 200);
  }

  async getPreviewContent() {
    return await this.previewIframe.contentFrame()?.content() || '';
  }

  async waitForPreviewUpdate() {
    await this.page.waitForTimeout(500);
  }
}