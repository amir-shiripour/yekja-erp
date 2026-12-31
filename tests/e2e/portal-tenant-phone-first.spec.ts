import { test, expect } from '@playwright/test';
import { execFileSync } from 'child_process';

/**
 * Tenant-themed portal login (`/{tenant}/clients/login`, tenant-landing theme).
 *
 * The visitor always enters a phone number first with no email prompt. Whether
 * a registered account can choose between password and OTP is controlled by the
 * tenant's `auth.mode` setting (both | password | otp); an account with a
 * generated password can only use OTP.
 */
const TENANT = 'demo-clinic';
const LOGIN_URL = `http://crm-laravel.test/${TENANT}/clients/login`;
const PASS_PHONE = '09125551001';
const GEN_PHONE = '09125551002';
const NEW_PHONE = '09125551003';
const CUSTOM_PHONE = '09125551004';
const PASS = 'E2ePortalTenant@123';

function php(code: string): string {
    return execFileSync('php', ['-r', code], { cwd: process.cwd(), encoding: 'utf8' }).trim();
}

const boot = "require 'vendor/autoload.php'; $a=require 'bootstrap/app.php'; $a->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); ";

function upsertClient(phone: string, generated: boolean): number {
    return parseInt(php(boot + `
        $c = Modules\\Clients\\Entities\\Client::withTrashed()->where('phone', '${phone}')->where('tenant_id', 744)->first();
        if (!$c) { $c = new Modules\\Clients\\Entities\\Client(); $c->username = 'e2e_' . '${phone}'; $c->full_name = 'E2E'; $c->tenant_id = 744; }
        $c->phone = '${phone}';
        $c->password = Illuminate\\Support\\Facades\\Hash::make('${PASS}');
        $c->password_generated = ${generated ? 'true' : 'false'};
        if (method_exists($c, 'trashed') && $c->trashed()) { $c->deleted_at = null; }
        $c->save();
        echo $c->id;
    `), 10);
}

function cleanup(): void {
    php(boot + `
        Modules\\Clients\\Entities\\Client::withTrashed()->whereIn('phone', ['${PASS_PHONE}', '${GEN_PHONE}', '${NEW_PHONE}', '${CUSTOM_PHONE}'])->where('tenant_id', 744)->forceDelete();
        Illuminate\\Support\\Facades\\DB::table('sms_otps')->whereIn('phone', ['${PASS_PHONE}', '${GEN_PHONE}', '${NEW_PHONE}', '${CUSTOM_PHONE}'])->delete();
    `);
}

function setMode(mode: string): void {
    php(boot + `
        $t = App\\Models\\Tenant::find(744);
        app(App\\Tenancy\\TenantManager::class)->setTenant($t);
        Modules\\Clients\\Entities\\ClientSetting::setValue('auth.mode', '${mode}');
        Modules\\Clients\\Entities\\ClientSetting::forgetKeys();
    `);
}

let savedMode: string | null = null;

test.describe('Tenant portal: phone-first login controlled by auth.mode', () => {
    test.skip(({ isMobile }) => isMobile, 'Desktop layout covers these flows');

    test.beforeAll(() => {
        savedMode = php(boot + `
            $t = App\\Models\\Tenant::find(744);
            app(App\\Tenancy\\TenantManager::class)->setTenant($t);
            echo Modules\\Clients\\Entities\\ClientSetting::getValue('auth.mode', 'both');
        `) || 'both';
        cleanup();
        upsertClient(PASS_PHONE, false);
        upsertClient(GEN_PHONE, true);
    });

    test.afterAll(() => {
        if (savedMode) setMode(savedMode);
        cleanup();
    });

    test('smoke: phone-first with no email, then method choice in both mode', async ({ page }) => {
        setMode('both');
        await page.goto(LOGIN_URL, { waitUntil: 'domcontentloaded' });

        await expect(page.locator('#portal-identifier')).toBeVisible();
        await expect(page.locator('input[type="email"]')).toHaveCount(0);
        await expect(page.getByText('ورود با رمز', { exact: true })).toBeHidden();

        await page.locator('#portal-identifier').fill(PASS_PHONE);
        await page.locator('#portal-continue').click();

        await expect(page.locator('#portal-method-otp')).toBeVisible({ timeout: 10000 });
        await expect(page.locator('#portal-method-password')).toBeVisible();

        await page.locator('#portal-method-password').click();
        await expect(page.locator('#portal-password')).toBeVisible();
        await page.locator('#portal-password').fill(PASS);
        await page.locator('form[action$="/clients/login"] button[type="submit"]').first().click();
        await expect(page).toHaveURL(/\/clients\/dashboard/, { timeout: 20000 });
    });

    test('regression: auth.mode=otp offers only OTP, no password option', async ({ page }) => {
        setMode('otp');
        await page.goto(LOGIN_URL, { waitUntil: 'domcontentloaded' });

        await page.locator('#portal-identifier').fill(PASS_PHONE);
        await page.locator('#portal-continue').click();

        await expect(page.locator('#portal-otp-code')).toBeVisible({ timeout: 10000 });
        await expect(page.locator('#portal-method-password')).toBeHidden();
        await expect(page.locator('#portal-switch-password')).toBeHidden();
    });

    test('regression: generated-password account goes straight to OTP in both mode', async ({ page }) => {
        setMode('both');
        await page.goto(LOGIN_URL, { waitUntil: 'domcontentloaded' });

        await page.locator('#portal-identifier').fill(GEN_PHONE);
        await page.locator('#portal-continue').click();

        await expect(page.locator('#portal-otp-code')).toBeVisible({ timeout: 10000 });
        await expect(page.locator('#portal-method-password')).toBeHidden();
    });

    test('signup: unregistered phone gets OTP, then name & surname form creates account', async ({ page }) => {
        setMode('both');
        await page.goto(LOGIN_URL, { waitUntil: 'domcontentloaded' });

        await page.locator('#portal-identifier').fill(NEW_PHONE);
        await page.locator('#portal-continue').click();

        // New number goes straight to the square-slot OTP, no method choice, no email,
        // and never a "ارسال کد پیامکی" button (OTP is auto-sent in signup mode).
        await expect(page.locator('#portal-otp-code')).toBeVisible({ timeout: 10000 });
        await expect(page.locator('#portal-otp-code')).toHaveAttribute('autocomplete', 'one-time-code');
        await expect(page.locator('.auth-otp-slot')).toHaveCount(5);
        await expect(page.locator('#portal-method-password')).toBeHidden();
        await expect(page.locator('input[type="email"]')).toHaveCount(0);
        await expect(page.getByRole('button', { name: 'ارسال کد پیامکی' })).toHaveCount(0);

        // Local random OTP is displayed as a dev hint exactly like yekja-website;
        // it appears only after the send request succeeds.
        await expect(page.getByText('کد تست (فقط محیط توسعه):', { exact: false })).toBeVisible({ timeout: 10000 });

        const code = php(boot + `
            $o = Illuminate\\Support\\Facades\\DB::table('sms_otps')->where('phone', '${NEW_PHONE}')->where('context', 'login_client')->orderByDesc('id')->first();
            echo $o ? $o->code : '';
        `).trim();
        expect(code, 'local OTP should be available').toBeTruthy();
        await expect(page.getByText(code, { exact: true }).first()).toBeVisible();

        // When the resend countdown ends, "ارسال مجدد کد" uses the primary color.
        await page.evaluate(() => {
            const root = document.querySelector('[x-data^="clientPortalLogin"]');
            if (root && (window as any).Alpine) {
                (window as any).Alpine.$data(root).otp.resendRemaining = 0;
            }
        });
        const resend = page.getByRole('button', { name: 'ارسال مجدد کد' });
        await expect(resend).toBeVisible();
        await expect(resend).toBeEnabled();
        await expect(resend).toHaveClass(/bg-\[var\(--portal-primary/);

        // Filling the full code auto-submits (one-time-code OTP pattern).
        await page.locator('#portal-otp-code').fill(code);

        await expect(page.locator('#portal-first-name')).toBeVisible({ timeout: 10000 });
        await expect(page.locator('#portal-last-name')).toBeVisible();
        await expect(page.getByText('برای ساخت حساب، نام و نام خانوادگی خود را وارد کنید.', { exact: true })).toBeVisible();

        await page.locator('#portal-first-name').fill('علی');
        await page.locator('#portal-last-name').fill('محمدی');
        await page.locator('#portal-complete-signup').click();

        await expect(page).toHaveURL(/\/clients\/dashboard/, { timeout: 20000 });

        const state = php(boot + `
            $c = Modules\\Clients\\Entities\\Client::withoutGlobalScopes()->where('phone', '${NEW_PHONE}')->where('tenant_id', 744)->first();
            echo json_encode(['exists' => (bool) $c, 'name' => $c?->full_name, 'generated' => (bool) $c?->password_generated]);
        `);
        expect(JSON.parse(state)).toEqual({ exists: true, name: 'علی محمدی', generated: true });
    });

    test('signup: tenant custom fields (national code + custom) are collected in the OTP profile step', async ({ page }) => {
        setMode('both');

        // Enable national_code + a custom field for public registration on tenant 744
        // and keep the original schema to restore it afterwards.
        const configured = php(boot + `
            $form = Illuminate\\Support\\Facades\\DB::table('client_forms')
                ->where('tenant_id', 744)->where('is_active', 1)->orderBy('id')->first();
            if (!$form) { echo 'NOFORM'; exit; }
            $schema = json_decode($form->schema, true) ?: ['fields' => []];
            $fields = $schema['fields'] ?? [];
            $found = false;
            foreach ($fields as &$f) {
                if (($f['id'] ?? null) === 'national_code') {
                    $f['show_in_registration'] = true;
                    $f['required'] = true;
                    $found = true;
                }
            }
            unset($f);
            if (!$found) {
                $fields[] = ['id' => 'national_code', 'type' => 'text', 'label' => 'کد ملی', 'required' => true, 'show_in_registration' => true, 'is_system' => true];
            }
            $fields = array_values(array_filter($fields, fn ($f) => ($f['id'] ?? null) !== 'job_title'));
            $fields[] = ['id' => 'job_title', 'type' => 'text', 'label' => 'عنوان شغلی', 'required' => true, 'show_in_registration' => true];
            $schema['fields'] = $fields;
            Illuminate\\Support\\Facades\\DB::table('client_forms')->where('id', $form->id)->update([
                'schema' => json_encode($schema, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);
            echo $form->id . '|' . base64_encode($form->schema);
        `);
        const [formId, originalSchemaB64] = configured.split('|');

        try {
            await page.goto(LOGIN_URL, { waitUntil: 'domcontentloaded' });

            await page.locator('#portal-identifier').fill(CUSTOM_PHONE);
            await page.locator('#portal-continue').click();

            await expect(page.locator('#portal-otp-code')).toBeVisible({ timeout: 10000 });
            await expect(page.getByText('کد تست (فقط محیط توسعه):', { exact: false })).toBeVisible({ timeout: 10000 });

            const code = php(boot + `
                $o = Illuminate\\Support\\Facades\\DB::table('sms_otps')->where('phone', '${CUSTOM_PHONE}')->where('context', 'login_client')->orderByDesc('id')->first();
                echo $o ? $o->code : '';
            `).trim();
            expect(code).toBeTruthy();

            await page.locator('#portal-otp-code').fill(code);

            // Profile step must show the current tenant's registration fields.
            await expect(page.locator('#portal-first-name')).toBeVisible({ timeout: 10000 });
            await expect(page.locator('[name="national_code"]')).toBeVisible();
            await expect(page.locator('[name="job_title"]')).toBeVisible();
            await expect(page.locator('label[for="portal-first-name"]')).toHaveText('نام');
            await expect(page.getByText('کد ملی')).toBeVisible();
            await expect(page.getByText('عنوان شغلی')).toBeVisible();

            await page.locator('#portal-first-name').fill('سارا');
            await page.locator('#portal-last-name').fill('احمدی');
            // Persian digits in national code must be accepted and normalized.
            await page.locator('[name="national_code"]').fill('۰۰۱۲۳۴۵۶۸۱');
            await page.locator('[name="job_title"]').fill('طراح');
            await page.locator('#portal-complete-signup').click();

            await expect(page).toHaveURL(/\/clients\/dashboard/, { timeout: 20000 });

            const state = php(boot + `
                $c = Modules\\Clients\\Entities\\Client::withoutGlobalScopes()->where('phone', '${CUSTOM_PHONE}')->where('tenant_id', 744)->first();
                echo json_encode([
                    'exists' => (bool) $c,
                    'name' => $c?->full_name,
                    'national_code' => $c?->national_code,
                    'job_title' => $c?->meta['job_title'] ?? null,
                    'tenant_id' => $c ? (int) $c->tenant_id : null,
                ]);
            `);
            expect(JSON.parse(state)).toEqual({
                exists: true,
                name: 'سارا احمدی',
                national_code: '0012345681',
                job_title: 'طراح',
                tenant_id: 744,
            });
        } finally {
            if (formId && originalSchemaB64) {
                php(boot + `
                    Illuminate\\Support\\Facades\\DB::table('client_forms')->where('id', ${parseInt(formId, 10)})
                        ->update(['schema' => base64_decode('${originalSchemaB64}'), 'updated_at' => now()]);
                `);
            }
            cleanup();
        }
    });
});
