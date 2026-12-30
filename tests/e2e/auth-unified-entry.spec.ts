import { test, expect } from '@playwright/test';
import { execFileSync } from 'child_process';

function php(code: string): string {
  return execFileSync('php', ['-r', code], { cwd: process.cwd(), encoding: 'utf8' }).trim();
}

function setChannel(value: string): void {
  php("require 'vendor/autoload.php'; $a=require 'bootstrap/app.php'; $a->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); " +
    (value === ''
      ? "Illuminate\\Support\\Facades\\DB::table('settings')->whereNull('tenant_id')->where('key', 'auth_channel')->delete();"
      : `Illuminate\\Support\\Facades\\DB::table('settings')->updateOrInsert(['tenant_id' => null, 'key' => 'auth_channel'], ['value' => '${value}']);`));
}

function currentChannel(): string {
  return php("require 'vendor/autoload.php'; $a=require 'bootstrap/app.php'; $a->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); " +
    "echo Illuminate\\Support\\Facades\\DB::table('settings')->whereNull('tenant_id')->where('key', 'auth_channel')->value('value') ?? '';");
}

/**
 * There is one way in: /login signs in an existing user and creates a new
 * account. The old /get-started portal only redirects there.
 */
test.describe('Unified auth entry', () => {
  test('landing page shows one auth button that points to /login', async ({ page, isMobile }) => {
    await page.goto('/', { waitUntil: 'domcontentloaded', timeout: 60_000 });

    if (isMobile) {
      // The auth button lives in the drawer on a small screen.
      await page.locator('.mobile-menu-btn').click();
    }

    await expect(page.locator('a[href$="/login"]:visible').first()).toBeVisible();

    // The old second button (signup portal) must be gone everywhere.
    await expect(page.locator('a[href*="/get-started"]')).toHaveCount(0);
    await expect(page.locator('a[href$="/register"]')).toHaveCount(0);
  });

  test('get-started keeps old links alive with a 301 to login', async ({ page }) => {
    // Follow nothing: assert the redirect itself.
    const response = await page.request.get('/get-started?package=1&period=yearly_price', {
      maxRedirects: 0,
    });

    expect(response.status()).toBe(301);
    expect(response.headers()['location']).toContain('/login?intent=signup');
    expect(response.headers()['location']).toContain('package=1');
  });

  test('login page shows the single identifier step', async ({ page }) => {
    await page.goto('/login');

    // Every theme ships its own wording: "ورود یا ساخت حساب" or "ورود یا ثبت‌نام در …".
    await expect(page.getByRole('heading', { name: /ورود یا (ساخت حساب|ثبت.?نام)/ })).toBeVisible();
    await expect(page.locator('#identifier')).toBeVisible();
    await expect(page.getByRole('button', { name: 'ادامه' })).toBeVisible();
  });

  test('email identifier opens the password step, not a second page', async ({ page }) => {
    // E-mail is the first-step identifier only in the e-mail channel.
    const original = currentChannel();
    setChannel('email');
    try {
      await page.goto('/login');

      await page.locator('#identifier').fill('tenant-admin@yekja.local');
      await page.getByRole('button', { name: 'ادامه' }).click();

      await expect(page.locator('#password')).toBeVisible({ timeout: 15_000 });
      await expect(page).toHaveURL(/\/login/);
    } finally {
      setChannel(original);
    }
  });
});
