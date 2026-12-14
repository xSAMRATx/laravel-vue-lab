// Module 11 (levels 83-91): cache, rate limit, scheduler, Excel/PDF files,
// chart, i18n and Pulse status. Downloads are asserted via Playwright's
// download event; the rate-limit budget is shared across browser projects,
// so that test clicks until the 429 countdown appears (at most 6 clicks).
import { test, expect } from '@playwright/test';

test('level 83: miss, hit, then a new deal invalidates', async ({ page }) => {
    await page.goto('/levels/83');
    await page.getByTestId('cache-clear').click();
    await page.getByTestId('cache-load').click();
    await expect(page.getByTestId('cache-state')).toHaveText('MISS');
    await page.getByTestId('cache-load').click();
    await expect(page.getByTestId('cache-state')).toHaveText('HIT');
    await expect(page.getByTestId('cache-stats')).toBeVisible();
    await page.getByTestId('cache-create-deal').click();
    await expect(page.getByTestId('cache-note')).toContainText('forgot the cache');
    await page.getByTestId('cache-load').click();
    await expect(page.getByTestId('cache-state')).toHaveText('MISS');
});

test('level 84: repeated calls end in a 429 countdown', async ({ page }) => {
    await page.goto('/levels/84');
    const button = page.getByTestId('rate-ping');
    for (let i = 0; i < 6; i++) {
        if (await button.isDisabled()) break;
        await button.click();
        await expect(page.getByTestId('rate-call').first()).toBeVisible();
    }
    await expect(page.getByTestId('rate-countdown')).toContainText('Rate limited');
    await expect(page.getByTestId('rate-calls')).toContainText('429');
});

test('level 85: run the command and see output + last run', async ({ page }) => {
    await page.goto('/levels/85');
    await expect(page.getByTestId('console-command')).toContainText('lab:deals-report');
    await page.getByTestId('console-run').click();
    await expect(page.getByTestId('console-output')).toContainText('Deals counted');
    await expect(page.getByTestId('console-last-run')).toContainText('Last run');
});

test('level 86: xlsx and csv downloads', async ({ page }) => {
    await page.goto('/levels/86');
    const [xlsx] = await Promise.all([
        page.waitForEvent('download'),
        page.getByTestId('export-xlsx').click(),
    ]);
    expect(xlsx.suggestedFilename()).toBe('deals.xlsx');
    const [csv] = await Promise.all([
        page.waitForEvent('download'),
        page.getByTestId('export-csv').click(),
    ]);
    expect(csv.suggestedFilename()).toBe('deals.csv');
});

test('level 87: import reports valid and invalid rows', async ({ page }) => {
    await page.goto('/levels/87');
    const [sample] = await Promise.all([
        page.waitForEvent('download'),
        page.getByTestId('import-sample').click(),
    ]);
    expect(sample.suggestedFilename()).toBe('deals-import-sample.csv');

    const csv = 'title,price,active,airline_id\nE2E imported deal,5100,1,\n,not-a-price,1,\n';
    await page.getByTestId('import-file').setInputFiles({
        name: 'deals.csv',
        mimeType: 'text/csv',
        buffer: Buffer.from(csv),
    });
    await page.getByTestId('import-upload').click();
    await expect(page.getByTestId('import-count')).toContainText('Imported 1');
    await expect(page.getByTestId('import-row-error').first()).toContainText('Row 3');
});

test('level 88: pdf download', async ({ page }) => {
    await page.goto('/levels/88');
    const [pdf] = await Promise.all([
        page.waitForEvent('download'),
        page.getByTestId('pdf-download').click(),
    ]);
    expect(pdf.suggestedFilename()).toBe('deals.pdf');
});

test('level 89: chart canvas and airline numbers render', async ({ page }) => {
    await page.goto('/levels/89');
    await expect(page.getByTestId('chart-airlines').locator('canvas')).toBeVisible();
    await expect(page.getByTestId('chart-cheapest').locator('canvas')).toBeVisible();
    await expect(page.getByTestId('chart-airline').first()).toContainText('deals, avg');
});

test('level 90: switch English to Bangla and back', async ({ page }) => {
    await page.goto('/levels/90');
    await page.getByTestId('i18n-en').click();
    await expect(page.getByTestId('i18n-title')).toHaveText('Flight deals');
    await page.getByTestId('i18n-bn').click();
    await expect(page.getByTestId('i18n-title')).toHaveText('ফ্লাইট ডিল');
    await expect(page.getByTestId('i18n-book')).toHaveText('এখনই বুক করুন');
    await expect(page.getByTestId('i18n-price').first()).toContainText('৳');
    await page.getByTestId('i18n-en').click();
    await expect(page.getByTestId('i18n-title')).toHaveText('Flight deals');
});

test('level 91: pulse is honestly off on SQLite', async ({ page }) => {
    await page.goto('/levels/91');
    await expect(page.getByTestId('pulse-driver')).toHaveText('sqlite');
    await expect(page.getByTestId('pulse-enabled')).toHaveText('no');
    await expect(page.getByTestId('pulse-installed')).toHaveText('yes');
    await expect(page.getByTestId('pulse-explain')).toContainText('MySQL or PostgreSQL only');
});
