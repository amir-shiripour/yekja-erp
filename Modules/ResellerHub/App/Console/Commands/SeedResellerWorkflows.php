<?php

namespace Modules\ResellerHub\App\Console\Commands;

use Illuminate\Console\Command;
use Modules\Workflows\Entities\Workflow;
use Modules\Workflows\Services\WorkflowDefinitionManager;
use Modules\Workflows\Support\WorkflowModuleRegistry;

class SeedResellerWorkflows extends Command
{
    protected $signature = 'reseller:seed-workflows';
    protected $description = 'Seed default workflows for reseller invoices, payments, and orders';

    public function handle(WorkflowDefinitionManager $definitions): int
    {
        $this->info('Seeding default workflows for ResellerHub...');

        if (!class_exists(Workflow::class)) {
            $this->error('Workflows module is not available.');
            return 1;
        }

        // Clean up legacy reseller workflows if present
        $legacyKeys = [
            'reseller_wf_invoice_paid_activate_order',
            'reseller_wf_invoice_cancelled_cancel_order',
            'reseller_wf_payment_cancelled_suspend_order',
            'reseller_wf_overdue_invoice_deactivate_order',
            'reseller_wf_order_renewal_auto_invoice',
        ];
        foreach ($legacyKeys as $oldKey) {
            $old = Workflow::where('key', $oldKey)->first();
            if ($old) {
                $old->triggers()->delete();
                $old->stages()->delete();
                $old->nodes()->delete();
                $old->edges()->delete();
                $old->delete();
            }
        }

        // Single source of truth: Modules\ResellerHub\App\Support\ResellerWorkflowDefaults.
        $result = $definitions->syncModule(WorkflowModuleRegistry::RESELLER_HUB, auth()->id());

        $this->info(sprintf(
            'Successfully seeded %d default Workflows for ResellerHub (sub-account notifications)! (%d created, %d updated)',
            $result['created'] + $result['updated'],
            $result['created'],
            $result['updated']
        ));

        return 0;
    }
}
