<?php

namespace Modules\ResellerHub\Tests\Unit;

use App\Models\Tenant;
use App\Models\User;
use Mockery;
use Modules\ResellerHub\App\Data\Onboarding\StepData;
use Modules\ResellerHub\App\Livewire\Dashboard\OnboardingWidget;
use Modules\ResellerHub\App\Services\Onboarding\OnboardingRegistry;
use Modules\ResellerHub\App\Services\Onboarding\OnboardingStateService;
use ReflectionMethod;
use Tests\TestCase;

/** Works without tables: the tour's services are replaced. */
class OnboardingLockedStepTest extends TestCase
{
    private function widget(bool $accessible, int $completions, string $status = 'pending', string $slug = 'second'): OnboardingWidget
    {
        $step = new StepData(slug: $slug, journey: 'crm_setup', routeAction: '', title: 'Second', description: '', dependsOn: 'first', canManualComplete: true);
        $first = new StepData(slug: 'first', journey: 'crm_setup', routeAction: '', title: 'First', description: '');

        $states = Mockery::mock(OnboardingStateService::class);
        $states->shouldReceive('getTenantProgress')->andReturn(['is_finished' => false, 'journeys' => [['steps' => [
            ['step' => $first, 'status' => $accessible ? 'completed' : 'pending', 'is_accessible' => true],
            ['step' => $step, 'status' => $status, 'is_accessible' => $accessible],
        ]]]]);
        $states->shouldReceive('markCompleted')->times($completions)->andReturn(true);
        $this->app->instance(OnboardingStateService::class, $states);

        $registry = Mockery::mock(OnboardingRegistry::class);
        $registry->shouldReceive('getStep')->andReturn($step);
        $this->app->instance(OnboardingRegistry::class, $registry);

        return new class extends OnboardingWidget {
            protected function getTenant(): ?Tenant
            {
                return (new Tenant())->forceFill(['id' => 1]);
            }

            protected function getTenantUser(): ?User
            {
                return (new User())->forceFill(['id' => 1]);
            }
        };
    }

    public function test_locked_step_is_not_completed(): void
    {
        $widget = $this->widget(accessible: false, completions: 0);
        $widget->completeCustomStep('second');
        $this->assertEmpty($widget->successMessage);
    }

    public function test_form_of_a_locked_step_is_not_saved(): void
    {
        $widget = $this->widget(accessible: false, completions: 0);
        $widget->activeCustomStepSlug = 'second';
        $widget->saveCustomFields();
        $this->assertEmpty($widget->successMessage);
    }

    public function test_open_step_is_completed(): void
    {
        $widget = $this->widget(accessible: true, completions: 1);
        $widget->completeCustomStep('second');
        $this->assertNotEmpty($widget->successMessage);
    }

    public function test_finished_form_can_still_be_edited(): void
    {
        $widget = $this->widget(accessible: false, completions: 1, status: 'completed');
        $widget->activeCustomStepSlug = 'second';
        $widget->saveCustomFields();
        $this->assertNotEmpty($widget->successMessage);
    }

    public function test_locked_address_and_brand_are_not_saved(): void
    {
        foreach (['configure_domain' => 'saveDomain', 'configure_branding' => 'saveBranding'] as $slug => $method) {
            $widget = $this->widget(accessible: false, completions: 0, slug: $slug);
            $this->assertNull($widget->{$method}());
            $this->assertEmpty($widget->successMessage);
        }
    }

    public function test_identity_cannot_be_completed_without_approval(): void
    {
        $this->assertFalse(method_exists(OnboardingWidget::class, 'saveKyc'));
    }

    public function test_browser_cannot_call_complete_step_directly(): void
    {
        $this->assertFalse((new ReflectionMethod(OnboardingWidget::class, 'completeStep'))->isPublic());
    }
}
