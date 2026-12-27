import { test, expect, BrowserContext, Page } from '@playwright/test';
import { execSync } from 'child_process';

const BASE_URL = process.env.APP_URL || 'http://crm-laravel.test';
const TENANT_SLUG = process.env.E2E_TENANT_SLUG || 'demo';
const TENANT_EMAIL = process.env.E2E_TENANT_EMAIL || 'tenant-admin@yekja.local';
const RESELLER_EMAIL = process.env.E2E_RESELLER_EMAIL || 'reseller@yekja.local';

// A valid 1x1 PNG accepted by Laravel's real MIME check (finfo).
const PNG_FILE = {
    name: 'document.png',
    mimeType: 'image/png',
    buffer: Buffer.from(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
        'base64'
    ),
};

async function loginCentral(context: BrowserContext, email: string, redirectPath: string): Promise<Page> {
    const page = await context.newPage();
    await page.goto(
        `${BASE_URL}/_e2e/login?email=${encodeURIComponent(email)}&redirect=${encodeURIComponent(redirectPath)}`,
        { waitUntil: 'domcontentloaded' }
    );
    await expect(page).not.toHaveURL(/\/login/i);
    return page;
}

async function loginTenant(context: BrowserContext, email: string, redirectPath: string): Promise<Page> {
    const page = await context.newPage();
    // Tenant workspace sessions use their own cookie; the E2E login route must be
    // called inside the tenant-prefixed path so the tenant session is authenticated.
    await page.goto(
        `${BASE_URL}/${TENANT_SLUG}/_e2e/login?email=${encodeURIComponent(email)}&redirect=${encodeURIComponent(redirectPath)}`,
        { waitUntil: 'domcontentloaded' }
    );
    await expect(page).toHaveURL(new RegExp(`/${TENANT_SLUG}/user/profile`, 'i'));
    return page;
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

async function signLatestPendingContract(page: Page): Promise<void> {
    await page.goto(`${BASE_URL}/${TENANT_SLUG}/user/profile?active_tab=contracts`, { waitUntil: 'domcontentloaded' });
    await expect(page.getByText('قراردادهای من').first()).toBeVisible();

    const signableCard = page.getByRole('button', { name: /مطالعه و امضا/ }).first();
    await expect(signableCard).toBeVisible({ timeout: 15000 });
    await signableCard.click();

    await expect(page.getByText('مرحله اجباری')).toBeVisible({ timeout: 15000 });
    await page.locator('label:has(input.ui-cb-input)').first().click();

    const nextButton = page.getByRole('button', { name: /تأیید و مرحله بعد/ });
    await expect(nextButton).toBeEnabled();
    await nextButton.click();

    await drawSignatureOnCanvas(page);

    const finalizeButton = page.getByRole('button', { name: /ثبت امضا و نهایی‌سازی قرارداد/ });
    await expect(finalizeButton).toBeEnabled();
    await finalizeButton.click();

    await expect(page.getByText(/با موفقیت تأیید و امضا شد/)).toBeVisible({ timeout: 20000 });
}

async function approveFirstPendingSubmission(resellerPage: Page): Promise<void> {
    await resellerPage.goto(`${BASE_URL}/user/reseller/kyc`, { waitUntil: 'domcontentloaded' });
    await expect(resellerPage.getByText('بررسی احراز هویت مستاجران')).toBeVisible();

    const approveButton = resellerPage.locator('button[aria-label="تایید"]').first();
    await expect(approveButton).toBeVisible({ timeout: 15000 });
    await approveButton.click();

    const approveModal = resellerPage
        .getByRole('dialog')
        .filter({ hasText: 'آیا از تایید این درخواست مطمئن هستید؟' });
    await expect(approveModal).toBeVisible();
    await approveModal.locator('form[action*="/approve"] button[type="submit"]').click();

    await expect(resellerPage.getByText(/با موفقیت تایید شد/)).toBeVisible({ timeout: 15000 });
}

function readKycState(): {
    kyc_level: number;
    submissions: Array<{ tier: number; status: string; contract_id: number | null }>;
    contracts: Array<{ id: number; template_id: number; status: string; signed: boolean }>;
} {
    const out = execSync('php scratch/verify_kyc_e2e.php', { cwd: process.cwd(), encoding: 'utf8' });
    return JSON.parse(out);
}

test.describe('ResellerHub KYC full flow', () => {
    test.beforeAll(() => {
        execSync('php scratch/seed_kyc_manual.php', { cwd: process.cwd(), stdio: 'pipe' });
        execSync('php scratch/reset_kyc_e2e.php', { cwd: process.cwd(), stdio: 'pipe' });
        // Clear file cache so the KYC route throttle (5 posts / 10 min) starts fresh for repeatable runs.
        execSync('php artisan cache:clear', { cwd: process.cwd(), stdio: 'pipe' });
    });

    test('01. Reseller stage modal: auto numbering, contract options, fields, no colour/level inputs', async ({ browser }) => {
        test.setTimeout(180000);
        const context = await browser.newContext();
        try {
            const page = await loginCentral(context, RESELLER_EMAIL, '/user/reseller/settings?tab=kyc');
            await expect(page.getByText('مراحل احراز هویت، ترتیب و مجوزهای هر')).toBeVisible();

            await page.getByRole('button', { name: /افزودن مرحله سفارشی جدید/ }).click();

            const dialog = page.getByRole('dialog').filter({ hasText: 'افزودن مرحله احراز هویت جدید' });
            await expect(dialog).toBeVisible();

            // Existing stages are 1, 2, 3 => the next stage number must be 4 automatically.
            await expect(dialog).toContainText(/مرحله\s*4/);
            await expect(dialog).not.toContainText('رنگ نشان');
            await expect(dialog.locator('input[name="level"]')).toHaveCount(0);
            await expect(dialog.locator('input[name="color"]')).toHaveCount(0);

            // The extra "مرحله" column was removed from the fields/docs table.
            await expect(page.locator('table thead th').filter({ hasText: /^مرحله$/ })).toHaveCount(0);

            // Contract options and fields are visible inside the same grid as fields/docs.
            await expect(dialog.getByText('قرارداد: قرارداد احراز هویت و تعهدنامه مالکیت')).toBeVisible();
            await expect(dialog.getByText('قرارداد: قرارداد تکمیلی خدمات و پذیرش شرایط')).toBeVisible();
            await expect(dialog.getByText('کد ملی', { exact: true })).toBeVisible();
            await expect(dialog.getByText('تصویر کارت ملی', { exact: true })).toBeVisible();
            await expect(dialog.getByText('شماره شبا', { exact: true })).toBeVisible();

            // Capabilities used by previous stages are locked; fields used by previous stages are locked.
            const contractToggles = dialog.locator('input[id^="kyc_contract_"]');
            await expect(contractToggles).toHaveCount(2);
            await expect(contractToggles.nth(0)).toBeEnabled();
            await expect(contractToggles.nth(1)).toBeEnabled();
            await expect(dialog.locator('input[id^="kyc_cap_"]:disabled')).toHaveCount(4);
            await expect(dialog.locator('input[id^="kyc_field_"]:disabled')).toHaveCount(6);
            await expect(dialog.getByText('مرحله ۲', { exact: true }).first()).toBeVisible();
            await expect(dialog.getByText('مرحله ۳', { exact: true }).first()).toBeVisible();

            // KYC contracts stay selectable even when another stage already uses them.
            await dialog.locator('label[for^="kyc_contract_"]').first().click();
            await expect(dialog.locator('input[name="required_contract_template_id"]')).not.toHaveValue('');
            await expect(dialog.locator('span[x-show="form.required_contract_template_id"]')).toBeVisible();
            await dialog.locator('label[for^="kyc_contract_"]').first().click();
            await expect(dialog.locator('input[name="required_contract_template_id"]')).toHaveValue('');
            await expect(dialog.locator('span[x-show="form.required_contract_template_id"]')).toBeHidden();
            await dialog.getByRole('button', { name: 'انصراف' }).click();
            await expect(dialog).toBeHidden();

            // Editing stage 3 keeps its own contract selectable and locks all other items.
            const stage3Card = page.locator('[data-tier-id]').filter({ hasText: 'سطح ۳ — امضای قرارداد تکمیلی' });
            await stage3Card.getByRole('button', { name: 'ویرایش' }).click();
            const editDialog = page.getByRole('dialog').filter({ hasText: 'ویرایش مرحله احراز هویت' });
            await expect(editDialog).toBeVisible();
            await expect(editDialog).toContainText(/مرحله\s*3/);
            const enabledContracts = editDialog.locator('input[id^="kyc_contract_"]:not(:disabled)');
            await expect(enabledContracts).toHaveCount(2);
            await expect(editDialog.locator('input[id^="kyc_contract_"]:checked')).toHaveCount(1);
            await expect(editDialog.locator('input[id^="kyc_contract_"]:checked')).toBeChecked();
            await expect(editDialog.locator('input[id^="kyc_field_"]:disabled')).toHaveCount(6);
            await expect(editDialog.getByText('مرحله ۲', { exact: true }).first()).toBeVisible();

            await editDialog.getByRole('button', { name: 'انصراف' }).click();
            await expect(editDialog).toBeHidden();
        } finally {
            await context.close();
        }
    });

    test('02. Tenant completes all three KYC stages, signs contracts, and reseller approves each stage', async ({ browser }) => {
        test.setTimeout(240000);

        const tenantContext = await browser.newContext();
        const resellerContext = await browser.newContext();

        try {
            const tenantPage = await loginTenant(tenantContext, TENANT_EMAIL, '/user/profile?active_tab=kyc');
            const resellerPage = await loginCentral(resellerContext, RESELLER_EMAIL, '/user/reseller/kyc');

            // ---------- Stage 1: required fields + manual approval ----------
            await expect(tenantPage.getByText('احراز هویت سامانه').first()).toBeVisible();
            await expect(tenantPage.getByRole('button', { name: 'درخواست ارتقا' })).toHaveCount(1);
            await tenantPage.getByRole('button', { name: 'درخواست ارتقا' }).click();

            const stage1Modal = tenantPage.getByRole('dialog').filter({ hasText: 'سطح ۱ — احراز هویت پایه' });
            await expect(stage1Modal).toBeVisible();
            await stage1Modal.locator('input[name="kycForm[national_code]"]').fill('0012345678');
            await stage1Modal.locator('input[name="kycFiles[national_card_image]"]').setInputFiles(PNG_FILE);
            await stage1Modal.locator('input[name="kycFiles[selfie_image]"]').setInputFiles(PNG_FILE);
            await stage1Modal.getByRole('button', { name: 'ارسال جهت بررسی' }).click();

            await expect(tenantPage.getByText('مدارک شما با موفقیت ثبت شد و در صف بررسی مدیر قرار گرفت.').first()).toBeVisible();
            await approveFirstPendingSubmission(resellerPage);

            // ---------- Stage 2: fields + mandatory contract ----------
            await tenantPage.goto(`${BASE_URL}/${TENANT_SLUG}/user/profile?active_tab=kyc`, { waitUntil: 'domcontentloaded' });
            await expect(tenantPage.getByRole('button', { name: 'درخواست ارتقا' })).toHaveCount(1);
            await tenantPage.getByRole('button', { name: 'درخواست ارتقا' }).click();

            const stage2Modal = tenantPage.getByRole('dialog').filter({ hasText: 'سطح ۲ — احراز هویت کسب‌وکار' });
            await expect(stage2Modal).toBeVisible();
            await stage2Modal.locator('input[name="kycForm[bank_iban]"]').fill('IR120170000000123456789001');
            await stage2Modal.locator('input[name="kycFiles[business_license_image]"]').setInputFiles(PNG_FILE);
            await stage2Modal.locator('input[name="kycFiles[bank_card_image]"]').setInputFiles(PNG_FILE);
            await stage2Modal.getByRole('button', { name: 'ارسال جهت بررسی' }).click();

            await expect(tenantPage.getByText('مدارک شما با موفقیت ثبت شد و در صف بررسی مدیر قرار گرفت.').first()).toBeVisible();
            await expect(tenantPage.getByText('قرارداد الزامی:').first()).toBeVisible();
            await expect(tenantPage.getByText('در انتظار امضا').first()).toBeVisible();

            await signLatestPendingContract(tenantPage);

            // ---------- Reseller approves stage 2 only after contract signature ----------
            await approveFirstPendingSubmission(resellerPage);

            // ---------- Stage 3: contract-only independent stage ----------
            await tenantPage.goto(`${BASE_URL}/${TENANT_SLUG}/user/profile?active_tab=kyc`, { waitUntil: 'domcontentloaded' });
            await expect(tenantPage.getByRole('button', { name: 'درخواست ارتقا' })).toHaveCount(1);
            await tenantPage.getByRole('button', { name: 'درخواست ارتقا' }).click();

            const stage3Modal = tenantPage.getByRole('dialog').filter({ hasText: 'سطح ۳ — امضای قرارداد تکمیلی' });
            await expect(stage3Modal).toBeVisible();
            await expect(stage3Modal.getByText('با تایید دکمه زیر، درخواست این مرحله ثبت می‌شود.')).toBeVisible();
            await stage3Modal.getByRole('button', { name: 'ارسال جهت بررسی' }).click();

            await expect(tenantPage.getByText('مدارک شما با موفقیت ثبت شد و در صف بررسی مدیر قرار گرفت.').first()).toBeVisible();
            await signLatestPendingContract(tenantPage);
            await approveFirstPendingSubmission(resellerPage);

            // ---------- Final state: tier 3 approved and all stages completed ----------
            await tenantPage.goto(`${BASE_URL}/${TENANT_SLUG}/user/profile?active_tab=kyc`, { waitUntil: 'domcontentloaded' });
            await expect(tenantPage.getByRole('heading', { name: 'سطح ۳ — امضای قرارداد تکمیلی' })).toBeVisible();
            await expect(tenantPage.getByRole('button', { name: 'درخواست ارتقا' })).toHaveCount(0);
            await expect(tenantPage.getByText('۱۰۰٪').first()).toBeVisible();

            const state = readKycState();
            expect(state.kyc_level).toBe(3);
            expect(state.submissions).toHaveLength(3);
            expect(state.submissions.every((s) => s.status === 'approved')).toBeTruthy();
            expect(state.contracts).toHaveLength(2);
            expect(state.contracts.every((c) => c.status === 'signed' && c.signed)).toBeTruthy();
            // Stage 2 and stage 3 contracts must use the two distinct KYC templates.
            expect(new Set(state.contracts.map((c) => c.template_id)).size).toBe(2);
        } finally {
            await tenantContext.close();
            await resellerContext.close();
        }
    });
});
