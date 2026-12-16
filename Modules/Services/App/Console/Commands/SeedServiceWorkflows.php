<?php

namespace Modules\Services\App\Console\Commands;

use Illuminate\Console\Command;
use Modules\Workflows\Entities\Workflow;
use Modules\Workflows\Services\WorkflowDefinitionManager;
use Modules\Workflows\Support\WorkflowModuleRegistry;

class SeedServiceWorkflows extends Command
{
    protected $signature = 'services:seed-workflows';
    protected $description = 'Seed default workflows for services and invoices';

    public function handle(WorkflowDefinitionManager $definitions): int
    {
        $this->info('Seeding default workflows for services...');

        if (!class_exists(Workflow::class)) {
            $this->error('Workflows module is not available.');
            return 1;
        }

        // Single source of truth: Modules\Services\App\Support\ServiceWorkflowDefaults.
        // The manager upserts every default workflow of the module, tags it with
        // the "services" category and keeps the previous seed semantics
        // (replace definition + activate).
        $result = $definitions->syncModule(WorkflowModuleRegistry::SERVICES, auth()->id());

        $this->info(sprintf(
            'Successfully seeded default Workflows for Services! (%d created, %d updated)',
            $result['created'],
            $result['updated']
        ));

        return 0;
    }
}
