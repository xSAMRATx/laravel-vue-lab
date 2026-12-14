// Module 8 (levels 62–66): FormData upload + progress, preview, validation both sides,
// Intervention thumbnails and medialibrary photos on a deal.
// Test images are drawn on a <canvas> in the page, so the repo needs no binary fixtures.
// Every test deletes what it uploaded, so the three browser projects can share one server.
import { test, expect } from '@playwright/test';

// A real JPEG of the given size, made by the browser itself. Returns a Buffer for setInputFiles.
async function makeJpeg(page, width, height) {
    const base64 = await page.evaluate(([w, h]) => {
        const canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        const ctx = canvas.getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, w, h);
        gradient.addColorStop(0, '#0e7490');
        gradient.addColorStop(1, '#f59e0b');
        ctx.fillStyle = gradient;
        ctx.fillRect(0, 0, w, h);
        return canvas.toDataURL('image/jpeg', 0.9).split(',')[1];
    }, [width, height]);
    return Buffer.from(base64, 'base64');
}

test('level 62: upload with FormData, progress reaches 100%, then delete', async ({ page }) => {
    await page.goto('/levels/62');
    const jpeg = await makeJpeg(page, 800, 600);
    await page.getByTestId('upload-file').setInputFiles({ name: 'beach.jpg', mimeType: 'image/jpeg', buffer: jpeg });
    await expect(page.getByTestId('picked')).toContainText('beach.jpg');

    await page.getByTestId('upload-button').click();
    await expect(page.getByTestId('progress-text')).toHaveText('100% uploaded');
    await expect(page.getByTestId('upload-result')).toContainText('uploads/');
    const url = await page.getByTestId('upload-url').getAttribute('href');
    expect((await page.request.get(url)).ok()).toBe(true); // the stored file really opens (storage:link)

    await page.getByTestId('upload-delete').click();
    await expect(page.getByTestId('upload-result')).toHaveCount(0);
    expect((await page.request.get(url)).ok()).toBe(false); // gone (404, or 403 from PHP's built-in server)
});

test('level 63: preview shows before upload, from a local blob URL', async ({ page }) => {
    await page.goto('/levels/63');
    const jpeg = await makeJpeg(page, 640, 480);
    await page.getByTestId('preview-file').setInputFiles({ name: 'preview.jpg', mimeType: 'image/jpeg', buffer: jpeg });

    const img = page.getByTestId('preview-img');
    await expect(img).toBeVisible();
    expect(await img.getAttribute('src')).toMatch(/^blob:/); // local only, nothing sent yet
    await expect(page.getByTestId('preview-info')).toContainText('640 × 480 px');
    await expect(page.getByTestId('preview-result')).toHaveCount(0);

    await page.getByTestId('preview-upload').click();
    await expect(page.getByTestId('preview-result')).toContainText('/storage/uploads/');
    await page.getByTestId('preview-delete').click();
    await expect(page.getByTestId('preview-result')).toHaveCount(0);
});

test('level 64: browser check stops bad files, server 422 stops them too', async ({ page }) => {
    await page.goto('/levels/64');
    await page.getByTestId('valid-title').fill('Sunset photo');

    // A text file: the browser refuses before any request is sent.
    await page.getByTestId('valid-file').setInputFiles({ name: 'notes.txt', mimeType: 'text/plain', buffer: Buffer.from('hello') });
    await page.getByTestId('valid-upload').click();
    await expect(page.getByTestId('valid-client-error')).toContainText('Only JPG, PNG or WebP');

    // Skip the browser check: Laravel's FormRequest still refuses with a 422.
    await page.getByTestId('valid-skip').check();
    await page.getByTestId('valid-upload').click();
    await expect(page.getByTestId('valid-server-error')).toContainText('Laravel said no (422)');
    await expect(page.getByTestId('valid-image-error')).toBeVisible();
    await page.getByTestId('valid-skip').uncheck();

    // Over 2 MB: caught in the browser with the friendly size message.
    await page.getByTestId('valid-file').setInputFiles({ name: 'big.jpg', mimeType: 'image/jpeg', buffer: Buffer.alloc(2 * 1024 * 1024 + 1) });
    await page.getByTestId('valid-upload').click();
    await expect(page.getByTestId('valid-client-error')).toContainText('The limit is 2 MB');

    // A good image goes through and is shown from the server.
    const jpeg = await makeJpeg(page, 500, 375);
    await page.getByTestId('valid-file').setInputFiles({ name: 'sunset.jpg', mimeType: 'image/jpeg', buffer: jpeg });
    await page.getByTestId('valid-upload').click();
    await expect(page.getByTestId('valid-result')).toContainText('Sunset photo');
    await expect(page.getByTestId('valid-img')).toBeVisible();
    await page.getByTestId('valid-delete').click();
    await expect(page.getByTestId('valid-result')).toHaveCount(0);
});

test('level 65: Intervention makes a 300px thumbnail', async ({ page }) => {
    await page.goto('/levels/65');
    const jpeg = await makeJpeg(page, 1200, 900);
    await page.getByTestId('thumb-file').setInputFiles({ name: 'photo.jpg', mimeType: 'image/jpeg', buffer: jpeg });
    await page.getByTestId('thumb-upload').click();

    await expect(page.getByTestId('thumb-original-info')).toContainText('1200 × 900 px');
    await expect(page.getByTestId('thumb-info')).toContainText('300 × 225 px');
    const thumb = page.getByTestId('thumb-img');
    await expect(thumb).toBeVisible();
    expect(await thumb.evaluate((el) => el.naturalWidth)).toBe(300); // the served file really is 300px

    await page.getByTestId('thumb-delete').click();
    await expect(page.getByTestId('thumb-result')).toHaveCount(0);
});

test('level 66: photo attached to a deal survives reload, then delete', async ({ page }) => {
    await page.goto('/levels/66');
    // Deals loaded (5 seeded + any earlier specs created in the shared test DB), first one chosen.
    await expect.poll(async () => page.getByTestId('media-deal').locator('option').count()).toBeGreaterThanOrEqual(5);
    await expect(page.getByTestId('media-count')).toContainText('0 photo(s)');

    const jpeg = await makeJpeg(page, 900, 600);
    await page.getByTestId('media-file').setInputFiles({ name: 'deal-photo.jpg', mimeType: 'image/jpeg', buffer: jpeg });
    await page.getByTestId('media-upload').click();

    await expect(page.getByTestId('media-count')).toContainText('1 photo(s)');
    await expect(page.getByTestId('media-item')).toHaveCount(1);
    const thumb = page.getByTestId('media-thumb');
    await expect(thumb).toBeVisible();
    expect(await thumb.evaluate((el) => el.naturalWidth)).toBe(300); // the medialibrary conversion

    await page.reload(); // attached to the deal, not to this page visit
    await expect(page.getByTestId('media-count')).toContainText('1 photo(s)');

    await page.getByTestId('media-delete').click();
    await expect(page.getByTestId('media-count')).toContainText('0 photo(s)');
});

test('upload levels in dark mode: readable and no sideways scroll', async ({ page }) => {
    await page.addInitScript(() => localStorage.setItem('lab-theme', 'dark'));
    for (const n of [62, 64, 66]) {
        await page.goto(`/levels/${n}`);
        await expect(page.locator('html')).toHaveClass(/dark/);
        const sideways = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        expect(sideways, `level ${n}`).toBeLessThanOrEqual(1);
    }
});
