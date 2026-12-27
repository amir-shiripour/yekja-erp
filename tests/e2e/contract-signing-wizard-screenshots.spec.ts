import { test, expect, Page } from '@playwright/test';
import { execSync } from 'child_process';
import fs from 'fs';
import path from 'path';

const BASE_URL = process.env.APP_URL || 'http://crm-laravel.test';
const ADMIN_EMAIL = process.env.E2E_ADMIN_EMAIL || 'admin@yekja.local';
const SLUG = 'kyc-sign-e2e';
const TENANT_EMAIL = '09125550199@sub.crm';
const OUT_DIR = path.resolve(process.cwd(), 'storage/app/screenshots/contract-signing-wizard');

function runPhp(script: string): string {
    return execSync(`php ${script}`, { cwd: process.cwd(), encoding: 'utf8', stdio: ['ignore', 'pipe', 'pipe'] }).trim();
}

function setupFixture(): void {
    runPhp('tests/e2e/support/setup-subaccount-kyc-contract.php');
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

test.describe('Contract Signing 3-Step Wizard Visual Capture', () => {
    test('captures settings + all 3 signing steps on desktop and mobile', async ({ page, browser }) => {
        test.setTimeout(180000);
        fs.mkdirSync(OUT_DIR, { recursive: true });
        setupFixture();

        // 1) Admin: tenant-level signing settings page
        await page.setViewportSize({ width: 1440, height: 960 });
        await page.goto(
            `${BASE_URL}/_e2e/login?email=${encodeURIComponent(ADMIN_EMAIL)}&redirect=${encodeURIComponent('/user/contracts/settings')}`,
            { waitUntil: 'networkidle' }
        );
        await expect(page).not.toHaveURL(/\/login/i);
        await page.goto(`${BASE_URL}/user/contracts/settings`, { waitUntil: 'networkidle' });
        // The settings page splits numbering and signing into two tabs.
        await page.getByText('امضا و تأیید', { exact: true }).click();
        const signingSection = page.locator('#signingStepsSortable');
        await expect(signingSection).toBeVisible({ timeout: 10000 });
        await signingSection.scrollIntoViewIfNeeded();
        await page.waitForTimeout(350);
        await page.screenshot({ path: path.join(OUT_DIR, 'signing_settings_fixed.png') });

        // 2) Tenant: issue the KYC contract and walk through the 3-step wizard
        const tenantContext = await browser.newContext();
        const tenantPage = await tenantContext.newPage();
        try {
            await tenantPage.setViewportSize({ width: 1280, height: 860 });
            await tenantPage.goto(
                `${BASE_URL}/${SLUG}/_e2e/login?email=${encodeURIComponent(TENANT_EMAIL)}&redirect=${encodeURIComponent('/user/profile?active_tab=kyc')}`,
                { waitUntil: 'networkidle' }
            );
            await tenantPage.getByRole('button', { name: 'درخواست ارتقا' }).click();
            const tierModal = tenantPage.getByRole('dialog').filter({ hasText: 'سطح ۳ — امضای قرارداد تکمیلی' });
            await expect(tierModal).toBeVisible();
            await tierModal.getByRole('button', { name: 'ارسال جهت بررسی' }).click();
            await expect(tenantPage.getByText(/مدارک شما با موفقیت ثبت شد/).first()).toBeVisible({ timeout: 20000 });

            await tenantPage.locator('a[data-kyc-sign-contract]').click();
            await tenantPage.waitForLoadState('networkidle');
            await expect(tenantPage.locator('label:has(input.ui-cb-input)')).toBeVisible({ timeout: 15000 });

            // Step 1
            await tenantPage.waitForTimeout(400);
            await tenantPage.screenshot({ path: path.join(OUT_DIR, 'wizard_step1_checkbox_desktop.png') });

            // Step 2
            await tenantPage.locator('label:has(input.ui-cb-input)').first().click();
            await tenantPage.locator('button[wire\\:click="completeCheckboxStep"]').click();
            await expect(tenantPage.locator('canvas').first()).toBeVisible({ timeout: 15000 });
            await drawSignatureOnCanvas(tenantPage);
            await tenantPage.waitForTimeout(250);
            await tenantPage.screenshot({ path: path.join(OUT_DIR, 'wizard_step2_canvas_desktop.png') });

            // Step 3
            await tenantPage.locator('button').filter({ hasText: /ثبت امضا.*مرحله بعد/ }).first().click();
            const sendBtn = tenantPage.locator('button[wire\\:click="sendOtpStep"]');
            await expect(sendBtn).toBeVisible({ timeout: 15000 });
            await sendBtn.click();
            await expect(tenantPage.locator('input[inputmode="numeric"]')).toHaveCount(5, { timeout: 20000 });
            await tenantPage.waitForTimeout(300);
            await tenantPage.screenshot({ path: path.join(OUT_DIR, 'wizard_step3_otp_desktop.png') });

            await tenantPage.setViewportSize({ width: 390, height: 844 });
            await tenantPage.waitForTimeout(300);
            await tenantPage.screenshot({ path: path.join(OUT_DIR, 'wizard_step3_otp_mobile.png') });

            await tenantPage.locator('button[title="بستن"]').first().click();
        } finally {
            await tenantContext.close();
        }
    });
});
