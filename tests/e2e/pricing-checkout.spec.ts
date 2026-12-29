import { test, expect } from '@playwright/test';

/**
 * A buyer picks a package on /pricing and goes straight to checkout.
 * No login wall in between.
 */
test.describe('Pricing to checkout', () => {
  test('pricing page lists the active packages', async ({ page }) => {
    await page.goto('/pricing');

    await expect(page.getByText('شروع رایگان').first()).toBeVisible();
    await expect(page.getByText('حرفه‌ای').first()).toBeVisible();
    await expect(page.getByText('سازمانی').first()).toBeVisible();
  });

  test('package button opens checkout with that package, without login', async ({ page }) => {
    await page.goto('/pricing');

    // The pricing table keeps one CTA per billing period and hides the rest.
    const cta = page.locator('a[href*="/get-started/checkout?package="]:visible').first();
    const href = await cta.getAttribute('href');
    expect(href).toBeTruthy();

    const packageId = new URL(href!, 'http://localhost').searchParams.get('package');
    expect(packageId).toBeTruthy();

    await cta.click();

    await expect(page).toHaveURL(/\/get-started\/checkout/);
    await expect(page).toHaveURL(new RegExp(`package=${packageId}`));
    await expect(page.locator('#checkout-mobile')).toBeVisible();
  });

  test('existing mobile is refused with a login link', async ({ page }) => {
    await page.goto('/pricing');
    await page.locator('a[href*="/get-started/checkout?package="]:visible').first().click();

    await page.locator('#checkout-mobile').fill('09120000002');
    await page.getByRole('button', { name: 'ادامه', exact: true }).click();

    await expect(page.locator('body')).toContainText('با این شماره تلفن قبلا سامانه ساخته شده');
    await expect(page.locator('body a[href*="/login"]').last()).toBeVisible();
  });

  test('new mobile verifies OTP then asks for the buyer name', async ({ page }) => {
    await page.goto('/pricing');
    await page.locator('a[href*="/get-started/checkout?package="]:visible').first().click();

    const mobile = '09' + String(Date.now()).slice(-9);
    await page.locator('#checkout-mobile').fill(mobile);
    await page.getByRole('button', { name: 'ادامه', exact: true }).click();

    // OTP step: the dev hint shows the code in the local environment.
    await expect(page.locator('#checkout-otp')).toBeVisible();
    const body = await page.locator('body').innerText();
    const match = body.match(/کد تست \(فقط محیط توسعه\):\s*(\d{4,6})/);
    expect(match, 'dev hint OTP should be shown in local environment').not.toBeNull();
    // Filling all digits auto-submits; no button click needed.
    await page.locator('#checkout-otp').fill(match![1]);

    await expect(page.locator('#checkout-name')).toBeVisible();
  });

  test('checkout stays public for a guest', async ({ page }) => {
    await page.goto('/pricing');
    await page.locator('a[href*="/get-started/checkout?package="]:visible').first().click();

    await expect(page).not.toHaveURL(/\/login/);
    await expect(page.locator('body')).not.toContainText('ورود به حساب کاربری');
  });
});
