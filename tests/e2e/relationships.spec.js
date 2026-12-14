// Module 9 (levels 67–73): one-to-many, eager loading counts, parent select,
// many-to-many pivot sync, withCount, drag order and the activity log.
// The three browser projects share one seeded database, so every test that
// changes data puts it back (delete the deal, untick the tag, restore order/price).
import { test, expect } from '@playwright/test';

test('level 67: airlines group their deals, a deal knows its airline', async ({ page }) => {
    await page.goto('/levels/67');
    await expect(page.getByTestId('airline-card')).toHaveCount(5);
    // The first airline with deals starts expanded: nested deals are visible.
    await expect(page.getByTestId('airline-deal').first()).toBeVisible();
    await expect(page.getByTestId('deal-airline')).toContainText('belongs to');
});

test('level 68: lazy runs 1+N queries, eager runs 2, same data', async ({ page }) => {
    await page.goto('/levels/68');
    await expect(page.getByTestId('eager-count')).toHaveText('2 queries');
    // 5 seeded airlines → lazy = 1 + 5.
    await expect(page.getByTestId('lazy-count')).toHaveText('6 queries');
    await expect(page.getByTestId('lazy-result')).toContainText('Biman Bangladesh');
    await expect(page.getByTestId('eager-result')).toContainText('Biman Bangladesh');
});

test('level 69: create a deal with a parent airline, edit it, bad id is a 422', async ({ page }) => {
    await page.goto('/levels/69');
    await page.getByTestId('parent-title').fill('Dhaka → Sylhet e2e');
    await page.getByTestId('parent-price').fill('4500');
    await page.getByTestId('parent-airline').selectOption({ label: 'Novoair' });
    await page.getByTestId('parent-save').click();
    await expect(page.getByTestId('parent-saved')).toContainText('created');

    const row = page.getByTestId('parent-deal').filter({ hasText: 'Dhaka → Sylhet e2e' });
    await expect(row.getByTestId('parent-deal-airline')).toHaveText('Novoair');

    // Edit it: change the parent to another airline.
    await row.getByTestId('parent-edit').click();
    await page.getByTestId('parent-airline').selectOption({ label: 'US-Bangla' });
    await page.getByTestId('parent-save').click();
    await expect(page.getByTestId('parent-saved')).toContainText('updated');
    await expect(row.getByTestId('parent-deal-airline')).toHaveText('US-Bangla');

    // A made-up airline_id is refused by the exists rule.
    await page.getByTestId('parent-bad').click();
    await expect(page.getByTestId('parent-airline-error')).toHaveText('Please choose an airline from the list.');

    await row.getByTestId('parent-delete').click();
    await expect(page.getByTestId('parent-deal').filter({ hasText: 'Dhaka → Sylhet e2e' })).toHaveCount(0);
});

test('level 70: tick tags, mark one featured (pivot), sync, reload, untick', async ({ page }) => {
    await page.goto('/levels/70');
    await page.getByTestId('tags-deal').selectOption({ label: 'Dhaka → Bangkok return' });
    await expect(page.getByTestId('tag-check-family')).toBeChecked(); // seeded

    await page.getByTestId('tag-check-honeymoon').check();
    await page.getByTestId('tag-featured-honeymoon').check();
    await page.getByTestId('tags-save').click();
    await expect(page.getByTestId('tags-saved')).toContainText('sync()');
    await expect(page.getByTestId('tags-summary')).toContainText('Honeymoon ★ featured');

    // Reload: the pivot data really was saved.
    await page.reload();
    await page.getByTestId('tags-deal').selectOption({ label: 'Dhaka → Bangkok return' });
    await expect(page.getByTestId('tag-check-honeymoon')).toBeChecked();
    await expect(page.getByTestId('tag-featured-honeymoon')).toBeChecked();

    // Untick + save detaches it again (leaves the seeded state for the next project).
    await page.getByTestId('tag-check-honeymoon').uncheck();
    await page.getByTestId('tags-save').click();
    await expect(page.getByTestId('tags-summary')).not.toContainText('Honeymoon');
});

test('level 71: counts sort most-first and fewest-first', async ({ page }) => {
    await page.goto('/levels/71');
    await expect(page.getByTestId('count-airline')).toHaveCount(5);
    // 6 seeded tags; level 87's import adds an 'imported' tag when its spec runs first.
    await expect.poll(async () => page.getByTestId('count-tag').count()).toBeGreaterThanOrEqual(6);

    const airlineCounts = async () =>
        (await page.getByTestId('count-airline-value').allTextContents()).map(Number);

    const desc = await airlineCounts();
    expect(desc).toEqual([...desc].sort((a, b) => b - a));
    expect(desc[0]).toBeGreaterThanOrEqual(2); // Biman flies two sample deals

    await page.getByTestId('counts-asc').click();
    await expect.poll(airlineCounts).toEqual([...desc].sort((a, b) => a - b));
});

test('level 72: reorder deals, the order survives a reload, then restore', async ({ page }) => {
    await page.goto('/levels/72');
    const titles = async () => page.getByTestId('order-title').allTextContents();
    await expect(page.getByTestId('order-item').first()).toBeVisible();
    const before = await titles();
    expect(before.length).toBeGreaterThanOrEqual(5);

    // Move the first deal down one place (same save path as dragging).
    await page.getByTestId('move-down').first().click();
    await expect(page.getByTestId('order-status')).toContainText('Order saved');
    await expect.poll(titles).toEqual([before[1], before[0], ...before.slice(2)]);

    // Reload: sort_order in the database, not browser state.
    await page.reload();
    await expect.poll(titles).toEqual([before[1], before[0], ...before.slice(2)]);

    // Restore the original order for the next browser project.
    await page.getByTestId('move-up').nth(1).click();
    await expect.poll(titles).toEqual(before);
});

test('level 73: editing a deal lands in the activity feed with old → new', async ({ page }) => {
    await page.goto('/levels/73');
    await page.getByTestId('activity-deal').selectOption({ label: 'Dhaka → Bangkok return' });
    const price = page.getByTestId('activity-price');
    await expect(price).not.toHaveValue('');
    const original = Number(await price.inputValue());

    await price.fill(String(original + 7));
    await page.getByTestId('activity-save').click();
    await expect(page.getByTestId('activity-saved')).toContainText('newest feed entry');

    const first = page.getByTestId('activity-item').first();
    await expect(first).toContainText('updated');
    await expect(first.getByTestId('activity-causer')).toHaveText('by Guest');
    await expect(first).toContainText(`price: ${original} → ${original + 7}`);

    // Restore the price for the next browser project.
    await price.fill(String(original));
    await page.getByTestId('activity-save').click();
    await expect(page.getByTestId('activity-item').first()).toContainText(`price: ${original + 7} → ${original}`);
});
