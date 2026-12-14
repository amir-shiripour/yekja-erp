import { test, expect } from '@playwright/test';

/**
 * A new visitor starts from the pricing page, signs up on /login with a mobile
 * code, and goes back to the same checkout. One page does both sign in and
 * sign up.
 */
test.describe('Sign up with mobile code', () => {
  test('new mobile creates an account and returns to checkout', async ({ page }) => {
    // Sign-up is now governed by /settings#registration. This flow only runs
    // when an anonymous registration role has been enabled there.
    const registration = await page.request.get('/register');
    test.skip(registration.status() === 404, 'Public registration is disabled in /settings#registration');
    test.setTimeout(60_000);

    // A fresh number per run keeps the test repeatable.
    const mobile = '09' + String(Date.now()).slice(-9);

    // 1. Start from the pricing page and keep the chosen package.
    await page.goto('/pricing');
    const cta = page.locator('a[href*="/get-started/checkout?package="]:visible').first();
    const href = await cta.getAttribute('href');
    const packageId = new URL(href!, 'http://localhost').searchParams.get('package');
    expect(packageId).toBeTruthy();

    // 2. The signup intent goes to the single auth page.
    await page.goto(`/login?intent=signup&package=${packageId}`);

    await page.locator('#identifier').fill(mobile);
    await page.getByRole('button', { name: 'ادامه' }).click();

    await expect(page.locator('#code')).toBeVisible();

    // 3. Read the development code that the app prints on screen.
    const hint = page.getByText('کد تست').locator('..');
    const hintText = (await hint.textContent()) ?? '';
    const code = (hintText.match(/\d{6}/) ?? [])[0];
    expect(code, 'development OTP code must be visible').toBeTruthy();

    await page.locator('#code').fill(code!);
    await page.getByRole('button', { name: 'تایید و ادامه' }).click();

    // 4. The phone is verified, so the profile step opens.
    await expect(page.locator('#name')).toBeVisible();
    await page.locator('#name').fill('کاربر آزمایشی');
    await page.locator('input[type="checkbox"]').last().check();
    await page.getByRole('button', { name: 'ساخت حساب' }).click();

    // 5. The chosen package is not lost: the buyer lands in checkout.
    await page.waitForURL(/\/get-started\/checkout/, { timeout: 30_000 });

    const landed = new URL(page.url());
    expect(landed.searchParams.get('package')).toBe(packageId);
  });

  test('existing workspace member signs in by mobile and lands in the workspace', async ({ page }) => {
    // Members who already have an account must not be asked for a password twice.
    await page.goto('/login');
    await page.locator('#identifier').fill('09120000002');
    await page.getByRole('button', { name: 'ادامه' }).click();

    await expect(page.locator('#code')).toBeVisible();

    const hint = page.getByText('کد تست').locator('..');
    const code = ((await hint.textContent()) ?? '').match(/\d{6}/)?.[0];
    expect(code, 'development OTP code must be visible').toBeTruthy();

    await page.locator('#code').fill(code!);
    await page.getByRole('button', { name: 'تایید و ادامه' }).click();

    await page.waitForURL(/demo\/user\/dashboard/, { timeout: 20_000 });
    await expect(page).not.toHaveURL(/demo\/login/);
  });

  test('wrong code does not create an account', async ({ page }) => {
    const mobile = '09' + String(Date.now() + 1).slice(-9);

    await page.goto('/login');
    await page.locator('#identifier').fill(mobile);
    await page.getByRole('button', { name: 'ادامه' }).click();
    await expect(page.locator('#code')).toBeVisible();

    await page.locator('#code').fill('000000');
    await page.getByRole('button', { name: 'تایید و ادامه' }).click();

    await expect(page.locator('#code')).toBeVisible();
    await expect(page.locator('body')).toContainText('نادرست یا منقضی');
  });
});
