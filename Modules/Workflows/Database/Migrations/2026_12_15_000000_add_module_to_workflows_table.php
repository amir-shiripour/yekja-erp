<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Categorises workflows by module.
 *
 * Adds a nullable `module` column to `workflows`, backfills every existing row
 * (across all tenants / direct system) with a deterministic classification
 * based on the workflow key, trigger types, event keys and stage actions, and
 * adds a (tenant_id, module) index for tenant-scoped module queries.
 *
 * The migration is self-contained (no dependency on application classes) and
 * idempotent so it can safely run on already-migrated databases.
 */
return new class extends Migration
{
    private const COLUMN = 'module';
    private const INDEX = 'workflows_tenant_module_index';

    public function up(): void
    {
        if (! Schema::hasTable('workflows')) {
            return;
        }

        if (! Schema::hasColumn('workflows', self::COLUMN)) {
            Schema::table('workflows', function (Blueprint $table) {
                $column = $table->string(self::COLUMN, 64)->nullable();
                if (Schema::hasColumn('workflows', 'tenant_id')) {
                    $column->after('tenant_id');
                }
                $column->index();
            });
        }

        if (Schema::hasColumn('workflows', 'tenant_id') && ! $this->indexExists(self::INDEX)) {
            Schema::table('workflows', function (Blueprint $table) {
                $table->index(['tenant_id', self::COLUMN], self::INDEX);
            });
        }

        $this->backfill();
    }

    public function down(): void
    {
        if (! Schema::hasTable('workflows') || ! Schema::hasColumn('workflows', self::COLUMN)) {
            return;
        }

        if ($this->indexExists(self::INDEX)) {
            Schema::table('workflows', function (Blueprint $table) {
                $table->dropIndex(self::INDEX);
            });
        }

        if ($this->indexExists('workflows_module_index')) {
            Schema::table('workflows', function (Blueprint $table) {
                $table->dropIndex('workflows_module_index');
            });
        }

        Schema::table('workflows', function (Blueprint $table) {
            $table->dropColumn(self::COLUMN);
        });
    }

    private function backfill(): void
    {
        $needsBackfill = DB::table('workflows')->whereNull(self::COLUMN)->exists();
        if (! $needsBackfill) {
            return;
        }

        DB::table('workflows')
            ->select(['id', 'key'])
            ->whereNull(self::COLUMN)
            ->orderBy('id')
            ->chunkById(200, function ($workflows): void {
                $ids = $workflows->pluck('id')->all();
                if ($ids === []) {
                    return;
                }

                $triggerTypes = [];
                $eventKeys = [];

                if (Schema::hasTable('workflow_triggers')) {
                    $triggers = DB::table('workflow_triggers')
                        ->whereIn('workflow_id', $ids)
                        ->get(['workflow_id', 'type', 'config']);

                    foreach ($triggers as $trigger) {
                        $workflowId = (int) $trigger->workflow_id;
                        $triggerTypes[$workflowId][] = (string) $trigger->type;

                        $config = $trigger->config;
                        if (is_string($config)) {
                            $config = json_decode($config, true);
                        }
                        if (is_array($config) && array_key_exists('event_key', $config)) {
                            $raw = $config['event_key'];
                            if (is_array($raw)) {
                                foreach ($raw as $item) {
                                    if (is_scalar($item)) {
                                        $eventKeys[$workflowId][] = (string) $item;
                                    }
                                }
                            } elseif (is_scalar($raw)) {
                                $eventKeys[$workflowId][] = (string) $raw;
                            }
                        }
                    }
                }

                $actionTypes = [];
                if (Schema::hasTable('workflow_stages') && Schema::hasTable('workflow_actions')) {
                    $actions = DB::table('workflow_actions')
                        ->join('workflow_stages', 'workflow_stages.id', '=', 'workflow_actions.stage_id')
                        ->whereIn('workflow_stages.workflow_id', $ids)
                        ->get(['workflow_stages.workflow_id', 'workflow_actions.action_type']);

                    foreach ($actions as $action) {
                        $actionTypes[(int) $action->workflow_id][] = (string) $action->action_type;
                    }
                }

                foreach ($workflows as $workflow) {
                    $workflowId = (int) $workflow->id;
                    $module = $this->classify(
                        (string) $workflow->key,
                        $triggerTypes[$workflowId] ?? [],
                        $eventKeys[$workflowId] ?? [],
                        $actionTypes[$workflowId] ?? []
                    );

                    DB::table('workflows')
                        ->where('id', $workflowId)
                        ->whereNull(self::COLUMN)
                        ->update([self::COLUMN => $module]);
                }
            });
    }

    /**
     * @param array<int, string> $triggerTypes
     * @param array<int, string> $eventKeys
     * @param array<int, string> $actionTypes
     */
    private function classify(string $key, array $triggerTypes, array $eventKeys, array $actionTypes): string
    {
        $key = strtolower(trim($key));

        if ($key === 'sales_workflow') {
            return 'sales';
        }

        $keyPrefixes = [
            'contractforge_' => 'contractforge',
            'contract_' => 'contractforge',
            'reseller_' => 'resellerhub',
            'sales_' => 'sales',
            'system_' => 'services',
            'appointment_' => 'booking',
            'statement_' => 'booking',
            'waitlist_' => 'booking',
            'treatment_plan_' => 'booking',
            'booking_' => 'booking',
            'cure_' => 'booking',
            'lab_' => 'booking',
            'client_call' => 'clientcalls',
            'call_' => 'clientcalls',
            'client_' => 'clients',
            'task_' => 'tasks',
            'follow_up_' => 'followups',
            'followup_' => 'followups',
        ];

        foreach ($keyPrefixes as $prefix => $module) {
            if (str_starts_with($key, $prefix)) {
                return $module;
            }
        }

        $triggerMap = [
            'APPOINTMENT_REMINDER' => 'booking',
            'APPOINTMENT_STATUS' => 'booking',
            'BOOKING_PAYMENT_REMINDER' => 'booking',
            'CLIENT_STATUS' => 'clients',
            'INVOICE_REMINDER' => 'services',
            'ORDER_RENEWAL_REMINDER' => 'services',
            'RESELLER_INVOICE_REMINDER' => 'resellerhub',
            'RESELLER_ORDER_RENEWAL_REMINDER' => 'resellerhub',
            'CONTRACT_SCHEDULE' => 'contractforge',
        ];

        foreach ($triggerTypes as $type) {
            $type = strtoupper(trim((string) $type));
            if (isset($triggerMap[$type])) {
                return $triggerMap[$type];
            }
        }

        foreach ($eventKeys as $eventKey) {
            $eventKey = strtolower(trim((string) $eventKey));
            if ($eventKey === '') {
                continue;
            }

            $eventPrefixes = [
                'reseller_' => 'resellerhub',
                'contract_' => 'contractforge',
                'invoice_' => 'services',
                'payment_' => 'services',
                'order_' => 'services',
                'service_' => 'services',
                'appointment_' => 'booking',
                'statement_' => 'booking',
                'waitlist_' => 'booking',
                'treatment_plan_' => 'booking',
                'cure_' => 'booking',
                'created_online_' => 'booking',
                'created_operator_' => 'booking',
                'status_' => 'booking',
                'client_call' => 'clientcalls',
                'call_' => 'clientcalls',
                'client_' => 'clients',
                'task_' => 'tasks',
                'followup_' => 'followups',
                'follow_up_' => 'followups',
                'sales_' => 'sales',
            ];

            foreach ($eventPrefixes as $prefix => $module) {
                if (str_starts_with($eventKey, $prefix)) {
                    return $module;
                }
            }
        }

        foreach ($actionTypes as $actionType) {
            $actionType = strtoupper(trim((string) $actionType));
            if ($actionType === 'ISSUE_CONTRACT') {
                return 'contractforge';
            }
            if (in_array($actionType, ['CHANGE_RESELLER_STATUS', 'CREATE_RESELLER_INVOICE'], true)) {
                return 'resellerhub';
            }
            if (in_array($actionType, ['CHANGE_SERVICE_STATUS', 'CREATE_INVOICE'], true)) {
                return 'services';
            }
        }

        return 'general';
    }

    private function indexExists(string $indexName): bool
    {
        try {
            $connection = Schema::getConnection();
            $prefix = $connection->getTablePrefix();
            $rows = DB::select(
                'SELECT COUNT(1) AS cnt FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ?',
                [$connection->getDatabaseName(), $prefix . 'workflows', $indexName]
            );

            return ! empty($rows) && (int) $rows[0]->cnt > 0;
        } catch (\Throwable) {
            return false;
        }
    }
};
