import { test, expect, Page } from '@playwright/test';
import path from 'path';

const BASE_URL = process.env.APP_URL || 'http://crm-laravel.test';
const ADMIN_EMAIL = process.env.E2E_ADMIN_EMAIL || 'admin@admin.com';
const OUT_DIR = 'C:/Users/ASUS/.gemini/antigravity/brain/cd7ef149-3f71-4065-852a-ca51e79a15bc';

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

async function captureAllStepsForViewport(
    page: Page,
    suffix: 'desktop' | 'mobile',
    viewport: { width: number; height: number }
) {
    await page.setViewportSize(viewport);
    await page.goto(`${BASE_URL}/user/profile?active_tab=contracts`, { waitUntil: 'load' });

    // Open CNT-SIGN-WIZARD-01 (contract #6)
    await page.getByRole('button', { name: 'مطالعه و امضا' }).first().click();

    // STEP 1: Checkbox
    await expect(page.getByText('مرحله اجباری')).toBeVisible({ timeout: 15000 });
    await page.waitForTimeout(400);
    await page.screenshot({ path: path.join(OUT_DIR, `wizard_step1_checkbox_${suffix}.png`) });

    // Check the checkbox & advance to Step 2
    await page.locator('label:has(input.ui-cb-input)').first().click();
    await page.getByRole('button', { name: /تأیید و مرحله بعد/ }).click();

    // STEP 2: Hand Signature Canvas
    await expect(page.locator('canvas').first()).toBeVisible({ timeout: 15000 });
    await page.waitForTimeout(300);
    await drawSignatureOnCanvas(page);
    await page.screenshot({ path: path.join(OUT_DIR, `wizard_step2_canvas_${suffix}.png`) });

    // Submit hand signature & advance to Step 3
    await page.getByRole('button', { name: /ثبت امضای دستی و مرحله بعد/ }).click();

    // STEP 3: SMS OTP
    await expect(page.getByRole('button', { name: /ارسال کد پیامکی/ })).toBeVisible({ timeout: 15000 });
    // Trigger OTP send on desktop (on mobile it may hit cooldown if <60s, both states are useful; wait briefly)
    if (suffix === 'desktop') {
        await page.getByRole('button', { name: /ارسال کد پیامکی/ }).click();
        await page.waitForTimeout(1200);
    } else {
        await page.waitForTimeout(500);
    }
    await page.screenshot({ path: path.join(OUT_DIR, `wizard_step3_otp_${suffix}.png`) });

    // Close modal cleanly
    await page.locator('button[title="بستن"]').first().click();
}

test.describe('Contract Signing 3-Step Wizard Visual Capture', () => {
    test('captures fixed settings + all 3 signing steps on desktop and mobile', async ({ page }) => {
        test.setTimeout(180000);

        // Login as admin
        await page.goto(
            `${BASE_URL}/_e2e/login?email=${encodeURIComponent(ADMIN_EMAIL)}&redirect=${encodeURIComponent('/user/contracts/settings')}`,
            { waitUntil: 'networkidle' }
        );
        await expect(page).not.toHaveURL(/\/login/);

        // 1. Capture fixed settings page (scroll to signing card)
        await page.setViewportSize({ width: 1440, height: 960 });
        await page.goto(`${BASE_URL}/user/contracts/settings`, { waitUntil: 'load' });
        const signingSection = page.locator('#signingStepsSortable');
        await expect(signingSection).toBeVisible();
        await signingSection.scrollIntoViewIfNeeded();
        await page.waitForTimeout(350);
        await page.screenshot({ path: path.join(OUT_DIR, 'signing_settings_fixed.png') });

        // 2. Capture all 3 steps on Desktop (1280x860)
        await captureAllStepsForViewport(page, 'desktop', { width: 1280, height: 860 });

        // 3. Capture all 3 steps on Mobile (390x844)
        await captureAllStepsForViewport(page, 'mobile', { width: 390, height: 844 });
    });
});
