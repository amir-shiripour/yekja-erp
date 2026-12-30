import { test, expect } from '@playwright/test';
import { execFileSync } from 'child_process';

/**
 * A super-admin + reseller who enters a sub-account via login-as must be able
 * to change THAT sub-account's theme from the tenant-scoped Theme Studio and
 * open the tenant-scoped super-admin Settings route, while a reseller-only
 * impersonator must stay forbidden from the Settings route.
 *
 * Uses the seeded tenants `eceecce` (1151) and `dcdcdcd` (1152) owned by the
 * platform identity `admin@yekja.local` (super-admin + reseller), plus the
 * reseller-only identity `reseller@yekja.local` with tenant 995.
 */
const BASE = 'http://crm-laravel.test';
const TENANT = 'eceecce';
const TENANT_ID = 1151;
const PLATFORM_EMAIL = 'admin@yekja.local';

const STYLED_TENANT = 'dcdcdcd';
const STYLED_TENANT_ID = 1152;

const RESELLER_EMAIL = 'reseller@yekja.local';
const RESELLER_TENANT = 'e2e-buy-136517';
const RESELLER_TENANT_ID = 995;

function php<T = any>(cmd: string): T {
    const out = execFileSync('php', ['-r', cmd], {
        cwd: process.cwd(),
        encoding: 'utf8',
    }).trim();
    return JSON.parse(out) as T;
}

function tenantAppearance(tenantId = TENANT_ID): Record<string, string> {
    return php(`require 'vendor/autoload.php'; $a=require 'bootstrap/app.php'; $a->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); $t=App\\Models\\Tenant::find(${tenantId}); echo json_encode($t->settings['appearance'] ?? []);`);
}

function globalCrmTheme(): string {
    return php(`require 'vendor/autoload.php'; $a=require 'bootstrap/app.php'; $a->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); echo json_encode(Modules\\ContentForge\\Entities\\ContentSetting::getValue('crm.theme_key','default'));`);
}

function restoreAppearance(): void {
    execFileSync('php', ['-r', `require 'vendor/autoload.php'; $a=require 'bootstrap/app.php'; $a->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); $t=App\\Models\\Tenant::find(${TENANT_ID}); $s=$t->settings; $s['appearance']=['crm_theme_key'=>'admin-pro','web_theme_key'=>'tenant-landing','portal_theme_key'=>'client-portal','crm_enable_overrides'=>'true']; $t->settings=$s; $t->saveQuietly();`], { cwd: process.cwd() });
}

async function loginAsSubAccount(
    page: import('@playwright/test').Page,
    email = PLATFORM_EMAIL,
    tenantId = TENANT_ID,
): Promise<void> {
    await page.goto(`${BASE}/_e2e/login?email=${encodeURIComponent(email)}&redirect=${encodeURIComponent('/user/reseller/tenants')}`, { waitUntil: 'domcontentloaded', timeout: 60000 });
    await page.waitForTimeout(1200);
    const token = await page.locator('meta[name="csrf-token"]').getAttribute('content').catch(() => null);
    const res = await page.request.post(`${BASE}/user/reseller/tenants/${tenantId}/login-as`, {
        form: { _token: token || '' },
        maxRedirects: 0,
    });
    const location = res.headers()['location'] || '';
    expect(location, 'login-as must redirect into the tenant SSO handshake').toContain('/reseller/sso-login');
    await page.goto(`${BASE}${new URL(location).pathname}${new URL(location).search}`, { waitUntil: 'domcontentloaded', timeout: 60000 });
    await page.waitForTimeout(1200);
}

test.describe('Tenant-scoped theme studio during login-as', () => {
    test.setTimeout(180_000);
    test.beforeEach(() => restoreAppearance());
    test.afterEach(() => restoreAppearance());

    test('smoke: scope banner, activation buttons and portal card are shown inside the tenant studio', async ({ page }) => {
        await loginAsSubAccount(page);
        await page.goto(`${BASE}/${TENANT}/user/content/themes`, { waitUntil: 'domcontentloaded', timeout: 60000 });
        await page.waitForTimeout(1500);

        await expect(page.getByText('پوستهٔ زیرمجموعهٔ', { exact: false }).first()).toBeVisible();
        await expect(page.getByText('پورتال مشتریان (/portal)').first()).toBeVisible();
        await expect(page.locator('button:has-text("فعال‌سازی برای پنل CRM")').first()).toBeVisible();
        await expect(page.getByText('فعال‌سازی برای وب‌سایت').first()).toBeVisible();
        // Super-admin + reseller impersonator can reach the tenant-scoped Settings route.
        await expect(page.locator('a[href*="/settings#themes"]').first()).toBeVisible();
    });

    test('e2e: activating a CRM theme writes only tenant appearance and never global settings', async ({ page }) => {
        await loginAsSubAccount(page);
        await page.goto(`${BASE}/${TENANT}/user/content/themes`, { waitUntil: 'domcontentloaded', timeout: 60000 });
        await page.waitForTimeout(1500);

        const globalBefore = globalCrmTheme();
        expect(tenantAppearance().crm_theme_key).toBe('admin-pro');

        const bookingCard = page.locator('div.bg-white.dark\\:bg-gray-800.rounded-2xl', { hasText: 'Booking' }).first();
        await bookingCard.locator('button:has-text("فعال‌سازی برای پنل CRM")').click();
        await page.waitForTimeout(2500);

        expect(tenantAppearance().crm_theme_key).toBe('booking');
        expect(globalCrmTheme()).toBe(globalBefore);
    });

    test('e2e: super-admin + reseller can open the tenant-scoped super-admin Settings route inside the sub-account', async ({ page }) => {
        await loginAsSubAccount(page, PLATFORM_EMAIL, STYLED_TENANT_ID);

        const response = await page.goto(`${BASE}/${STYLED_TENANT}/settings#themes`, { waitUntil: 'domcontentloaded', timeout: 60000 });
        expect(response?.status()).toBe(200);
        await page.waitForTimeout(1500);

        await expect(page.getByText('تنظیمات زیرمجموعهٔ', { exact: false }).first()).toBeVisible();
        await expect(page.locator('#crm_theme_key')).toHaveValue('admin-pro');
        // The tenant layout is used inside the workspace (not the central admin shell).
        await expect(page.getByText('بازگشت به نمایندگی', { exact: false }).first()).toBeVisible();
    });

    test('regression: reseller-only impersonator is still forbidden from the super-admin Settings route', async ({ page }) => {
        await loginAsSubAccount(page, RESELLER_EMAIL, RESELLER_TENANT_ID);

        const response = await page.goto(`${BASE}/${RESELLER_TENANT}/settings`, { waitUntil: 'domcontentloaded', timeout: 60000 });
        expect(response?.status()).toBe(403);
    });

    test('regression: admin-pro styles are compiled and applied on the tenant dashboard', async ({ page }) => {
        await loginAsSubAccount(page, PLATFORM_EMAIL, STYLED_TENANT_ID);

        const failedAssets: string[] = [];
        page.on('response', (r) => {
            if (r.status() >= 400 && /\/build\/assets\//.test(r.url())) {
                failedAssets.push(`${r.status()} ${r.url()}`);
            }
        });

        await page.goto(`${BASE}/${STYLED_TENANT}/user/dashboard`, { waitUntil: 'domcontentloaded', timeout: 60000 });
        await page.waitForTimeout(1500);

        const cssHref = await page.locator('link[rel="stylesheet"]').first().getAttribute('href');
        expect(cssHref).toContain('/build/assets/app-');

        // The compiled bundle must contain the utility classes that were missing
        // from the stale build used by the admin-pro unpaid-order banner.
        const cssUrl = cssHref.startsWith('http') ? cssHref : `${BASE}${cssHref}`;
        const cssResponse = await page.request.get(cssUrl);
        expect(cssResponse.status()).toBe(200);
        const css = await cssResponse.text();
        expect(css).toContain('max-sm\\:rounded-xl');
        expect(css).toContain('sm\\:auto-cols-fr');
        expect(css).toContain('sm\\:grid-flow-col');

        const layout = await page.evaluate(() => {
            const aside = document.querySelector('aside');
            const dl = document.querySelector('section[aria-labelledby="unpaid-order-title"] dl');
            return {
                asideDisplay: aside ? getComputedStyle(aside).display : null,
                dlDisplay: dl ? getComputedStyle(dl).display : null,
                dlGridCols: dl ? getComputedStyle(dl).gridTemplateColumns : null,
            };
        });

        const isDesktop = (page.viewportSize()?.width ?? 1280) >= 1024;
        expect(layout.asideDisplay).toBe(isDesktop ? 'flex' : 'none');
        expect(layout.dlDisplay).toBe('grid');
        expect(layout.dlGridCols.split(' ').length).toBeGreaterThanOrEqual(isDesktop ? 3 : 1);
        expect(failedAssets).toEqual([]);
    });
});
