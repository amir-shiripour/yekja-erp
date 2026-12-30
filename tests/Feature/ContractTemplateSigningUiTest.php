<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\ContractForge\App\Models\ContractTemplate;
use Modules\ContractForge\Support\SigningMode;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ContractTemplateSigningUiTest extends TestCase
{
    use DatabaseTransactions;

    private function makeAdmin(): User
    {
        foreach (['contractforge', 'resellerhub', 'sms'] as $slug) {
            DB::table('modules')->updateOrInsert(
                ['slug' => $slug],
                [
                    'name' => ucfirst($slug),
                    'version' => '1.0.0',
                    'active' => 1,
                    'installed' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        $user = User::create([
            'name' => 'ادمین قالب قرارداد',
            'email' => 'template-ui-' . uniqid() . '@example.test',
            'mobile' => '0912' . random_int(1000000, 9999999),
            'password' => Hash::make('Secret123456!'),
        ]);

        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web'], ['display_name' => 'مدیر کل']);
        $user->assignRole('super-admin');

        $permissions = ['contractforge.view', 'contractforge.manage', 'contractforge.settings.manage'];
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user->givePermissionTo($permissions);

        return $user;
    }

    private function templatePayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'قالب تست ' . uniqid(),
            'entity_type' => 'user',
            'purpose' => 'general',
            'signing_mode' => SigningMode::Inherit->value,
        ], $overrides);
    }

    public function test_template_create_page_uses_signing_modes_and_presets(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin)->get(route('user.contracts.templates.create'));
        $response->assertOk();
        $response->assertSee('امضای الکترونیکی این قالب');
        $response->assertSee('پیش‌فرض سامانه');
        $response->assertSee('ساده');
        $response->assertSee('فقط کاربر باید مفاد قرارداد را بخواند و تیک تأیید بزند.');
        $response->assertSee('استاندارد / KYC');
        $response->assertSee('name="signing_mode"', false);
        $response->assertDontSee('@js(', false);
        $response->assertSee('x-data', false);
    }

    public function test_template_signing_presets_store_minimal_config_and_preserve_inheritance(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post(route('user.contracts.templates.store'), $this->templatePayload([
                'name' => 'قالب KYC پیش‌فرض',
                'signing_mode' => SigningMode::Strict->value,
            ]))
            ->assertRedirect(route('user.contracts.templates.index'));

        $template = ContractTemplate::query()->where('name', 'قالب KYC پیش‌فرض')->firstOrFail();
        $this->assertSame(SigningMode::Strict, SigningMode::fromConfig($template->signing_config));
        $this->assertTrue($template->signing_config['checkbox_required']);
        $this->assertTrue($template->signing_config['hand_required']);
        $this->assertTrue($template->signing_config['otp_required']);
        $this->assertArrayNotHasKey('otp_length', $template->signing_config, 'پارامترهای OTP باید از تنظیمات کلی ارث ببرند.');

        // Edit with simple preset.
        $this->actingAs($admin)
            ->put(route('user.contracts.templates.update', $template->id), $this->templatePayload([
                'name' => $template->name,
                'signing_mode' => SigningMode::Simple->value,
            ]))
            ->assertRedirect(route('user.contracts.templates.index'));

        $template->refresh();
        $this->assertSame(SigningMode::Simple, SigningMode::fromConfig($template->signing_config));
        $this->assertTrue($template->signing_config['checkbox_required']);
        $this->assertFalse($template->signing_config['hand_enabled']);
        $this->assertFalse($template->signing_config['otp_enabled']);

        // Edit back to inherit -> signing_config is null.
        $this->actingAs($admin)
            ->put(route('user.contracts.templates.update', $template->id), $this->templatePayload([
                'name' => $template->name,
                'signing_mode' => SigningMode::Inherit->value,
            ]))
            ->assertRedirect(route('user.contracts.templates.index'));

        $template->refresh();
        $this->assertNull($template->signing_config);
        $this->assertSame(SigningMode::Inherit, SigningMode::fromConfig($template->signing_config));
    }

    public function test_custom_signing_requires_at_least_one_required_method_and_keeps_custom_otp_overrides(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post(route('user.contracts.templates.store'), $this->templatePayload([
                'name' => 'قالب سفارشی ناقص',
                'signing_mode' => SigningMode::Custom->value,
                'signing_checkbox_enabled' => 1,
                'signing_checkbox_required' => 0,
                'signing_hand_enabled' => 0,
                'signing_otp_enabled' => 0,
            ]))
            ->assertSessionHasErrors('signing_mode');

        $this->assertNull(ContractTemplate::query()->where('name', 'قالب سفارشی ناقص')->first());

        $this->actingAs($admin)
            ->post(route('user.contracts.templates.store'), $this->templatePayload([
                'name' => 'قالب سفارشی کامل',
                'signing_mode' => SigningMode::Custom->value,
                'signing_checkbox_enabled' => 1,
                'signing_checkbox_required' => 1,
                'signing_checkbox_text' => 'متن سفارشی پذیرش',
                'signing_hand_enabled' => 1,
                'signing_hand_required' => 1,
                'signing_hand_embed_in_pdf' => 1,
                'signing_otp_enabled' => 1,
                'signing_otp_required' => 1,
                'signing_otp_length' => 6,
                'signing_otp_ttl' => 7,
            ]))
            ->assertRedirect(route('user.contracts.templates.index'));

        $template = ContractTemplate::query()->where('name', 'قالب سفارشی کامل')->firstOrFail();
        $this->assertSame(SigningMode::Custom, SigningMode::fromConfig($template->signing_config));
        $this->assertSame('متن سفارشی پذیرش', $template->signing_config['checkbox_text']);
        $this->assertSame(6, $template->signing_config['otp_length']);
        $this->assertSame(7, $template->signing_config['otp_ttl']);
    }

    public function test_preset_ignores_stale_custom_fields_and_update_preserves_omitted_fields(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post(route('user.contracts.templates.store'), $this->templatePayload([
                'name' => 'قالب حفظ داده تست',
                'signing_mode' => SigningMode::Strict->value,
                // Stale custom values from hidden fields must not block or leak into a preset.
                'signing_otp_length' => 99,
                'signing_checkbox_text' => 'متن قدیمی مخفی',
                'blocks' => [
                    ['type' => 'text', 'content' => 'متن اصلی قرارداد'],
                ],
                'css_style' => '.contract-container { color: red; }',
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('user.contracts.templates.index'));

        $template = ContractTemplate::query()->where('name', 'قالب حفظ داده تست')->firstOrFail();
        $this->assertSame(SigningMode::Strict, SigningMode::fromConfig($template->signing_config));
        $this->assertArrayNotHasKey('otp_length', $template->signing_config);
        $this->assertArrayNotHasKey('checkbox_text', $template->signing_config);
        $this->assertSame('متن اصلی قرارداد', $template->blocks[0]['content']);

        // Signing-only update must keep existing blocks and CSS when they are omitted.
        $this->actingAs($admin)
            ->put(route('user.contracts.templates.update', $template->id), $this->templatePayload([
                'name' => $template->name,
                'signing_mode' => SigningMode::Simple->value,
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('user.contracts.templates.index'));

        $template->refresh();
        $this->assertSame('متن اصلی قرارداد', $template->blocks[0]['content']);
        $this->assertSame('.contract-container { color: red; }', $template->css_style);

        // Disabled OTP must not store stale OTP parameters in custom mode.
        $this->actingAs($admin)
            ->post(route('user.contracts.templates.store'), $this->templatePayload([
                'name' => 'قالب بدون OTP تست',
                'signing_mode' => SigningMode::Custom->value,
                'signing_checkbox_enabled' => 1,
                'signing_checkbox_required' => 1,
                'signing_hand_enabled' => 0,
                'signing_otp_enabled' => 0,
                'signing_otp_required' => 0,
                'signing_otp_length' => 6,
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('user.contracts.templates.index'));

        $noOtpTemplate = ContractTemplate::query()->where('name', 'قالب بدون OTP تست')->firstOrFail();
        $this->assertArrayNotHasKey('otp_length', $noOtpTemplate->signing_config);
    }

    public function test_template_toggle_active_duplicate_copy_and_index_signing_badge_work(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post(route('user.contracts.templates.store'), $this->templatePayload([
                'name' => 'قالب فعال‌سازی تست',
                'signing_mode' => SigningMode::Strict->value,
            ]))
            ->assertRedirect(route('user.contracts.templates.index'));

        $template = ContractTemplate::query()->where('name', 'قالب فعال‌سازی تست')->firstOrFail();
        $this->assertTrue($template->is_active);

        $index = $this->actingAs($admin)->get(route('user.contracts.templates.index'));
        $index->assertOk();
        $index->assertSee('حالت امضا');
        $index->assertSee(SigningMode::Strict->label());
        $index->assertSee('duplicate_id=' . $template->id, false);
        $index->assertSee(route('user.contracts.templates.toggle_active', $template->id), false);

        $this->actingAs($admin)
            ->patch(route('user.contracts.templates.toggle_active', $template->id))
            ->assertRedirect();
        $this->assertFalse($template->refresh()->is_active);

        $this->actingAs($admin)
            ->patch(route('user.contracts.templates.toggle_active', $template->id))
            ->assertRedirect();
        $this->assertTrue($template->refresh()->is_active);

        $copyPage = $this->actingAs($admin)->get(route('user.contracts.templates.create', ['duplicate_id' => $template->id]));
        $copyPage->assertOk();
        $copyPage->assertSee('کپی از قالب فعال‌سازی تست');
    }

    public function test_settings_summary_and_manual_modal_hide_kyc_templates(): void
    {
        $admin = $this->makeAdmin();

        $settings = $this->actingAs($admin)->get(route('user.contracts.settings.edit'));
        $settings->assertOk();
        $settings->assertSee('تنظیمات قرارداد و امضا');
        $settings->assertSee('خلاصه امضای پیش‌فرض سامانه');

        $this->actingAs($admin)->post(route('user.contracts.templates.store'), $this->templatePayload([
            'name' => 'قالب عمومی منو تست',
            'purpose' => 'general',
        ]))->assertRedirect();
        $this->actingAs($admin)->post(route('user.contracts.templates.store'), $this->templatePayload([
            'name' => 'قالب KYC منو تست',
            'purpose' => 'kyc',
        ]))->assertRedirect();

        $contracts = $this->actingAs($admin)->get(route('user.contracts.index'));
        $contracts->assertOk();
        $contracts->assertSee('قالب عمومی منو تست');
        $contracts->assertDontSee('قالب KYC منو تست');
    }
}
