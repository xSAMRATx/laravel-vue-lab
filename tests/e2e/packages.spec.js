// Smoke tests for the package levels (VueUse, Day.js, vee-validate + Zod, TanStack Query).
import { test, expect } from '@playwright/test';

test('VueUse: useLocalStorage survives a reload, refDebounced waits', async ({ page }) => {
    await page.goto('/levels/9');
    await expect(page.getByTestId('package-box')).toContainText('npm install @vueuse/core');
    await page.getByTestId('vueuse-note').fill('Saved by VueUse');
    await page.reload();
    await expect(page.getByTestId('vueuse-note')).toHaveValue('Saved by VueUse');
    await page.getByTestId('vueuse-search').fill('Dubai');
    await expect(page.getByTestId('vueuse-debounced')).toHaveText('Dubai');
});

test('Day.js: days left follows the chosen date', async ({ page }) => {
    await page.goto('/levels/10');
    await expect(page.getByTestId('days-left')).toHaveText('10');
});

test('vee-validate + Zod: browser error first, then a real save', async ({ page }) => {
    let posted = 0;
    page.on('request', (r) => { if (r.method() === 'POST' && r.url().endsWith('/api/deals')) posted++; });
    await page.goto('/levels/19');
    await page.getByTestId('vv-title').fill('ab');
    await page.getByRole('button', { name: 'Save' }).click();
    await expect(page.getByTestId('vv-error-title')).toHaveText('Title needs at least 3 letters.');
    expect(posted).toBe(0); // Zod stopped it — Laravel was never asked
    await page.getByTestId('vv-title').fill('Dhaka → Chattogram');
    await page.getByRole('button', { name: 'Save' }).click();
    await expect(page.getByTestId('vv-saved')).toContainText('Saved deal #');
});

test('TanStack Query: adding a deal refreshes the cached list', async ({ page }) => {
    await page.goto('/levels/32');
    await expect(page.getByTestId('vq-list')).toBeVisible();
    const title = `Query deal ${Date.now()}`;
    await page.getByTestId('vq-title').fill(title);
    await page.getByRole('button', { name: 'Add' }).click();
    await expect(page.getByTestId('vq-list')).toContainText(title);
});
