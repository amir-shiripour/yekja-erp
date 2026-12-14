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
    await expect(page.locator('body')).toContainText('دامنه');
  });

  test('checkout stays public for a guest', async ({ page }) => {
    await page.goto('/pricing');
    await page.locator('a[href*="/get-started/checkout?package="]:visible').first().click();

    await expect(page).not.toHaveURL(/\/login/);
    await expect(page.locator('body')).not.toContainText('ورود به حساب کاربری');
  });
});
