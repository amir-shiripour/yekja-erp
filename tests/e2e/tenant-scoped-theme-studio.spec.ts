import { test, expect } from '@playwright/test';
import { execFileSync } from 'child_process';

/**
 * A super-admin + reseller who enters a sub-account via login-as must be able
 * to change THAT sub-account's theme from the tenant-scoped Theme Studio, while
 * the global /settings route stays closed (403).
 *
 * Uses the seeded tenant `eceecce` (tenant 1151) and the platform identity
 * `admin@yekja.local` (user 1: super-admin + reseller). No external paths.
 */
const BASE = 'http://crm-laravel.test';
const TENANT = 'eceecce';
const TENANT_ID = 1151;
const PLATFORM_EMAIL = 'admin@yekja.local';

function php<T = any>(cmd: string): T {
    const out = execFileSync('php', ['-r', cmd], {
        cwd: process.cwd(),
        encoding: 'utf8',
    }).trim();
    return JSON.parse(out) as T;
}

function tenantAppearance(): Record<string, string> {
    return php(`require 'vendor/autoload.php'; $a=require 'bootstrap/app.php'; $a->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); $t=App\\Models\\Tenant::find(${TENANT_ID}); echo json_encode($t->settings['appearance'] ?? []);`);
}

function globalCrmTheme(): string {
    return php(`require 'vendor/autoload.php'; $a=require 'bootstrap/app.php'; $a->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); echo json_encode(Modules\\ContentForge\\Entities\\ContentSetting::getValue('crm.theme_key','default'));`);
}

function restoreAppearance(): void {
    execFileSync('php', ['-r', `require 'vendor/autoload.php'; $a=require 'bootstrap/app.php'; $a->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); $t=App\\Models\\Tenant::find(${TENANT_ID}); $s=$t->settings; $s['appearance']=['crm_theme_key'=>'admin-pro','web_theme_key'=>'tenant-landing','portal_theme_key'=>'client-portal','crm_enable_overrides'=>'true']; $t->settings=$s; $t->saveQuietly();`], { cwd: process.cwd() });
}

async function loginAsSubAccount(page: import('@playwright/test').Page): Promise<void> {
    await page.goto(`${BASE}/_e2e/login?email=${encodeURIComponent(PLATFORM_EMAIL)}&redirect=${encodeURIComponent('/user/reseller/tenants')}`, { waitUntil: 'domcontentloaded', timeout: 60000 });
    await page.waitForTimeout(1200);
    const token = await page.locator('meta[name="csrf-token"]').getAttribute('content').catch(() => null);
    const res = await page.request.post(`${BASE}/user/reseller/tenants/${TENANT_ID}/login-as`, {
        form: { _token: token || '' },
        maxRedirects: 0,
    });
    const location = res.headers()['location'] || '';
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
        // client-portal is the active portal theme, so its button renders as the active state.
        await expect(page.getByText('پورتال مشتریان (/portal)').first()).toBeVisible();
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

        // The global super-admin settings route remains forbidden in an impersonated session.
        const settingsResponse = await page.goto(`${BASE}/${TENANT}/settings`, { waitUntil: 'domcontentloaded' });
        expect(settingsResponse?.status()).toBe(403);
    });

    test('regression: global /settings stays forbidden during login-as', async ({ page }) => {
        await loginAsSubAccount(page);
        // Using page.goto so the browser's impersonation session and user-agent are honoured.
        const response = await page.goto(`${BASE}/${TENANT}/settings`, { waitUntil: 'domcontentloaded' });
        expect(response?.status()).toBe(403);
        await expect(page.getByText('دسترسی غیرمجاز').first()).toBeVisible();
    });
});
