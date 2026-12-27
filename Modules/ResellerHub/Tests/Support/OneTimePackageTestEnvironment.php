<?php

declare(strict_types=1);

namespace Modules\ResellerHub\Tests\Support;

use App\Models\Module;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Modules\ResellerHub\App\Enums\PackagePriceType;
use Modules\ResellerHub\App\Models\Reseller;
use Modules\ResellerHub\App\Models\ResellerInvoice;
use Modules\ResellerHub\App\Models\ResellerOrder;
use Modules\ResellerHub\App\Models\ResellerPackage;
use Modules\ResellerHub\App\Models\ResellerSubAccount;
use Modules\ResellerHub\App\Services\TenantQuotaService;
use Modules\ResellerHub\Tests\Unit\Concerns\UsesIsolatedDatabase;

trait OneTimePackageTestEnvironment
{
    use UsesIsolatedDatabase;

    protected function bootOneTimePackageEnvironment(): void
    {
        $this->bootIsolatedDatabase();
        $this->createUsersTable();
        $this->createResellersTable();
        $this->createSubAccountsTable();
        $this->createTenantsTable();
        $this->createTenantModulesTable();
        $this->createInvoicesTable();
        $this->createPaymentsTable();
        $this->createOrdersTable();
        $this->createResellerSettingsTable();
        $this->createSettingsTable();
        $this->createInvoiceItemsTable();
        $this->createPermissionTables();
        $this->createOneTimePackagesTable();
        $this->createOneTimeModulesTable();

        Event::fake();
    }

    protected function createOneTimePackagesTable(): void
    {
        if (Schema::hasTable('reseller_packages')) {
            return;
        }

        Schema::create('reseller_packages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reseller_id');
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

    protected function createOneTimeModulesTable(): void
    {
        if (Schema::hasTable('modules')) {
            return;
        }

        Schema::create('modules', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->string('slug')->unique();
            $table->boolean('installed')->default(true);
            $table->boolean('active')->default(true);
            $table->boolean('is_core')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Build an isolated tenant scenario for module-access tests.
     *
     * @param array<string, mixed> $options
     * @return array{tenant: Tenant, package: ResellerPackage, order: ?ResellerOrder, quota: TenantQuotaService}
     */
    protected function seedOneTimePackageScenario(array $options = []): array
    {
        $options = array_merge([
            'reseller_id' => 1,
            'price_type' => PackagePriceType::ONE_TIME->value,
            'price' => 1000000,
            'package_modules' => ['crm'],
            'tenant_status' => Tenant::STATUS_PENDING_PAYMENT,
            'plan_expires_at' => null,
            'order_status' => ResellerOrder::STATUS_PENDING,
            'order_end_date' => now()->addMonths(12)->toDateString(),
            'module_active' => false,
            'module_expires_at' => null,
            'with_order' => true,
        ], $options);

        $user = new User();
        $user->id = 1;
        $user->name = 'Test Owner';
        $user->mobile = '09120000001';
        $user->email = 'owner@example.test';
        $user->save();

        $reseller = Reseller::create([
            'id' => 1,
            'user_id' => $user->id,
            'company_name' => 'Test Reseller',
            'brand_title' => 'Test Reseller',
            'status' => 'active',
        ]);

        $sub = ResellerSubAccount::create([
            'reseller_id' => $reseller->id,
            'user_id' => $user->id,
            'name' => 'Sub Account',
            'company_name' => 'Sub Account',
            'mobile' => $user->mobile,
            'status' => ResellerSubAccount::STATUS_ACTIVE,
        ]);

        $package = ResellerPackage::create([
            'reseller_id' => $reseller->id,
            'name' => $options['price_type'] === PackagePriceType::ONE_TIME->value ? 'One Time Pack' : 'Subscription Pack',
            'price_type' => $options['price_type'],
            'one_time_price' => $options['price'] > 0 ? $options['price'] : null,
            'yearly_price' => $options['price'] > 0 ? $options['price'] : null,
            'modules' => $options['package_modules'],
            'period_prices' => $options['price_type'] === PackagePriceType::SUBSCRIPTION->value ? ['12' => $options['price']] : null,
            'is_active' => true,
        ]);

        $tenant = new Tenant();
        $tenant->reseller_id = $options['reseller_id'] ?: null;
        $tenant->sub_account_id = $options['reseller_id'] ? $sub->id : null;
        $tenant->package_id = $package->id;
        $tenant->name = 'Clinic';
        $tenant->subdomain = 'clinic-' . uniqid();
        $tenant->status = $options['tenant_status'];
        $tenant->plan_expires_at = $options['plan_expires_at'];
        $tenant->checkout_expires_at = now()->addHour();
        $tenant->save();

        $sub->update(['tenant_id' => $tenant->id]);

        $invoice = ResellerInvoice::create([
            'reseller_id' => $reseller->id,
            'tenant_id' => $tenant->id,
            'package_id' => $package->id,
            'invoice_number' => 'INV-' . uniqid(),
            'status' => 'unpaid',
            'total' => $options['price'],
        ]);

        $order = null;
        if ($options['with_order']) {
            $order = ResellerOrder::create([
                'reseller_id' => $reseller->id,
                'invoice_id' => $invoice->id,
                'tenant_id' => $tenant->id,
                'order_number' => 'ORD-' . uniqid(),
                'sub_account_name' => 'Sub Account',
                'status' => $options['order_status'],
                'billing_cycle' => $options['price_type'] === PackagePriceType::ONE_TIME->value ? 'lifetime' : 'yearly',
                'start_date' => now()->subMonth(),
                'end_date' => $options['order_end_date'],
                'total_amount' => $options['price'],
                'modules_snapshot' => [['type' => 'module', 'slug' => 'crm', 'title' => 'CRM']],
            ]);
        }

        foreach ($options['package_modules'] as $slug) {
            TenantModule::create([
                'tenant_id' => $tenant->id,
                'module_slug' => $slug,
                'is_active' => (bool) $options['module_active'],
                'expires_at' => $options['module_expires_at'],
            ]);
        }

        Module::create([
            'name' => 'CRM',
            'slug' => 'crm',
            'installed' => true,
            'active' => true,
            'is_core' => false,
        ]);

        return [
            'tenant' => $tenant,
            'package' => $package,
            'order' => $order,
            'quota' => app(TenantQuotaService::class),
        ];
    }
}
