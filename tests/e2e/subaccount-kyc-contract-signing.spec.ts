import { test, expect, Page } from '@playwright/test';
import { execSync } from 'child_process';
import fs from 'fs';
import path from 'path';

const BASE_URL = process.env.APP_URL || 'http://crm-laravel.test';
const SLUG = 'kyc-sign-e2e';
const EMAIL = '09125550199@sub.crm';
const SCREENSHOT_DIR = path.resolve(process.cwd(), 'storage/app/screenshots/kyc-contract-signing');

type Fixture = {
    tenant_id: number;
    sub_account_id: number;
    user_id: number;
    subdomain: string;
    email: string;
    mobile: string;
    template_id: number;
    tier: number;
};

type ContractState = {
    contract: {
        id: number;
        contract_number: string;
        status: string;
        template_id: number;
        signed_at: string | null;
        tenant_id: number;
        user_id: number;
        meta: Record<string, any> | null;
        has_signature_file: boolean;
    } | null;
    logs: string[];
    otp_verified: boolean;
    submission: { id: number; tier: number; status: string; contract_id: number | null } | null;
};

function runPhp(script: string): string {
    return execSync(`php ${script}`, {
        cwd: process.cwd(),
        encoding: 'utf8',
        stdio: ['ignore', 'pipe', 'pipe'],
    }).trim();
}

function setupFixture(): Fixture {
    const out = runPhp('tests/e2e/support/setup-subaccount-kyc-contract.php');
    const lines = out.split(/\r?\n/).filter((line) => line.trim() !== '');
    return JSON.parse(lines[lines.length - 1]) as Fixture;
}

let fixture: Fixture;

function getContractState(tenantId = fixture.tenant_id): ContractState {
    return JSON.parse(runPhp(`tests/e2e/support/contract-state.php ${tenantId}`)) as ContractState;
}

function readLatestOtp(contractId: number): string {
    return runPhp(`tests/e2e/support/read-contract-otp.php ${contractId}`);
}

async function loginTenant(page: Page): Promise<void> {
    const loginUrl = `${BASE_URL}/${SLUG}/_e2e/login?email=${encodeURIComponent(EMAIL)}&redirect=${encodeURIComponent('/user/profile?active_tab=kyc')}`;
    await page.goto(loginUrl, { waitUntil: 'networkidle' });
    await expect(page).not.toHaveURL(/\/login/i);
    await expect(page.getByText('احراز هویت سامانه').first()).toBeVisible({ timeout: 15000 });
}

async function submitContractOnlyTier(page: Page): Promise<void> {
    const upgradeButton = page.getByRole('button', { name: 'درخواست ارتقا' });
    await expect(upgradeButton).toHaveCount(1, { timeout: 15000 });
    await upgradeButton.click();

    const modal = page.getByRole('dialog').filter({ hasText: 'سطح ۳ — امضای قرارداد تکمیلی' });
    await expect(modal).toBeVisible({ timeout: 15000 });
    await modal.getByRole('button', { name: 'ارسال جهت بررسی' }).click();

    await expect(page.getByText(/مدارک شما با موفقیت ثبت شد/).first()).toBeVisible({ timeout: 20000 });
}

async function drawSignatureOnCanvas(page: Page): Promise<void> {
    const canvas = page.locator('canvas').first();
    await expect(canvas).toBeVisible({ timeout: 15000 });
    const box = await canvas.boundingBox();
    if (!box) {
        throw new Error('Signature canvas bounding box is null');
    }

    const startX = box.x + box.width * 0.18;
    const startY = box.y + box.height * 0.62;
    await page.mouse.move(startX, startY);
    await page.mouse.down();
    for (let i = 1; i <= 28; i++) {
        const x = startX + (box.width * 0.64 * i) / 28;
        const y = startY + Math.sin(i * 0.6) * 22 - i * 0.8;
        await page.mouse.move(x, y, { steps: 2 });
    }
    await page.mouse.up();
    await page.waitForTimeout(250);
}

async function ensureScreenshotDir(): Promise<void> {
    fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });
}

test.describe('Sub-account KYC contract — checkbox + hand signature + OTP', () => {
    test.skip(({ isMobile }) => isMobile === true, 'Desktop wizard coverage (mobile layout is covered by the shared panel component tests).');

    test.beforeEach(() => {
        fixture = setupFixture();
        ensureScreenshotDir();
    });

    test('smoke: sign contract CTA opens the signing wizard (not the onboarding tour) and contract pages stay reachable', async ({ page }) => {
        test.setTimeout(120000);
        await page.setViewportSize({ width: 1366, height: 900 });

        await loginTenant(page);
        await submitContractOnlyTier(page);

        // Contract issued by the KYC workflow and CTA points to the signing wizard.
        const state = getContractState();
        expect(state.contract).not.toBeNull();
        expect(state.contract!.status).toBe('active');
        expect(state.contract!.template_id).toBe(fixture.template_id);

        const signLink = page.locator('a[data-kyc-sign-contract]');
        await expect(signLink).toBeVisible({ timeout: 15000 });
        const href = await signLink.getAttribute('href');
        expect(href).toContain('active_tab=contracts');
        expect(href).toContain(`sign_contract=${state.contract!.id}`);

        // Regression for the reported bug: clicking the CTA used to be blocked by
        // EnforceTenantQuotaMiddleware (tenant has no contractforge module) and
        // redirected to /user/dashboard (the onboarding tour).
        await signLink.click();
        await page.waitForLoadState('networkidle');
        expect(page.url()).toContain('/user/profile');
        expect(page.url()).toContain('active_tab=contracts');
        expect(page.url()).toContain(`sign_contract=${state.contract!.id}`);
        expect(page.url()).not.toMatch(/\/user\/dashboard/);

        // The signing modal opens directly on step 1 with all three steps in the stepper.
        await expect(page.locator('label:has(input.ui-cb-input)')).toBeVisible({ timeout: 15000 });
        await expect(page.getByText('مطالعه و پذیرش مفاد').first()).toBeVisible();
        await expect(page.getByText('امضای دستی دیجیتال').first()).toBeVisible();
        await expect(page.getByText('تأیید پیامکی (OTP)').first()).toBeVisible();

        // Contract show page is no longer blocked for KYC-only tenants.
        const showResponse = await page.goto(`${BASE_URL}/${SLUG}/user/contracts/${state.contract!.id}/show`, { waitUntil: 'networkidle' });
        expect(showResponse?.status()).toBe(200);
        expect(page.url()).toContain(`/user/contracts/${state.contract!.id}/show`);
        await expect(page.getByText(`قرارداد شماره`).first()).toBeVisible();
    });

    test('e2e: signs the KYC contract with checkbox, hand-drawn signature and SMS OTP', async ({ page }) => {
        test.setTimeout(180000);
        await page.setViewportSize({ width: 1366, height: 900 });

        await loginTenant(page);
        await submitContractOnlyTier(page);

        const issued = getContractState();
        expect(issued.contract).not.toBeNull();
        const contractId = issued.contract!.id;

        await page.screenshot({ path: path.join(SCREENSHOT_DIR, '01-kyc-contract-required.png') });

        // Clicking the KYC CTA opens the signing wizard directly on this contract.
        await page.locator('a[data-kyc-sign-contract]').click();
        await page.waitForLoadState('networkidle');
        expect(page.url()).not.toMatch(/\/user\/dashboard/);
        await expect(page.locator('label:has(input.ui-cb-input)')).toBeVisible({ timeout: 15000 });

        // ---------- Step 1: checkbox ----------
        await page.locator('label:has(input.ui-cb-input)').first().click();
        await page.waitForTimeout(400);
        const nextButton = page.locator('button[wire\\:click="completeCheckboxStep"]');
        await expect(nextButton).toBeEnabled({ timeout: 10000 });
        await page.screenshot({ path: path.join(SCREENSHOT_DIR, '02-sign-step1-checkbox.png') });
        await nextButton.click();

        // ---------- Step 2: hand-drawn signature ----------
        await expect(page.locator('canvas').first()).toBeVisible({ timeout: 15000 });
        await drawSignatureOnCanvas(page);
        await page.waitForTimeout(300);
        const signatureButton = page.locator('button').filter({ hasText: /ثبت امضا.*مرحله بعد/ }).first();
        await expect(signatureButton).toBeEnabled({ timeout: 10000 });
        await page.screenshot({ path: path.join(SCREENSHOT_DIR, '03-sign-step2-hand-signature.png') });
        await signatureButton.click();

        // ---------- Step 3: SMS OTP ----------
        const sendOtpButton = page.locator('button[wire\\:click="sendOtpStep"]');
        await expect(sendOtpButton).toBeVisible({ timeout: 15000 });
        await sendOtpButton.click();

        const otpInputs = page.locator('input[inputmode="numeric"]');
        await expect(otpInputs).toHaveCount(5, { timeout: 15000 });

        const otpCode = readLatestOtp(contractId);
        expect(otpCode).toMatch(/^\d{5}$/);
        for (let i = 0; i < otpCode.length; i++) {
            await otpInputs.nth(i).fill(otpCode[i]);
        }
        await page.waitForTimeout(500);
        await page.screenshot({ path: path.join(SCREENSHOT_DIR, '04-sign-step3-otp-filled.png') });

        const verifyButton = page.locator('button[wire\\:click="verifyOtpStep"]');
        await expect(verifyButton).toBeVisible({ timeout: 10000 });
        await verifyButton.click();

        // ---------- Signed state ----------
        await expect(page.getByText(/با موفقیت تأیید و امضا شد/)).toBeVisible({ timeout: 20000 });
        await page.waitForTimeout(500);
        await page.screenshot({ path: path.join(SCREENSHOT_DIR, '05-contract-signed-success.png') });

        const signed = getContractState();
        expect(signed.contract).not.toBeNull();
        expect(signed.contract!.status).toBe('signed');
        expect(signed.contract!.signed_at).not.toBeNull();
        expect(signed.contract!.has_signature_file).toBe(true);
        expect(signed.contract!.meta?.methods_completed).toEqual(['checkbox', 'hand_signature', 'otp']);
        expect(signed.contract!.meta?.steps_order_applied).toEqual(['checkbox', 'hand_signature', 'otp']);
        expect(signed.contract!.meta?.otp_verified).toBe(true);
        expect(signed.contract!.meta?.checkbox_accepted).toBe(true);
        expect(signed.contract!.meta?.signed_by_user_id).toBe(fixture.user_id);
        expect(signed.otp_verified).toBe(true);
        expect(signed.submission?.contract_id).toBe(contractId);
        expect(signed.logs).toEqual(expect.arrayContaining([
            'modal_opened',
            'checkbox_accepted',
            'hand_signature_saved',
            'otp_sent',
            'otp_verified',
            'contract_signed',
        ]));

        // ---------- Contract certificate / audit timeline ----------
        await page.goto(`${BASE_URL}/${SLUG}/user/contracts/${contractId}/show`, { waitUntil: 'networkidle' });
        await expect(page).toHaveURL(new RegExp(`/user/contracts/${contractId}/show`));
        await expect(page.getByText('قرارداد احراز هویت زیرمجموعه').first()).toBeVisible();

        await page.getByText('گواهی و لاگ امضای الکترونیکی').first().click();
        await expect(page.getByText('خط زمانی لاگ').first()).toBeVisible({ timeout: 10000 });
        await expect(page.getByText('تأیید پیامکی OTP').first()).toBeVisible();
        await expect(page.getByText('امضا شده').first()).toBeVisible();
        await page.waitForTimeout(400);
        await page.screenshot({ path: path.join(SCREENSHOT_DIR, '06-signed-contract-certificate.png'), fullPage: true });

        // ---------- KYC tab reflects the signed contract ----------
        await page.goto(`${BASE_URL}/${SLUG}/user/profile?active_tab=kyc`, { waitUntil: 'networkidle' });
        await expect(page.getByText('امضا شده').first()).toBeVisible({ timeout: 15000 });
        await page.screenshot({ path: path.join(SCREENSHOT_DIR, '07-kyc-tab-contract-signed.png') });
    });
});
