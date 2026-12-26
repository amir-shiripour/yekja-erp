import { test, expect, Browser } from '@playwright/test';
import { execSync } from 'child_process';

const BASE = 'http://crm-laravel.test';

test.use({
  launchOptions: {
    args: ['--host-resolver-rules=MAP *.crm-laravel.test 127.0.0.1'],
  },
});

function fixture(args: string): any {
  const raw = execSync(`php scratch/e2e_booking_fixture.php ${args}`, {
    cwd: process.cwd(),
    encoding: 'utf8',
  });
  const lines = raw.trim().split(/\r?\n/).filter(Boolean);
  return JSON.parse(lines[lines.length - 1]);
}

async function newVisitor(browser: Browser) {
  const context = await browser.newContext({ viewport: { width: 1366, height: 900 } });
  const page = await context.newPage();
  return { context, page };
}

test.describe('پرداخت آنلاین نوبت‌دهی', () => {
  test('رزرو نوبت با پرداخت موفق زیبال، تایید نوبت و صفحه نتیجه امضاشده', async ({ browser }, testInfo) => {
    test.setTimeout(150_000);
    test.skip(testInfo.project.name !== 'desktop', 'مسیر کامل فقط روی پروژه دسکتاپ اجرا می‌شود');

    const state = fixture('create-payment-state');
    const host = `http://${state.subdomain}.crm-laravel.test`;
    const { context, page } = await newVisitor(browser);

    // 1. Login as the client via the e2e helper and land on the paid service page.
    await page.goto(
      `${host}/_e2e/client-login?client_id=${state.client_id}&redirect=${encodeURIComponent('/booking/service/' + state.service_id)}`,
      { waitUntil: 'domcontentloaded', timeout: 60000 },
    );
    await expect(page.getByText('ویزیت پرداختی آنلاین').first()).toBeVisible({ timeout: 15000 });
    await page.waitForLoadState('networkidle');

    // 2. Pick the earliest slot -> info step (already authenticated) -> payment step.
    await page.waitForLoadState('networkidle');

    const earliestSlot = page.locator('button:has(span[x-text="buildSlotLabel(slot)"])').first();
    await expect(earliestSlot).toBeVisible({ timeout: 20000 });
    await earliestSlot.click();

    await expect(page.getByText('شما وارد شده‌اید').first()).toBeVisible({ timeout: 15000 });
    const nextBtn = page
      .getByRole('button', { name: 'مرحله بعدی' })
      .filter({ visible: true })
      .first();
    await nextBtn.click();

    // 3. Choose online payment and submit -> Zibal sandbox.
    const onlineMethod = page
      .locator('button[role="radio"]')
      .filter({ hasText: /آنلاین/ })
      .filter({ visible: true })
      .first();
    await expect(onlineMethod).toBeVisible({ timeout: 15000 });
    await onlineMethod.click();

    const payBtn = page
      .getByRole('button', { name: /انتقال به درگاه پرداخت آنلاین/ })
      .filter({ visible: true })
      .first();
    await expect(payBtn).toBeEnabled({ timeout: 10000 });
    await payBtn.click();

    await page.waitForURL(/gateway\.zibal\.ir\/start\//, { timeout: 45000 });
    await page.waitForLoadState('domcontentloaded');

    const successLink = page.getByRole('link', { name: /پرداخت تستی موفق/ }).first();
    await successLink.waitFor({ state: 'visible', timeout: 30000 });
    const successHref = await successLink.getAttribute('href');
    expect(successHref).toContain('/redirect/');

    // Zibal sandbox exit page contains the callback link back to the booking verify route.
    const exitResp = await page.request.get(successHref!, { headers: { referer: page.url() } });
    const exitHtml = await exitResp.text();
    const hrefMatch = exitHtml.match(/href="([^"]*\/booking\/payment\/verify\/[^"]+)"/);
    expect(hrefMatch, 'booking verify link not found in Zibal exit page').toBeTruthy();
    const verifyHref = hrefMatch![1].replace(/&amp;/g, '&');

    // 4. Callback -> verify -> signed result page.
    await page.goto(verifyHref, { waitUntil: 'commit', timeout: 60000 });
    await page.waitForURL((url) => !url.hostname.includes('zibal.ir'), { timeout: 60000 });
    await page.waitForURL(/\/booking\/result\//, { timeout: 60000 });
    await page.waitForLoadState('networkidle');

    expect(page.url()).toContain('signature=');
    await expect(page.getByText('تایید شده').first()).toBeVisible({ timeout: 15000 });
    await expect(page.getByText('پرداخت شده').first()).toBeVisible({ timeout: 15000 });

    // 5. Database state: appointment confirmed, payment settled with transaction reference.
    const info = fixture(`inspect-payment ${state.subdomain}`);
    expect(info.found).toBe(true);
    expect(info.appointment_status).toBe('CONFIRMED');
    expect(info.payment_status).toBe('PAID');
    expect(Number(info.payment_amount)).toBe(Number(state.amount));
    expect(info.transaction_ref).toBeTruthy();
    expect(info.gateway_ref).toBeTruthy();
    expect(info.paid_at).toBeTruthy();

    // 6. Refresh/duplicate callback: result stays accessible, no error state.
    const again = await page.reload({ waitUntil: 'networkidle' });
    expect(again?.status()).toBe(200);
    await expect(page.getByText('تایید شده').first()).toBeVisible({ timeout: 15000 });

    await context.close();
  });
});
