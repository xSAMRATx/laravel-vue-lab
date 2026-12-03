/*
 * playwright.config.js — browser tests (npm run test:e2e).
 * Starts Laravel on port 8123 with its OWN database (database/e2e.sqlite), so your lab progress is never touched.
 * Run `npm run build` first: the tests use the built files, not the dev server.
 */
import { defineConfig, devices } from '@playwright/test';

const env = 'APP_ENV=testing DB_DATABASE=database/e2e.sqlite ELEMENT_FLOW_ENABLED=false DEBUGBAR_ENABLED=false TELESCOPE_ENABLED=false';

export default defineConfig({
    testDir: 'tests/e2e',
    fullyParallel: false,
    workers: 1, // one shared database → run tests one after another
    use: { baseURL: 'http://127.0.0.1:8123', testIdAttribute: 'data-test' }, // our components use data-test="..."
    webServer: {
        command: `php -r "touch('database/e2e.sqlite');" && ${env} php artisan migrate:fresh --seed --force && ${env} php artisan serve --port=8123`,
        url: 'http://127.0.0.1:8123/up',
        reuseExistingServer: false,
        timeout: 60_000,
    },
    projects: [
        { name: 'chromium', use: { ...devices['Desktop Chrome'] } },
        { name: 'firefox', use: { ...devices['Desktop Firefox'] } },
        { name: 'phone', use: { ...devices['Pixel 7'] } },
    ],
});
