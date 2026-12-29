<?php

declare(strict_types=1);

namespace Modules\ResellerHub\Tests\Unit;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Modules\ResellerHub\App\Livewire\Portal\Checkout;
use Modules\ResellerHub\Tests\TestCase;
use Modules\ResellerHub\Tests\Unit\Concerns\UsesIsolatedDatabase;

/**
 * The checkout identity gate shared by /pricing and /login sign-ups:
 * mobile first, existing numbers are sent to login, new numbers ask for a
 * name and continue to the invoice with an auto-generated subdomain.
 */
class CheckoutIdentityGateTest extends TestCase
{
    use UsesIsolatedDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootIsolatedDatabase();
        $this->createUsersTable();
        if (!Schema::hasColumn('users', 'remember_token')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->rememberToken();
            });
        }
        $this->createSettingsTable();
        $this->createResellerSettingsTable();
        $this->createResellersTable();
        $this->createTenantsTable();
        $this->createResellerPackagesTable();
        $this->createSmsOtpsTable();
    }

    protected function tearDown(): void
    {
        Auth::logout();
        DB::table('settings')->delete();
        $this->shutdownIsolatedDatabase();
        parent::tearDown();
    }

    public function test_existing_mobile_is_refused_with_login_message(): void
    {
        User::create([
            'name' => 'Existing Buyer',
            'mobile' => '09121234567',
            'email' => 'existing@example.test',
            'password' => bcrypt('secret'),
        ]);

        Livewire::test(Checkout::class)
            ->set('mobile', '09121234567')
            ->call('submitMobile')
            ->assertSet('mobileExists', true)
            ->assertSet('identityStage', 'mobile')
            ->assertHasErrors(['mobile'])
            ->assertSee('با این شماره تلفن قبلا سامانه ساخته شده');
    }

    public function test_new_mobile_moves_to_otp_stage(): void
    {
        Livewire::test(Checkout::class)
            ->set('mobile', '0912 123 4568')
            ->call('submitMobile')
            ->assertSet('mobileExists', false)
            ->assertSet('identityStage', 'code')
            ->assertSet('mobile', '09121234568')
            ->assertHasNoErrors();
    }

    public function test_profile_is_refused_without_verified_mobile(): void
    {
        Livewire::test(Checkout::class)
            ->set('mobile', '09121234570')
            ->set('name', 'علی رضایی')
            ->call('submitProfile')
            ->assertSet('identityStage', 'mobile')
            ->assertHasErrors(['identity']);

        $this->assertDatabaseMissing('users', ['mobile' => '09121234570']);
    }

    public function test_wrong_otp_keeps_code_stage_and_allows_retry(): void
    {
        Livewire::test(Checkout::class)
            ->set('mobile', '09121234571')
            ->call('submitMobile')
            ->assertSet('identityStage', 'code')
            ->set('otpCode', '000000')
            ->call('submitOtp')
            ->assertSet('identityStage', 'code')
            ->assertHasErrors(['otpCode']);
    }

    public function test_name_creates_mobile_account_signs_in_and_generates_subdomain(): void
    {
        DB::table('settings')->insert([
            ['key' => 'registration_direct_workspace', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
        ]);
        $packageId = DB::table('reseller_packages')->insertGetId([
            'reseller_id' => 1,
            'name' => 'Free Plan',
            'modules' => json_encode([]),
            'features' => json_encode([]),
            'limits' => json_encode([]),
            'price_type' => 'free',
            'active_periods' => json_encode([]),
            'period_prices' => json_encode([]),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $component = Livewire::test(Checkout::class)
            ->set('mobile', '09121234569')
            ->call('submitMobile')
            ->assertSet('identityStage', 'code');

        $component
            ->set('otpCode', (string) $component->get('otpDevHint'))
            ->call('submitOtp')
            ->assertSet('identityStage', 'name')
            ->assertHasNoErrors();

        $component
            ->set('name', 'علی رضایی')
            ->set('selectedPackageId', $packageId)
            ->call('submitProfile')
            ->assertHasNoErrors()
            ->assertSet('step', 2);

        $this->assertTrue(Auth::check());
        $this->assertMatchesRegularExpression('/^crm-[a-z0-9]+$/', (string) $component->get('subdomain'));
        $this->assertDatabaseHas('users', [
            'mobile' => '09121234569',
            'name' => 'علی رضایی',
        ]);
    }

    protected function createSmsOtpsTable(): void
    {
        if (Schema::hasTable('sms_otps')) {
            return;
        }

        Schema::create('sms_otps', function (Blueprint $table): void {
            $table->id();
            $table->string('phone');
            $table->string('code');
            $table->string('context')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('client_id')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }

    protected function createResellerPackagesTable(): void
    {
        if (Schema::hasTable('reseller_packages')) {
            return;
        }

        Schema::create('reseller_packages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reseller_id')->default(1);
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('icon', 50)->default('cube');
            $table->string('color', 50)->default('indigo');
            $table->json('modules')->nullable();
            $table->json('features')->nullable();
            $table->json('limits')->nullable();
            $table->string('price_type', 30)->default('subscription');
            $table->json('active_periods')->nullable();
            $table->json('period_prices')->nullable();
            $table->json('period_discounts')->nullable();
            $table->unsignedBigInteger('monthly_price')->nullable();
            $table->unsignedBigInteger('quarterly_price')->nullable();
            $table->unsignedBigInteger('semi_annual_price')->nullable();
            $table->unsignedBigInteger('yearly_price')->nullable();
            $table->unsignedBigInteger('one_time_price')->nullable();
            $table->unsignedBigInteger('setup_fee')->default(0);
            $table->string('discount_type', 20)->nullable();
            $table->decimal('discount_value', 10, 2)->nullable();
            $table->timestamp('discount_starts_at')->nullable();
            $table->timestamp('discount_expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }
}
