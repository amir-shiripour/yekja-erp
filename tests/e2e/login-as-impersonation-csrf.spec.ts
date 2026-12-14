import { test, expect } from '@playwright/test';

const BASE_URL = process.env.APP_URL || 'http://crm-laravel.test';
const ADMIN_EMAIL = process.env.E2E_ADMIN_EMAIL || 'admin@admin.com';
const TENANT_ID = process.env.E2E_TENANT_ID || '550';
const TENANT_SLUG = process.env.E2E_TENANT_SLUG || 'crm-265814';
const EXPECTED_TENANT_COOKIE = process.env.E2E_TENANT_COOKIE || 'crm_sess_91514ee666';

/**
 * "login-as" is a CSRF-protected POST (it switches the browser's login), so the
 * e2e flow submits it from within the authenticated page instead of hitting a GET link.
 */
async function postLoginAs(page: import('@playwright/test').Page, tenantId: string): Promise<void> {
    await page.evaluate((url) => {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = url;
        const token = document.createElement('input');
        token.name = '_token';
        token.value = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content ?? '';
        form.appendChild(token);
        document.body.appendChild(form);
        form.submit();
    }, `/user/reseller/tenants/${tenantId}/login-as`);
    await page.waitForLoadState('domcontentloaded');
}

test.describe('Enterprise 2026 Impersonation (login-as -> tenant -> exit-impersonation) CSRF & Session Isolation', () => {
    test('multi-tab session isolation, zero 419 polling errors, strict CSRF on exit-impersonation, and clean return with zero loop', async ({ context }) => {
        test.setTimeout(90000);

        const failed419: Array<{ tab: string; url: string; method: string; status: number }> = [];
        const livewireResponses: Array<{ url: string; status: number }> = [];
        let exitingImpersonation = false;

        const attachMonitor = (page: import('@playwright/test').Page, tabName: string) => {
            page.on('response', (res) => {
                const url = res.url();
                const status = res.status();
                if (url.includes('/livewire/update')) {
                    livewireResponses.push({ url, status });
                }
                if (status === 419) {
                    // Ignore intentional forged-CSRF test probe or in-flight poll fired while browser is navigating away on exit
                    const isForgedProbe = url.includes('__forged_csrf_probe=1');
                    const isInFlightPollDuringExit = exitingImpersonation && url.includes('/livewire/update');
                    if (!isForgedProbe && !isInFlightPollDuringExit) {
                        failed419.push({
                            tab: tabName,
                            url,
                            method: res.request().method(),
                            status,
                        });
                    }
                }
            });
        };

        // 1. Tab 1: Authenticate as Super-Admin on central domain
        const centralPage = await context.newPage();
        attachMonitor(centralPage, 'central');

        const loginRes = await centralPage.goto(
            `${BASE_URL}/_e2e/login?email=${encodeURIComponent(ADMIN_EMAIL)}&redirect=${encodeURIComponent('/user/reseller/tenants')}`,
            { waitUntil: 'domcontentloaded' }
        );
        expect(loginRes?.status(), 'Central login must succeed').toBeLessThan(400);
        await expect(centralPage).toHaveURL(/\/user\/reseller\/tenants/);

        // 2. Tab 2: Trigger login-as into the tenant
        const tenantPage = await context.newPage();
        attachMonitor(tenantPage, 'tenant');

        await tenantPage.goto(`${BASE_URL}/user/reseller/tenants`, { waitUntil: 'domcontentloaded' });
        await postLoginAs(tenantPage, TENANT_ID);

        await expect(tenantPage).toHaveURL(new RegExp(`/${TENANT_SLUG}/user/dashboard`));

        // 3. Verify strict cookie isolation & zero remember-me cookie during impersonation
        const cookiesInTenant = await context.cookies();
        const cookieNames = cookiesInTenant.map(c => c.name);
        console.log('--- COOKIES DURING IMPERSONATION ---', cookieNames);

        expect(cookieNames, 'Central session cookie must remain intact').toContain('crm_session');
        expect(cookieNames, `Tenant isolated session cookie (${EXPECTED_TENANT_COOKIE}) must exist`).toContain(EXPECTED_TENANT_COOKIE);
        expect(cookieNames, 'No host-wide impersonator cookie may be issued: it would leak into the central panel on path-based tenancy').not.toContain('impersonator_token');
        expect(
            cookieNames.some(name => name.startsWith('remember_web_')),
            'Impersonation MUST NOT issue a root-path remember_web_* cookie'
        ).toBe(false);

        // 4. Verify Tab 1 (Central Reseller) was NOT logged out or corrupted by Tab 2 impersonation
        await centralPage.reload({ waitUntil: 'domcontentloaded' });
        await expect(centralPage).toHaveURL(/\/user\/reseller\/tenants/);
        expect(centralPage.url()).not.toContain(`/${TENANT_SLUG}/`);

        // 5. Wait 16 seconds on tenant dashboard so Livewire/notification polling fires -> MUST have zero 419s
        await tenantPage.waitForTimeout(16000);
        console.log('--- LIVEWIRE RESPONSES DURING TENANT STAY ---', livewireResponses);
        const tenantBody = await tenantPage.locator('body').innerText();
        expect(failed419, `Unexpected 419 errors during tenant stay: ${JSON.stringify(failed419)}`).toHaveLength(0);
        expect(tenantBody).not.toContain('Page Expired');

        // 6. Security Probe A: GET /exit-impersonation MUST be rejected (405 Method Not Allowed)
        const getExitRes = await tenantPage.request.get(`${BASE_URL}/${TENANT_SLUG}/user/reseller/exit-impersonation`);
        expect(getExitRes.status(), 'GET exit-impersonation must return 405 Method Not Allowed').toBe(405);

        // 7. Security Probe B: Forged POST /exit-impersonation without CSRF token MUST be rejected (419)
        const forgedPostRes = await tenantPage.request.post(
            `${BASE_URL}/${TENANT_SLUG}/user/reseller/exit-impersonation?__forged_csrf_probe=1`,
            {
                headers: { Accept: 'text/html' },
                data: {},
            }
        );
        expect(forgedPostRes.status(), 'POST exit-impersonation without CSRF token must return 419').toBe(419);

        // 8. Legitimate Exit: Click "بازگشت به نمایندگی" (CSRF-protected POST form)
        const exitButton = tenantPage.locator('form[action*="exit-impersonation"] button[type="submit"]').first();
        await expect(exitButton, 'CSRF-protected exit-impersonation submit button must be visible').toBeVisible({ timeout: 5000 });

        exitingImpersonation = true;
        await Promise.all([
            tenantPage.waitForURL(url => url.toString().startsWith(`${BASE_URL}/user/reseller`), {
                timeout: 20000,
                waitUntil: 'commit',
            }),
            exitButton.click(),
        ]);

        console.log('--- URL AFTER EXIT-IMPERSONATION ---', tenantPage.url());

        // Assert zero 419s throughout the entire flow
        expect(failed419, `Unexpected 419 errors after exit-impersonation: ${JSON.stringify(failed419)}`).toHaveLength(0);

        // Assert clean return to central reseller dashboard (same host, NOT 127.0.0.1:8000, NOT tenant loop)
        expect(tenantPage.url()).toContain(`${BASE_URL}/user/reseller`);
        expect(tenantPage.url()).not.toContain(`/${TENANT_SLUG}/`);

        // Assert impersonator_token and tenant session cookie are cleared
        const cookiesAfterExit = await context.cookies();
        const namesAfterExit = cookiesAfterExit.map(c => c.name);
        console.log('--- COOKIES AFTER EXIT ---', namesAfterExit);

        expect(namesAfterExit, 'impersonator_token must be cleared after exit').not.toContain('impersonator_token');
        expect(
            namesAfterExit.some(name => name.startsWith('remember_web_')),
            'No remember_web_* cookie should linger after exit'
        ).toBe(false);

        // 9. Reload reseller dashboard to prove ZERO redirect loop back to tenant
        await tenantPage.reload({ waitUntil: 'domcontentloaded' });
        expect(tenantPage.url()).toContain(`${BASE_URL}/user/reseller`);
        expect(tenantPage.url()).not.toContain(`/${TENANT_SLUG}/`);

        // 10. Security Proof: Tenant session is genuinely invalidated on the server (accessing tenant dashboard redirects to login)
        const tenantCheck = await context.newPage();
        await tenantCheck.goto(`${BASE_URL}/${TENANT_SLUG}/user/dashboard`, { waitUntil: 'domcontentloaded' });
        expect(tenantCheck.url(), 'Exited tenant session must NOT remain authenticated').toContain('/login');
        await tenantCheck.close();
    });

    test('exit-impersonation never signs anybody in silently: a missing central session lands on /login (with the tenants list as the post-login target)', async ({ context }) => {
        test.setTimeout(60000);
        const trace: Array<{ method: string; url: string; status: number; location?: string }> = [];

        const page = await context.newPage();
        page.on('response', (res) => {
            const url = res.url();
            if (url.includes('crm-laravel.test') && !url.match(/\.(css|js|png|jpg|svg|woff2?|ico)(\?|$)/i)) {
                trace.push({
                    method: res.request().method(),
                    url,
                    status: res.status(),
                    location: res.headers()['location'],
                });
            }
        });

        await page.goto(`${BASE_URL}/_e2e/login?email=${encodeURIComponent(ADMIN_EMAIL)}&redirect=${encodeURIComponent('/user/reseller/tenants')}`, { waitUntil: 'domcontentloaded' });
        await page.goto(`${BASE_URL}/user/reseller/tenants`, { waitUntil: 'domcontentloaded' });
        await postLoginAs(page, TENANT_ID);
        await expect(page).toHaveURL(new RegExp(`/${TENANT_SLUG}/user/dashboard`));

        // Remove central crm_session cookie to simulate expired/missing central session
        const cookies = await context.cookies();
        await context.clearCookies();
        await context.addCookies(cookies.filter(c => c.name !== 'crm_session'));

        const exitButton = page.locator('form[action*="exit-impersonation"] button[type="submit"]').first();
        await expect(exitButton).toBeVisible({ timeout: 5000 });

        await Promise.all([
            page.waitForURL(url => !url.toString().includes(`/${TENANT_SLUG}/`), { timeout: 20000, waitUntil: 'commit' }),
            exitButton.click(),
        ]);
        await page.waitForTimeout(2500);

        console.log('--- MISSING CENTRAL SESSION FINAL URL ---', page.url());
        console.log('--- MISSING CENTRAL SESSION TRACE ---', JSON.stringify(trace.slice(-8), null, 2));

        expect(page.url(), 'A return link is not a login: without the impersonator\'s own session the user must sign in again').toContain('/login');
        expect(page.url()).not.toContain(`/${TENANT_SLUG}/`);
    });
});
