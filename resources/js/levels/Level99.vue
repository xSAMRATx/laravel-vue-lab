<!--
  Level 99 — Package: Playwright, full flows in a real browser + GitHub Actions
  Install: npm install -D @playwright/test  (already in this lab)
  Real specs: tests/e2e/*.spec.js. Playwright drives Chromium/Firefox/a
  phone screen against the real app with its own database. The same checks
  run on GitHub Actions once you copy docs/github-actions-tests.yml to
  .github/workflows/tests.yml and push it (the assistant token has no
  workflow scope, so this one file is yours to add — see its header).
-->
<script setup>
import TestLesson from '../components/demo/TestLesson.vue';

// Real code from this repo (trimmed). The full file is linked in "How this works" below.
const code = `// tests/e2e/testing.spec.js (module 12's own browser tests)
test('level 100: save a deal to the wishlist and remove it', async ({ page }) => {
    await page.goto('/levels/100');
    await page.getByTestId('wishlist-note').fill('Book before Eid');
    await page.getByTestId('wishlist-add').first().click();
    await expect(page.getByTestId('wishlist-list')).toContainText('Book before Eid');

    await page.getByTestId('wishlist-remove').first().click();
    await expect(page.getByTestId('wishlist-empty')).toBeVisible();
});

// docs/github-actions-tests.yml → copy to .github/workflows/tests.yml, push, then CI runs on push + pull_request:
// php artisan test → composer analyse → npm run test:unit
// → npm run build → playwright (chromium)`;
const points = [
        "Run the command above: module 12 browser tests pass in Chromium",
        "Run the full suite once: npm run test:e2e (Chromium, Firefox, phone)",
        "After pushing, open the repo's Actions tab on GitHub and watch the workflow run"
];
</script>

<template>
    <TestLesson prefix="level99" run="npm run build && npm run test:e2e -- --project=chromium tests/e2e/testing.spec.js" :code="code" :points="points">
        <p>
            Unit and feature tests are fast but blind to "does the page actually work". <strong>Playwright</strong>
            opens a real browser, clicks real buttons (<code class="font-mono">getByTestId</code> uses our
            <code class="font-mono">data-test</code> attributes), and asserts what the user sees.
        </p>
        <p class="text-muted">
            <code class="font-mono">playwright.config.js</code> starts Laravel on port 8123 with its own
            <code class="font-mono">database/e2e.sqlite</code> (migrate:fresh --seed), so your progress is safe.
            Build first (<code class="font-mono">npm run build</code>). Once copied to <code class="font-mono">.github/workflows/tests.yml</code> and pushed, GitHub Actions installs PHP 8.2 + Node,
            runs PHPUnit/Pest, Larastan, Vitest, builds, then Playwright on Chromium only (faster in CI) —
            a red X on a push means a test caught something before you did.
        </p>
    </TestLesson>
</template>
