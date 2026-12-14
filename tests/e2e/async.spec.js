// Module 10 (levels 74-82): queues, mail, notifications, events, real-time.
// No queue worker and no Reverb server run during e2e (playwright.config.js
// pins queue=database, mail=log, broadcast=log), so these tests prove the
// graceful paths: jobs wait with instructions, mail queues to the log,
// notifications land in the bell, and realtime messages arrive by polling.
import { test, expect } from '@playwright/test';

async function loginAsAdmin(page) {
    await page.getByTestId('login-as-admin').click();
    await expect(page.getByTestId('who')).toHaveText('Admin Lab');
}

test('level 74: dispatch answers at once, job waits for a worker', async ({ page }) => {
    await page.goto('/levels/74');
    await expect(page.getByTestId('queue-connection')).toHaveText('database');
    await page.getByTestId('queue-dispatch').click();
    await expect(page.getByTestId('queue-status')).toHaveText('pending');
    await expect(page.getByTestId('queue-worker-hint')).toContainText('php artisan queue:work');
});

test('level 75: status board lists runs with progress bars', async ({ page }) => {
    await page.goto('/levels/75');
    await page.getByTestId('status-dispatch').click();
    const first = page.getByTestId('status-run').first();
    await expect(first.getByTestId('status-value')).toHaveText('pending');
    await expect(first.getByTestId('status-bar')).toBeAttached(); // 0% wide while pending = attached, not visible
    await expect(page.getByTestId('status-waiting')).toContainText('queue:work');
});

test('level 76: mail is queued and lands in the log', async ({ page }) => {
    await page.goto('/levels/76');
    await expect(page.getByTestId('mail-status')).toContainText('log');
    await page.getByTestId('mail-send').click();
    await expect(page.getByTestId('mail-result')).toContainText('demo@lab.test');
    await expect(page.getByTestId('mail-result')).toContainText('storage/logs/laravel.log');
});

test('level 77: notify stores a database notification for the admin', async ({ page }) => {
    await page.goto('/levels/77');
    await loginAsAdmin(page);
    await page.getByTestId('notify-send').click();
    await expect(page.getByTestId('notify-result')).toContainText('admin@lab.test');
    await expect(page.getByTestId('notify-result')).toContainText('unread');
});

test('level 78: bell shows unread, mark all read clears the badge', async ({ page }) => {
    await page.goto('/levels/78');
    await loginAsAdmin(page);
    await page.getByTestId('bell-send').click();
    await expect(page.getByTestId('bell-note')).toContainText('admin@lab.test');
    await page.getByTestId('bell-button').click();
    await expect(page.getByTestId('bell-item').first()).toContainText('Price alert');
    await expect(page.getByTestId('bell-unread')).toBeVisible();
    await page.getByTestId('bell-read-all').click();
    await expect(page.getByTestId('bell-unread')).toHaveCount(0);
});

test('level 79: creating a deal fires the event and the listener reacts', async ({ page }) => {
    const title = `Event deal ${Date.now()}`;
    await page.goto('/levels/79');
    await page.getByTestId('event-title').fill(title);
    await page.getByTestId('event-create').click();
    await expect(page.getByTestId('event-result')).toContainText('LogDealCreated');
    await expect(page.getByTestId('event-handled').first()).toContainText(title);
    await page.getByTestId('event-delete').click();
    await expect(page.getByTestId('event-result')).toHaveCount(0);
});

test('level 80: Reverb status is honest and the fallback still delivers', async ({ page }) => {
    const message = `reverb fallback ${Date.now()}`;
    await page.goto('/levels/80');
    await expect(page.getByTestId('reverb-status')).toContainText('Broadcasting connection');
    await expect(page.getByTestId('reverb-state')).not.toHaveText('connected');
    await page.getByTestId('reverb-input').fill(message);
    await page.getByTestId('reverb-send').click();
    await expect(page.getByTestId('reverb-message').filter({ hasText: message })).toBeVisible();
});

test('level 81: public channel message arrives (Echo or polling fallback)', async ({ page }) => {
    const message = `echo hello ${Date.now()}`;
    await page.goto('/levels/81');
    await page.getByTestId('echo-input').fill(message);
    await page.getByTestId('echo-send').click();
    await expect(page.getByTestId('echo-message').filter({ hasText: message })).toBeVisible();
});

test('level 82: private and presence channels work after login', async ({ page }) => {
    const stamp = Date.now();
    await page.goto('/levels/82');
    await loginAsAdmin(page);
    await page.getByTestId('channel-input').fill(`private ${stamp}`);
    await page.getByTestId('channel-send').click();
    await expect(page.getByTestId('channel-message').filter({ hasText: `private ${stamp}` })).toBeVisible();

    await page.getByTestId('channel-presence-tab').click();
    await expect(page.getByTestId('channel-members')).toContainText('Who is online');
    await page.getByTestId('channel-input').fill(`presence ${stamp}`);
    await page.getByTestId('channel-send').click();
    await expect(page.getByTestId('channel-message').filter({ hasText: `presence ${stamp}` })).toBeVisible();
});
