<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\ContentForge\Entities\ContentSetting;
use Modules\Settings\Entities\Setting;
use Tests\TestCase;

class UserPaymentSettingsViewTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_pro_payment_settings_override_renders_ui_and_portal_components_and_saves(): void
    {
        $user = User::first() ?? User::factory()->create(['password' => bcrypt('password')]);
        ContentSetting::setValue('crm.theme_key', 'admin-pro');

        Setting::updateOrCreate(
            ['key' => 'bank_transfer_accounts'],
            ['value' => json_encode([
                [
                    'id' => 'bank_test_1',
                    'bank_name' => 'بانک سامان',
                    'owner_name' => 'آرش کاظمی',
                    'card_number' => '6219861012345678',
                    'account_number' => '800-100-200',
                    'iban' => 'IR060560000000100324000001',
                    'is_active' => true,
                ],
            ], JSON_UNESCAPED_UNICODE)]
        );

        $response = $this->actingAs($user)->get(route('user.settings.payment'));

        $response->assertOk()
            ->assertSee('تنظیمات مالی و پرداخت')
            ->assertSee('پایه و درگاه‌های آنلاین')
            ->assertSee('کارتخوان (POS) و پرداخت در محل')
            ->assertSee('حساب‌های انتقال بانکی')
            ->assertSee('پرداخت قسطی و سررسیدها')
            ->assertSee('id="test-zarinpal-btn"', false)
            ->assertSee('id="test-zibal-btn"', false)
            ->assertSee('id="test-behpardakht-btn"', false)
            ->assertSee('id="test-sep-btn"', false)
            ->assertSee('آرش کاظمی')
            ->assertSee('6219 8610 1234 5678')
            ->assertSee('data-alpine-managed', false)
            ->assertSee('۳۴۵,۲۰۰')
            ->assertSee('ui-cb-input', false)
            ->assertSee('confirmDelete', false)
            ->assertSee('window.toast', false)
            ->assertDontSee('font-mono', false)
            ->assertDontSee('/admin/modules', false)
            ->assertSee('داشبورد کاربری')
            ->assertSee('ذخیره تنظیمات مالی و پرداخت');

        $postResponse = $this->actingAs($user)->post(route('user.settings.payment.update'), [
            'payment_currency' => 'rial',
            'default_payment_gateway' => 'zibal',
            'active_payment_methods' => ['online', 'transfer'],
            'zarinpal_status' => 'active',
            'zarinpal_sandbox' => '1',
            'zibal_status' => 'active',
            'zibal_merchant_id' => 'zibal-test-merchant',
            'behpardakht_status' => 'inactive',
            'sep_status' => 'inactive',
            'pos_status' => 'inactive',
            'bank_transfer_status' => 'active',
            'cod_status' => 'inactive',
            'installment_status' => 'active',
            'installment_rounding_mode' => 'up',
            'installment_rounding_factor' => '5000',
            'installment_min_cheque_amount' => '15000000',
            'installment_due_days' => ['5', '15'],
        ]);

        $postResponse->assertRedirect();
        $this->assertSame('rial', Setting::where('key', 'payment_currency')->value('value'));
        $this->assertSame('zibal', Setting::where('key', 'default_payment_gateway')->value('value'));
        $this->assertSame('up', Setting::where('key', 'installment_rounding_mode')->value('value'));
        $this->assertSame('15000000', Setting::where('key', 'installment_min_cheque_amount')->value('value'));
    }
}
