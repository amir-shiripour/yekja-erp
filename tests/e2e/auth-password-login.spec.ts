import { test, expect } from '@playwright/test';
import { execFileSync } from 'child_process';

const PASSWORD = 'Admin@12345';

function php(code: string): string {
  return execFileSync('php', ['-r', code], { cwd: process.cwd(), encoding: 'utf8' }).trim();
}

function bootstrap(): string {
  return "require 'vendor/autoload.php'; $a=require 'bootstrap/app.php'; $a->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); ";
}

function readChannel(): string {
  return php(bootstrap() + `
    $v = Illuminate\\Support\\Facades\\DB::table('settings')->whereNull('tenant_id')->where('key', 'auth_channel')->value('value');
    echo $v === null ? '' : $v;
  `);
}

function setChannel(value: string): void {
  php(bootstrap() + `
    if ('${value}' === '') {
        Illuminate\\Support\\Facades\\DB::table('settings')->whereNull('tenant_id')->where('key', 'auth_channel')->delete();
    } else {
        Illuminate\\Support\\Facades\\DB::table('settings')->updateOrInsert(
            ['tenant_id' => null, 'key' => 'auth_channel'],
            ['value' => '${value}']
        );
    }
  `);
}

// These flows cover the e-mail channel (first step asks for an e-mail address).
let originalChannel = '';

test.beforeAll(() => {
  originalChannel = readChannel();
  setChannel('email');
});

test.afterAll(() => {
  setChannel(originalChannel);
});

async function openPasswordStep(page: import('@playwright/test').Page, email: string, startPath = '/login') {
  await page.goto(startPath);
  await page.waitForLoadState('networkidle');

  await page.locator('#identifier').fill(email);

  const next = page.getByRole('button', { name: 'ادامه' });
  await expect(next).toBeEnabled();
  await next.click();

  await expect(page.locator('#password')).toBeVisible({ timeout: 15000 });
}

async function passwordLogin(page: import('@playwright/test').Page, email: string, startPath = '/login') {
  await openPasswordStep(page, email, startPath);

  await page.locator('#password').fill(PASSWORD);
  await page.getByRole('button', { name: 'ورود به سیستم' }).click();
}

test.describe('Password login', () => {
  test('workspace admin signs in centrally and lands in the workspace dashboard', async ({ page }) => {
    // The workspace has its own session. The central login hands the visitor
    // over with a one-time ticket, so the password is asked only once.
    await passwordLogin(page, 'tenant-admin@yekja.local', '/login');

    await expect(page).toHaveURL(/demo\/user\/dashboard/, { timeout: 15000 });
    await expect(page).not.toHaveURL(/demo\/login/);
    await expect(page).not.toHaveURL(/\/admin/);
  });

  test('workspace member can still sign in on the workspace address', async ({ page }) => {
    // Existing members often bookmark their own address.
    await passwordLogin(page, 'tenant-admin@yekja.local', '/demo/login');

    await expect(page).toHaveURL(/demo\/user\/dashboard/);
  });

  test('workspace logout ends the session for good', async ({ page }) => {
    await passwordLogin(page, 'tenant-admin@yekja.local', '/login');
    await expect(page).toHaveURL(/demo\/user\/dashboard/, { timeout: 15000 });

    await page.locator('form[action*="/logout"]').first().evaluate((form: HTMLFormElement) => form.submit());

    await page.waitForLoadState('networkidle');

    // The central page must ask for the password again, not bounce back.
    await page.goto('/login');
    await expect(page.locator('#identifier')).toBeVisible();
  });

  test('super admin lands in the admin panel', async ({ page }) => {
    await passwordLogin(page, 'admin@yekja.local');

    await expect(page).toHaveURL(/\/admin/);
    await expect(page).not.toHaveURL(/user\/dashboard/);
  });

  test('wrong password shows an error and keeps the identifier on the password step', async ({ page }) => {
    await openPasswordStep(page, 'tenant-admin@yekja.local');

    await page.locator('#password').fill('wrong-password');
    await page.getByRole('button', { name: 'ورود به سیستم' }).click();

    await expect(page).toHaveURL(/\/login/);
    await expect(page.getByText('ایمیل/شماره موبایل یا رمز عبور اشتباه است.')).toBeVisible();
    await expect(page.locator('#password')).toBeVisible();
    await expect(page.locator('input[name="email"]')).toHaveValue('tenant-admin@yekja.local');
  });
});
