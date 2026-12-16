<?php

namespace Tests\Unit;

use Modules\Workflows\Support\WorkflowModuleRegistry;
use PHPUnit\Framework\TestCase;

class WorkflowModuleRegistryTest extends TestCase
{
    public function test_classifier_maps_workflow_keys_to_their_module(): void
    {
        $cases = [
            'contractforge_contract_issued_sms' => WorkflowModuleRegistry::CONTRACT_FORGE,
            'contract_custom' => WorkflowModuleRegistry::CONTRACT_FORGE,
            'reseller_system_invoice_paid' => WorkflowModuleRegistry::RESELLER_HUB,
            'system_invoice_paid' => WorkflowModuleRegistry::SERVICES,
            'sales_workflow' => WorkflowModuleRegistry::SALES,
            'sales_followup' => WorkflowModuleRegistry::SALES,
            'appointment_reminder_1_day_before' => WorkflowModuleRegistry::BOOKING,
            'statement_created' => WorkflowModuleRegistry::BOOKING,
            'treatment_plan_status_changed' => WorkflowModuleRegistry::BOOKING,
            'client_created' => WorkflowModuleRegistry::CLIENTS,
            'client_call_created' => WorkflowModuleRegistry::CLIENT_CALLS,
            'call_created' => WorkflowModuleRegistry::CLIENT_CALLS,
            'task_created' => WorkflowModuleRegistry::TASKS,
            'followup_created' => WorkflowModuleRegistry::FOLLOW_UPS,
            'follow_up_created' => WorkflowModuleRegistry::FOLLOW_UPS,
        ];

        foreach ($cases as $key => $expected) {
            $this->assertSame($expected, WorkflowModuleRegistry::classify($key), "Key [{$key}] misclassified");
        }
    }

    public function test_classifier_falls_back_to_triggers_events_and_actions(): void
    {
        $this->assertSame(
            WorkflowModuleRegistry::BOOKING,
            WorkflowModuleRegistry::classify('custom_flow', ['APPOINTMENT_REMINDER'])
        );

        $this->assertSame(
            WorkflowModuleRegistry::RESELLER_HUB,
            WorkflowModuleRegistry::classify('custom_flow', ['EVENT'], ['reseller_invoice_paid'])
        );

        $this->assertSame(
            WorkflowModuleRegistry::SERVICES,
            WorkflowModuleRegistry::classify('custom_flow', ['EVENT'], ['invoice_paid'])
        );

        $this->assertSame(
            WorkflowModuleRegistry::CONTRACT_FORGE,
            WorkflowModuleRegistry::classify('custom_flow', [], [], ['ISSUE_CONTRACT'])
        );

        $this->assertSame(
            WorkflowModuleRegistry::CLIENTS,
            WorkflowModuleRegistry::classify('custom_flow', ['CLIENT_STATUS'])
        );

        $this->assertSame(
            WorkflowModuleRegistry::GENERAL,
            WorkflowModuleRegistry::classify('custom_flow')
        );
    }

    public function test_registry_always_exposes_general_and_known_modules(): void
    {
        $all = WorkflowModuleRegistry::all();

        $this->assertArrayHasKey(WorkflowModuleRegistry::GENERAL, $all);
        $this->assertArrayHasKey(WorkflowModuleRegistry::BOOKING, $all);
        $this->assertArrayHasKey(WorkflowModuleRegistry::SERVICES, $all);
        $this->assertArrayHasKey(WorkflowModuleRegistry::RESELLER_HUB, $all);
        $this->assertArrayHasKey(WorkflowModuleRegistry::CONTRACT_FORGE, $all);
        $this->assertArrayHasKey(WorkflowModuleRegistry::SALES, $all);

        $options = WorkflowModuleRegistry::options();
        $this->assertArrayHasKey(WorkflowModuleRegistry::GENERAL, $options);
    }

    public function test_registry_discovers_modules_dynamically_including_sms_and_services(): void
    {
        $all = WorkflowModuleRegistry::all();

        foreach ([
            WorkflowModuleRegistry::SMS,
            WorkflowModuleRegistry::SERVICES,
            WorkflowModuleRegistry::BOOKING,
            WorkflowModuleRegistry::CLIENTS,
            WorkflowModuleRegistry::TASKS,
            WorkflowModuleRegistry::CONTRACT_FORGE,
        ] as $slug) {
            $this->assertArrayHasKey($slug, $all, "Module [{$slug}] was not discovered dynamically");
        }

        $sms = WorkflowModuleRegistry::get(WorkflowModuleRegistry::SMS);
        $this->assertSame('sms.settings.manage', $sms['settings_permission']);
        $this->assertSame('user.sms.settings.index', $sms['settings_route']);
        $this->assertContains('sms_', $sms['classifiers']['key_prefixes']);

        $services = WorkflowModuleRegistry::get(WorkflowModuleRegistry::SERVICES);
        $this->assertSame('services.settings.manage', $services['settings_permission']);
        $this->assertSame(\Modules\Services\App\Support\ServiceWorkflowDefaults::class, $services['defaults']);

        // Every discovered category has the metadata needed by the panel.
        foreach ($all as $slug => $meta) {
            $this->assertNotEmpty($meta['label'], "Missing label for [{$slug}]");
            $this->assertIsArray($meta['classifiers'], "Missing classifiers for [{$slug}]");
        }
    }

    public function test_manifests_are_loaded_from_both_config_folder_cases(): void
    {
        $modulesDir = dirname(__DIR__, 2) . '/Modules';
        $paths = array_merge(
            glob($modulesDir . '/*/Config/workflows.php') ?: [],
            glob($modulesDir . '/*/config/workflows.php') ?: []
        );
        $this->assertNotEmpty($paths, 'No workflow manifests were found.');

        foreach ($paths as $path) {
            $moduleDir = dirname($path, 2);
            $json = json_decode((string) file_get_contents($moduleDir . '/module.json'), true);
            $slug = strtolower((string) ($json['alias'] ?? basename($moduleDir)));
            $config = require $path;
            $meta = WorkflowModuleRegistry::get($slug);

            $this->assertNotNull($meta, "Manifest [{$path}] was not discovered.");
            $this->assertSame($config['label'], $meta['label'], "Label from [{$path}] was not applied.");
            $this->assertSame($config['settings_permission'], $meta['settings_permission'], "Permission from [{$path}] was not applied.");
        }
    }

    public function test_classifier_uses_discovered_module_manifests(): void
    {
        $this->assertSame(WorkflowModuleRegistry::SMS, WorkflowModuleRegistry::classify('sms_custom_notification'));
        $this->assertSame(WorkflowModuleRegistry::SMS, WorkflowModuleRegistry::classify('custom_flow', [], [], ['SEND_SMS']));
        $this->assertSame(WorkflowModuleRegistry::CONTRACT_FORGE, WorkflowModuleRegistry::classify('contract_custom_sms'));
        $this->assertSame('accounting', WorkflowModuleRegistry::classify('accounting_custom_flow'));
        $this->assertSame('reminders', WorkflowModuleRegistry::classify('reminder_custom_1'));
    }

    public function test_default_providers_expose_unique_keys(): void
    {
        $expectedCounts = [
            WorkflowModuleRegistry::SERVICES => 9,
            WorkflowModuleRegistry::RESELLER_HUB => 18,
            WorkflowModuleRegistry::CONTRACT_FORGE => 3,
            WorkflowModuleRegistry::SALES => 1,
        ];

        foreach ($expectedCounts as $module => $count) {
            $definitions = WorkflowModuleRegistry::defaultDefinitions($module);
            $this->assertCount($count, $definitions, "Unexpected default count for [{$module}]");

            $keys = array_map(static fn (array $definition): string => (string) $definition['key'], $definitions);
            $this->assertSame($keys, array_values(array_unique($keys)), "Duplicate default keys in [{$module}]");

            foreach ($definitions as $definition) {
                $this->assertNotEmpty($definition['name'] ?? null, "Missing name in [{$module}]");
                $this->assertArrayHasKey('triggers', $definition, "Missing triggers key in [{$module}]");
                $this->assertNotEmpty($definition['stages'] ?? null, "Missing stages in [{$module}]");
            }
        }

        $this->assertSame([], WorkflowModuleRegistry::defaultDefinitions(WorkflowModuleRegistry::BOOKING));
    }
}
