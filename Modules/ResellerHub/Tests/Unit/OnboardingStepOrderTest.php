<?php

namespace Modules\ResellerHub\Tests\Unit;

use App\Models\Tenant;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Modules\ResellerHub\App\Data\Onboarding\JourneyData;
use Modules\ResellerHub\App\Data\Onboarding\StepData;
use Modules\ResellerHub\App\Services\Onboarding\OnboardingRegistry;
use Modules\ResellerHub\App\Services\Onboarding\OnboardingStateService;
use Tests\TestCase;

/** Which steps of the setup tour are done and which are locked. Uses an empty in-memory database. */
class OnboardingStepOrderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.tour_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''], 'database.default' => 'tour_test']);
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->softDeletes();
        });
    }

    private function step(string $slug, bool $required = true, ?string $dependsOn = null, bool $core = false): StepData
    {
        return new StepData(slug: $slug, journey: 'j', title: $slug, description: '', routeAction: '', dependsOn: $dependsOn,
            isRequired: $required, actionType: 'manual', isCore: $core, canManualComplete: true);
    }

    /** @return array<string, array> the steps by slug */
    private function progress(array $steps, array $states = [], array $tenant = []): array
    {
        $registry = Mockery::mock(OnboardingRegistry::class);
        $registry->shouldReceive('getJourneysForTenant')->andReturn(['j' => new JourneyData('j', 'j', '', steps: $steps)]);
        Cache::put('tenant_onboarding:1', array_map(fn ($status) => ['status' => $status, 'completed_at' => null, 'data' => []], $states));
        $model = (new Tenant())->forceFill(['id' => 1] + $tenant);

        return collect((new OnboardingStateService($registry))->getTenantProgress($model)['journeys'][0]['steps'])
            ->keyBy(fn ($i) => $i['step']->slug)->all();
    }

    public function test_required_step_locks_everything_after_it(): void
    {
        $steps = $this->progress([$this->step('a'), $this->step('b'), $this->step('c', required: false)]);

        $this->assertTrue($steps['a']['is_accessible']);
        $this->assertSame(['a', 'a'], [$steps['b']['waits_for'], $steps['c']['waits_for']]);
        $this->assertFalse($steps['c']['is_accessible']);
    }

    public function test_optional_step_does_not_lock_and_a_done_one_opens_the_next(): void
    {
        $steps = $this->progress([$this->step('a'), $this->step('b', required: false), $this->step('c')], ['a' => 'completed']);

        $this->assertTrue($steps['b']['is_accessible']);
        $this->assertTrue($steps['c']['is_accessible']);
    }

    public function test_prerequisite_locks_until_done_or_skipped(): void
    {
        $list = [$this->step('a', required: false), $this->step('b', dependsOn: 'a')];

        $this->assertSame('a', $this->progress($list)['b']['waits_for']);
        $this->assertTrue($this->progress($list, ['a' => 'skipped'])['b']['is_accessible']);
    }

    public function test_prerequisite_outside_the_tour_does_not_lock(): void
    {
        $this->assertTrue($this->progress([$this->step('b', dependsOn: 'switched_off')])['b']['is_accessible']);
    }

    public function test_address_is_done_only_when_a_person_chose_it(): void
    {
        $status = fn (array $tenant) => $this->progress([$this->step('configure_domain', core: true), $this->step('open')], [], $tenant)['configure_domain']['status'];

        $this->assertSame('completed', $status(['subdomain' => 'shop']));
        $this->assertSame('completed', $status(['subdomain' => 'shop', 'settings' => ['source' => 'online_purchase']]));
        $this->assertSame('pending', $status(['subdomain' => 'u123', 'settings' => ['source' => 'online_direct_registration']]));
        $this->assertSame('completed', $status(['subdomain' => 'shop', 'settings' => ['source' => 'online_direct_registration', 'domain_configured' => true]]));
        $this->assertSame('pending', $status(['subdomain' => null]));
    }

    public function test_package_picked_at_creation_settles_the_package_step(): void
    {
        $list = [$this->step('select_package'), $this->step('b')];

        // its end date says nothing: the step is about picking one
        $steps = $this->progress($list, tenant: ['package_id' => 35, 'plan_expires_at' => '2020-01-01']);
        $this->assertSame('completed', $steps['select_package']['status']);
        $this->assertTrue($steps['b']['is_accessible']);
    }
}
