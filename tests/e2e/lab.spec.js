// Smoke tests: the levels page, one demo per module, and "Mark done".
import { test, expect } from '@playwright/test';

test.beforeEach(async ({ request }) => {
    // Start every test with NO progress: ask which levels are done, then undo each one
    const { done } = await (await request.get('/api/progress')).json();
    for (const n of done) await request.delete(`/api/progress/${n}`);
});

test('levels page shows all 12 modules and the progress text', async ({ page }) => {
    await page.goto('/');
    await expect(page.getByTestId('progress-text')).toHaveText('0 of 100 levels done');
    await expect(page.locator('[data-test^="module-"]')).toHaveCount(12);
    await expect(page.getByRole('link', { name: '1 Your first component' })).toBeVisible();
    await expect(page.getByRole('link', { name: '45 Install Sanctum for an SPA' })).toBeVisible();
    await expect(page.getByRole('link', { name: '56 Laravel pagination: page buttons and "load more"' })).toBeVisible();
    await expect(page.getByRole('link', { name: '62 Upload a file with FormData and a progress bar' })).toBeVisible();
    await expect(page.getByRole('link', { name: '67 One-to-many: airline has many deals' })).toBeVisible();
    await expect(page.getByRole('link', { name: '74 Your first queued job' })).toBeVisible();
    await expect(page.getByRole('link', { name: '83 Cache a slow query and clear it when data changes' })).toBeVisible();
    await expect(page.getByRole('link', { name: /92 Your first PHPUnit feature test/ })).toBeVisible();
    await expect(page.getByRole('link', { name: /100 Final project/ })).toBeVisible();
    await expect(page.getByText('· soon')).toHaveCount(0); // all 100 levels are built
});

test('mark done updates the progress and survives a reload', async ({ page }) => {
    await page.goto('/levels/1');
    await page.getByTestId('mark-done').click();
    await expect(page.getByTestId('mark-done')).toContainText('Done');
    await page.reload();
    await expect(page.getByTestId('mark-done')).toContainText('Done');
    await page.goto('/');
    await expect(page.getByTestId('progress-text')).toHaveText('1 of 100 levels done');
    await expect(page.getByRole('link', { name: /Continue: Level 2/ })).toBeVisible();
});

test('module 1: counter and how-it-works line numbers', async ({ page }) => {
    await page.goto('/levels/2');
    await page.getByRole('button', { name: '+ 1' }).click();
    await page.getByRole('button', { name: '+ 1' }).click();
    await expect(page.getByTestId('count')).toHaveText('2');
    await expect(page.getByText(/resources\/js\/levels\/Level02\.vue:\d+/).first()).toBeVisible();
    await page.getByText('Show the full demo code').click();
    await expect(page.getByText('const count = ref(0)').last()).toBeVisible();
});

test('module 2: create shows 422 errors, then a valid create appears in the list', async ({ page }) => {
    await page.goto('/levels/14');
    await page.getByRole('button', { name: 'Save' }).click();
    await expect(page.getByTestId('error-title')).toHaveText('Please give the deal a title.');
    await expect(page.getByTestId('error-price')).toHaveText('Price must be at least 1 Taka.');

    const title = `E2E deal ${Date.now()}`;
    await page.goto('/levels/13');
    await page.getByTestId('title').fill(title);
    await page.getByRole('button', { name: 'Create deal' }).click();
    await expect(page.getByTestId('created')).toContainText('Status 201');

    await page.goto('/levels/11');
    await expect(page.getByTestId('deal-list')).toContainText(title);
});

test('module 3: params, query string, guard and 404', async ({ page }) => {
    await page.goto('/levels/23');
    await page.getByRole('link', { name: /\/demo\/deals\/1 —/ }).click();
    await expect(page).toHaveURL(/\/demo\/deals\/1$/);
    await expect(page.getByTestId('detail-title')).toContainText('Dhaka');

    await page.goto('/levels/24');
    await page.getByTestId('tab-bags').click();
    await expect(page).toHaveURL(/tab=bags/);
    await page.reload();
    await expect(page.getByTestId('tab-text')).toHaveText('2 bags of 23 kg included');

    await page.goto('/levels/26');
    await page.getByTestId('secret-link').click();
    await expect(page.getByTestId('blocked')).toBeVisible();
    await page.getByTestId('toggle-key').click();
    await page.getByTestId('secret-link').click();
    await expect(page.getByTestId('secret-title')).toBeVisible();

    await page.goto('/this/page/does/not/exist');
    await expect(page.getByText('404')).toBeVisible();
});

test('module 4: shared store and a cart that survives reload', async ({ page }) => {
    await page.goto('/levels/28');
    await page.getByTestId('store-add').click();
    await expect(page.getByTestId('store-count')).toHaveText('1');
    await page.getByRole('link', { name: /Level 29/ }).click();
    await expect(page.getByTestId('g-count')).toHaveText('1'); // same store, no reload
    await page.getByTestId('add-5').click();
    await expect(page.getByTestId('g-double')).toHaveText('12');

    await page.goto('/levels/31');
    await page.evaluate(() => localStorage.removeItem('lab-cart'));
    await page.reload();
    await page.getByTestId('add-to-cart').first().click();
    await page.getByTestId('add-to-cart').first().click();
    await expect(page.getByTestId('cart-count')).toHaveText('2');
    await page.reload();
    await expect(page.getByTestId('cart-count')).toHaveText('2');
});

test('Ctrl+click on a VS Code link shows the "plain click" tip once', async ({ page, isMobile }) => {
    test.skip(isMobile, 'phones have no Ctrl key');
    await page.goto('/levels/2');
    const link = page.getByTestId('editor-link').first();
    await expect(link).toHaveAttribute('href', /^vscode:\/\/file\//);
    await expect(link).toHaveAttribute('title', 'Click to open in VS Code');

    await link.click({ modifiers: ['ControlOrMeta'] });
    await expect(page.getByTestId('toast')).toHaveText(/Tip: a plain click opens VS Code/);
    expect(page.context().pages()).toHaveLength(1); // no background tab was opened

    // Once per session: a second Ctrl+click opens the link but shows no new tip
    await page.getByTestId('toast').getByRole('button', { name: 'Close' }).click();
    await link.click({ modifiers: ['ControlOrMeta'] });
    await page.waitForTimeout(500);
    await expect(page.getByTestId('toast')).toHaveCount(0);
});
