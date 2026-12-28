import { test, expect } from '@playwright/test';
import { execFileSync } from 'child_process';

/**
 * Sub-account admin sign-in by phone number.
 *
 * A sub-account admin is provisioned with a random password they were never
 * shown. Entering their phone number at login must always send an OTP, never
 * ask for a password — even after a failed password attempt or with the
 * platform's default auth_priority_method = password.
 *
 * Uses the seeded tenant `eceecce` (tenant 1151, sub-account admin 1154 with
 * mobile 09223112331) — no external paths, no real SMS gateway required.
 */
const BASE = 'http://crm-laravel.test';
const TENANT = 'eceecce';
const MOBILE = '09223112331';
const EMAIL = '09223112331@users.local';
const LOGIN_URL = `${BASE}/${TENANT}/login`;

function php(cmd: string): string {
    return execFileSync('php', ['-r', cmd], {
        cwd: process.cwd(),
        encoding: 'utf8',
    }).trim();
}

function clearOtpState(): void {
    php(`require 'vendor/autoload.php'; $a=require 'bootstrap/app.php'; $a->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); Illuminate\\Support\\Facades\\DB::table('sms_otps')->where('phone','${MOBILE}')->delete(); Illuminate\\Support\\Facades\\Cache::forget('otp-send-ip:127.0.0.1');`);
}

test.describe('Sub-account admin OTP login', () => {
    test.beforeEach(() => {
        clearOtpState();
    });

    test('smoke: login page offers identifier form and shows no password field', async ({ page }) => {
        await page.goto(LOGIN_URL, { waitUntil: 'networkidle' });
        await expect(page.locator('#identifier')).toBeVisible();
        await expect(page.locator('input[type="password"]')).toHaveCount(0);
        await expect(page.getByText('کد تایید پیامکی').first()).toBeVisible();
    });

    test('smoke: entering admin phone sends OTP, not a password prompt', async ({ page }) => {
        await page.goto(LOGIN_URL, { waitUntil: 'networkidle' });
        await page.locator('#identifier').fill(MOBILE);
        await page.locator('button[type=submit]').first().click();

        await expect(page.locator('#code')).toBeVisible({ timeout: 10000 });
        await expect(page.locator('input[type="password"]')).toHaveCount(0);
        await expect(page.getByText('کد تایید برای شما پیامک شد')).toBeVisible();
    });

    test('regression: failed password attempt with phone routes back to OTP, not password form', async ({ page }) => {
        await page.goto(LOGIN_URL, { waitUntil: 'networkidle' });
        const token = await page.locator('meta[name="csrf-token"]').getAttribute('content');

        // Simulate a rejected password submission carrying the phone number.
        await page.request.post(`${BASE}/${TENANT}/login`, {
            form: { _token: token || '', email: MOBILE, password: 'wrong-password' },
            maxRedirects: 0,
        });

        await page.goto(LOGIN_URL, { waitUntil: 'networkidle' });
        await expect(page.locator('#identifier')).toBeVisible();
        await expect(page.locator('input[type="password"]')).toHaveCount(0);
        await expect(page.getByText(/فقط با کد پیامکی/).first()).toBeVisible();

        // Now the normal OTP flow still works.
        await page.locator('#identifier').fill(MOBILE);
        await page.locator('button[type=submit]').first().click();
        await expect(page.locator('#code')).toBeVisible({ timeout: 10000 });
    });

    test('regression: clicking "ورود با رمز عبور" on OTP step does not bind phone to password form', async ({ page }) => {
        await page.goto(LOGIN_URL, { waitUntil: 'networkidle' });
        await page.locator('#identifier').fill(MOBILE);
        await page.locator('button[type=submit]').first().click();
        await expect(page.locator('#code')).toBeVisible({ timeout: 10000 });

        await page.getByRole('button', { name: 'ورود با رمز عبور' }).click();
        await expect(page.locator('#identifier')).toBeVisible();
        await expect(page.locator('input[type="password"]')).toHaveCount(0);
        await expect(page.getByText(/برای ورود با رمز عبور، ایمیل خود را وارد کنید/)).toBeVisible();
    });

    test('full flow: phone -> OTP -> verified -> sub-account dashboard', async ({ page }) => {
        await page.goto(LOGIN_URL, { waitUntil: 'networkidle' });
        await page.locator('#identifier').fill(MOBILE);
        await page.locator('button[type=submit]').first().click();
        await expect(page.locator('#code')).toBeVisible({ timeout: 10000 });

        const body = await page.locator('body').innerText();
        const match = body.match(/کد تست \(فقط محیط توسعه\):\s*(\d{4,6})/);
        expect(match, 'dev hint OTP should be shown in local environment').not.toBeNull();

        await page.locator('#code').fill(match![1]);
        // On mobile the sidebar is collapsed, so assert navigation + DB state
        // instead of a sidebar label.
        await expect(page).toHaveURL(/\/user\/dashboard/, { timeout: 15000 });
        await expect(page).not.toHaveURL(/\/login$/);

        const authed = php(`require 'vendor/autoload.php'; $a=require 'bootstrap/app.php'; $a->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); $u=Illuminate\\Support\\Facades\\DB::table('users')->where('email','${EMAIL}')->first(); echo $u ? $u->tenant_id : '';`);
        expect(authed).toBe('1151');
    });

    test('regression: email identifier still uses password form', async ({ page }) => {
        await page.goto(LOGIN_URL, { waitUntil: 'networkidle' });
        await page.locator('#identifier').fill(EMAIL);
        await page.locator('button[type=submit]').first().click();
        await expect(page.locator('input[type="password"]')).toBeVisible({ timeout: 10000 });
        await expect(page.locator('#code')).toHaveCount(0);
    });
});
