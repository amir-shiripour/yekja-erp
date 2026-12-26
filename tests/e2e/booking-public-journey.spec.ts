import { test, expect, Page, Browser } from '@playwright/test';
import { execSync } from 'child_process';
import * as fs from 'fs';
import * as path from 'path';

const BASE = 'http://crm-laravel.test';
const SHOTS = path.join(process.cwd(), 'outputs', 'booking-e2e');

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

async function shot(page: Page, name: string): Promise<void> {
  fs.mkdirSync(SHOTS, { recursive: true });
  await page.screenshot({ path: path.join(SHOTS, name), fullPage: true });
}

function desktopOnly(projectName: string): void {
  test.skip(projectName !== 'desktop', 'مسیر کامل فقط روی پروژه دسکتاپ اجرا می‌شود');
}

async function newVisitor(browser: Browser) {
  const context = await browser.newContext({ viewport: { width: 1366, height: 900 } });
  const page = await context.newPage();
  return { context, page };
}

test.describe('مسیر عمومی نوبت‌دهی: خرید تا رزرو', () => {
  test.beforeEach(async () => {
    test.setTimeout(300000);
  });

  test('۱) صفحه تعرفه و شروع چک‌اوت پکیج نوبت‌دهی', async ({ page }, testInfo) => {
    desktopOnly(testInfo.project.name);
    const prep = fixture('prepare');

    await page.goto(`${BASE}/pricing`);
    await page.waitForLoadState('networkidle');
    await shot(page, '01-pricing.png');

    // پیش‌فرض صفحه تعرفه «سالانه» است و پکیج‌هایی که فقط دوره ماهانه دارند دکمه خرید ندارند.
    const monthly = page.getByRole('button', { name: /۱ ماهه/ }).first();
    if (await monthly.count()) {
      await monthly.click();
      await page.waitForTimeout(400);
      await shot(page, '01b-pricing-monthly.png');
    }

    const cta = page
      .locator(`a[href*="get-started/checkout?package=${prep.package_id}"]:visible`)
      .first();
    await expect(cta).toBeVisible();
    await cta.click();

    await expect(page).toHaveURL(/get-started\/checkout/);
    await expect(page.getByText('پکیج نوبت‌دهی E2E').first()).toBeVisible();
    await shot(page, '02-checkout-step1.png');
  });

  test('۲) خرید پکیج، پرداخت موفق زیبال، ساخت سامانه و ستاپ نوبت‌دهی', async ({ page, browser }, testInfo) => {
    desktopOnly(testInfo.project.name);
    const prep = fixture('prepare');
    const sub = `e2e-buy-${Date.now().toString().slice(-6)}`;

    // Login as the central buyer (guest checkout redirects to login on pay()).
    await page.goto(
      `${BASE}/_e2e/login?email=${encodeURIComponent(prep.buyer_email)}&redirect=${encodeURIComponent('/pricing')}`,
    );
    await page.waitForURL(/\/pricing/);

    // 1. Checkout: package + subdomain.
    await page.goto(`${BASE}/get-started/checkout?package=${prep.package_id}&period=monthly_price`, {
      waitUntil: 'domcontentloaded',
      timeout: 60000,
    });
    await expect(page.getByText('پکیج نوبت‌دهی E2E').first()).toBeVisible();

    await page.locator('input[placeholder="company"]').first().fill(sub);
    await expect(page.getByText('زیردامنه آزاد و آماده استفاده است').first()).toBeVisible({
      timeout: 15000,
    });
    await shot(page, '03-checkout-subdomain.png');

    await page.getByRole('button', { name: /مرحله بعد: فاکتور و پرداخت/ }).click();

    // 2. Invoice + gateway selection.
    const payButton = page.getByRole('button', { name: /پرداخت امن با/ });
    await expect(payButton).toBeVisible({ timeout: 15000 });

    const billingRadios = page.locator('input[type="radio"][wire\\:model\\.live="billingPeriod"]');
    if ((await billingRadios.count()) > 0) {
      const anyChecked = await page
        .locator('input[type="radio"][wire\\:model\\.live="billingPeriod"]:checked')
        .count();
      if (anyChecked === 0) {
        await billingRadios.first().check({ force: true });
        await page.waitForTimeout(1000);
      }
    }
    await shot(page, '04-checkout-invoice.png');

    // 3. Redirect to Zibal sandbox and pay.
    await payButton.click();
    await page.waitForURL(/gateway\.zibal\.ir\/start\//, { timeout: 45000 });
    await page.waitForLoadState('domcontentloaded');
    await shot(page, '05-zibal-gateway.png');

    const successLink = page.getByRole('link', { name: /پرداخت تستی موفق/ }).first();
    await successLink.waitFor({ state: 'visible', timeout: 30000 });
    const successHref = await successLink.getAttribute('href');
    expect(successHref).toContain('/redirect/');
    await successLink.click();

    // Zibal sandbox shows an exit/interstitial page (inside an iframe at the same /start URL).
    // Its «ادامه» is a <button> inside an <a> that points to the callback verify URL.
    const exitResp = await page.request.get(successHref!, {
      headers: { referer: page.url() },
    });
    const exitHtml = await exitResp.text();
    const hrefMatch = exitHtml.match(/href="([^"]*\/checkout\/verify\/[^"]+)"/);
    expect(hrefMatch, 'verify link not found in Zibal exit page').toBeTruthy();
    const verifyHref = hrefMatch![1].replace(/&amp;/g, '&');
    await page.goto(verifyHref, { waitUntil: 'commit', timeout: 60000 });
    await page.waitForURL((url) => !url.hostname.includes('zibal.ir'), { timeout: 60000 });

    // 4. Callback -> verify -> splash -> tenant dashboard.
    await page.waitForTimeout(1500);
    if (!page.url().includes('/user/dashboard')) {
      const direct = page.locator('a:has-text("ورود مستقیم به داشبورد سامانه")');
      if (await direct.isVisible().catch(() => false)) {
        await direct.click().catch(() => {});
      }
    }
    await page.waitForURL(/\/user\/dashboard/, { timeout: 120000 });
    await page.waitForLoadState('networkidle');
    await shot(page, '06-tenant-dashboard-after-payment.png');

    const info = fixture(`inspect ${sub}`);
    expect(info.found).toBe(true);
    expect(info.status).toBe('active');
    expect(info.invoice_status).toBe('paid');
    expect(Number(info.modules.booking)).toBe(1);
    expect(info.admin_email).toBe(prep.buyer_email);

    // 5. Setup booking (provider, service, availability) inside the new tenant.
    const setup = fixture(`setup-tenant ${sub}`);

    // 6. Public provider page of the newly purchased subdomain is live.
    const { context, page: visitor } = await newVisitor(browser);
    await visitor.goto(`http://${sub}.crm-laravel.test/booking/provider/${setup.provider_id}`);
    await visitor.waitForLoadState('networkidle');
    await expect(visitor.getByText('دکتر سارا محمدی').first()).toBeVisible();
    await expect(visitor.getByText('ویزیت و مشاوره حضوری').first()).toBeVisible();
    await expect(visitor.getByText('ظرفیت نوبت‌دهی این مجموعه تکمیل شده است')).toHaveCount(0);
    await shot(visitor, '07-public-provider-after-purchase.png');
    await context.close();
  });

  test('۳) رزرو نوبت توسط کاربر نهایی از صفحه اصلی زیردامنه', async ({ browser }, testInfo) => {
    desktopOnly(testInfo.project.name);
    const state = fixture('create-state active');
    const sub = state.subdomain;
    const host = `http://${sub}.crm-laravel.test`;
    const { context, page } = await newVisitor(browser);

    // Subdomain home page (index) before entering booking.
    await page.goto(`${host}/`);
    await page.waitForLoadState('networkidle');
    await shot(page, '10-subdomain-home.png');

    // Booking landing.
    await page.goto(`${host}/booking`);
    await page.waitForLoadState('networkidle');
    await expect(page.getByText('ویزیت و مشاوره حضوری').first()).toBeVisible();
    await shot(page, '11-booking-index.png');

    // Provider (doctor) page.
    await page.goto(`${host}/booking/provider/${state.provider_id}`);
    await page.waitForLoadState('networkidle');
    await expect(page.getByText('دکتر سارا محمدی').first()).toBeVisible();
    await shot(page, '12-provider-page.png');

    // Service booking page via the provider page CTA.
    const earliest = page.waitForResponse(
      (r) => r.url().includes('/earliest') && r.request().method() === 'GET',
      { timeout: 20000 },
    );
    await page.getByRole('link', { name: 'انتخاب و رزرو' }).first().click();
    await expect(page).toHaveURL(new RegExp(`/booking/service/${state.service_id}`));
    await earliest;
    await page.waitForLoadState('networkidle');

    const earliestSlot = page.locator('button:has(span[x-text="buildSlotLabel(slot)"])').first();
    await expect(earliestSlot).toBeVisible({ timeout: 15000 });
    await shot(page, '13-service-page.png');
    await earliestSlot.click();

    // Info step (guest, password mode).
    await expect(page.locator('#client_full_name')).toBeVisible({ timeout: 15000 });
    await shot(page, '14-booking-info-step.png');

    await page.locator('#client_full_name').fill('علی رضایی');
    await page.locator('#client_phone').fill('09121234567');
    await page.locator('#client_password').fill('Test@12345');
    await page.getByRole('button', { name: 'ثبت نهایی نوبت' }).click();

    // Result page.
    await page.waitForURL(/\/booking\/result\//, { timeout: 30000 });
    await page.waitForLoadState('networkidle');
    await expect(page.getByText(/نوبت شما .*ثبت|ثبت.*نوبت/).first()).toBeVisible();
    await shot(page, '15-booking-result.png');

    const info = fixture(`inspect ${sub}`);
    expect(info.appointments).toBe(1);
    await context.close();
  });

  test('۴) رفتار صفحه عمومی در حالت‌های اتمام سهمیه، بدون نوبت‌دهی و خالی', async ({ browser }, testInfo) => {
    desktopOnly(testInfo.project.name);

    // --- Quota full ---
    const quota = fixture('create-state quota_full');
    {
      const { context, page } = await newVisitor(browser);
      const host = `http://${quota.subdomain}.crm-laravel.test`;

      await page.goto(`${host}/booking/provider/${quota.provider_id}`);
      await page.waitForLoadState('networkidle');
      await expect(page.getByText('ظرفیت نوبت‌دهی این مجموعه تکمیل شده است').first()).toBeVisible();
      await shot(page, '20-quota-full-provider.png');

      await page.goto(`${host}/booking`);
      await page.waitForLoadState('networkidle');
      await shot(page, '21-quota-full-booking-index.png');

      await page.goto(`${host}/booking/service/${quota.service_id}`);
      await page.waitForLoadState('networkidle');
      await shot(page, '22-quota-full-service.png');
      await context.close();
    }

    // --- Module off (tenant has no booking module) ---
    const noBooking = fixture('create-state no_booking');
    {
      const { context, page } = await newVisitor(browser);
      const host = `http://${noBooking.subdomain}.crm-laravel.test`;

      await page.goto(`${host}/booking/provider/${noBooking.provider_id}`);
      await page.waitForLoadState('networkidle');
      await expect(page.getByText(/رزرو آنلاین در حال حاضر برای این مجموعه فعال نیست/).first()).toBeVisible();
      await shot(page, '23-no-booking-provider.png');

      await page.goto(`${host}/booking`);
      await page.waitForLoadState('networkidle');
      await shot(page, '24-no-booking-booking-index.png');

      await page.goto(`${host}/`);
      await page.waitForLoadState('networkidle');
      await shot(page, '25-no-booking-home.png');
      await context.close();
    }

    // --- Feature off (module active, online_booking feature disabled) ---
    const featureOff = fixture('create-state feature_off');
    {
      const { context, page } = await newVisitor(browser);
      const host = `http://${featureOff.subdomain}.crm-laravel.test`;

      await page.goto(`${host}/booking/provider/${featureOff.provider_id}`);
      await page.waitForLoadState('networkidle');
      await expect(page.getByText(/رزرو آنلاین در حال حاضر برای این مجموعه فعال نیست/).first()).toBeVisible();
      await shot(page, '26-feature-off-provider.png');

      await page.goto(`${host}/booking`);
      await page.waitForLoadState('networkidle');
      await shot(page, '27-feature-off-booking-index.png');

      await page.goto(`${host}/booking/service/${featureOff.service_id}`);
      await page.waitForLoadState('networkidle');
      await shot(page, '28-feature-off-service.png');
      await context.close();
    }

    // --- Empty (booking active, no active service) ---
    const empty = fixture('create-state empty');
    {
      const { context, page } = await newVisitor(browser);
      const host = `http://${empty.subdomain}.crm-laravel.test`;

      await page.goto(`${host}/booking/provider/${empty.provider_id}`);
      await page.waitForLoadState('networkidle');
      await shot(page, '29-empty-provider.png');

      await page.goto(`${host}/booking`);
      await page.waitForLoadState('networkidle');
      await expect(page.getByText(/هیچ سرویسی برای رزرو یافت نشد|سرویس فعالی برای رزرو/).first()).toBeVisible();
      await shot(page, '30-empty-booking-index.png');
      await context.close();
    }
  });

  test('۵) هدر، فوتر و ورود/ثبت‌نام صفحه اصلی زیردامنه و صفحه رزرو', async ({ browser }, testInfo) => {
    desktopOnly(testInfo.project.name);
    const state = fixture('create-state active');
    const host = `http://${state.subdomain}.crm-laravel.test`;
    const { context, page } = await newVisitor(browser);

    await page.goto(`${host}/`);
    await page.waitForLoadState('networkidle');

    // The tenant main page is the tenant landing (portal theme, brand, booking section).
    await expect(page).toHaveTitle(new RegExp(state.subdomain));
    const homeHeader = page.locator('header').first();
    await expect(homeHeader).toBeVisible();
    await expect(page.getByText('خدمات قابل رزرو').first()).toBeVisible();
    await expect(page.locator('a[href*="/clients/login"]').filter({ visible: true }).first()).toBeVisible();
    await expect(page.locator('a[href$="/login"]').filter({ visible: true }).first()).toBeVisible();
    const homeFooter = page.locator('footer').first();
    await expect(homeFooter).toBeVisible();
    await expect(homeFooter).toContainText('تمامی حقوق محفوظ است');

    await homeHeader.screenshot({ path: path.join(SHOTS, '40-home-header.png') });
    await homeFooter.screenshot({ path: path.join(SHOTS, '41-home-footer.png') });
    await shot(page, '42-home-full.png');

    await page.locator('a[href$="/login"]').filter({ visible: true }).first().click();
    await page.waitForLoadState('networkidle');
    await expect(page.getByText(new RegExp(state.subdomain)).first()).toBeVisible();
    await shot(page, '43-home-login.png');
    await expect(page).toHaveURL(/\/login/);

    await page.goto(`${host}/login?intent=signup`);
    await page.waitForLoadState('networkidle');
    await shot(page, '44-home-signup.png');

    // Booking layout header/footer (portal).
    await page.goto(`${host}/booking/provider/${state.provider_id}`);
    await page.waitForLoadState('networkidle');
    const bookingHeader = page.locator('header').first();
    await expect(bookingHeader).toBeVisible();
    const portalLogin = page.locator('a[href*="/clients/login"]').first();
    await expect(portalLogin).toBeVisible();
    await expect(portalLogin).toContainText('ورود به پرتال');
    await expect(page.locator('footer').first()).toContainText('تمامی حقوق محفوظ است');

    await bookingHeader.screenshot({ path: path.join(SHOTS, '45-booking-header.png') });
    await page.locator('footer').first().screenshot({ path: path.join(SHOTS, '46-booking-footer.png') });

    await portalLogin.click();
    await page.waitForLoadState('networkidle');
    await shot(page, '47-client-portal-login.png');
    await expect(page).toHaveURL(/\/clients\/login/);

    await context.close();
  });
});
