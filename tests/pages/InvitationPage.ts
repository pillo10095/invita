import { Page, Locator } from '@playwright/test';

export class InvitationPage {
  readonly page: Page;
  readonly rsvpButtons: Locator;
  readonly countdownTimer: Locator;
  readonly photoUpload: Locator;
  readonly galleryImages: Locator;

  constructor(page: Page) {
    this.page = page;
    this.rsvpButtons = page.locator('button[data-rsvp]');
    this.countdownTimer = page.locator('[data-countdown]');
    this.photoUpload = page.locator('input[type="file"][name="archivo"]');
    this.galleryImages = page.locator('.gallery img');
  }

  async goto(slug: string, token: string) {
    await this.page.goto(`/invitacion.php?e=${slug}&t=${token}`);
    await this.page.waitForLoadState('networkidle');
  }

  async confirmAttendance(asistira: boolean, comida: string = 'normal') {
    const btn = this.page.locator(`button[data-rsvp="${asistira ? 'si' : 'no'}"]`);
    await btn.click();
    await this.page.waitForResponse(r => r.url().includes('/api/rsvp.php'));
  }

  async uploadPhoto(filePath: string) {
    await this.photoUpload.setInputFiles(filePath);
    await this.page.waitForResponse(r => r.url().includes('/subir_foto.php'));
  }

  async getCountdownText() {
    return await this.countdownTimer.textContent();
  }

  async getGalleryCount() {
    return await this.galleryImages.count();
  }
}