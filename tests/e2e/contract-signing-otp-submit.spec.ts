import { test, expect, Page } from '@playwright/test';
import { execSync } from 'child_process';
import path from 'path';

const BASE_URL = process.env.APP_URL || 'http://crm-laravel.test';
const ADMIN_EMAIL = process.env.E2E_ADMIN_EMAIL || 'admin@admin.com';
const OUT_DIR = 'C:/Users/ASUS/.gemini/antigravity/brain/cd7ef149-3f71-4065-852a-ca51e79a15bc';

function readLatestOtpCode(): string {
    const out = execSync(
        'php "C:/Users/ASUS/.gemini/antigravity/brain/cd7ef149-3f71-4065-852a-ca51e79a15bc/scratch/read_latest_otp.php"',
        { cwd: 'c:/laragon/www/crm-laravel', encoding: 'utf8' }
    );
    const match = out.match(/(\d{4,8})\s*$/);
    if (!match) throw new Error('Could not extract OTP code from latest SmsMessage: ' + out);
    return match[1];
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

test.describe('Contract Signing Full E2E OTP Send + Finalize Simulation', () => {
    test('simulates OTP send, OTP entry, final submit, and captures desktop + mobile + certificate screenshots', async ({ page }) => {
        test.setTimeout(180000);

        // Reset CNT-SIGN-WIZARD-01 to active & clear cooldown so test is deterministic
        execSync('php "C:/Users/ASUS/.gemini/antigravity/brain/cd7ef149-3f71-4065-852a-ca51e79a15bc/scratch/seed_wizard_contract.php"', {
            cwd: 'c:/laragon/www/crm-laravel',
        });

        await page.goto(
            `${BASE_URL}/_e2e/login?email=${encodeURIComponent(ADMIN_EMAIL)}&redirect=${encodeURIComponent('/user/profile?active_tab=contracts')}`,
            { waitUntil: 'networkidle' }
        );
        await expect(page).not.toHaveURL(/\/login/);

        // Open contract #6 on Desktop
        await page.setViewportSize({ width: 1280, height: 860 });
        await page.goto(`${BASE_URL}/user/profile?active_tab=contracts`, { waitUntil: 'load' });
        await page.getByRole('button', { name: 'مطالعه و امضا' }).first().click();

        // Step 1: Checkbox
        await expect(page.getByText('مرحله اجباری')).toBeVisible({ timeout: 15000 });
        await page.locator('label:has(input.ui-cb-input)').first().click();
        await page.getByRole('button', { name: /تأیید و مرحله بعد/ }).click();

        // Step 2: Hand Signature
        await drawSignatureOnCanvas(page);
        await page.getByRole('button', { name: /ثبت امضای دستی و مرحله بعد/ }).click();

        // Step 3: Click "ارسال کد پیامکی" and wait for <x-ui.otp-input> boxes to appear
        const sendBtn = page.getByRole('button', { name: /ارسال کد پیامکی/ });
        await expect(sendBtn).toBeVisible({ timeout: 15000 });
        await sendBtn.click();

        const otpInputs = page.locator('input[inputmode="numeric"]');
        await expect(otpInputs.first()).toBeVisible({ timeout: 25000 });

        // Read actual OTP code from sms_messages and type into the 5-box <x-ui.otp-input>
        const code = readLatestOtpCode();
        for (let i = 0; i < code.length; i++) {
            await otpInputs.nth(i).fill(code[i]);
        }
        await page.waitForTimeout(300);

        // Screenshot Desktop: OTP sent + code filled + countdown timer + final submit button
        await page.screenshot({ path: path.join(OUT_DIR, 'wizard_step3_otp_sent_desktop.png') });

        // Screenshot Mobile (390x844) of the exact same live OTP-entered state!
        await page.setViewportSize({ width: 390, height: 844 });
        await page.waitForTimeout(300);
        await page.screenshot({ path: path.join(OUT_DIR, 'wizard_step3_otp_sent_mobile.png') });

        // Switch back to Desktop and SUBMIT the final signature!
        await page.setViewportSize({ width: 1280, height: 860 });
        await page.getByRole('button', { name: /تأیید کد و امضای نهایی/ }).click();

        // Wait for modal to close & success banner to appear
        await expect(page.getByText(/با موفقیت تأیید و امضا شد/)).toBeVisible({ timeout: 20000 });
        await page.waitForTimeout(300);
        await page.screenshot({ path: path.join(OUT_DIR, 'wizard_signed_profile_desktop.png') });

        // Mobile screenshot of signed state in profile
        await page.setViewportSize({ width: 390, height: 844 });
        await page.waitForTimeout(300);
        await page.screenshot({ path: path.join(OUT_DIR, 'wizard_signed_profile_mobile.png') });

        // Navigate to /user/contracts/6/show to capture the Electronic Signature Certificate & Audit Log timeline!
        await page.setViewportSize({ width: 1360, height: 900 });
        await page.goto(`${BASE_URL}/user/contracts/6/show`, { waitUntil: 'load' });
        await expect(page.getByText('گواهی و لاگ امضای الکترونیکی')).toBeVisible({ timeout: 15000 });
        await page.waitForTimeout(400);
        await page.screenshot({ path: path.join(OUT_DIR, 'contract_signed_certificate_show.png') });
    });
});
