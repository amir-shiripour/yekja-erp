<?php

namespace Modules\ContractForge\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Modules\ContractForge\App\Livewire\UserContractsPanel;
use Modules\ContractForge\Console\IssueUserContracts;
use Modules\ContractForge\Services\ContractModuleHelper;
use Modules\ContractForge\Services\UserContractIssuer;
use Throwable;

class ContractForgeServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'ContractForge';
    protected string $moduleNameLower = 'contractforge';

    public function boot(): void
    {
        $this->registerConfig();
        $this->registerViews();
        $this->registerTranslations();

        // Register Livewire components
        if (class_exists(Livewire::class)) {
            Livewire::component('contractforge::user-contracts-panel', UserContractsPanel::class);
        }

        // Load migrations
        $this->loadMigrationsFrom(base_path('Modules/ContractForge/Database/Migrations'));

        // Load routes
        $this->loadRoutesFrom(base_path('Modules/ContractForge/Routes/web.php'));

        $this->registerUserContractEvents();

        // Expose contract issuance as a workflow action (when Workflows is present).
        app(\Modules\ContractForge\Services\ContractWorkflowService::class)->registerActions();
    }

    public function register(): void
    {
        if ($this->app->runningInConsole()) {
            // Manual / preview runner only. Scheduling is owned by the Workflows module.
            $this->commands([IssueUserContracts::class]);
        }
    }

    /**
     * Issue contracts on user creation (only when an active "created" rule exists).
     */
    protected function registerUserContractEvents(): void
    {
        if (! class_exists(\App\Models\User::class)) {
            return;
        }

        Event::listen('eloquent.created: ' . \App\Models\User::class, function ($user) {
            if (! $user instanceof \App\Models\User) {
                return;
            }

            // Resolved once per request/process: avoids both a repeated schema
            // lookup and a warning per user creation when the module is not migrated.
            static $rulesTableReady = null;

            if ($rulesTableReady === null) {
                try {
                    $rulesTableReady = \Illuminate\Support\Facades\Schema::hasTable('contract_rules');
                } catch (Throwable $e) {
                    $rulesTableReady = false;
                }
            }

            if (! $rulesTableReady) {
                return;
            }

            try {
                $hasRule = ContractModuleHelper::autoRuleQueryForCurrentContext()
                    ->where('entity_type', 'user')
                    ->where('trigger_event', 'created')
                    ->where('is_active', true)
                    ->where('auto_create', true)
                    ->exists();

                if (! $hasRule) {
                    return;
                }

                app(UserContractIssuer::class)->issueForUser($user, 'created');
            } catch (Throwable $e) {
                // Never let contract issuance break user creation.
                Log::warning('[ContractForge] user created listener failed: ' . $e->getMessage());
            }
        });
    }

    protected function registerConfig(): void
    {
        // Fallback or empty config
        $this->publishes([
            base_path('Modules/ContractForge/Config/config.php') => config_path($this->moduleNameLower . '.php'),
        ], 'config');

        $this->mergeConfigFrom(
            base_path('Modules/ContractForge/Config/config.php'),
            $this->moduleNameLower
        );
    }

    protected function registerViews(): void
    {
        $viewPath = resource_path('views/modules/' . $this->moduleNameLower);
        $sourcePath = base_path('Modules/ContractForge/resources/views');

        $this->publishes([
            $sourcePath => $viewPath,
        ], 'views');

        $this->loadViewsFrom($sourcePath, $this->moduleNameLower);
    }

    protected function registerTranslations(): void
    {
        $langPath = base_path('Modules/ContractForge/lang');
        $this->loadTranslationsFrom($langPath, $this->moduleNameLower);
    }
}
