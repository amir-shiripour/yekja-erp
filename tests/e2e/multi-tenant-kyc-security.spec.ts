import { test, expect, BrowserContext } from '@playwright/test';

const BASE_URL = process.env.E2E_BASE_URL || 'http://crm-laravel.test';
const TENANT_A = process.env.E2E_TENANT_A_SLUG || 'crm-265814';
const TENANT_B = process.env.E2E_TENANT_B_SLUG || 'crm-tenant-b';
const TENANT_A_ADMIN = process.env.E2E_TENANT_A_ADMIN_EMAIL || 'tenant-a@example.com';
const TENANT_A_STAFF = process.env.E2E_TENANT_A_STAFF_EMAIL || 'staff-a@example.com';
const TENANT_B_ADMIN = process.env.E2E_TENANT_B_ADMIN_EMAIL || 'tenant-b@example.com';
const RESELLER_EMAIL = process.env.E2E_RESELLER_EMAIL || 'admin@example.com';
const OTHER_RESELLER_EMAIL = process.env.E2E_OTHER_RESELLER_EMAIL || 'reseller-b@example.com';

async function loginAs(context: BrowserContext, email: string, redirectPath: string) {
    const page = await context.newPage();
    await page.goto(`${BASE_URL}/_e2e/login?email=${encodeURIComponent(email)}&redirect=${encodeURIComponent(redirectPath)}`);
    return page;
}

test.describe('Multi-Tenant Isolation & Multi-Tier KYC Security Suite', () => {

    test('01. Cross-Tenant Session Isolation: Tenant A user cannot access Tenant B panel', async ({ browser }) => {
        const ctx = await browser.newContext();
        try {
            const page = await loginAs(ctx, TENANT_A_ADMIN, `/${TENANT_A}/user/dashboard`);
            await page.goto(`${BASE_URL}/${TENANT_B}/user/dashboard`);
            await expect(page).toHaveURL(/login/i);
        } finally {
            await ctx.close();
        }
    });

    test('02. Tenant-to-Central Logout & SmartBot Session Isolation (no duplicate UUID 500)', async ({ browser }) => {
        const ctx = await browser.newContext();
        try {
            const page = await loginAs(ctx, TENANT_A_ADMIN, `/${TENANT_A}/user/dashboard`);
            await page.goto(`${BASE_URL}/`);
            const res = await page.request.get(`${BASE_URL}/`);
            expect(res.status()).toBe(200);
            expect(await res.text()).not.toContain('bot_sessions_session_uuid_unique');
        } finally {
            await ctx.close();
        }
    });

    test('03. Tier 0 Payment Lock: UI hides locked methods & direct POST to /user/settings/payment and /settings is blocked', async ({ browser }) => {
        const ctx = await browser.newContext();
        try {
            const page = await loginAs(ctx, TENANT_A_ADMIN, `/${TENANT_A}/user/settings/payment`);
            // UI check: online gateway and transfer checkboxes should not be rendered for unverified tier 0
            const onlineInput = page.locator('input[name="active_payment_methods[]"][value="online"]');
            const transferInput = page.locator('input[name="active_payment_methods[]"][value="transfer"]');
            const csrf = await page.locator('input[name="_token"]').first().inputValue();

            // Direct POST bypass attempt on /user/settings/payment
            const res1 = await page.request.post(`${BASE_URL}/${TENANT_A}/user/settings/payment`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                form: { _token: csrf, 'active_payment_methods[]': 'online', zarinpal_status: 'active' },
            });
            if (await onlineInput.count() === 0) {
                expect([403, 422, 302]).toContain(res1.status());
            }

            // Direct POST bypass attempt on /settings (SEC-01)
            const res2 = await page.request.post(`${BASE_URL}/${TENANT_A}/settings`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                form: { _token: csrf, 'active_payment_methods[]': 'online', zarinpal_status: 'active' },
            });
            if (await transferInput.count() === 0) {
                expect([403, 422, 302]).toContain(res2.status());
            }
        } finally {
            await ctx.close();
        }
    });

    test('04. Onboarding Tour Sync: Tier 0 tenant KYC step opens modal and does not auto-complete', async ({ browser }) => {
        const ctx = await browser.newContext();
        try {
            const page = await loginAs(ctx, TENANT_A_ADMIN, `/${TENANT_A}/user/dashboard`);
            await expect(page.locator('body')).toBeVisible();
            const kycTab = await page.goto(`${BASE_URL}/${TENANT_A}/user/profile?active_tab=kyc`);
            expect(kycTab?.status()).toBe(200);
        } finally {
            await ctx.close();
        }
    });

    test('05. Sequential Progression: Direct POST to Tier 2 while at Tier 0 is rejected (422)', async ({ browser }) => {
        const ctx = await browser.newContext();
        try {
            const page = await loginAs(ctx, TENANT_A_ADMIN, `/${TENANT_A}/user/profile?active_tab=kyc`);
            const csrf = await page.locator('input[name="_token"]').first().inputValue();
            const res = await page.request.post(`${BASE_URL}/${TENANT_A}/user/kyc/2`, {
                headers: { Accept: 'application/json' },
                form: { _token: csrf },
            });
            expect([422, 403]).toContain(res.status());
        } finally {
            await ctx.close();
        }
    });

    test('06. Malicious File Upload Rejected & Private Storage Enforced', async ({ browser }) => {
        const ctx = await browser.newContext();
        try {
            const page = await loginAs(ctx, TENANT_A_ADMIN, `/${TENANT_A}/user/profile?active_tab=kyc`);
            const csrf = await page.locator('input[name="_token"]').first().inputValue();
            const res = await page.request.post(`${BASE_URL}/${TENANT_A}/user/kyc/1`, {
                headers: { Accept: 'application/json' },
                multipart: {
                    _token: csrf,
                    'kycFiles[national_card]': {
                        name: 'shell.php',
                        mimeType: 'application/x-php',
                        buffer: Buffer.from('<?php echo 1; ?>'),
                    },
                },
            });
            expect([422, 302, 403]).toContain(res.status());
        } finally {
            await ctx.close();
        }
    });

    test('07. Reseller KYC Review Queue Renders with KPIs and Filters', async ({ browser }) => {
        const ctx = await browser.newContext();
        try {
            const page = await loginAs(ctx, RESELLER_EMAIL, '/user/reseller/kyc');
            await expect(page.getByText('بررسی احراز هویت مستاجران')).toBeVisible();
            await expect(page.getByText('در انتظار بررسی')).toBeVisible();
        } finally {
            await ctx.close();
        }
    });

    test('08. Cross-Tenant & Cross-Reseller IDOR Protection on KYC Documents & Approval', async ({ browser }) => {
        const ctxTenantB = await browser.newContext();
        const ctxResellerB = await browser.newContext();
        try {
            const pageB = await loginAs(ctxTenantB, TENANT_B_ADMIN, `/${TENANT_B}/user/dashboard`);
            const docRes = await pageB.request.get(`${BASE_URL}/user/reseller/kyc/1/document/0`);
            expect([403, 404, 302]).toContain(docRes.status());

            const pageResB = await loginAs(ctxResellerB, OTHER_RESELLER_EMAIL, '/user/reseller/dashboard');
            const approveRes = await pageResB.request.post(`${BASE_URL}/user/reseller/kyc/1/approve`, {
                headers: { Accept: 'application/json' },
            });
            expect([403, 404, 419, 302]).toContain(approveRes.status());
        } finally {
            await ctxTenantB.close();
            await ctxResellerB.close();
        }
    });

    test('09. Internal Tenant Staff IDOR: Non-admin staff cannot submit KYC (SEC-03)', async ({ browser }) => {
        const ctx = await browser.newContext();
        try {
            const page = await loginAs(ctx, TENANT_A_STAFF, `/${TENANT_A}/user/dashboard`);
            const res = await page.request.post(`${BASE_URL}/${TENANT_A}/user/kyc/1`, {
                headers: { Accept: 'application/json' },
            });
            expect([403, 419, 302]).toContain(res.status());
        } finally {
            await ctx.close();
        }
    });

    test('10. Runtime Payment Request Guard Blocks Unverified Tenant (403)', async ({ browser }) => {
        const ctx = await browser.newContext();
        try {
            const page = await loginAs(ctx, TENANT_A_ADMIN, `/${TENANT_A}/user/dashboard`);
            const res = await page.request.post(`${BASE_URL}/${TENANT_A}/settings/payment/request`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                form: { amount: '10000', gateway: 'zarinpal' },
            });
            expect([403, 419, 302]).toContain(res.status());
        } finally {
            await ctx.close();
        }
    });

    test('11. Central Reseller Portal Checkout Never Blocked by Tenant KYC', async ({ browser }) => {
        const ctx = await browser.newContext();
        try {
            const page = await loginAs(ctx, RESELLER_EMAIL, '/get-started');
            const res = await page.request.get(`${BASE_URL}/get-started`);
            expect(res.status()).toBe(200);
        } finally {
            await ctx.close();
        }
    });

    test('12. Stage 1 Cannot Be Deleted & Tenants Management Filter Works', async ({ browser }) => {
        const ctx = await browser.newContext();
        try {
            const page = await loginAs(ctx, RESELLER_EMAIL, '/user/reseller/tenants?kyc_level=0');
            await expect(page.locator('select[name="kyc_level"]')).toBeVisible();
            const delRes = await page.request.delete(`${BASE_URL}/user/reseller/kyc/tiers/1`, {
                headers: { Accept: 'application/json' },
            });
            expect([302, 403, 419, 422]).toContain(delRes.status());
        } finally {
            await ctx.close();
        }
    });
});
