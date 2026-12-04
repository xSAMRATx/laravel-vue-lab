// Module 7 (levels 56–61): pagination, debounced search, filters, list state in the URL, query-builder and Scout.
// The test server is seeded with the same 60 trips every run (ListLabSeeder), so the numbers are fixed.
import { test, expect } from '@playwright/test';

test('level 56: page buttons and "load more"', async ({ page }) => {
    await page.goto('/levels/56');
    await expect(page.getByTestId('page-info')).toHaveText('Showing 1–8 of 60 · page 1 of 8');
    await page.getByTestId('page-2').click();
    await expect(page.getByTestId('page-info')).toHaveText('Showing 9–16 of 60 · page 2 of 8');
    await expect(page.getByTestId('trip-row')).toHaveCount(8);

    await page.getByTestId('mode-more').click();
    await expect(page.getByTestId('loaded-count')).toHaveText('8 of 60 loaded');
    await page.getByTestId('load-more').click();
    await expect(page.getByTestId('loaded-count')).toHaveText('16 of 60 loaded');
    await page.getByTestId('load-more').click();
    await expect(page.getByTestId('trip-row')).toHaveCount(24);
});

test('level 57: typing fast sends ONE search request (debounce)', async ({ page }) => {
    const searches = [];
    page.on('request', (request) => {
        const url = new URL(request.url());
        if (url.pathname === '/api/trips' && url.searchParams.has('search')) searches.push(url.searchParams.get('search'));
    });

    await page.goto('/levels/57');
    await expect(page.getByTestId('sent')).toHaveText('1'); // the first load, without a search
    await page.getByTestId('search').pressSequentially('bangkok', { delay: 60 }); // faster than the 400 ms wait
    await expect(page.getByTestId('search-total')).toHaveText('5 trips found');
    await expect(page.getByTestId('debounce-state')).toHaveText('idle');

    expect(searches).toEqual(['bangkok']);
    await expect(page.getByTestId('sent')).toHaveText('2');
});

test('level 58: filters, sort, the whitelist and a 422 price error', async ({ page }) => {
    await page.goto('/levels/58');
    await expect(page.getByTestId('page-info')).toContainText('of 60');

    await page.getByTestId('filter-city').selectOption('Dubai');
    await page.getByTestId('sort').selectOption('price');
    await page.getByTestId('direction').click(); // high → low
    await expect(page.getByTestId('page-info')).toHaveText('Showing 1–5 of 5 · page 1 of 1');
    const prices = (await page.getByTestId('trip-price').allTextContents()).map((t) => Number(t.replace(/\D/g, '')));
    expect(prices).toEqual([...prices].sort((a, b) => b - a));

    await page.getByTestId('bad-sort').click();
    await expect(page.getByTestId('sort-error')).toContainText('You can sort by: departs_on, price, title, nights.');

    await page.getByTestId('reset').click();
    await page.getByTestId('min-price').fill('30000');
    await page.getByTestId('max-price').fill('20000');
    await expect(page.getByText('The highest price must be at least the lowest price.')).toBeVisible();
});

test('level 59: list state survives a reload and the Back button', async ({ page }) => {
    await page.goto('/levels/59');
    await expect(page.getByTestId('page-info')).toContainText('of 60');

    await page.getByTestId('url-active').selectOption('1');
    await expect(page).toHaveURL(/\/levels\/59\?active=1$/);
    await page.getByTestId('url-sort').selectOption('price');
    await expect(page).toHaveURL(/active=1&sort=price$/);
    await page.getByTestId('page-2').click();
    await expect(page).toHaveURL(/active=1&sort=price&page=2$/);
    await expect(page.getByTestId('page-info')).toContainText('page 2 of');

    // Reload: everything comes back from the URL
    await page.reload();
    await expect(page.getByTestId('page-info')).toContainText('page 2 of');
    await expect(page.getByTestId('url-sort')).toHaveValue('price');
    await expect(page.getByTestId('url-active')).toHaveValue('1');

    // Back: page 1 again, the filters stay (changing filters used replace, the page click used push)
    await page.goBack();
    await expect(page).toHaveURL(/active=1&sort=price$/);
    await expect(page.getByTestId('page-info')).toContainText('page 1 of');

    // Debounced search goes into the URL too, and starts again on page 1
    await page.getByTestId('url-search').pressSequentially('dubai', { delay: 50 });
    await expect(page).toHaveURL(/search=dubai/);
    await expect(page.getByTestId('page-info')).toContainText(/of [1-5] ·/);
    await page.reload();
    await expect(page.getByTestId('url-search')).toHaveValue('dubai');
});

test('level 60: spatie/laravel-query-builder URL format and the 400 for unknown filters', async ({ page }) => {
    await page.goto('/levels/60');
    await expect(page.getByTestId('page-info')).toContainText('of 60');

    await page.getByTestId('qb-city').selectOption('Dubai');
    await page.getByTestId('qb-sort').selectOption('price');
    await page.getByTestId('qb-desc').check();
    await expect(page.getByTestId('qb-url')).toHaveText('/api/qb/trips?filter[city]=Dubai&sort=-price');
    await expect(page.getByTestId('page-info')).toHaveText('Showing 1–5 of 5 · page 1 of 1');

    await page.getByTestId('qb-bad-filter').click();
    await expect(page.getByTestId('qb-error')).toContainText('`password` are not allowed');
});

test('level 61: Scout database driver search', async ({ page }) => {
    await page.goto('/levels/61');
    await expect(page.getByTestId('scout-driver')).toHaveText('database');
    await page.getByTestId('scout-q').fill('emir');
    await expect(page.getByTestId('scout-total')).toHaveText('5 results');
    await expect(page.getByTestId('trip-row').first()).toContainText('Emirates');
});

test('list levels in dark mode: readable and no sideways scroll', async ({ page }) => {
    await page.addInitScript(() => localStorage.setItem('lab-theme', 'dark'));
    for (const n of [56, 58, 59, 60]) {
        await page.goto(`/levels/${n}`);
        await expect(page.getByTestId('page-info')).toContainText('of 60');
        await expect(page.locator('html')).toHaveClass(/dark/);
        const sideways = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        expect(sideways, `level ${n}`).toBeLessThanOrEqual(1);
    }
});
