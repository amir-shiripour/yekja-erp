<?php

declare(strict_types=1);

namespace Modules\ResellerHub\Tests\Unit;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Modules\ContractForge\App\Models\Contract;
use Modules\ContractForge\App\Models\ContractSetting;
use Modules\ContractForge\App\Models\ContractTemplate;
use Modules\ContractForge\Services\ContractEngine;
use Modules\ContractForge\Services\ContractSigningService;
use Modules\ContractForge\Services\ContractWorkflowService;
use Modules\ResellerHub\App\Http\Middleware\EnforceTenantQuotaMiddleware;
use Modules\ResellerHub\App\Services\TenantQuotaService;
use Modules\ResellerHub\Tests\TestCase;
use Modules\ResellerHub\Tests\Unit\Concerns\UsesIsolatedDatabase;
use Modules\Sms\Entities\SmsGatewaySetting;
use Modules\Sms\Services\SmsManager;

/**
 * Unit + regression coverage for the sub-account KYC contract flow:
 *  - per-tenant signing configuration (checkbox + hand signature + OTP)
 *  - per-tenant contract numbering (regression for the global unique key bug)
 *  - server-side enforcement of all three signing methods
 *  - KYC-only tenants can open contract consumption routes without the
 *    ContractForge module being active (regression for the tour redirect bug)
 */
class SubAccountKycContractSigningTest extends TestCase
{
    use UsesIsolatedDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootIsolatedDatabase();

        Schema::create('contract_settings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('key');
            $table->text('value')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'key'], 'contract_settings_tenant_key_unique');
        });
    }

    protected function tearDown(): void
    {
        app(TenantManager::class)->setTenant(null);
        Mockery::close();
        $this->shutdownIsolatedDatabase();
        parent::tearDown();
    }

    protected function tenant(int $id): Tenant
    {
        $tenant = new Tenant();
        $tenant->id = $id;
        $tenant->name = 'Tenant ' . $id;

        return $tenant;
    }

    public function test_signing_configuration_supports_checkbox_hand_signature_and_otp_per_tenant(): void
    {
        $tenantManager = app(TenantManager::class);
        $service = app(ContractSigningService::class);

        // Tenant A: all three methods enabled + required.
        $tenantManager->setTenant($this->tenant(101));
        ContractSetting::set('signing_steps_order', ['checkbox', 'hand_signature', 'otp']);
        ContractSetting::set('signing_checkbox_enabled', '1');
        ContractSetting::set('signing_checkbox_required', '1');
        ContractSetting::set('signing_hand_enabled', '1');
        ContractSetting::set('signing_hand_required', '1');
        ContractSetting::set('signing_otp_enabled', '1');
        ContractSetting::set('signing_otp_required', '1');

        // Tenant B: only checkbox required (hand optional, OTP disabled).
        $tenantManager->setTenant($this->tenant(202));
        ContractSetting::set('signing_steps_order', ['checkbox', 'hand_signature', 'otp']);
        ContractSetting::set('signing_checkbox_enabled', '1');
        ContractSetting::set('signing_checkbox_required', '1');
        ContractSetting::set('signing_hand_enabled', '1');
        ContractSetting::set('signing_hand_required', '0');
        ContractSetting::set('signing_otp_enabled', '0');
        ContractSetting::set('signing_otp_required', '0');

        // Both tenants must be able to own the same setting keys.
        $this->assertSame(2, DB::table('contract_settings')->where('key', 'signing_checkbox_enabled')->count());

        $tenantManager->setTenant($this->tenant(101));
        $stepsA = collect($service->getActiveSteps())->keyBy('key');
        $this->assertSame(['checkbox', 'hand_signature', 'otp'], array_keys($stepsA->all()));
        $this->assertTrue($stepsA['checkbox']['required']);
        $this->assertTrue($stepsA['hand_signature']['required']);
        $this->assertTrue($stepsA['otp']['required']);

        $tenantManager->setTenant($this->tenant(202));
        $stepsB = collect($service->getActiveSteps())->keyBy('key');
        $this->assertSame(['checkbox', 'hand_signature'], array_keys($stepsB->all()));
        $this->assertTrue($stepsB['checkbox']['required']);
        $this->assertFalse($stepsB['hand_signature']['required']);
    }

    public function test_contract_number_counter_is_isolated_per_tenant_and_increments_atomically(): void
    {
        $tenantManager = app(TenantManager::class);

        $tenantManager->setTenant($this->tenant(101));
        $firstA = ContractEngine::generateNextContractNumber();
        $secondA = ContractEngine::generateNextContractNumber();

        $tenantManager->setTenant($this->tenant(202));
        $firstB = ContractEngine::generateNextContractNumber();

        $this->assertStringEndsWith('-00001', $firstA);
        $this->assertStringEndsWith('-00002', $secondA);
        $this->assertStringEndsWith('-00001', $firstB);

        $this->assertSame('3', (string) DB::table('contract_settings')->where('tenant_id', 101)->where('key', 'number_counter')->value('value'));
        $this->assertSame('2', (string) DB::table('contract_settings')->where('tenant_id', 202)->where('key', 'number_counter')->value('value'));
    }

    public function test_finalize_signature_requires_checkbox_hand_signature_and_otp_server_side(): void
    {
        Storage::fake('local');

        Schema::create('contracts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('contract_number');
            $table->unsignedBigInteger('template_id')->nullable();
            $table->unsignedBigInteger('rule_id')->nullable();
            $table->string('contractable_type');
            $table->unsignedBigInteger('contractable_id');
            $table->unsignedBigInteger('client_id')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->string('title');
            $table->json('blocks_data')->nullable();
            $table->longText('rendered_body');
            $table->string('status')->default('active');
            $table->timestamp('signed_at')->nullable();
            $table->json('meta')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('contract_signature_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->unsignedBigInteger('contract_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('event_type');
            $table->string('step_key')->nullable();
            $table->string('status')->default('success');
            $table->string('document_hash')->nullable();
            $table->string('signature_path')->nullable();
            $table->string('signature_hash')->nullable();
            $table->unsignedBigInteger('sms_message_id')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('contract_signature_otps', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->unsignedBigInteger('contract_id');
            $table->unsignedBigInteger('user_id');
            $table->string('phone');
            $table->string('code_hash');
            $table->string('document_hash');
            $table->unsignedInteger('attempts')->default(0);
            $table->unsignedInteger('max_attempts')->default(5);
            $table->unsignedBigInteger('sms_message_id')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('invalidated_at')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
        });

        $tenantManager = app(TenantManager::class);
        $tenantManager->setTenant($this->tenant(101));

        ContractSetting::set('signing_steps_order', ['checkbox', 'hand_signature', 'otp']);
        ContractSetting::set('signing_checkbox_enabled', '1');
        ContractSetting::set('signing_checkbox_required', '1');
        ContractSetting::set('signing_hand_enabled', '1');
        ContractSetting::set('signing_hand_required', '1');
        ContractSetting::set('signing_otp_enabled', '1');
        ContractSetting::set('signing_otp_required', '1');

        $user = new User();
        $user->id = 10;
        $user->name = 'زیرمجموعه تست';
        $user->mobile = '09125550199';

        $contract = Contract::create([
            'tenant_id' => 101,
            'contract_number' => 'CON-TEST-00001',
            'contractable_type' => User::class,
            'contractable_id' => 10,
            'user_id' => 10,
            'title' => 'قرارداد احراز هویت زیرمجموعه',
            'rendered_body' => '<p>متن قرارداد</p>',
            'status' => 'active',
        ]);

        $service = app(ContractSigningService::class);
        $docHash = $service->computeDocumentHash($contract);

        // 1) Missing checkbox must be rejected.
        $res = $service->finalizeSignature($contract, $user, ['document_hash' => $docHash]);
        $this->assertFalse($res['ok']);
        $this->assertStringContainsString('پذیرش مفاد', $res['message']);

        // 2) Checkbox accepted but no hand signature must be rejected.
        $res = $service->finalizeSignature($contract, $user, [
            'document_hash' => $docHash,
            'checkbox_accepted' => true,
        ]);
        $this->assertFalse($res['ok']);
        $this->assertStringContainsString('امضای دستی', $res['message']);

        // 3) Checkbox + hand signature but no verified OTP must be rejected.
        $signaturePath = "tenants/101/contractforge/signatures/contract_{$contract->id}_u10_20261227120000_abcd1234.png";
        Storage::disk('local')->put($signaturePath, 'png-bytes');

        // A signature path from another contract/user (or a tampered hash) must be rejected.
        $res = $service->finalizeSignature($contract, $user, [
            'document_hash' => $docHash,
            'checkbox_accepted' => true,
            'signature_path' => 'tenants/101/contractforge/signatures/contract_999_u10_20261227120000_abcd1234.png',
            'signature_hash' => hash('sha256', 'png-bytes'),
        ]);
        $this->assertFalse($res['ok']);
        $this->assertStringContainsString('امضای دستی', $res['message']);

        $res = $service->finalizeSignature($contract, $user, [
            'document_hash' => $docHash,
            'checkbox_accepted' => true,
            'signature_path' => $signaturePath,
            'signature_hash' => hash('sha256', 'tampered-bytes'),
        ]);
        $this->assertFalse($res['ok']);
        $this->assertStringContainsString('امضای دستی', $res['message']);

        $res = $service->finalizeSignature($contract, $user, [
            'document_hash' => $docHash,
            'checkbox_accepted' => true,
            'signature_path' => $signaturePath,
            'signature_hash' => hash('sha256', 'png-bytes'),
        ]);
        $this->assertFalse($res['ok']);
        $this->assertStringContainsString('کد پیامکی', $res['message']);

        // 4) With a verified OTP record the contract is finalized with all methods.
        DB::table('contract_signature_otps')->insert([
            'tenant_id' => 101,
            'contract_id' => $contract->id,
            'user_id' => 10,
            'phone' => '09125550199',
            'code_hash' => hash_hmac('sha256', '12345', (string) config('app.key')),
            'document_hash' => $docHash,
            'attempts' => 0,
            'max_attempts' => 5,
            'expires_at' => now()->addMinutes(5),
            'verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $workflow = Mockery::mock(ContractWorkflowService::class);
        $workflow->shouldReceive('fire')->once()->andReturnNull();
        $this->app->instance(ContractWorkflowService::class, $workflow);

        $res = $service->finalizeSignature($contract, $user, [
            'document_hash' => $docHash,
            'checkbox_accepted' => true,
            'signature_path' => $signaturePath,
            'signature_hash' => hash('sha256', 'png-bytes'),
        ]);

        $this->assertTrue($res['ok'], $res['message'] ?? '');
        $this->assertSame(hash('sha256', 'png-bytes'), $contract->fresh()->meta['signature_hash']);
        $contract->refresh();
        $this->assertSame('signed', $contract->status);
        $this->assertNotNull($contract->signed_at);
        $this->assertSame(['checkbox', 'hand_signature', 'otp'], $contract->meta['methods_completed']);
        $this->assertTrue($contract->meta['otp_verified']);
        $logEvents = DB::table('contract_signature_logs')
            ->where('contract_id', $contract->id)
            ->orderBy('id')
            ->pluck('event_type')
            ->all();

        // finalizeSignature audits rejected attempts and the final signed event
        // (step-level events are emitted by the Livewire wizard actions).
        $this->assertContains('sign_rejected', $logEvents);
        $this->assertSame('contract_signed', end($logEvents));
    }

    public function test_template_level_signing_config_overrides_tenant_defaults_for_kyc_contracts(): void
    {
        Schema::create('contract_templates', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->unsignedBigInteger('reseller_id')->nullable();
            $table->string('name');
            $table->string('entity_type')->default('user');
            $table->string('purpose')->default('general');
            $table->json('blocks')->nullable();
            $table->longText('body')->nullable();
            $table->text('css_style')->nullable();
            $table->json('signing_config')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        $tenantManager = app(TenantManager::class);
        $tenantManager->setTenant($this->tenant(101));

        // Tenant defaults: checkbox only (hand optional, OTP disabled).
        ContractSetting::set('signing_steps_order', ['checkbox', 'hand_signature', 'otp']);
        ContractSetting::set('signing_checkbox_enabled', '1');
        ContractSetting::set('signing_checkbox_required', '1');
        ContractSetting::set('signing_hand_enabled', '1');
        ContractSetting::set('signing_hand_required', '0');
        ContractSetting::set('signing_otp_enabled', '0');
        ContractSetting::set('signing_otp_required', '0');

        $kycTemplate = ContractTemplate::withoutGlobalScopes()->create([
            'name' => 'قرارداد احراز هویت زیرمجموعه',
            'entity_type' => 'sub_account',
            'purpose' => 'kyc',
            'signing_config' => [
                'steps_order' => ['checkbox', 'hand_signature', 'otp'],
                'checkbox_enabled' => true,
                'checkbox_required' => true,
                'checkbox_text' => 'مفاد قرارداد را پذیرفتم.',
                'hand_enabled' => true,
                'hand_required' => true,
                'otp_enabled' => true,
                'otp_required' => true,
                'otp_length' => 6,
            ],
            'is_active' => true,
        ]);

        $contract = new Contract([
            'tenant_id' => 101,
            'template_id' => $kycTemplate->id,
            'status' => 'active',
        ]);
        $contract->setRelation('template', $kycTemplate);

        $service = app(ContractSigningService::class);
        $cfg = $service->getConfig($contract);
        $steps = collect($service->getActiveSteps($cfg))->keyBy('key');

        $this->assertSame(['checkbox', 'hand_signature', 'otp'], array_keys($steps->all()));
        $this->assertTrue($steps['checkbox']['required']);
        $this->assertTrue($steps['hand_signature']['required']);
        $this->assertTrue($steps['otp']['required']);
        $this->assertSame('مفاد قرارداد را پذیرفتم.', $cfg['checkbox_text']);
        $this->assertSame(6, $cfg['otp_length']);

        // A regular contract of the same tenant keeps the tenant defaults.
        $plainTemplate = ContractTemplate::withoutGlobalScopes()->create([
            'name' => 'قرارداد عادی',
            'entity_type' => 'user',
            'purpose' => 'general',
            'signing_config' => null,
            'is_active' => true,
        ]);
        $plainContract = new Contract(['tenant_id' => 101, 'template_id' => $plainTemplate->id, 'status' => 'active']);
        $plainContract->setRelation('template', $plainTemplate);

        $plainSteps = collect($service->getActiveSteps($service->getConfig($plainContract)))->keyBy('key');
        $this->assertSame(['checkbox', 'hand_signature'], array_keys($plainSteps->all()));
        $this->assertTrue($plainSteps['checkbox']['required']);
        $this->assertFalse($plainSteps['hand_signature']['required']);

        // The snapshot stored in contract meta wins over later template edits.
        $snapshotContract = new Contract([
            'tenant_id' => 101,
            'meta' => ['signing_config' => [
                'checkbox_enabled' => true,
                'checkbox_required' => true,
                'hand_enabled' => false,
                'otp_enabled' => false,
            ]],
        ]);
        $snapshotContract->setRelation('template', $kycTemplate);
        $snapshotSteps = $service->getActiveSteps($service->getConfig($snapshotContract));
        $this->assertSame(['checkbox'], array_column($snapshotSteps, 'key'));
    }

    public function test_sms_gateway_settings_prefer_tenant_row_and_fall_back_to_global_row(): void
    {
        Schema::create('sms_gateway_settings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('driver')->default('null');
            $table->string('sender')->nullable();
            $table->json('config')->nullable();
            $table->timestamps();
        });

        DB::table('sms_gateway_settings')->insert([
            'tenant_id' => null,
            'user_id' => null,
            'driver' => 'null',
            'sender' => null,
            'config' => json_encode(['debug' => true]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(TenantManager::class)->setTenant($this->tenant(101));

        $manager = app(SmsManager::class);
        $method = new \ReflectionMethod($manager, 'getActiveDriverName');
        $method->setAccessible(true);

        // Global row must stay visible inside a tenant context.
        $this->assertSame('null', $method->invoke($manager));

        // A tenant-specific row overrides the global row.
        DB::table('sms_gateway_settings')->insert([
            'tenant_id' => 101,
            'user_id' => null,
            'driver' => 'limosms',
            'sender' => '1000',
            'config' => json_encode(['api_key' => 'tenant-key']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame('limosms', $method->invoke($manager));

        // Sanity: the model itself remains tenant-scoped.
        $this->assertSame(1, SmsGatewaySetting::query()->count());
    }

    public function test_contract_consumption_routes_are_allowed_for_kyc_only_tenants_but_management_routes_stay_blocked(): void
    {
        Schema::create('modules', function (Blueprint $table): void {
            $table->id();
            $table->string('slug');
            $table->boolean('installed')->default(true);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        DB::table('modules')->insert(['slug' => 'contractforge', 'installed' => 1, 'active' => 1]);

        $tenantManager = Mockery::mock(TenantManager::class);
        $tenantManager->shouldReceive('hasTenant')->andReturnTrue();
        $tenantManager->shouldReceive('isBypassed')->andReturnFalse();

        $tenant = Mockery::mock(Tenant::class)->makePartial();
        $tenant->id = 77;
        $tenant->shouldReceive('hasModule')->with('contractforge')->andReturnFalse();

        $tenantManager->shouldReceive('getTenant')->andReturn($tenant);

        $quotaService = Mockery::mock(TenantQuotaService::class);
        $quotaService->shouldReceive('getPendingOrderPayload')->andReturn(['message' => 'quota']);
        $quotaService->shouldReceive('getGuardedRoutesForFrontend')->andReturn([]);

        $middleware = new EnforceTenantQuotaMiddleware($tenantManager, $quotaService);

        $consumerRoutes = [
            'user.contracts.index',
            'user.contracts.show',
            'user.contracts.print',
            'user.contracts.pdf',
            'user.contracts.signature_image',
        ];

        foreach ($consumerRoutes as $routeName) {
            $request = Request::create('/user/contracts/5/show', 'GET');
            $route = new Route(['GET'], '/user/contracts/{contract}/show', []);
            $route->name($routeName);
            $request->setRouteResolver(static fn () => $route);

            $response = $middleware->handle($request, static fn () => response('ok', 200));
            $this->assertSame(200, $response->getStatusCode(), "Route {$routeName} must not be blocked for KYC-only tenants.");
        }

        // A contractforge management route must still be blocked.
        $blockedRequest = Request::create('/user/contracts/templates', 'GET');
        $blockedRoute = new Route(['GET'], '/user/contracts/templates', [
            'uses' => 'Modules\\ContractForge\\App\\Http\\Controllers\\ContractTemplateController@index',
            'controller' => 'Modules\\ContractForge\\App\\Http\\Controllers\\ContractTemplateController@index',
        ]);
        $blockedRoute->name('user.contracts.templates.index');
        $blockedRequest->setRouteResolver(static fn () => $blockedRoute);

        $blockedResponse = $middleware->handle($blockedRequest, static fn () => response('ok', 200));
        $this->assertSame(302, $blockedResponse->getStatusCode());
    }
}
