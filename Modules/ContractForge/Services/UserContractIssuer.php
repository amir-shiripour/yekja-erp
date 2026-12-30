<?php

namespace Modules\ContractForge\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\ContractForge\App\Models\Contract;
use Modules\ContractForge\App\Models\ContractRule;

/**
 * Issues contracts for the "user" entity type.
 *
 * Two entry points:
 *  - event driven  : issueForUser($user, 'created')  (fired on user creation)
 *  - time driven   : issueForUser($user, 'scheduled') (daily command, needed for
 *                    conditions like "account older than 3 years" that are not events)
 *
 * Every rule is evaluated in isolation, so one broken rule/template can never
 * block the others or break user creation.
 */
class UserContractIssuer
{
    /**
     * @return array{user_id:int, created:int, matched:int, skipped:int, contracts:array<int,int>, errors:array<int,string>}
     */
    public function issueForUser(User $user, string $event = 'scheduled', array $options = []): array
    {
        $result = [
            'user_id' => (int) $user->id,
            'created' => 0,
            'matched' => 0,
            'skipped' => 0,
            'contracts' => [],
            'errors' => [],
        ];

        if (! $user->exists) {
            return $result;
        }

        $dryRun = (bool) ($options['dry_run'] ?? false);
        $onlyRuleId = isset($options['rule_id']) ? (int) $options['rule_id'] : null;

        $rules = $options['rules'] ?? null;

        if (! $rules instanceof Collection) {
            $rules = ContractModuleHelper::autoRuleQueryForCurrentContext()
                ->where('entity_type', 'user')
                ->where('trigger_event', $event)
                ->where('is_active', true)
                ->where('auto_create', true)
                ->when($onlyRuleId, fn ($q) => $q->where('id', $onlyRuleId))
                ->with(['template' => fn ($q) => $q->withoutGlobalScopes()])
                ->orderByDesc('priority')
                ->orderBy('id')
                ->get();
        }

        foreach ($rules as $rule) {
            try {
                $template = $rule->template;

                if (! $template || ! $template->is_active) {
                    $result['skipped']++;

                    continue;
                }

                if (! ContractModuleHelper::templateAllowedForAutoIssuance($template)) {
                    $result['skipped']++;

                    continue;
                }

                if ($template->entity_type !== 'user') {
                    Log::warning('[ContractForge] Rule template entity mismatch', [
                        'rule_id' => $rule->id,
                        'template_id' => $template->id,
                        'template_entity' => $template->entity_type,
                    ]);
                    $result['skipped']++;

                    continue;
                }

                // KYC templates belong to KYC stages, never to auto rules.
                if ((string) ($template->purpose ?? 'general') === 'kyc') {
                    $result['skipped']++;

                    continue;
                }

                if (! ConditionEvaluator::evaluate($rule->conditions, $user)) {
                    $result['skipped']++;

                    continue;
                }

                $result['matched']++;

                if ($dryRun) {
                    continue;
                }

                $contract = $this->issue($rule, $user);

                if ($contract) {
                    $result['created']++;
                    $result['contracts'][] = (int) $contract->id;
                } else {
                    $result['skipped']++;
                }
            } catch (\Throwable $e) {
                $result['errors'][] = 'rule#' . $rule->id . ': ' . $e->getMessage();

                Log::error('[ContractForge] User contract issuance failed', [
                    'rule_id' => $rule->id,
                    'user_id' => $user->id,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return $result;
    }

    /**
     * Issue one contract for a single rule/user pair.
     */
    protected function issue(ContractRule $rule, User $user): ?Contract
    {
        return DB::transaction(function () use ($rule, $user) {
            // Serialize concurrent issuance of the same rule so the duplicate
            // check cannot race (two requests / command + webhook at once).
            // The template is eager-loaded to keep the transaction free of
            // extra queries while the row lock is held.
            $lockedRule = ContractRule::withoutGlobalScopes()
                ->with(['template' => fn ($q) => $q->withoutGlobalScopes()])
                ->whereKey($rule->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedRule) {
                return null;
            }

            if ($lockedRule->prevent_duplicate && $this->alreadyIssued($lockedRule, $user)) {
                return null;
            }

            $contract = ContractEngine::generate(
                $lockedRule->template,
                $user,
                $lockedRule->id,
                $user->id,
                'active'
            );

            $meta = is_array($contract->meta) ? $contract->meta : [];
            $contract->forceFill([
                'meta' => array_merge($meta, [
                    'issued_by' => 'user_rule',
                    'created_by' => auth()->id(),
                    'issued_at' => now()->toIso8601String(),
                ]),
            ])->save();

            return $contract;
        });
    }

    public function alreadyIssued(ContractRule $rule, User $user): bool
    {
        // Ignore the tenant scope: the same user must never receive the same
        // rule's contract twice, regardless of the current tenant context.
        return Contract::withoutGlobalScopes()
            ->where('rule_id', $rule->id)
            ->where('contractable_type', get_class($user))
            ->where('contractable_id', $user->id)
            ->exists();
    }

    /**
     * Run the issuer for every user of every tenant (central users last).
     *
     * Used by the workflow action, which is the single owner of scheduling.
     *
     * @return array{users:int, created:int, errors:int}
     */
    public function runForAllTenants(string $event = 'scheduled', array $options = []): array
    {
        $totals = ['users' => 0, 'created' => 0, 'errors' => 0];

        if (! class_exists(\App\Models\Tenant::class) || ! class_exists(\App\Tenancy\TenantManager::class)) {
            return $this->runForAll($event, $options);
        }

        /** @var \App\Tenancy\TenantManager $manager */
        $manager = app(\App\Tenancy\TenantManager::class);
        $previous = $manager->getTenant();

        try {
            \App\Models\Tenant::query()->orderBy('id')->each(function ($tenant) use ($manager, $event, $options, &$totals) {
                $manager->setTenant($tenant);
                $summary = $this->runForAll($event, array_merge($options, ['tenant_id' => $tenant->id]));

                $totals['users'] += $summary['users'];
                $totals['created'] += $summary['created'];
                $totals['errors'] += $summary['errors'];
            });

            // Users without a tenant (central / system accounts). This pass MUST
            // be restricted to tenant_id = NULL: with no tenant context the
            // TenantUserScope is inactive, so an unfiltered query would return
            // every tenant's users and issue tenant-less contracts for them.
            $manager->setTenant(null);
            $summary = $this->runForAll($event, array_merge($options, ['tenant_id' => null]));

            $totals['users'] += $summary['users'];
            $totals['created'] += $summary['created'];
            $totals['errors'] += $summary['errors'];
        } finally {
            $manager->setTenant($previous);
        }

        return $totals;
    }

    /**
     * Run the issuer for every user of the current tenant context.
     *
     * @return array{users:int, created:int, errors:int}
     */
    public function runForAll(string $event = 'scheduled', array $options = []): array
    {
        $summary = ['users' => 0, 'created' => 0, 'errors' => 0];
        $limit = (int) ($options['limit'] ?? 0);
        $processed = 0;

        // Load the rule set once per run instead of once per user.
        $rules = ContractRule::query()
            ->where('entity_type', 'user')
            ->where('trigger_event', $event)
            ->where('is_active', true)
            ->where('auto_create', true)
            ->when(! empty($options['rule_id']), fn ($q) => $q->where('id', (int) $options['rule_id']))
            ->with('template')
            ->orderByDesc('priority')
            ->orderBy('id')
            ->get();

        if ($rules->isEmpty()) {
            return $summary;
        }

        $options['rules'] = $rules;

        $query = User::query()->orderBy('id');

        // `tenant_id` is passed explicitly by runForAllTenants(); distinguish
        // "not provided" (use the ambient tenant scope) from "no tenant".
        if (array_key_exists('tenant_id', $options)) {
            $tenantId = $options['tenant_id'];

            if ($tenantId === null) {
                $query->whereNull('tenant_id');
            } else {
                $query->where('tenant_id', (int) $tenantId);
            }
        }

        $query->chunkById(200, function ($users) use (&$summary, &$processed, $event, $options, $limit) {
            foreach ($users as $user) {
                if ($limit > 0 && $processed >= $limit) {
                    return false;
                }

                $result = $this->issueForUser($user, $event, $options);
                $summary['users']++;
                $summary['created'] += $result['created'];
                $summary['errors'] += count($result['errors']);
                $processed++;
            }

            return true;
        });

        return $summary;
    }
}
