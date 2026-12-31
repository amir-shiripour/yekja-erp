import { test, expect, Page } from '@playwright/test';
import { execFileSync } from 'child_process';

/**
 * Mobile sign-in method choice and "set your own password" flows.
 *
 * CRM (/login): with SMS and passwords both enabled, a mobile number opens the
 * method choice. Accounts provisioned with a generated password cannot sign in
 * with a password until they set one in Profile › Security.
 *
 * Portal (/clients/login): phone-first, account-aware flow — a phone number is
 * entered with no email prompt, then a registered account with a usable password
 * chooses between password and OTP; a generated-password account goes straight
 * to OTP, and a client created by OTP sign-up sets their own password in the
 * profile without knowing the generated one.
 */
const BASE = process.env.APP_URL || 'http://crm-laravel.test';

const CRM_PASS_EMAIL = 'e2e-mobile-pass@example.test';
const CRM_PASS_MOBILE = '09125550001';
const CRM_GEN_EMAIL = 'e2e-mobile-gen@example.test';
const CRM_GEN_MOBILE = '09125550002';
const CRM_NEW_MOBILE = '09125550009'; // never registered: sign-up through OTP
const CRM_PASS = 'E2ePass@12345';

const PORTAL_PASS_USER = 'e2e-portal-pass';
const PORTAL_PASS_PHONE = '09125550003';
const PORTAL_PASS = 'E2eClient@12345';
const PORTAL_GEN_USER = 'e2e-portal-gen';
const PORTAL_GEN_PHONE = '09125550004';
const PORTAL_NEW_PHONE = '09125550005';
let portalGenClientId = 0;

function php(code: string): string {
    return execFileSync('php', ['-r', code], {
        cwd: process.cwd(),
        encoding: 'utf8',
    }).trim();
}

function bootstrap(): string {
    return "require 'vendor/autoload.php'; $a=require 'bootstrap/app.php'; $a->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); ";
}

function upsertUser(email: string, mobile: string, password: string, generated: boolean): void {
    php(bootstrap() + `
        $u = App\\Models\\User::withoutGlobalScopes()->where('email', '${email}')->first();
        if (!$u) { $u = new App\\Models\\User(); $u->name = 'E2E Auth'; $u->email = '${email}'; $u->mobile = '${mobile}'; }
        $u->password = Illuminate\\Support\\Facades\\Hash::make('${password}');
        $u->password_generated = ${generated ? 'true' : 'false'};
        $u->save();
    `);
}

function deleteUser(email: string): void {
    php(bootstrap() + `App\\Models\\User::withoutGlobalScopes()->where('email', '${email}')->delete();`);
}

function deleteUserByMobile(mobile: string): void {
    php(bootstrap() + `App\\Models\\User::withoutGlobalScopes()->where('mobile', '${mobile}')->delete();`);
}

function upsertClient(username: string, phone: string, password: string, generated: boolean): number {
    const id = php(bootstrap() + `
        $c = Modules\\Clients\\Entities\\Client::withTrashed()->where('username', '${username}')->first();
        if (!$c) { $c = new Modules\\Clients\\Entities\\Client(); $c->username = '${username}'; $c->full_name = 'E2E Client'; $c->phone = '${phone}'; }
        if (method_exists($c, 'trashed') && $c->trashed()) { $c->deleted_at = null; }
        $c->password = Illuminate\\Support\\Facades\\Hash::make('${password}');
        $c->password_generated = ${generated ? 'true' : 'false'};
        $c->save();
        echo $c->id;
    `);

    return parseInt(id, 10);
}

function deleteClient(username: string): void {
    php(bootstrap() + `Modules\\Clients\\Entities\\Client::withTrashed()->where('username', '${username}')->forceDelete();`);
}

function clearOtpState(phones: string[]): void {
    const inList = phones.map((p) => `'${p}'`).join(',');
    php(bootstrap() + `
        Illuminate\\Support\\Facades\\DB::table('sms_otps')->whereIn('phone', [${inList}])->delete();
        Illuminate\\Support\\Facades\\Cache::forget('otp-send-ip:127.0.0.1');
    `);
}

async function openMethodStep(page: Page, mobile: string) {
    await page.goto('/login', { waitUntil: 'domcontentloaded' });
    await page.locator('#identifier').fill(mobile);
    await page.getByRole('button', { name: 'ادامه' }).click();
    await expect(page.locator('#auth-method-otp')).toBeVisible({ timeout: 10000 });
}

test.describe('CRM mobile sign-in: choose password or OTP', () => {
    test.skip(({ isMobile }) => isMobile, 'Desktop layout covers these flows; mobile viewport is covered by auth-signup-otp.spec.ts');

    test.beforeAll(() => {
        deleteUserByMobile(CRM_NEW_MOBILE);
        upsertUser(CRM_PASS_EMAIL, CRM_PASS_MOBILE, CRM_PASS, false);
        upsertUser(CRM_GEN_EMAIL, CRM_GEN_MOBILE, 'generated-random-password', true);
    });

    test.afterAll(() => {
        deleteUser(CRM_PASS_EMAIL);
        deleteUser(CRM_GEN_EMAIL);
        deleteUserByMobile(CRM_NEW_MOBILE);
    });

    test.beforeEach(() => {
        clearOtpState([CRM_PASS_MOBILE, CRM_GEN_MOBILE, CRM_NEW_MOBILE]);
    });

    test('smoke: entering a mobile number opens the method choice without sending a code or showing a password field', async ({ page }) => {
        await openMethodStep(page, CRM_PASS_MOBILE);

        await expect(page.locator('#auth-method-otp')).toBeVisible();
        await expect(page.locator('#auth-method-password')).toBeVisible();
        await expect(page.locator('#code')).toHaveCount(0);
        await expect(page.locator('input[type="password"]')).toHaveCount(0);
    });

    test('choosing password opens the password form for the same mobile number and signs in', async ({ page }) => {
        await openMethodStep(page, CRM_PASS_MOBILE);
        await page.locator('#auth-method-password').click();

        await expect(page.locator('#password')).toBeVisible();
        await expect(page.locator('input[name="email"]')).toHaveValue(CRM_PASS_MOBILE);

        await page.locator('#password').fill(CRM_PASS);
        await page.getByRole('button', { name: 'ورود به سیستم' }).click();

        await expect(page).toHaveURL(/\/user\/dashboard/, { timeout: 20000 });
        await expect(page).not.toHaveURL(/\/login/);
    });

    test('choosing OTP sends the code and the code step can switch back to the password form', async ({ page }) => {
        await openMethodStep(page, CRM_PASS_MOBILE);
        await page.locator('#auth-method-otp').click();

        await expect(page.locator('#code')).toBeVisible({ timeout: 10000 });
        await expect(page.getByText('کد تایید برای شما پیامک شد')).toBeVisible();

        await page.locator('#auth-switch-password').click();
        await expect(page.locator('#password')).toBeVisible();
        await expect(page.locator('input[name="email"]')).toHaveValue(CRM_PASS_MOBILE);
    });

    test('regression: generated-password account goes straight to OTP without a password option', async ({ page }) => {
        await page.goto('/login', { waitUntil: 'domcontentloaded' });
        await page.locator('#identifier').fill(CRM_GEN_MOBILE);
        await page.getByRole('button', { name: 'ادامه' }).click();

        // No method choice and no password form: the generated password is
        // unknown to its owner, so the SMS code is the only way in.
        await expect(page.locator('#code')).toBeVisible({ timeout: 10000 });
        await expect(page.locator('#auth-method-password')).toHaveCount(0);
        await expect(page.locator('#auth-switch-password')).toHaveCount(0);
        await expect(page.locator('input[type="password"]')).toHaveCount(0);
    });

    test('regression: unknown mobile number goes straight to OTP (sign-up path), not to the method choice', async ({ page }) => {
        await page.goto('/login', { waitUntil: 'domcontentloaded' });
        await page.locator('#identifier').fill(CRM_NEW_MOBILE);
        await page.getByRole('button', { name: 'ادامه' }).click();

        // A number with no account cannot have a password: send the code at once.
        await expect(page.locator('#code')).toBeVisible({ timeout: 10000 });
        await expect(page.locator('#auth-method-otp')).toHaveCount(0);
        await expect(page.locator('#auth-method-password')).toHaveCount(0);
        await expect(page.locator('input[type="password"]')).toHaveCount(0);
        await expect(page.getByText('کد تایید برای شما پیامک شد')).toBeVisible();
    });

    test('profile security tab sets a password for a generated-password account without asking the current one', async ({ page }) => {
        await page.goto(
            `/_e2e/login?email=${encodeURIComponent(CRM_GEN_EMAIL)}&redirect=${encodeURIComponent('/user/profile?active_tab=security')}`,
            { waitUntil: 'domcontentloaded' }
        );

        const form = page.locator('form[wire\\:submit="updatePassword"]');
        await expect(form).toBeVisible({ timeout: 20000 });

        // Generated password: no "current password" field, the heading says "set".
        await expect(form.locator('#current_password')).toHaveCount(0);
        await expect(form.getByText('تعیین رمز عبور').first()).toBeVisible();

        await form.locator('#password').fill('E2eNewPass@12345');
        await form.locator('#password_confirmation').fill('E2eNewPass@12345');
        await form.locator('button[type="submit"]').first().click();

        await expect(form.getByText('رمز عبور با موفقیت تغییر یافت.').first()).toBeVisible({ timeout: 15000 });

        const state = php(bootstrap() + `
            $u = App\\Models\\User::withoutGlobalScopes()->where('email', '${CRM_GEN_EMAIL}')->first();
            echo json_encode(['generated' => (bool) $u->password_generated, 'matches' => Illuminate\\Support\\Facades\\Hash::check('E2eNewPass@12345', $u->password)]);
        `);
        expect(JSON.parse(state)).toEqual({ generated: false, matches: true });

        // Once a password exists the form asks for the current password again.
        await expect(form.locator('#current_password')).toBeVisible();
        await expect(form.getByText('تغییر رمز عبور').first()).toBeVisible();
    });
});

test.describe('Client portal: password or OTP and setting a password', () => {
    test.skip(({ isMobile }) => isMobile, 'Desktop layout covers these flows');

    test.beforeAll(() => {
        upsertClient(PORTAL_PASS_USER, PORTAL_PASS_PHONE, PORTAL_PASS, false);
        portalGenClientId = upsertClient(PORTAL_GEN_USER, PORTAL_GEN_PHONE, 'generated-random-password', true);
    });

    test.afterAll(() => {
        deleteClient(PORTAL_PASS_USER);
        deleteClient(PORTAL_GEN_USER);
        php(bootstrap() + `Modules\\Clients\\Entities\\Client::withTrashed()->where('phone', '${PORTAL_NEW_PHONE}')->forceDelete();`);
    });

    test.beforeEach(() => {
        clearOtpState([PORTAL_PASS_PHONE, PORTAL_GEN_PHONE, PORTAL_NEW_PHONE]);
    });

    test('smoke: portal login asks for a phone number first with no email field, then offers method choice', async ({ page }) => {
        await page.goto('/clients/login', { waitUntil: 'domcontentloaded' });

        await expect(page.locator('#portal-identifier')).toBeVisible();
        await expect(page.locator('input[type="email"]')).toHaveCount(0);
        await expect(page.locator('#portal-method-password')).toBeHidden();

        await page.locator('#portal-identifier').fill(PORTAL_PASS_PHONE);
        await page.locator('#portal-continue').click();

        await expect(page.locator('#portal-method-otp')).toBeVisible({ timeout: 10000 });
        await expect(page.locator('#portal-method-password')).toBeVisible();
        await expect(page.getByText('نحوه ورود خود را انتخاب کنید.')).toBeVisible();

        // Switching between the two methods keeps the entered phone number.
        await page.locator('#portal-method-otp').click();
        await expect(page.locator('#portal-otp-code')).toBeVisible({ timeout: 10000 });
        await expect(page.locator('[x-show="step === \'otp\'"]').getByText(PORTAL_PASS_PHONE)).toBeVisible();
        await page.locator('#portal-switch-password').click();
        await expect(page.locator('#portal-password')).toBeVisible();
        await expect(page.locator('[x-show="step === \'password\'"]').getByText(PORTAL_PASS_PHONE)).toBeVisible();
    });

    test('portal client signs in with phone number and password in both mode', async ({ page }) => {
        await page.goto('/clients/login', { waitUntil: 'domcontentloaded' });

        await page.locator('#portal-identifier').fill(PORTAL_PASS_PHONE);
        await page.locator('#portal-continue').click();

        await expect(page.locator('#portal-method-password')).toBeVisible({ timeout: 10000 });
        await page.locator('#portal-method-password').click();

        await expect(page.locator('#portal-password')).toBeVisible();
        await page.locator('#portal-password').fill(PORTAL_PASS);
        await page.locator('form[action$="/clients/login"] button[type="submit"]').first().click();

        await expect(page).toHaveURL(/\/clients\/dashboard/, { timeout: 20000 });
    });

    test('regression: generated-password portal client goes straight to OTP without a method choice', async ({ page }) => {
        await page.goto('/clients/login', { waitUntil: 'domcontentloaded' });

        await page.locator('#portal-identifier').fill(PORTAL_GEN_PHONE);
        await page.locator('#portal-continue').click();

        await expect(page.locator('#portal-otp-code')).toBeVisible({ timeout: 10000 });
        await expect(page.locator('#portal-method-password')).toBeHidden();
        await expect(page.locator('#portal-switch-password')).toBeHidden();
    });

    test('portal client with generated password sets it from the profile security tab without the current password', async ({ page }) => {
        await page.goto(
            `/_e2e/client-login?client_id=${portalGenClientId}&redirect=${encodeURIComponent('/clients/profile')}`,
            { waitUntil: 'domcontentloaded' }
        );

        // Open the security tab (label differs between the two portal themes).
        const securityTab = page.getByRole('button', { name: /(امنیت و ورود|تغییر رمز عبور)/ }).first();
        await expect(securityTab).toBeVisible({ timeout: 20000 });
        await securityTab.click();

        const form = page.locator('form[action$="/clients/profile"]');
        await expect(form.locator('#password')).toBeVisible();
        await expect(form.locator('#current_password')).toHaveCount(0);
        await expect(page.getByText('تعیین رمز عبور').first()).toBeVisible();

        await form.locator('#password').fill('E2eNewClient@12345');
        await form.locator('#password_confirmation').fill('E2eNewClient@12345');
        await form.locator('button[type="submit"]').last().click();

        await expect(page).toHaveURL(/\/clients\/profile/, { timeout: 15000 });

        const state = php(bootstrap() + `
            $c = Modules\\Clients\\Entities\\Client::withoutGlobalScopes()->where('username', '${PORTAL_GEN_USER}')->first();
            echo json_encode(['generated' => (bool) $c->password_generated, 'matches' => Illuminate\\Support\\Facades\\Hash::check('E2eNewClient@12345', $c->password)]);
        `);
        expect(JSON.parse(state)).toEqual({ generated: false, matches: true });

        // Reload: the password now exists, so the current password field appears.
        await page.reload({ waitUntil: 'domcontentloaded' });
        await page.getByRole('button', { name: /(امنیت و ورود|تغییر رمز عبور)/ }).first().click();
        await expect(page.locator('form[action$="/clients/profile"] #current_password')).toBeVisible();
    });

    test('signup: unregistered phone gets OTP and name/surname form creates a generated-password account', async ({ page }) => {
        await page.goto('/clients/login', { waitUntil: 'domcontentloaded' });

        await page.locator('#portal-identifier').fill(PORTAL_NEW_PHONE);
        await page.locator('#portal-continue').click();

        await expect(page.locator('#portal-otp-code')).toBeVisible({ timeout: 10000 });
        await expect(page.locator('#portal-method-password')).toBeHidden();
        await expect(page.getByRole('button', { name: 'ارسال کد پیامکی' })).toHaveCount(0);

        // Local random OTP is shown as a dev hint, matching yekja-website.
        await expect(page.getByText('کد تست (فقط محیط توسعه):', { exact: false })).toBeVisible({ timeout: 10000 });

        const code = php(bootstrap() + `
            $o = Illuminate\\Support\\Facades\\DB::table('sms_otps')->where('phone', '${PORTAL_NEW_PHONE}')->where('context', 'login_client')->orderByDesc('id')->first();
            echo $o ? $o->code : '';
        `);
        expect(code).toBeTruthy();
        await expect(page.getByText(code, { exact: true }).first()).toBeVisible();

        // Filling the full code auto-submits (one-time-code OTP pattern).
        await page.locator('#portal-otp-code').fill(code);

        await expect(page.locator('#portal-first-name')).toBeVisible({ timeout: 10000 });
        await page.locator('#portal-first-name').fill('علی');
        await page.locator('#portal-last-name').fill('محمدی');
        await page.locator('#portal-complete-signup').click();

        await expect(page).toHaveURL(/\/clients\/dashboard/, { timeout: 20000 });

        const state = php(bootstrap() + `
            $c = Modules\\Clients\\Entities\\Client::withoutGlobalScopes()->where('phone', '${PORTAL_NEW_PHONE}')->first();
            echo json_encode(['exists' => (bool) $c, 'name' => $c?->full_name, 'generated' => (bool) $c?->password_generated]);
        `);
        expect(JSON.parse(state)).toEqual({ exists: true, name: 'علی محمدی', generated: true });
    });
});
