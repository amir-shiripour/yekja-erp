import { test, expect } from '@playwright/test';

const BASE_URL = process.env.APP_URL || 'http://crm-laravel.test';
const ADMIN_EMAIL = process.env.E2E_ADMIN_EMAIL || 'admin@yekja.local';

const ROUTES = [
    '/user/contracts',
    '/user/contracts/templates',
    '/user/contracts/templates/create',
    '/user/contracts/attachments',
    '/user/contracts/attachments/create',
    '/user/contracts/rules',
    '/user/contracts/rules/create',
    '/user/contracts/settings',
];

test.describe('ContractForge admin-pro UI & Components Integrity', () => {
    test('all ContractForge pages render with HTTP 200, valid x-ui components, and no broken KPI/button artifacts', async ({ page }) => {
        test.setTimeout(180000);

        await page.goto(
            `${BASE_URL}/_e2e/login?email=${encodeURIComponent(ADMIN_EMAIL)}&redirect=${encodeURIComponent('/user/contracts/templates')}`,
            { waitUntil: 'networkidle' }
        );
        await expect(page).not.toHaveURL(/\/login/);

        for (const route of ROUTES) {
            const res = await page.goto(`${BASE_URL}${route}`, { waitUntil: 'domcontentloaded' });
            expect(res?.status(), `Route ${route} must return HTTP 200`).toBe(200);

            const bodyText = await page.locator('body').innerText();
            expect(bodyText, `Route ${route} must not render broken KPI quote artifact`).not.toContain("«'");
            expect(bodyText, `Route ${route} must not render raw Blade tags`).not.toContain('<x-ui.');
            expect(bodyText, `Route ${route} must not render broken Alpine x-data JS`).not.toContain('get filtered()');

            // Verify every labeled button/link is NOT squished into a 32px circle
            const labeledButtons = page.locator('a[aria-label], button[aria-label]').filter({ hasText: /\S+/ });
            const count = await labeledButtons.count();
            for (let i = 0; i < count; i++) {
                const el = labeledButtons.nth(i);
                if (await el.isVisible()) {
                    const box = await el.boundingBox();
                    if (box) {
                        expect(box.width, `Labeled button #${i} on ${route} must not collapse into a 32px icon circle`).toBeGreaterThan(45);
                    }
                }
            }
        }

        // Verify Composite Attachment Builder supports grouping image + text + file with SortableJS handles
        await page.goto(`${BASE_URL}/user/contracts/attachments/create`, { waitUntil: 'networkidle' });
        const initialAttCount = await page.locator('#attachmentItemsContainer .att-drag-handle').count();
        await page.evaluate(() => {
            (window as any).cfAddAttachmentItem('image');
            (window as any).cfAddAttachmentItem('text');
            (window as any).cfAddAttachmentItem('file');
        });
        await expect(page.locator('#attachmentItemsContainer .att-drag-handle')).toHaveCount(initialAttCount + 3);
        await expect(page.locator('#attachmentItemsContainer select')).toHaveCount(0);
        // Verify real <x-ui.file-upload> dropzones and <x-ui.checkbox> components are rendered
        await expect(page.locator('#attachmentItemsContainer input[type="file"][x-ref="input"]').first()).toBeAttached();
        await expect(page.locator('#attachmentItemsContainer input.ui-cb-input[type="checkbox"]').first()).toBeAttached();
        const attBodyText = await page.locator('body').innerText();
        expect(attBodyText).not.toContain('get filtered()');

        // Verify seeded demo contract with composite attachments, download endpoint, print, and PDF export
        const contractRes = await page.goto(`${BASE_URL}/user/contracts/5/show`, { waitUntil: 'networkidle' });
        expect(contractRes?.status()).toBe(200);
        await expect(page.locator('.contract-attachment-group').first()).toBeVisible();
        await expect(page.locator('a[href*="/user/contracts/attachments/"][href*="/download"]').first()).toBeVisible();

        const downloadHref = await page.locator('a[href*="/user/contracts/attachments/"][href*="/download"]').first().getAttribute('href');
        expect(downloadHref).toBeTruthy();
        const dlRes = await page.request.get(`${BASE_URL}${downloadHref}`);
        expect(dlRes.status(), `Attachment download ${downloadHref} must return HTTP 200`).toBe(200);
        expect(dlRes.headers()['content-type'] || '').toContain('pdf');

        const printRes = await page.goto(`${BASE_URL}/user/contracts/5/print`, { waitUntil: 'networkidle' });
        expect(printRes?.status(), 'Contract print view must return HTTP 200').toBe(200);

        const pdfRes = await page.request.get(`${BASE_URL}/user/contracts/5/pdf`);
        expect(pdfRes.status(), 'Contract PDF export must return HTTP 200').toBe(200);
        expect(pdfRes.headers()['content-type'] || '').toContain('pdf');

        // Verify Rules Create condition builder uses searchable dropdowns & x-ui.delete-button (zero raw <select>)
        await page.goto(`${BASE_URL}/user/contracts/rules/create`, { waitUntil: 'networkidle' });
        await page.evaluate(() => {
            (window as any).addConditionRow();
        });
        await expect(page.locator('#conditionsContainer .cf-rule-row')).toHaveCount(1);
        await expect(page.locator('#conditionsContainer select')).toHaveCount(0);
        await expect(page.locator('#conditionsContainer .cf-rule-delete-slot button').first()).toBeVisible();
        const ruleBodyText = await page.locator('body').innerText();
        expect(ruleBodyText).not.toContain('get filtered()');

        // Verify contracts index shows Persian entity labels (no raw TreatmentPlan / User)
        await page.goto(`${BASE_URL}/user/contracts`, { waitUntil: 'load' });
        const contractsText = await page.locator('table').innerText();
        expect(contractsText).not.toContain('TreatmentPlan');
        expect(contractsText).not.toContain('User #');

        // Verify contract show header buttons on mobile are icon-only, equal height, and single-line
        await page.setViewportSize({ width: 390, height: 844 });
        await page.goto(`${BASE_URL}/user/contracts/5/show`, { waitUntil: 'load' });
        const headerButtons = page.locator('#contract-show-actions a[aria-label], #contract-show-actions button[aria-label]');
        const hbCount = await headerButtons.count();
        expect(hbCount).toBeGreaterThanOrEqual(4);
        const ys = new Set<number>();
        const heights = new Set<number>();
        for (let i = 0; i < hbCount; i++) {
            const box = await headerButtons.nth(i).boundingBox();
            expect(box).not.toBeNull();
            if (box) {
                heights.add(Math.round(box.height));
                expect(Math.round(box.width)).toBe(Math.round(box.height));
                ys.add(Math.round(box.y));
            }
        }
        expect(heights.size, 'All mobile header buttons must have equal height').toBe(1);
        expect(ys.size, 'All mobile header buttons must align on a single horizontal line').toBe(1);

        // Verify Profile "قراردادهای من" tab renders cleanly with seeded demo contract
        await page.setViewportSize({ width: 1280, height: 800 });
        const profileRes = await page.goto(`${BASE_URL}/user/profile?active_tab=contracts`, { waitUntil: 'load' });
        expect(profileRes?.status(), 'Profile contracts tab must return HTTP 200').toBe(200);
        const profileText = await page.locator('body').innerText();
        expect(profileText).toContain('قراردادهای من');
        expect(profileText).toContain('CNT-ATTACH-DEMO-۰۱');

        // Verify ContractForge settings has 3 draggable signing steps (checkbox, hand_signature, otp)
        const settingsRes = await page.goto(`${BASE_URL}/user/contracts/settings`, { waitUntil: 'load' });
        expect(settingsRes?.status(), 'Contract settings page must return HTTP 200').toBe(200);
        await expect(page.locator('#signingStepsSortable .signing-step-card')).toHaveCount(3);
        await expect(page.locator('#signingStepsSortable .signing-drag-handle')).toHaveCount(3);
    });
});
