// Module 12 (levels 92-100): testing and code quality.
// Levels 92-99 teach terminal tools, so their pages show real test code, the
// run command and a checklist; level 100 is the live wishlist feature.
import { test, expect } from '@playwright/test';

const lessonLevels = [
    [92, 'php artisan test --filter=Level92FirstTest'],
    [93, 'php artisan test --filter=Level93ValidationPolicyTest'],
    [94, 'php artisan test --filter=Level94FakesTest'],
    [95, 'vendor/bin/pest --filter=pest'],
    [96, 'composer analyse'],
    [97, 'npm run test:unit'],
    [98, 'npm run test:unit'],
    [99, 'npm run build && npm run test:e2e -- --project=chromium tests/e2e/testing.spec.js'],
];

for (const [level, run] of lessonLevels) {
    test(`level ${level}: shows the real test code, run command and checklist`, async ({ page }) => {
        await page.goto(`/levels/${level}`);
        await expect(page.getByTestId(`level${level}-run`)).toHaveText(run);
        await expect(page.getByTestId(`level${level}-code`)).toBeVisible();
        await expect(page.getByTestId(`level${level}-progress`)).toContainText('0 of');

        // Ticking a checklist item updates the counter.
        await page.getByTestId(`level${level}-check-0`).check();
        await expect(page.getByTestId(`level${level}-progress`)).toContainText('1 of');
    });
}

test('level 100: save a deal to the wishlist and remove it', async ({ page }) => {
    await page.goto('/levels/100');
    await expect(page.getByTestId('wishlist-demo')).toBeVisible();

    // Start clean: remove anything a previous project left saved.
    while ((await page.getByTestId('wishlist-remove').count()) > 0) {
        await page.getByTestId('wishlist-remove').first().click();
        await expect(page.getByTestId('wishlist-message')).toContainText('Removed');
    }
    await expect(page.getByTestId('wishlist-empty')).toBeVisible();

    await page.getByTestId('wishlist-note').fill('Book before Eid');
    await page.getByTestId('wishlist-add').first().click();
    await expect(page.getByTestId('wishlist-list')).toContainText('Book before Eid');

    // It survives a reload: it is in the database, not just in Vue state.
    await page.reload();
    await expect(page.getByTestId('wishlist-list')).toContainText('Book before Eid');

    await page.getByTestId('wishlist-remove').first().click();
    await expect(page.getByTestId('wishlist-empty')).toBeVisible();
});

test('level 100: the build-your-own checklist counts up', async ({ page }) => {
    await page.goto('/levels/100');
    await expect(page.getByTestId('final-progress')).toContainText('0 of 8');
    await page.getByTestId('final-check-0').check();
    await expect(page.getByTestId('final-progress')).toContainText('1 of 8');
});
