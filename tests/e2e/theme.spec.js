// Dark mode, layout checks (no sideways scroll, no scroll boxes in code) and the Tailwind / Vue 3.5 demos.
import { test, expect } from '@playwright/test';

// Levels with a lot of code or wide content. Phones check EVERY built level; desktops check these to save time.
const sample = [1, 11, 13, 14, 17, 19, 24, 30, 32, 33, 34, 35, 36, 37, 38, 39, 40, 41, 42, 43, 44, 56, 58, 59, 60, 61];

// Start the page with a saved theme choice, like a returning visitor
async function useTheme(page, theme) {
    await page.addInitScript((value) => localStorage.setItem('lab-theme', value), theme);
}

// Returns a list of problems found on the current page (empty list = all good)
async function layoutProblems(page) {
    return page.evaluate(() => {
        const problems = [];
        const root = document.documentElement;
        if (root.scrollWidth > root.clientWidth + 1) problems.push(`page scrolls sideways (${root.scrollWidth} > ${root.clientWidth})`);

        // Every code view: no inner scrollbar, no scrolling box — the full code is always visible
        for (const el of document.querySelectorAll('pre, [data-test="code-block"]')) {
            const style = getComputedStyle(el);
            if (['auto', 'scroll'].includes(style.overflowY) || ['auto', 'scroll'].includes(style.overflowX)) problems.push(`code box has overflow ${style.overflowX}/${style.overflowY}`);
            if (el.scrollHeight > el.clientHeight + 1) problems.push(`code box is cut off vertically (${el.scrollHeight} > ${el.clientHeight})`);
            if (el.scrollWidth > el.clientWidth + 1) problems.push(`code box is cut off sideways (${el.scrollWidth} > ${el.clientWidth})`);
        }
        return problems;
    });
}

test('dark mode: the toggle sets html.dark and survives a reload', async ({ page }) => {
    await page.goto('/');
    await page.getByTestId('theme-dark').click();
    await expect(page.locator('html')).toHaveClass(/dark/);
    await expect(page.getByTestId('theme-dark')).toHaveAttribute('aria-pressed', 'true');

    await page.reload();
    await expect(page.locator('html')).toHaveClass(/dark/); // set by the inline script, before Vue
    expect(await page.evaluate(() => localStorage.getItem('lab-theme'))).toBe('dark');

    await page.getByTestId('theme-light').click();
    await expect(page.locator('html')).not.toHaveClass(/dark/);
    await page.reload();
    await expect(page.locator('html')).not.toHaveClass(/dark/);
});

test('dark mode: "System" follows the computer setting', async ({ page }) => {
    await page.emulateMedia({ colorScheme: 'dark' });
    await page.goto('/');
    await page.getByTestId('theme-system').click();
    await expect(page.locator('html')).toHaveClass(/dark/);
    await page.emulateMedia({ colorScheme: 'light' });
    await expect(page.locator('html')).not.toHaveClass(/dark/);
});

for (const theme of ['light', 'dark']) {
    test(`${theme} mode: no sideways scroll and no code scroll boxes`, async ({ page, request, isMobile }) => {
        test.setTimeout(300_000); // phones loop over all 100 built levels
        await useTheme(page, theme);
        const { levels } = await (await request.get('/api/levels')).json();
        const numbers = isMobile ? levels.filter((l) => l.built).map((l) => l.number) : sample;

        await page.goto('/');
        expect(await layoutProblems(page), 'home page').toEqual([]);

        for (const n of numbers) {
            await page.goto(`/levels/${n}`);
            await expect(page.getByTestId('mark-done')).toBeVisible();
            await page.getByText('Show the full demo code').click(); // open the long code too
            await expect(page.locator('details[open]')).toHaveCount(1);
            expect(await layoutProblems(page), `level ${n}`).toEqual([]);
        }
    });
}

test('tailwind levels: container query, peer, aria and modal demos', async ({ page, isMobile }) => {
    // 37: the card stacks in a narrow container and goes side by side in a wide one
    await page.goto('/levels/37');
    await page.getByTestId('width-narrow').click();
    await expect(page.getByTestId('layout-stacked')).toBeVisible();
    await expect(page.getByTestId('layout-side')).toBeHidden();
    if (!isMobile) {
        // A phone screen is narrower than 28rem, so even "Wide" stays stacked there (that's the point!)
        await page.getByTestId('width-wide').click();
        await expect(page.getByTestId('layout-side')).toBeVisible();
        await expect(page.getByTestId('layout-stacked')).toBeHidden();
    }

    // 38: peer-user-invalid shows the message after a wrong email; aria-pressed toggles
    await page.goto('/levels/38');
    await expect(page.getByTestId('peer-error')).toBeHidden();
    await page.getByTestId('peer-email').fill('not-an-email');
    await page.getByTestId('peer-email').blur();
    await expect(page.getByTestId('peer-error')).toBeVisible();
    await page.getByTestId('like').click();
    await expect(page.getByTestId('like')).toHaveAttribute('aria-pressed', 'true');

    // 39: the modal opens, Esc closes it
    await page.goto('/levels/39');
    await page.getByTestId('open-modal').click();
    await expect(page.getByTestId('modal')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(page.getByTestId('modal')).toBeHidden();
});

test('vue 3.5 levels: defineModel, useId, useTemplateRef and old vs new', async ({ page }) => {
    // 42: typing in BaseInput updates the parent ref; the label points at the input's useId() id
    await page.goto('/levels/42');
    await page.getByLabel('Deal title').fill('Dhaka → Kathmandu');
    await expect(page.getByTestId('model-preview')).toContainText('title: Dhaka → Kathmandu');
    await page.getByRole('button', { name: 'More' }).click();
    await expect(page.getByTestId('qty')).toHaveText('3');

    // 43: the search box is focused on mount; the destructured prop stays reactive
    await page.goto('/levels/43');
    await expect(page.getByTestId('search')).toBeFocused();
    await page.getByTestId('price-up').click();
    await expect(page.getByTestId('price-tag')).toHaveText('BDT 33,000');
    await expect(page.getByTestId('changes')).toHaveText('1');

    // 44: the old and the new counter behave the same; tabs switch the code pair
    await page.goto('/levels/44');
    await page.getByTestId('old-add').click();
    await page.getByTestId('new-add').click();
    await expect(page.getByTestId('old-count')).toHaveText('3 seats');
    await expect(page.getByTestId('new-count')).toHaveText('3 seats');
    await page.getByTestId('topic-store').click();
    await expect(page.getByTestId('old-code')).toContainText('mutations');
    await expect(page.getByTestId('new-code')).toContainText("defineStore('counter'");
});
