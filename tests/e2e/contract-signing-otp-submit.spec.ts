import { test, expect, Page } from '@playwright/test';
import { execSync } from 'child_process';
import fs from 'fs';
import path from 'path';

const BASE_URL = process.env.APP_URL || 'http://crm-laravel.test';
const SLUG = 'kyc-sign-e2e';
const EMAIL = '09125550199@sub.crm';
const OUT_DIR = path.resolve(process.cwd(), 'storage/app/screenshots/contract-signing-wizard');

function runPhp(script: string): string {
    return execSync(`php ${script}`, { cwd: process.cwd(), encoding: 'utf8', stdio: ['ignore', 'pipe', 'pipe'] }).trim();
}

function setupFixture(): { tenant_id: number; user_id: number } {
    const out = runPhp('tests/e2e/support/setup-subaccount-kyc-contract.php');
    const lines = out.split(/\r?\n/).filter((l) => l.trim() !== '');
    return JSON.parse(lines[lines.length - 1]);
}

function latestContractId(tenantId: number): number {
    const state = JSON.parse(runPhp(`tests/e2e/support/contract-state.php ${tenantId}`));
    if (!state.contract?.id) throw new Error('No contract issued for tenant ' + tenantId);
    return state.contract.id;
}

function readLatestOtpCode(contractId: number): string {
    const code = runPhp(`tests/e2e/support/read-contract-otp.php ${contractId}`);
    if (!/^\d{4,8}$/.test(code)) throw new Error('Could not read OTP code: ' + code);
    return code;
}

async function drawSignatureOnCanvas(page: Page) {
    const canvas = page.locator('canvas').first();
    await expect(canvas).toBeVisible({ timeout: 15000 });
    const box = await canvas.boundingBox();
    if (!box) throw new Error('Canvas boundingBox is null');

    const startX = box.x + box.width * 0.2;
    const startY = box.y + box.height * 0.6;
    await page.mouse.move(startX, startY);
    await page.mouse.down();
    for (let i = 1; i <= 24; i++) {
        const x = startX + (box.width * 0.6 * i) / 24;
        const y = startY + Math.sin(i * 0.65) * 24 - (i * 0.8);
        await page.mouse.move(x, y, { steps: 2 });
    }
    await page.mouse.up();
    await page.waitForTimeout(250);
}

test.describe('Contract Signing Full E2E OTP Send + Finalize', () => {
    test('sends OTP, verifies it, finalizes the signing and captures desktop + mobile + certificate screenshots', async ({ page }) => {
        test.setTimeout(180000);
        fs.mkdirSync(OUT_DIR, { recursive: true });

        const fixture = setupFixture();

        await page.goto(
            `${BASE_URL}/${SLUG}/_e2e/login?email=${encodeURIComponent(EMAIL)}&redirect=${encodeURIComponent('/user/profile?active_tab=kyc')}`,
            { waitUntil: 'networkidle' }
        );
        await expect(page).not.toHaveURL(/\/login/i);

        // Submit the contract-only KYC stage to issue the contract.
        await page.getByRole('button', { name: 'درخواست ارتقا' }).click();
        const tierModal = page.getByRole('dialog').filter({ hasText: 'سطح ۳ — امضای قرارداد تکمیلی' });
        await expect(tierModal).toBeVisible();
        await tierModal.getByRole('button', { name: 'ارسال جهت بررسی' }).click();
        await expect(page.getByText(/مدارک شما با موفقیت ثبت شد/).first()).toBeVisible({ timeout: 20000 });

        // Open the signing wizard directly from the KYC CTA.
        await page.locator('a[data-kyc-sign-contract]').click();
        await page.waitForLoadState('networkidle');
        await expect(page.locator('label:has(input.ui-cb-input)')).toBeVisible({ timeout: 15000 });

        // Step 1: checkbox
        await page.setViewportSize({ width: 1280, height: 860 });
        await page.locator('label:has(input.ui-cb-input)').first().click();
        await page.locator('button[wire\\:click="completeCheckboxStep"]').click();

        // Step 2: hand signature
        await expect(page.locator('canvas').first()).toBeVisible({ timeout: 15000 });
        await drawSignatureOnCanvas(page);
        await page.locator('button').filter({ hasText: /ثبت امضا.*مرحله بعد/ }).first().click();

        // Step 3: OTP send + fill
        const sendBtn = page.locator('button[wire\\:click="sendOtpStep"]');
        await expect(sendBtn).toBeVisible({ timeout: 15000 });
        await sendBtn.click();

        const otpInputs = page.locator('input[inputmode="numeric"]');
        await expect(otpInputs).toHaveCount(5, { timeout: 20000 });
        const code = readLatestOtpCode(latestContractId(fixture.tenant_id));
        for (let i = 0; i < code.length; i++) {
            await otpInputs.nth(i).fill(code[i]);
        }
        await page.waitForTimeout(300);

        await page.screenshot({ path: path.join(OUT_DIR, 'wizard_step3_otp_sent_desktop.png') });

        await page.setViewportSize({ width: 390, height: 844 });
        await page.waitForTimeout(300);
        await page.screenshot({ path: path.join(OUT_DIR, 'wizard_step3_otp_sent_mobile.png') });

        // Finalize
        await page.setViewportSize({ width: 1280, height: 860 });
        await page.locator('button[wire\\:click="verifyOtpStep"]').click();
        await expect(page.getByText(/با موفقیت تأیید و امضا شد/)).toBeVisible({ timeout: 20000 });
        await page.waitForTimeout(300);
        await page.screenshot({ path: path.join(OUT_DIR, 'wizard_signed_profile_desktop.png') });

        await page.setViewportSize({ width: 390, height: 844 });
        await page.waitForTimeout(300);
        await page.screenshot({ path: path.join(OUT_DIR, 'wizard_signed_profile_mobile.png') });

        // Signed contract certificate & audit log
        const contractId = latestContractId(fixture.tenant_id);
        await page.setViewportSize({ width: 1360, height: 900 });
        await page.goto(`${BASE_URL}/${SLUG}/user/contracts/${contractId}/show`, { waitUntil: 'networkidle' });
        await page.getByText('گواهی و لاگ امضای الکترونیکی').first().click();
        await expect(page.getByText('خط زمانی لاگ').first()).toBeVisible({ timeout: 10000 });
        await page.waitForTimeout(400);
        await page.screenshot({ path: path.join(OUT_DIR, 'contract_signed_certificate_show.png'), fullPage: true });
    });
});
