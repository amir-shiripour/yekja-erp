import { test, expect } from '@playwright/test';
import { execFileSync } from 'child_process';

/**
 * First-step identifier channel (`auth_channel`):
 *  - default is mobile for every tenant: the first step asks for a mobile number;
 *  - email channel: the first step asks for an e-mail and opens the password step
 *    only — no OTP and no password/OTP method choice;
 *  - the central system stores its own override (tenant_id = 0) so choosing "both"
 *    on crm-laravel.test never leaks to tenants (they inherit the global default);
 *  - the same logic drives every auth theme (yekja-website, tenant-landing,
 *    default CRM view).
 */
const CENTRAL = 0;

function php(code: string): string {
  return execFileSync('php', ['-r', code], { cwd: process.cwd(), encoding: 'utf8' }).trim();
}

function bootstrap(): string {
  return "require 'vendor/autoload.php'; $a=require 'bootstrap/app.php'; $a->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); ";
}

/** tenantId = null reads the global platform default; 0 reads the central override. */
function getSetting(key: string, tenantId: number | null = null): string {
  const where = tenantId === null ? "whereNull('tenant_id')" : `where('tenant_id', ${tenantId})`;
  return php(bootstrap() + `
    $v = Illuminate\\Support\\Facades\\DB::table('settings')->${where}->where('key', '${key}')->value('value');
    echo $v === null ? '' : $v;
  `);
}

function setSetting(key: string, value: string, tenantId: number | null = null): void {
  const where = tenantId === null ? "whereNull('tenant_id')" : `where('tenant_id', ${tenantId})`;
  const row = tenantId === null
    ? `['tenant_id' => null, 'key' => '${key}']`
    : `['tenant_id' => ${tenantId}, 'key' => '${key}']`;
  php(bootstrap() + (value === ''
    ? `Illuminate\\Support\\Facades\\DB::table('settings')->${where}->where('key', '${key}')->delete();`
    : `Illuminate\\Support\\Facades\\DB::table('settings')->updateOrInsert(${row}, ['value' => '${value}']);`));
}

test.describe('First-step identifier channel', () => {
  test.skip(({ isMobile }) => isMobile, 'Desktop layout covers these flows');

  let originalCentralChannel = '';
  let originalGlobalChannel = '';
  let originalTheme = '';

  test.beforeAll(() => {
    originalCentralChannel = getSetting('auth_channel', CENTRAL);
    originalGlobalChannel = getSetting('auth_channel');
    originalTheme = getSetting('app_theme');
    setSetting('auth_channel', 'mobile', CENTRAL);
    setSetting('auth_channel', 'mobile');
  });

  test.afterAll(() => {
    setSetting('auth_channel', originalCentralChannel, CENTRAL);
    setSetting('auth_channel', originalGlobalChannel);
    setSetting('app_theme', originalTheme);
  });

  test('default mobile channel asks for a mobile number and rejects e-mail', async ({ page }) => {
    setSetting('app_theme', 'yekja-website');

    await page.goto('/login', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('label[for="identifier"]')).toHaveText('شماره موبایل');
    await expect(page.locator('#identifier')).toHaveAttribute('type', 'text');
    await expect(page.locator('#identifier')).toHaveAttribute('inputmode', 'tel');
    await expect(page.locator('body')).not.toContainText('شماره موبایل یا ایمیل');

    await page.locator('#identifier').fill('tenant-admin@yekja.local');
    await page.getByRole('button', { name: 'ادامه' }).click();

    // Client-side mobile validation stops an e-mail before it ever reaches the server.
    await expect(page.locator('#password')).toHaveCount(0);
    await expect(page.locator('#code')).toHaveCount(0);
    await expect(page.locator('body')).toContainText('فرمت شماره موبایل صحیح نیست');
  });

  test('email channel asks for e-mail only and opens the password step without OTP', async ({ page }) => {
    setSetting('app_theme', 'yekja-website');
    setSetting('auth_channel', 'email', CENTRAL);

    try {
      await page.goto('/login', { waitUntil: 'domcontentloaded' });
      await expect(page.locator('label[for="identifier"]')).toHaveText('ایمیل');
      await expect(page.locator('#identifier')).toHaveAttribute('type', 'email');
      await expect(page.locator('#identifier')).toHaveAttribute('inputmode', 'email');
      await expect(page.locator('#identifier')).toHaveAttribute('placeholder', 'you@example.com');
      await expect(page.locator('body')).not.toContainText('شماره موبایل یا ایمیل');

      await page.locator('#identifier').fill('tenant-admin@yekja.local');
      await page.getByRole('button', { name: 'ادامه' }).click();

      await expect(page.locator('#password')).toBeVisible({ timeout: 15_000 });
      await expect(page.locator('#auth-switch-otp')).toHaveCount(0);
      await expect(page.locator('#auth-method-otp')).toHaveCount(0);
      await expect(page.locator('#code')).toHaveCount(0);
      await expect(page.locator('body')).not.toContainText('ورود یا ثبت‌نام با کد پیامکی');
      await expect(page.locator('body')).not.toContainText('نحوه ورود خود را انتخاب کنید');
    } finally {
      setSetting('auth_channel', 'mobile', CENTRAL);
    }
  });

  test('central override does not leak to tenant login pages', async ({ page }) => {
    // Central system is "both", platform default (inherited by tenants) is mobile.
    setSetting('auth_channel', 'both', CENTRAL);
    setSetting('auth_channel', 'mobile');

    try {
      await page.goto('/login', { waitUntil: 'domcontentloaded' });
      await expect(page.locator('label[for="identifier"]')).toHaveText('شماره موبایل یا ایمیل');

      await page.goto('/demo-clinic/login', { waitUntil: 'domcontentloaded' });
      await expect(page.locator('label[for="identifier"]')).toHaveText('شماره موبایل');
      await expect(page.locator('#identifier')).toHaveAttribute('inputmode', 'tel');
      await expect(page.locator('body')).not.toContainText('شماره موبایل یا ایمیل');
    } finally {
      setSetting('auth_channel', 'mobile', CENTRAL);
    }
  });

  test('tenant login theme follows the platform default channel', async ({ page }) => {
    setSetting('auth_channel', 'email');

    try {
      await page.goto('/demo/login', { waitUntil: 'domcontentloaded' });
      await expect(page.locator('label[for="identifier"]')).toHaveText('ایمیل');
      await expect(page.locator('#identifier')).toHaveAttribute('type', 'email');
      await expect(page.locator('body')).not.toContainText('شماره موبایل یا ایمیل');

      await page.locator('#identifier').fill('tenant-admin@yekja.local');
      await page.getByRole('button', { name: 'ادامه' }).click();
      await expect(page.locator('#password')).toBeVisible({ timeout: 15_000 });
      await expect(page.locator('#auth-switch-otp')).toHaveCount(0);
    } finally {
      setSetting('auth_channel', 'mobile');
    }
  });

  test('settings registration tab exposes the mobile/email/both channel select', async ({ page }) => {
    await page.goto('/_e2e/login?email=admin@yekja.local&redirect=/settings', { waitUntil: 'domcontentloaded' });
    const select = page.locator('select[name="auth_channel"]');
    await expect(select).toHaveCount(1);
    await expect(select.locator('option[value="mobile"]')).toHaveCount(1);
    await expect(select.locator('option[value="email"]')).toHaveCount(1);
    await expect(select.locator('option[value="both"]')).toHaveCount(1);
    await expect(select).toHaveValue('mobile');
  });

  test('both channel accepts e-mail and mobile in the same step', async ({ page }) => {
    setSetting('app_theme', 'yekja-website');
    setSetting('auth_channel', 'both', CENTRAL);

    try {
      await page.goto('/login', { waitUntil: 'domcontentloaded' });
      await expect(page.locator('label[for="identifier"]')).toHaveText('شماره موبایل یا ایمیل');
      await expect(page.locator('#identifier')).toHaveAttribute('type', 'text');
      await expect(page.locator('#identifier')).toHaveAttribute('inputmode', 'text');
      await expect(page.locator('#identifier')).toHaveAttribute('placeholder', '09123456789 یا you@example.com');

      // Mobile keeps the password/OTP method choice.
      await page.locator('#identifier').fill('09120000000');
      await page.getByRole('button', { name: 'ادامه' }).click();
      await expect(page.locator('#auth-method-otp')).toBeVisible({ timeout: 10_000 });
      await expect(page.locator('#auth-method-password')).toBeVisible();

      // E-mail goes to the password step with no OTP option and signs in.
      await page.locator('.auth-edit').first().click();
      await expect(page.locator('#identifier')).toBeVisible();
      await page.locator('#identifier').fill('tenant-admin@yekja.local');
      await page.getByRole('button', { name: 'ادامه' }).click();
      await expect(page.locator('#password')).toBeVisible({ timeout: 15_000 });
      await expect(page.locator('#auth-switch-otp')).toHaveCount(0);
      await expect(page.locator('#auth-method-otp')).toHaveCount(0);

      await page.locator('#password').fill('Admin@12345');
      await page.getByRole('button', { name: 'ورود به سیستم' }).click();
      await expect(page).toHaveURL(/demo\/user\/dashboard/, { timeout: 20_000 });
    } finally {
      setSetting('auth_channel', 'mobile', CENTRAL);
    }
  });

  test('default CRM theme follows the same channel', async ({ page }) => {
    setSetting('app_theme', 'default');
    setSetting('auth_channel', 'email', CENTRAL);

    try {
      await page.goto('/login', { waitUntil: 'domcontentloaded' });
      await expect(page.locator('label[for="identifier"]')).toHaveText('ایمیل');
      await expect(page.locator('#identifier')).toHaveAttribute('type', 'email');
      await expect(page.locator('#identifier')).toHaveAttribute('inputmode', 'email');

      await page.locator('#identifier').fill('tenant-admin@yekja.local');
      await page.getByRole('button', { name: 'ادامه' }).click();
      await expect(page.locator('#password')).toBeVisible({ timeout: 15_000 });
      await expect(page.locator('#auth-switch-otp')).toHaveCount(0);
    } finally {
      setSetting('auth_channel', 'mobile', CENTRAL);
      setSetting('app_theme', 'yekja-website');
    }
  });
});
