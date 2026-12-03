// Module 6 (levels 45–55): login, guarded pages, 403s, role-based buttons and the interceptor toasts.
// Each test gets a fresh browser context = fresh cookies = logged out at the start.
import { test, expect } from '@playwright/test';

async function loginAs(page, role) {
    await page.getByTestId(`login-as-${role}`).click();
    await expect(page.getByTestId('who')).toHaveText(`${role[0].toUpperCase()}${role.slice(1)} Lab`);
}

test('level 45: the CSRF cookie arrives', async ({ page }) => {
    await page.goto('/levels/45');
    await page.getByTestId('get-csrf').click();
    await expect(page.getByTestId('csrf-result')).toContainText('204');
    await expect(page.getByTestId('csrf-result')).toContainText('in the browser');
});

test('level 46: register shows 422 errors, then creates the account', async ({ page }) => {
    await page.goto('/levels/46');
    await page.getByTestId('reg-email').fill('admin@lab.test');
    await page.getByTestId('reg-submit').click();
    await expect(page.getByText('This email already has an account. Try logging in.')).toBeVisible();
    await expect(page.getByText('The name field is required.')).toBeVisible();

    const email = `new-${Date.now()}-${Math.floor(Math.random() * 1e6)}@example.com`;
    await page.getByTestId('reg-name').fill('New Learner');
    await page.getByTestId('reg-email').fill(email);
    await page.getByTestId('reg-password').fill('password123');
    await page.getByTestId('reg-password2').fill('password123');
    await page.getByTestId('reg-submit').click();
    await expect(page.getByTestId('registered')).toContainText(email);
    await expect(page.getByTestId('user-name')).toHaveText('New Learner'); // header updated via the store
});

test('level 47: wrong password counts down, right one logs in, logout works', async ({ page }) => {
    await page.goto('/levels/47');
    await page.getByTestId('login-email').fill('viewer@lab.test');
    await page.getByTestId('login-password').fill('wrong-one');
    await page.getByTestId('login-submit').click();
    await expect(page.getByText(/These details don't match our records\. \d tries left\./)).toBeVisible();

    await page.getByTestId('fill-viewer').click();
    await page.getByTestId('login-submit').click();
    await expect(page.getByTestId('logged-in')).toContainText('viewer@lab.test');
    await expect(page.getByTestId('user-name')).toHaveText('Viewer Lab');

    await page.reload(); // the session cookie keeps you logged in
    await expect(page.getByTestId('logged-in')).toBeVisible();

    await page.getByTestId('logout').click();
    await expect(page.getByTestId('login-form')).toBeVisible();
    await expect(page.getByTestId('header-login')).toBeVisible();
});

test('level 48: /api/user is 401, then 200 after login', async ({ page }) => {
    await page.goto('/levels/48');
    await page.getByTestId('whoami').click();
    await expect(page.getByTestId('whoami-status')).toHaveText('401');
    await loginAs(page, 'editor');
    await page.getByTestId('whoami').click();
    await expect(page.getByTestId('whoami-status')).toHaveText('200');
    await expect(page.getByTestId('whoami-body')).toContainText('"deals.create"');
});

test('level 49: guarded page redirects to login and comes back', async ({ page }) => {
    await page.goto('/levels/49');
    await page.getByTestId('call-protected').click();
    await expect(page.getByTestId('protected-status')).toHaveText('401');

    await page.getByTestId('account-link').click();
    await expect(page).toHaveURL(/\/login\?redirect=\/demo\/account/);
    await expect(page.getByTestId('login-reason')).toContainText('/demo/account');
    await page.getByTestId('fill-editor').click();
    await page.getByTestId('login-submit').click();
    await expect(page).toHaveURL(/\/demo\/account$/);
    await expect(page.getByTestId('account-title')).toHaveText('Hi, Editor Lab!');

    // Already logged in → the login page sends you on
    await page.goto('/login');
    await expect(page).toHaveURL(/\/levels\/49$/);
    await page.getByTestId('call-protected').click();
    await expect(page.getByTestId('protected-status')).toHaveText('200');
});

test('level 50: the store and the header agree', async ({ page }) => {
    await page.goto('/levels/50');
    await expect(page.getByTestId('store-logged-in')).toHaveText('false');
    await loginAs(page, 'admin');
    await expect(page.getByTestId('store-logged-in')).toHaveText('true');
    await expect(page.getByTestId('user-name')).toHaveText('Admin Lab');
    await expect(page.getByTestId('can-users.view')).toContainText('✓');
});

test('level 51: editing someone else\'s deal shows the 403', async ({ page }) => {
    await page.goto('/levels/51');
    await loginAs(page, 'editor');
    await page.getByTestId('deal-admin').getByTestId('edit').click();
    await expect(page.getByTestId('deal-admin').getByTestId('edit-answer')).toHaveText('403 — This action is unauthorized.');
    await expect(page.getByTestId('toast')).toHaveCount(0); // quiet: true → no toast here

    await page.getByTestId('deal-editor').getByTestId('edit').click();
    await expect(page.getByTestId('deal-editor').getByTestId('edit-answer')).toHaveText('200 — saved');

    await page.getByTestId('lab-stats').click();
    await expect(page.getByTestId('stats-answer')).toContainText('users');
});

test('level 52: roles table and /api/users only for admin', async ({ page }) => {
    await page.goto('/levels/52');
    await expect(page.getByTestId('roles-table')).toContainText('users.view');
    await loginAs(page, 'viewer');
    await page.getByTestId('load-users').click();
    await expect(page.getByTestId('users-answer')).toContainText('403');

    await loginAs(page, 'admin');
    await page.getByTestId('load-users').click();
    await expect(page.getByTestId('users-list')).toContainText('viewer@lab.test');
});

test('level 53: buttons follow the role, the server still enforces', async ({ page }) => {
    await page.goto('/levels/53');
    await loginAs(page, 'admin');
    await expect(page.getByTestId('new-deal')).toBeVisible();
    await expect(page.getByTestId('delete')).toHaveCount(3); // admin may delete any

    await loginAs(page, 'viewer');
    await expect(page.getByTestId('new-deal')).toHaveCount(0);
    await expect(page.getByTestId('delete')).toHaveCount(1); // only their own

    await page.getByTestId('show-all').check();
    await page.getByTestId('new-deal').click();
    await expect(page.getByTestId('perm-answer')).toContainText('403');
    await expect(page.getByTestId('toast')).toContainText('This action is unauthorized.'); // the interceptor
});

test('level 54: the interceptor toasts 401, 403 and 419', async ({ page }) => {
    await page.goto('/levels/54');
    await page.getByTestId('call-401').click();
    await expect(page.getByTestId('toast').first()).toHaveText(/Please log in/);

    await loginAs(page, 'editor');
    await page.getByTestId('call-403').click();
    await expect(page.getByTestId('toast').filter({ hasText: 'right permissions' })).toBeVisible(); // spatie's 403 message
    await page.getByTestId('call-419').click();
    await expect(page.getByTestId('toast').filter({ hasText: 'expired' })).toBeVisible();
});

test('level 55: Socialite without keys explains what to add', async ({ page }) => {
    await page.goto('/levels/55');
    await expect(page.getByTestId('keys-github')).toHaveText('no keys');
    await page.getByTestId('social-github').click();
    await expect(page).toHaveURL(/social=missing-keys&provider=github/);
    await expect(page.getByTestId('social-missing')).toContainText('GitHub has no client ID');
});

for (const theme of ['light', 'dark']) {
    test(`${theme} mode: auth levels have no sideways scroll`, async ({ page }) => {
        await page.addInitScript((value) => localStorage.setItem('lab-theme', value), theme);
        for (const path of ['/login', '/levels/47', '/levels/51', '/levels/52', '/levels/53', '/levels/55']) {
            await page.goto(path);
            if (path === '/levels/51' || path === '/levels/52' || path === '/levels/53') await loginAs(page, 'admin');
            const wide = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1);
            expect(wide, path).toBe(false);
        }
    });
}
